<?php

use Doppar\InertiaBridge\ResponseFactory;
use Phaseolies\Http\Response;

if (!function_exists('inertia')) {
    /**
     * Render an Inertia page, or get the Inertia response factory.
     *
     * @param string|null $component
     * @param array<string, mixed> $props
     * @return ($component is null ? ResponseFactory : Response)
     */
    function inertia(?string $component = null, array $props = []): ResponseFactory|Response
    {
        $factory = app(ResponseFactory::class);

        return $component === null ? $factory : $factory->render($component, $props);
    }
}
