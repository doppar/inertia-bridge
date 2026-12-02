<?php

namespace Doppar\InertiaBridge\Console;

use Doppar\InertiaBridge\Ssr\Gateway;
use Phaseolies\Console\Schedule\Command;
use Symfony\Component\Process\Process;

class StartSsrCommand extends Command
{
    /**
     * @var string
     */
    protected $name = 'inertia:start-ssr {--runtime= : The JavaScript runtime that runs the bundle}';

    /**
     * @var string
     */
    protected $description = 'Start the Inertia SSR server';

    /**
     * Execute the console command.
     *
     * @param Gateway $gateway
     * @return int
     */
    public function handle(Gateway $gateway): int
    {
        $bundle = config('inertia.ssr.bundle');

        if ($bundle === null || !is_file((string) $bundle)) {
            $this->displayError('Inertia SSR bundle not found. Build it with `npm run build` first.');

            return Command::FAILURE;
        }

        if ($gateway->isHealthy()) {
            $this->displayError('Inertia SSR server is already running at ' . $gateway->serverUrl() . '.');

            return Command::FAILURE;
        }

        $runtime = (string) ($this->option('runtime') ?: config('inertia.ssr.runtime', 'node'));

        $process = new Process([$runtime, (string) $bundle], base_path());
        $process->setTimeout(null);
        $process->start();

        if (extension_loaded('pcntl')) {
            pcntl_async_signals(true);

            foreach ([SIGINT, SIGTERM] as $signal) {
                pcntl_signal($signal, fn() => $process->stop());
            }
        }

        return $process->wait(function (string $type, string $buffer) {
            $this->output->write($buffer);
        });
    }
}
