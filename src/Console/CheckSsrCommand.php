<?php

namespace Doppar\InertiaBridge\Console;

use Doppar\InertiaBridge\Ssr\Gateway;
use Phaseolies\Console\Schedule\Command;

class CheckSsrCommand extends Command
{
    /**
     * @var string
     */
    protected $name = 'inertia:check-ssr';

    /**
     * @var string
     */
    protected $description = 'Check whether the Inertia SSR server is running';

    /**
     * Execute the console command.
     *
     * @param Gateway $gateway
     * @return int
     */
    public function handle(Gateway $gateway): int
    {
        if (!$gateway->isHealthy()) {
            $this->displayError('Inertia SSR server is not running at ' . $gateway->serverUrl() . '.');

            return Command::FAILURE;
        }

        $this->displaySuccess('Inertia SSR server is running at ' . $gateway->serverUrl() . '.');

        return Command::SUCCESS;
    }
}
