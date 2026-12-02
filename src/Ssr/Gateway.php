<?php

namespace Doppar\InertiaBridge\Ssr;

use Phaseolies\Database\Entity\Model;
use Phaseolies\Support\Facades\Log;
use Phaseolies\Support\ViteManager;

class Gateway
{
    /**
     * @param ViteManager $vite
     */
    public function __construct(protected ViteManager $vite) {}

    /**
     * Render the page on the SSR server, or return null to render it in the browser.
     *
     * @param array<string, mixed> $page
     * @return array{head: string, body: string}|null
     */
    public function dispatch(array $page): ?array
    {
        if (!config('inertia.ssr.enabled', true) || ($url = $this->renderUrl()) === null) {
            return null;
        }

        $payload = Model::serializingJson(fn() => json_encode($page, JSON_THROW_ON_ERROR));
        $response = $this->send('POST', $url, $payload);

        if ($response === null) {
            Log::warning('Inertia SSR server is unreachable.', ['url' => $url]);

            return null;
        }

        [$status, $body] = $response;
        $data = json_decode($body, true);

        if ($status === 200 && is_array($data) && is_string($data['body'] ?? null)) {
            return [
                'head' => implode("\n", (array) ($data['head'] ?? [])),
                'body' => $data['body'],
            ];
        }

        if ($status >= 500) {
            Log::error('Inertia SSR render failed: ' . ($data['error'] ?? 'unknown error'), [
                'component' => $page['component'],
                'url' => $page['url'],
                'hint' => $data['hint'] ?? null,
            ]);
        }

        return null;
    }

    /**
     * Determine if the SSR server answers its health check.
     *
     * @return bool
     */
    public function isHealthy(): bool
    {
        return ($this->send('GET', $this->serverUrl('/health'))[0] ?? null) === 200;
    }

    /**
     * Ask the SSR server to shut down.
     *
     * @return bool
     */
    public function shutdown(): bool
    {
        if (!$this->isHealthy()) {
            return false;
        }

        $this->send('GET', $this->serverUrl('/shutdown'));

        return true;
    }

    /**
     * Get the SSR server URL for the given path.
     *
     * @param string $path
     * @return string
     */
    public function serverUrl(string $path = ''): string
    {
        return rtrim((string) config('inertia.ssr.url', 'http://127.0.0.1:13714'), '/') . $path;
    }

    /**
     * Resolve where the page is rendered: the Vite dev server while it runs,
     * otherwise the SSR server once its bundle has been built.
     *
     * @return string|null
     */
    protected function renderUrl(): ?string
    {
        if ($this->vite->isHot()) {
            return rtrim(trim((string) @file_get_contents($this->vite->hotFile())), '/') . '/__inertia_ssr';
        }

        $bundle = config('inertia.ssr.bundle');

        if ($bundle !== null && !is_file((string) $bundle)) {
            return null;
        }

        return $this->serverUrl('/render');
    }

    /**
     * Send a request and return its status code and body, or null when it fails.
     *
     * @param string $method
     * @param string $url
     * @param string $body
     * @return array{0: int, 1: string}|null
     */
    protected function send(string $method, string $url, string $body = ''): ?array
    {
        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => "Content-Type: application/json\r\nAccept: application/json\r\n",
                'content' => $body,
                'timeout' => (float) config('inertia.ssr.timeout', 5),
                'ignore_errors' => true,
            ],
        ]);

        http_clear_last_response_headers();

        $content = @file_get_contents($url, false, $context);
        $headers = http_get_last_response_headers();

        if ($content === false || !$headers || !preg_match('{^HTTP/\S+\s+(\d{3})}', $headers[0], $match)) {
            return null;
        }

        return [(int) $match[1], $content];
    }
}
