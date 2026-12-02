<?php

namespace Doppar\InertiaBridge\Support;

final class Header
{
    public const INERTIA = 'X-Inertia';

    public const VERSION = 'X-Inertia-Version';

    public const LOCATION = 'X-Inertia-Location';

    public const REDIRECT = 'X-Inertia-Redirect';

    public const PARTIAL_COMPONENT = 'X-Inertia-Partial-Component';

    public const PARTIAL_ONLY = 'X-Inertia-Partial-Data';

    public const PARTIAL_EXCEPT = 'X-Inertia-Partial-Except';

    public const RESET = 'X-Inertia-Reset';

    public const ERROR_BAG = 'X-Inertia-Error-Bag';

    public const EXCEPT_ONCE_PROPS = 'X-Inertia-Except-Once-Props';

    public const PURPOSE = 'Purpose';
}
