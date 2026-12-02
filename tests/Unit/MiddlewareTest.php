<?php

namespace Doppar\InertiaBridge\Tests\Unit;

use Doppar\InertiaBridge\Middleware;
use Doppar\InertiaBridge\Tests\TestCase;
use Phaseolies\Http\Exceptions\HttpResponseException;
use Phaseolies\Http\Request;
use Phaseolies\Http\Response;

class MiddlewareTest extends TestCase
{
    /**
     * @param Request $request
     * @param \Closure(Request): Response $next
     * @return Response
     */
    private function handle(Request $request, \Closure $next): Response
    {
        $middleware = new class extends Middleware {
            public function version(Request $request): ?string
            {
                return 'v1';
            }
        };

        return $middleware($request, $next);
    }

    public function test_regular_requests_pass_through_with_vary_header(): void
    {
        $response = $this->handle($this->request(), fn() => new Response('html'));

        $this->assertSame('html', $response->getBody());
        $this->assertContains('X-Inertia', $response->getVary());
    }

    public function test_stale_assets_force_a_full_reload_before_the_controller_runs(): void
    {
        $request = $this->request(['X-Inertia' => 'true', 'X-Inertia-Version' => 'old'], 'GET', '/users');

        $response = $this->handle($request, fn() => $this->fail('Controller must not run.'));

        $this->assertSame(409, $response->getStatusCode());
        $this->assertSame('/users', $response->headers->get('X-Inertia-Location'));
    }

    public function test_version_is_only_checked_on_get_requests(): void
    {
        $request = $this->request(['X-Inertia' => 'true', 'X-Inertia-Version' => 'old'], 'POST');

        $response = $this->handle($request, fn() => redirect('/users'));

        $this->assertSame(302, $response->getStatusCode());
    }

    public function test_redirects_after_put_patch_and_delete_become_303(): void
    {
        foreach (['PUT', 'PATCH', 'DELETE'] as $method) {
            $request = $this->request(['X-Inertia' => 'true', 'X-Inertia-Version' => 'v1'], $method);

            $this->assertSame(303, $this->handle($request, fn() => redirect('/users'))->getStatusCode(), $method);
        }
    }

    public function test_redirects_with_a_fragment_are_sent_as_a_409(): void
    {
        $request = $this->request(['X-Inertia' => 'true'], 'POST');
        $response = $this->handle($request, fn() => redirect('/users#latest'));

        $this->assertSame(409, $response->getStatusCode());
        $this->assertStringEndsWith('/users#latest', $response->headers->get('X-Inertia-Redirect'));

        $request = $this->request(['X-Inertia' => 'true', 'Purpose' => 'prefetch'], 'POST');

        $this->assertSame(302, $this->handle($request, fn() => redirect('/users#latest'))->getStatusCode());
    }

    public function test_empty_responses_redirect_back(): void
    {
        $request = $this->request(['X-Inertia' => 'true', 'Referer' => 'http://localhost/form'], 'POST');

        $response = $this->handle($request, fn() => new Response(''));

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('http://localhost/form', $response->headers->get('Location'));
    }

    public function test_http_response_exceptions_are_turned_into_responses(): void
    {
        $request = $this->request(['X-Inertia' => 'true'], 'PUT');

        $response = $this->handle($request, fn() => throw new HttpResponseException(response: redirect('/back')));

        $this->assertSame(303, $response->getStatusCode());
    }

    public function test_validation_errors_are_shared_once_with_the_first_message(): void
    {
        $this->session->put('errors', ['name' => ['Required', 'Too short'], 'email' => ['Invalid']]);
        $this->request(['X-Inertia' => 'true', 'X-Inertia-Version' => 'v1']);

        $response = $this->handle(request(), fn() => $this->inertia()->render('Form'));
        $props = json_decode((string) $response->getBody(), true)['props'];

        $this->assertSame(['name' => 'Required', 'email' => 'Invalid'], $props['errors']);
        $this->assertFalse($this->session->has('errors'));
    }

    public function test_validation_errors_are_scoped_to_the_error_bag(): void
    {
        $this->session->put('errors', ['name' => ['Required']]);
        $request = $this->request(['X-Inertia' => 'true', 'X-Inertia-Error-Bag' => 'createUser']);

        $errors = (new Middleware())->resolveValidationErrors($request);

        $this->assertEquals((object) ['createUser' => (object) ['name' => 'Required']], $errors);
    }

    public function test_missing_validation_errors_resolve_to_an_empty_object(): void
    {
        $this->assertEquals(new \stdClass(), (new Middleware())->resolveValidationErrors($this->request()));
    }
}
