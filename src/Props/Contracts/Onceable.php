<?php

namespace Doppar\InertiaBridge\Props\Contracts;

interface Onceable
{
    /**
     * Determine if the client should keep the prop once it has been loaded.
     *
     * @return bool
     */
    public function shouldResolveOnce(): bool;

    /**
     * Determine if the prop must be resolved even when the client has it.
     *
     * @return bool
     */
    public function shouldBeRefreshed(): bool;

    /**
     * Get the custom key the client caches the prop under.
     *
     * @return string|null
     */
    public function getKey(): ?string;

    /**
     * Get the expiry timestamp in milliseconds.
     *
     * @return int|null
     */
    public function expiresAt(): ?int;
}
