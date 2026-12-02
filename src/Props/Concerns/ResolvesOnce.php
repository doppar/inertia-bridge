<?php

namespace Doppar\InertiaBridge\Props\Concerns;

use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;

trait ResolvesOnce
{
    /**
     * @var bool
     */
    protected bool $once = false;

    /**
     * @var bool
     */
    protected bool $refresh = false;

    /**
     * @var string|null
     */
    protected ?string $key = null;

    /**
     * @var int|null
     */
    protected ?int $expiresAt = null;

    /**
     * Let the client keep the prop once loaded instead of receiving it on every visit.
     *
     * @param bool $value
     * @param string|null $as
     * @param DateTimeInterface|DateInterval|int|null $until
     * @return static
     */
    public function once(bool $value = true, ?string $as = null, DateTimeInterface|DateInterval|int|null $until = null): static
    {
        $this->once = $value;

        if ($as !== null) {
            $this->as($as);
        }

        if ($until !== null) {
            $this->until($until);
        }

        return $this;
    }

    /**
     * Cache the prop on the client under a custom key shared across pages.
     *
     * @param string $key
     * @return static
     */
    public function as(string $key): static
    {
        $this->key = $key;

        return $this;
    }

    /**
     * Resolve the prop even when the client already has it.
     *
     * @param bool $value
     * @return static
     */
    public function fresh(bool $value = true): static
    {
        $this->refresh = $value;

        return $this;
    }

    /**
     * Expire the client copy after the given seconds, interval or moment.
     *
     * @param DateTimeInterface|DateInterval|int $delay
     * @return static
     */
    public function until(DateTimeInterface|DateInterval|int $delay): static
    {
        $moment = match (true) {
            $delay instanceof DateTimeInterface => $delay,
            $delay instanceof DateInterval => (new DateTimeImmutable())->add($delay),
            default => (new DateTimeImmutable())->modify(sprintf('%+d seconds', $delay)),
        };

        $this->expiresAt = (int) $moment->format('Uv');

        return $this;
    }

    /**
     * @return bool
     */
    public function shouldResolveOnce(): bool
    {
        return $this->once;
    }

    /**
     * @return bool
     */
    public function shouldBeRefreshed(): bool
    {
        return $this->refresh;
    }

    /**
     * @return string|null
     */
    public function getKey(): ?string
    {
        return $this->key;
    }

    /**
     * @return int|null
     */
    public function expiresAt(): ?int
    {
        return $this->expiresAt;
    }
}
