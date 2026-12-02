<?php

namespace Doppar\InertiaBridge\Facades;

use Phaseolies\Facade\BaseFacade;

/**
 * @method static \Phaseolies\Http\Response render(string $component, array<string, mixed> $props = [], array<string, mixed> $viewData = [])
 * @method static void share(string|array<string, mixed> $key, mixed $value = null)
 * @method static mixed getShared(?string $key = null, mixed $default = null)
 * @method static void setRootView(string $name)
 * @method static void version(\Closure|string|null $version)
 * @method static string getVersion()
 * @method static void encryptHistory(bool $encrypt = true)
 * @method static void clearHistory()
 * @method static void preserveFragment()
 * @method static void flash(string|array<string, mixed> $key, mixed $value = null)
 * @method static \Doppar\InertiaBridge\Props\AlwaysProp always(mixed $value)
 * @method static \Doppar\InertiaBridge\Props\OptionalProp optional(callable $callback)
 * @method static \Doppar\InertiaBridge\Props\DeferProp defer(callable $callback, string $group = 'default')
 * @method static \Doppar\InertiaBridge\Props\MergeProp merge(mixed $value)
 * @method static \Doppar\InertiaBridge\Props\MergeProp deepMerge(mixed $value)
 * @method static \Doppar\InertiaBridge\Props\OnceProp once(callable $callback)
 * @method static \Phaseolies\Http\Response location(string $url)
 *
 * @see \Doppar\InertiaBridge\ResponseFactory
 */
class Inertia extends BaseFacade
{
    /**
     * Get the service container binding the facade resolves to.
     *
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return \Doppar\InertiaBridge\ResponseFactory::class;
    }
}
