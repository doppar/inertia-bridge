<?php

namespace Doppar\InertiaBridge;

use Closure;
use Doppar\InertiaBridge\Props\AlwaysProp;
use Doppar\InertiaBridge\Props\DeferProp;
use Doppar\InertiaBridge\Props\MergeProp;
use Doppar\InertiaBridge\Props\OnceProp;
use Doppar\InertiaBridge\Props\OptionalProp;
use Doppar\InertiaBridge\Ssr\Gateway;
use Doppar\InertiaBridge\Support\Header;
use Phaseolies\Database\Entity\Model;
use Phaseolies\Http\Response;
use Phaseolies\Http\Response\JsonResponse;
use stdClass;

class ResponseFactory
{
    /**
     * The session key holding data kept for the next rendered page.
     */
    public const SESSION_KEY = '_inertia';

    /**
     * @var string
     */
    protected string $rootView;

    /**
     * @var array<string, mixed>
     */
    protected array $sharedProps = [];

    /**
     * @var Closure|string|null
     */
    protected Closure|string|null $version = null;

    /**
     * @var bool
     */
    protected bool $encryptHistory;

    /**
     * @var array{head: string, body: string}|null
     */
    protected ?array $ssr = null;

    /**
     * @param Gateway $gateway
     */
    public function __construct(protected Gateway $gateway)
    {
        $this->rootView = (string) config('inertia.root_view', 'app');
        $this->encryptHistory = (bool) config('inertia.history.encrypt', false);
    }

    /**
     * Set the Odo view rendered on full page visits.
     *
     * @param string $name
     * @return void
     */
    public function setRootView(string $name): void
    {
        $this->rootView = $name;
    }

    /**
     * Share props with every page rendered during this request.
     *
     * @param string|array<string, mixed> $key
     * @param mixed $value
     * @return void
     */
    public function share(string|array $key, mixed $value = null): void
    {
        if (is_array($key)) {
            $this->sharedProps = [...$this->sharedProps, ...$key];

            return;
        }

        $this->sharedProps[$key] = $value;
    }

    /**
     * Get a shared prop, or all of them.
     *
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public function getShared(?string $key = null, mixed $default = null): mixed
    {
        return $key === null ? $this->sharedProps : ($this->sharedProps[$key] ?? $default);
    }

    /**
     * Set the current asset version.
     *
     * @param Closure|string|null $version
     * @return void
     */
    public function version(Closure|string|null $version): void
    {
        $this->version = $version;
    }

    /**
     * Get the current asset version.
     *
     * @return string
     */
    public function getVersion(): string
    {
        if ($this->version instanceof Closure) {
            $this->version = app()->call($this->version);
        }

        return (string) $this->version;
    }

    /**
     * Encrypt the history state of the pages rendered during this request.
     *
     * @param bool $encrypt
     * @return void
     */
    public function encryptHistory(bool $encrypt = true): void
    {
        $this->encryptHistory = $encrypt;
    }

    /**
     * Clear the encrypted history on the next rendered page.
     *
     * @return void
     */
    public function clearHistory(): void
    {
        $this->remember(['clearHistory' => true]);
    }

    /**
     * Keep the URL fragment of the current visit across the next redirect.
     *
     * @return void
     */
    public function preserveFragment(): void
    {
        $this->remember(['preserveFragment' => true]);
    }

    /**
     * Flash data to the next rendered page, outside of its props.
     *
     * @param string|array<string, mixed> $key
     * @param mixed $value
     * @return void
     */
    public function flash(string|array $key, mixed $value = null): void
    {
        $flash = session()->get(self::SESSION_KEY, [])['flash'] ?? [];

        $this->remember(['flash' => [...$flash, ...(is_array($key) ? $key : [$key => $value])]]);
    }

    /**
     * Create a prop that is included even when a partial reload did not ask for it.
     *
     * @param mixed $value
     * @return AlwaysProp
     */
    public function always(mixed $value): AlwaysProp
    {
        return new AlwaysProp($value);
    }

    /**
     * Create a prop that is only resolved when a partial reload asks for it.
     *
     * @param callable $callback
     * @return OptionalProp
     */
    public function optional(callable $callback): OptionalProp
    {
        return new OptionalProp($callback);
    }

    /**
     * Create a prop the client loads with a follow-up request after the page renders.
     *
     * @param callable $callback
     * @param string $group
     * @return DeferProp
     */
    public function defer(callable $callback, string $group = 'default'): DeferProp
    {
        return new DeferProp($callback, $group);
    }

    /**
     * Create a prop that is appended to the client value on partial reloads.
     *
     * @param mixed $value
     * @return MergeProp
     */
    public function merge(mixed $value): MergeProp
    {
        return new MergeProp($value);
    }

    /**
     * Create a prop that is deep merged into the client value on partial reloads.
     *
     * @param mixed $value
     * @return MergeProp
     */
    public function deepMerge(mixed $value): MergeProp
    {
        return (new MergeProp($value))->deepMerge();
    }

    /**
     * Create a prop the client keeps once loaded instead of receiving it on every visit.
     *
     * @param callable $callback
     * @return OnceProp
     */
    public function once(callable $callback): OnceProp
    {
        return new OnceProp($callback);
    }

    /**
     * Visit a URL with a full page load, including URLs outside the application.
     *
     * @param string $url
     * @return Response
     */
    public function location(string $url): Response
    {
        if (request()->isInertia()) {
            return new Response('', Response::HTTP_CONFLICT, [Header::LOCATION => $url]);
        }

        return redirect()->away($url);
    }

    /**
     * Render a page component.
     *
     * @param string $component
     * @param array<string, mixed> $props
     * @param array<string, mixed> $viewData
     * @return Response
     */
    public function render(string $component, array $props = [], array $viewData = []): Response
    {
        $request = request();

        [$props, $metadata] = Model::serializingJson(
            fn() => (new PropsResolver($request, $component))->resolve($this->sharedProps, $props)
        );

        $page = [
            'component' => $component,
            'props' => $props ?: new stdClass(),
            'url' => (string) $request->server->get('REQUEST_URI', '/'),
            'version' => $this->getVersion(),
            ...$metadata,
            ...$this->pageFlags(),
        ];

        if ($request->isInertia()) {
            return new JsonResponse($page, 200, [Header::INERTIA => 'true']);
        }

        $this->ssr = $this->gateway->dispatch($page);

        return view($this->rootView, [...$viewData, 'page' => $page]);
    }

    /**
     * Get the head tags rendered by the SSR server for the current page.
     *
     * @return string
     */
    public function head(): string
    {
        return $this->ssr['head'] ?? '';
    }

    /**
     * Get the markup that boots the client for the given page.
     *
     * @param array<string, mixed> $page
     * @param string $id
     * @return string
     */
    public function body(array $page, string $id = 'app'): string
    {
        if ($this->ssr !== null) {
            return $this->ssr['body'];
        }

        $json = Model::serializingJson(
            fn() => json_encode($page, JsonResponse::DEFAULT_ENCODING_OPTIONS | JSON_THROW_ON_ERROR)
        );

        $id = htmlspecialchars($id, ENT_QUOTES, 'UTF-8');

        return '<script data-page="' . $id . '" type="application/json">' . $json . '</script>'
            . '<div id="' . $id . '"></div>';
    }

    /**
     * Pull the page flags and flash data kept in the session for this page.
     *
     * @return array<string, mixed>
     */
    protected function pageFlags(): array
    {
        $kept = session()->pull(self::SESSION_KEY, []);

        return array_filter([
            'encryptHistory' => $this->encryptHistory,
            'clearHistory' => $kept['clearHistory'] ?? false,
            'preserveFragment' => $kept['preserveFragment'] ?? false,
            'flash' => $kept['flash'] ?? [],
        ]);
    }

    /**
     * Keep the given values in the session for the next rendered page.
     *
     * @param array<string, mixed> $values
     * @return void
     */
    protected function remember(array $values): void
    {
        session()->put(self::SESSION_KEY, [...session()->get(self::SESSION_KEY, []), ...$values]);
    }
}
