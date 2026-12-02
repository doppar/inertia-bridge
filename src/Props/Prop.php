<?php

namespace Doppar\InertiaBridge\Props;

abstract class Prop
{
    /**
     * @param mixed $value
     */
    public function __construct(protected mixed $value) {}

    /**
     * Resolve the prop value, calling it through the container when callable.
     *
     * @return mixed
     */
    public function __invoke(): mixed
    {
        return is_object($this->value) && is_callable($this->value)
            ? app()->call($this->value)
            : $this->value;
    }
}
