<?php

namespace Doppar\InertiaBridge\Tests;

use Doppar\InertiaBridge\ResponseFactory;
use Doppar\InertiaBridge\Ssr\Gateway;
use Doppar\InertiaBridge\Tests\Support\AppHarness;
use Phaseolies\Config\Config;
use Phaseolies\Http\Request;
use Phaseolies\Session\Contracts\SessionInterface;
use Phaseolies\Session\Stores\ArrayStore;
use Phaseolies\Support\Session;
use Phaseolies\Support\ViteManager;
use PHPUnit\Framework\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected AppHarness $app;

    protected Session $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app = new AppHarness(sys_get_temp_dir() . '/inertia-bridge-' . bin2hex(random_bytes(6)));
        $this->session = new Session(new ArrayStore(), [
            'cookie' => 'test_session',
            'lifetime' => 120,
            'stateless' => [],
            'lottery' => [0, 100],
        ]);

        $this->app->instance(SessionInterface::class, $this->session);
        $this->app->instance('session', $this->session);
        $this->app->instance(Gateway::class, new Gateway(new ViteManager()));

        Config::set('inertia', [
            'root_view' => 'app',
            'ssr' => ['enabled' => false, 'url' => 'http://127.0.0.1:13714', 'bundle' => null, 'runtime' => 'node', 'timeout' => 1],
            'history' => ['encrypt' => false],
        ]);

        $this->request();
    }

    protected function tearDown(): void
    {
        $this->app->destroy();

        parent::tearDown();
    }

    /**
     * Bind a fresh request and response factory for the given request shape.
     *
     * @param array<string, string> $headers
     * @param string $method
     * @param string $uri
     * @return Request
     */
    protected function request(array $headers = [], string $method = 'GET', string $uri = '/'): Request
    {
        $server = ['REQUEST_METHOD' => $method, 'REQUEST_URI' => $uri, 'HTTP_HOST' => 'localhost', 'SERVER_PROTOCOL' => 'HTTP/1.1'];

        foreach ($headers as $name => $value) {
            $server['HTTP_' . strtoupper(str_replace('-', '_', $name))] = $value;
        }

        $request = new Request(server: $server);

        $this->app->instance('request', $request);
        $this->app->instance(Request::class, $request);
        $this->app->instance(ResponseFactory::class, new ResponseFactory($this->app->get(Gateway::class)));

        return $request;
    }

    /**
     * Build the headers of an Inertia partial reload.
     *
     * @param string $component
     * @param array<string, string> $headers
     * @return array<string, string>
     */
    protected function partial(string $component, array $headers = []): array
    {
        return ['X-Inertia' => 'true', 'X-Inertia-Partial-Component' => $component, ...$headers];
    }

    protected function inertia(): ResponseFactory
    {
        return $this->app->get(ResponseFactory::class);
    }
}
