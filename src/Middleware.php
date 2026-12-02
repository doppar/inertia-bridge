<?php

namespace Doppar\InertiaBridge;

use Closure;
use Doppar\InertiaBridge\Support\Header;
use Phaseolies\Http\Exceptions\HttpResponseException;
use Phaseolies\Http\Request;
use Phaseolies\Http\Response;
use Phaseolies\Middleware\Contracts\Middleware as MiddlewareContract;
use stdClass;

class Middleware implements MiddlewareContract
{
    /**
     * Send every message of a field instead of only the first one.
     *
     * @var bool
     */
    protected bool $withAllErrors = false;

    /**
     * Determine the current asset version.
     *
     * @param Request $request
     * @return string|null
     */
    public function version(Request $request): ?string
    {
        foreach (['build/manifest.json', 'build/.vite/manifest.json'] as $manifest) {
            if (is_file($path = public_path($manifest))) {
                return hash_file('xxh128', $path) ?: null;
            }
        }

        return null;
    }

    /**
     * Define the props shared with every page.
     *
     * @param Request $request
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            'errors' => app(ResponseFactory::class)->always(fn() => $this->resolveValidationErrors($request)),
        ];
    }

    /**
     * Handle an incoming request
     *
     * @param Request $request
     * @param \Closure(\Phaseolies\Http\Request) $next
     * @return Response
     */
    public function __invoke(Request $request, Closure $next): Response
    {
        $inertia = app(ResponseFactory::class);
        $inertia->version(fn() => $this->version($request));
        $inertia->share($this->share($request));

        if (!$request->isInertia()) {
            return $this->withVary($next($request));
        }

        if ($request->isGet() && (string) $request->header(Header::VERSION) !== $inertia->getVersion()) {
            return $this->withVary($this->onVersionChange($request));
        }

        try {
            $response = $next($request);
        } catch (HttpResponseException $e) {
            if (!$e->hasResponse()) {
                throw $e;
            }

            $response = $e->getResponse();
        }

        if ($response->isOk() && (string) $response->getBody() === '') {
            $response = $this->onEmptyResponse($request);
        }

        if ($response->getStatusCode() === Response::HTTP_FOUND && in_array($request->getMethod(), ['PUT', 'PATCH', 'DELETE', 'QUERY'], true)) {
            $response->setStatusCode(Response::HTTP_SEE_OTHER);
        }

        if ($response->isRedirect() && $this->redirectsToFragment($request, $response)) {
            $response = $this->onRedirectWithFragment($response);
        }

        return $this->withVary($response);
    }

    /**
     * Resolve the validation errors flashed to the session.
     *
     * @param Request $request
     * @return object
     */
    public function resolveValidationErrors(Request $request): object
    {
        $errors = $request->session()->pull('errors');

        if (!is_array($errors) || $errors === []) {
            return new stdClass();
        }

        $errors = array_map(
            fn (mixed $messages) => $this->withAllErrors
                ? array_values((array) $messages)
                : (is_array($messages) ? (array_values($messages)[0] ?? '') : $messages),
            $errors
        );

        if ($bag = $request->header(Header::ERROR_BAG)) {
            return (object) [$bag => (object) $errors];
        }

        return (object) $errors;
    }

    /**
     * Reload the page when the client runs outdated assets.
     *
     * @param Request $request
     * @return Response
     */
    public function onVersionChange(Request $request): Response
    {
        $inertia = app(ResponseFactory::class);

        return $inertia->location((string) $request->server->get('REQUEST_URI', '/'))
            ->setHeader(Header::VERSION, $inertia->getVersion());
    }

    /**
     * Respond to an Inertia request that produced an empty response.
     *
     * @param Request $request
     * @return Response
     */
    public function onEmptyResponse(Request $request): Response
    {
        return redirect()->back();
    }

    /**
     * Visit a redirect target that carries a URL fragment.
     *
     * @param Response $response
     * @return Response
     */
    public function onRedirectWithFragment(Response $response): Response
    {
        return new Response('', Response::HTTP_CONFLICT, [
            Header::REDIRECT => (string) $response->headers->get('Location'),
        ]);
    }

    /**
     * Determine if a redirect points to a URL fragment the client must keep.
     *
     * @param Request $request
     * @param Response $response
     * @return bool
     */
    protected function redirectsToFragment(Request $request, Response $response): bool
    {
        return str_contains((string) $response->headers->get('Location'), '#')
            && $request->header(Header::PURPOSE) !== 'prefetch';
    }

    /**
     * Mark the response as varying by the Inertia header.
     *
     * @param Response $response
     * @return Response
     */
    protected function withVary(Response $response): Response
    {
        if (!in_array(Header::INERTIA, $response->getVary(), true)) {
            $response->setVary(Header::INERTIA, false);
        }

        return $response;
    }
}
