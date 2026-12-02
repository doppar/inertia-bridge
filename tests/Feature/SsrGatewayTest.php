<?php

namespace Doppar\InertiaBridge\Tests\Feature;

use Doppar\InertiaBridge\Ssr\Gateway;
use Doppar\InertiaBridge\Tests\TestCase;
use Phaseolies\Config\Config;

class SsrGatewayTest extends TestCase
{
    /**
     * @var resource|null
     */
    private static $server = null;

    private static string $url;

    /**
     * @var array<int, array{0: string, 1: string}>
     */
    private array $logged = [];

    public static function setUpBeforeClass(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr((string) stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);

        self::$url = "http://127.0.0.1:{$port}";
        self::$server = proc_open(
            [PHP_BINARY, '-S', "127.0.0.1:{$port}", dirname(__DIR__) . '/Fixtures/ssr-server.php'],
            [['pipe', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']],
            $pipes
        );

        for ($attempt = 0; $attempt < 50 && !@fsockopen('127.0.0.1', $port); $attempt++) {
            usleep(100_000);
        }
    }

    public static function tearDownAfterClass(): void
    {
        if (is_resource(self::$server)) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('inertia.ssr', ['enabled' => true, 'url' => self::$url, 'bundle' => null, 'timeout' => 2]);

        $this->app->instance('log', new class($this->logged) {
            /**
             * @param array<int, array{0: string, 1: string}> $logged
             */
            public function __construct(private array &$logged) {}

            public function __call(string $level, array $arguments): void
            {
                $this->logged[] = [$level, $arguments[0]];
            }
        });
    }

    private function gateway(): Gateway
    {
        return $this->app->get(Gateway::class);
    }

    public function test_page_is_rendered_by_the_ssr_server(): void
    {
        $result = $this->gateway()->dispatch(['component' => 'Users/Index', 'props' => [], 'url' => '/users']);

        $this->assertSame([
            'head' => "<title>Users/Index</title>\n<meta name=\"url\" content=\"/users\">",
            'body' => '<div data-server-rendered="true">Users/Index</div>',
        ], $result);
    }

    public function test_rendered_page_replaces_the_client_markup(): void
    {
        $this->request();
        Config::set('inertia.ssr.enabled', true);

        $this->assertSame('', $this->inertia()->head());

        $page = ['component' => 'Home', 'props' => [], 'url' => '/'];
        $property = new \ReflectionProperty($this->inertia(), 'ssr');
        $property->setValue($this->inertia(), $this->gateway()->dispatch($page));

        $this->assertSame('<title>Home</title>' . "\n" . '<meta name="url" content="/">', $this->inertia()->head());
        $this->assertSame('<div data-server-rendered="true">Home</div>', $this->inertia()->body($page));
    }

    public function test_render_errors_fall_back_to_client_rendering_and_are_logged(): void
    {
        $this->assertNull($this->gateway()->dispatch(['component' => 'Broken', 'props' => [], 'url' => '/']));
        $this->assertSame([['error', 'Inertia SSR render failed: Cannot render Broken']], $this->logged);
    }

    public function test_unreachable_server_falls_back_and_is_logged(): void
    {
        Config::set('inertia.ssr.url', 'http://127.0.0.1:1');

        $this->assertNull($this->gateway()->dispatch(['component' => 'Home', 'props' => [], 'url' => '/']));
        $this->assertSame([['warning', 'Inertia SSR server is unreachable.']], $this->logged);
    }

    public function test_disabled_ssr_or_a_missing_bundle_skips_the_server(): void
    {
        Config::set('inertia.ssr.url', 'http://127.0.0.1:1');
        Config::set('inertia.ssr.bundle', $this->app->storagePath('framework/ssr/main.js'));

        $this->assertNull($this->gateway()->dispatch(['component' => 'Home', 'props' => [], 'url' => '/']));

        Config::set('inertia.ssr.bundle', null);
        Config::set('inertia.ssr.enabled', false);

        $this->assertNull($this->gateway()->dispatch(['component' => 'Home', 'props' => [], 'url' => '/']));
        $this->assertSame([], $this->logged);
    }

    public function test_health_check(): void
    {
        $this->assertTrue($this->gateway()->isHealthy());

        Config::set('inertia.ssr.url', 'http://127.0.0.1:1');

        $this->assertFalse($this->gateway()->isHealthy());
        $this->assertFalse($this->gateway()->shutdown());
    }
}
