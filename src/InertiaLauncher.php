<?php

namespace Doppar\InertiaBridge;

use Doppar\InertiaBridge\Console\CheckSsrCommand;
use Doppar\InertiaBridge\Console\MakeMiddlewareCommand;
use Doppar\InertiaBridge\Console\StartSsrCommand;
use Doppar\InertiaBridge\Console\StopSsrCommand;
use Doppar\InertiaBridge\Ssr\Gateway;
use Phaseolies\Launchers\PackageServiceLauncher;
use Phaseolies\Support\Odo;

class InertiaLauncher extends PackageServiceLauncher
{
    /**
     * @var string
     */
    protected string $packageName = 'inertia';

    /**
     * Configure the package name.
     *
     * @return void
     */
    protected function configurePackage(): void
    {
        $this->packageName = 'inertia';
    }

    /**
     * Register the Inertia config, SSR gateway and request-scoped response factory.
     *
     * @return void
     */
    public function register(): void
    {
        parent::register();

        $this->mergeConfig(__DIR__ . '/../config/inertia.php', 'inertia');

        $this->app->singleton(Gateway::class, fn() => new Gateway(app('vite')));
        $this->app->bindExecution(ResponseFactory::class, fn() => new ResponseFactory($this->app->get(Gateway::class)));
    }

    /**
     * Register the Odo directives, publishable config and console commands.
     *
     * @return void
     */
    public function launch(): void
    {
        Odo::stamp('inertiaHead', fn() => '<?php echo app(\\' . ResponseFactory::class . '::class)->head(); ?>');

        Odo::stamp('inertia', function (string $expression) {
            $id = $expression === '' ? "'app'" : $expression;

            return '<?php echo app(\\' . ResponseFactory::class . "::class)->body(\$page, {$id}); ?>";
        });

        $this->publishesConfig(__DIR__ . '/../config/inertia.php', 'inertia');

        $this->commands([
            MakeMiddlewareCommand::class,
            StartSsrCommand::class,
            StopSsrCommand::class,
            CheckSsrCommand::class,
        ]);
    }
}
