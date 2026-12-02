<?php

namespace Doppar\InertiaBridge\Console;

use Doppar\InertiaBridge\Ssr\Gateway;
use Phaseolies\Console\Schedule\Command;

class StopSsrCommand extends Command
{
    /**
     * @var string
     */
    protected $name = 'inertia:stop-ssr';

    /**
     * @var string
     */
    protected $description = 'Stop the Inertia SSR server';

    /**
     * Execute the console command.
     *
     * @param Gateway $gateway
     * @return int
     */
    public function handle(Gateway $gateway): int
    {
        if (!$gateway->shutdown()) {
            $this->displayError('Inertia SSR server is not running at ' . $gateway->serverUrl() . '.');

            return Command::FAILURE;
        }

        $this->displaySuccess('Inertia SSR server stopped.');

        return Command::SUCCESS;
    }
}
