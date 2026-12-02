<?php

namespace Doppar\InertiaBridge\Console;

use Phaseolies\Console\Schedule\Command;

class MakeMiddlewareCommand extends Command
{
    /**
     * @var string
     */
    protected $name = 'inertia:middleware {name=HandleInertiaRequests : The middleware class name}';

    /**
     * @var string
     */
    protected $description = 'Create the Inertia middleware that shares props and sets the asset version';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        return $this->executeWithTiming(function () {
            [$name, $parts, $className] = $this->splitGeneratedName((string) $this->argument('name'));
            $namespace = 'App\\Http\\Middleware' . ($parts !== [] ? '\\' . implode('\\', $parts) : '');
            $filePath = $this->generatedFilePath('src/Http/Middleware', $name);

            if (file_exists($filePath)) {
                $this->displayError('Middleware already exists at:');
                $this->line('<fg=white>' . $this->relativePath($filePath) . '</>');

                return Command::FAILURE;
            }

            if (!is_dir($directory = dirname($filePath))) {
                mkdir($directory, 0755, true);
            }

            file_put_contents($filePath, $this->stub($namespace, $className));

            $this->displaySuccess('Inertia middleware created:');
            $this->line('<fg=white>' . $this->relativePath($filePath) . '</>');
            $this->newLine();
            $this->line('<fg=yellow>Register it in the "web" group of</> <fg=white>src/Http/Gateway.php</>');

            return Command::SUCCESS;
        });
    }

    /**
     * Build the middleware class source.
     *
     * @param string $namespace
     * @param string $className
     * @return string
     */
    protected function stub(string $namespace, string $className): string
    {
        return <<<PHP
<?php

namespace {$namespace};

use Doppar\\InertiaBridge\\Middleware;
use Phaseolies\\Http\\Request;

class {$className} extends Middleware
{
    /**
     * Determine the current asset version.
     *
     * @param Request \$request
     * @return string|null
     */
    public function version(Request \$request): ?string
    {
        return parent::version(\$request);
    }

    /**
     * Define the props shared with every page.
     *
     * @param Request \$request
     * @return array<string, mixed>
     */
    public function share(Request \$request): array
    {
        return [
            ...parent::share(\$request),
        ];
    }
}

PHP;
    }
}
