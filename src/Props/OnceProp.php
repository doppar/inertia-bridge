<?php

namespace Doppar\InertiaBridge\Props;

use Doppar\InertiaBridge\Props\Concerns\ResolvesOnce;
use Doppar\InertiaBridge\Props\Contracts\Onceable;

class OnceProp extends Prop implements Onceable
{
    use ResolvesOnce;

    /**
     * @param callable $callback
     */
    public function __construct(callable $callback)
    {
        parent::__construct($callback(...));

        $this->once = true;
    }
}
