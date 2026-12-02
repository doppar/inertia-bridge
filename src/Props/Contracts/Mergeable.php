<?php

namespace Doppar\InertiaBridge\Props\Contracts;

interface Mergeable
{
    /**
     * Determine if the prop is merged into the client value.
     *
     * @return bool
     */
    public function shouldMerge(): bool;

    /**
     * Determine if the prop is deep merged into the client value.
     *
     * @return bool
     */
    public function shouldDeepMerge(): bool;

    /**
     * Determine if the whole prop is appended.
     *
     * @return bool
     */
    public function appendsAtRoot(): bool;

    /**
     * Determine if the whole prop is prepended.
     *
     * @return bool
     */
    public function prependsAtRoot(): bool;

    /**
     * Get the nested paths that are appended.
     *
     * @return array<int, string>
     */
    public function appendsAtPaths(): array;

    /**
     * Get the nested paths that are prepended.
     *
     * @return array<int, string>
     */
    public function prependsAtPaths(): array;

    /**
     * Get the "path.key" fields used to match existing items.
     *
     * @return array<int, string>
     */
    public function matchesOn(): array;
}
