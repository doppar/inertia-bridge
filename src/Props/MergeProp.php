<?php

namespace Doppar\InertiaBridge\Props;

use Doppar\InertiaBridge\Props\Concerns\MergesProps;
use Doppar\InertiaBridge\Props\Concerns\ResolvesOnce;
use Doppar\InertiaBridge\Props\Contracts\Mergeable;
use Doppar\InertiaBridge\Props\Contracts\Onceable;

class MergeProp extends Prop implements Mergeable, Onceable
{
    use MergesProps, ResolvesOnce;

    /**
     * @param mixed $value
     */
    public function __construct(mixed $value)
    {
        parent::__construct($value);

        $this->merge = true;
    }
}
