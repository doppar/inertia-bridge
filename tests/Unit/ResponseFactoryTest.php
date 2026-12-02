<?php

namespace Doppar\InertiaBridge\Tests\Unit;

use Doppar\InertiaBridge\Tests\TestCase;

class ResponseFactoryTest extends TestCase
{
    /**
     * @param string $component
     * @param array<string, mixed> $props
     * @return array<string, mixed>
     */
    private function visit(string $component, array $props = []): array
    {
        $response = $this->inertia()->render($component, $props);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('true', $response->headers->get('X-Inertia'));

        return json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_inertia_visit_returns_the_page_object(): void
    {
        $this->request(['X-Inertia' => 'true'], 'GET', '/users?page=2');
        $this->inertia()->version('abc');
        $this->inertia()->share('app', 'Doppar');

        $page = $this->visit('Users/Index', ['users' => [1, 2]]);

        $this->assertSame([
            'component' => 'Users/Index',
            'props' => ['app' => 'Doppar', 'users' => [1, 2]],
            'url' => '/users?page=2',
            'version' => 'abc',
            'sharedProps' => ['app'],
        ], $page);
    }

    public function test_empty_props_are_encoded_as_an_object(): void
    {
        $this->request(['X-Inertia' => 'true']);

        $response = $this->inertia()->render('Home');

        $this->assertStringContainsString('"props":{}', (string) $response->getBody());
    }

    public function test_version_closure_is_resolved_once(): void
    {
        $calls = 0;
        $this->inertia()->version(function () use (&$calls) {
            $calls++;

            return 'v1';
        });

        $this->assertSame('v1', $this->inertia()->getVersion());
        $this->assertSame('v1', $this->inertia()->getVersion());
        $this->assertSame(1, $calls);
    }

    public function test_flash_and_history_flags_reach_only_the_next_page(): void
    {
        $this->inertia()->flash('toast', 'Saved');
        $this->inertia()->flash(['level' => 'success']);
        $this->inertia()->clearHistory();
        $this->inertia()->preserveFragment();

        $this->request(['X-Inertia' => 'true']);
        $this->inertia()->encryptHistory();
        $page = $this->visit('Home');

        $this->assertSame(['toast' => 'Saved', 'level' => 'success'], $page['flash']);
        $this->assertTrue($page['encryptHistory']);
        $this->assertTrue($page['clearHistory']);
        $this->assertTrue($page['preserveFragment']);

        $this->request(['X-Inertia' => 'true']);
        $page = $this->visit('Home');

        $this->assertArrayNotHasKey('flash', $page);
        $this->assertArrayNotHasKey('clearHistory', $page);
    }

    public function test_body_escapes_the_page_inside_the_script_tag(): void
    {
        $body = $this->inertia()->body(['component' => 'Home', 'props' => ['html' => '</script><script>alert(1)</script>']], 'my"app');

        $this->assertStringNotContainsString('</script><script>', $body);
        $this->assertStringContainsString('<script data-page="my&quot;app" type="application/json">', $body);
        $this->assertStringEndsWith('<div id="my&quot;app"></div>', $body);

        preg_match('{<script[^>]*>(.*)</script>}s', $body, $match);
        $this->assertSame('</script><script>alert(1)</script>', json_decode($match[1], true)['props']['html']);
    }

    public function test_location_uses_a_409_for_inertia_requests(): void
    {
        $this->request(['X-Inertia' => 'true']);
        $response = $this->inertia()->location('https://example.com');

        $this->assertSame(409, $response->getStatusCode());
        $this->assertSame('https://example.com', $response->headers->get('X-Inertia-Location'));

        $this->request();
        $response = $this->inertia()->location('https://example.com');

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('https://example.com', $response->headers->get('Location'));
    }
}
