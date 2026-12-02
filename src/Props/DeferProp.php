<?php

namespace Doppar\InertiaBridge\Props;

use Doppar\InertiaBridge\Props\Concerns\MergesProps;
use Doppar\InertiaBridge\Props\Contracts\Mergeable;

class DeferProp extends OptionalProp implements Mergeable
{
    use MergesProps;

    /**
     * @param callable $callback
     * @param string $group
     */
    public function __construct(callable $callback, protected string $group = 'default')
    {
        parent::__construct($callback);
    }

    /**
     * Get the group the client loads this prop with.
     *
     * @return string
     */
    public function group(): string
    {
        return $this->group;
    }
}
