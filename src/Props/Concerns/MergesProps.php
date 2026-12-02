<?php

namespace Doppar\InertiaBridge\Props\Concerns;

trait MergesProps
{
    /**
     * @var bool
     */
    protected bool $merge = false;

    /**
     * @var bool
     */
    protected bool $deepMerge = false;

    /**
     * @var bool
     */
    protected bool $append = true;

    /**
     * @var array<int, string>
     */
    protected array $matchOn = [];

    /**
     * @var array<int, string>
     */
    protected array $appendsAtPaths = [];

    /**
     * @var array<int, string>
     */
    protected array $prependsAtPaths = [];

    /**
     * Merge the prop into the value the client already has on partial reloads.
     *
     * @return static
     */
    public function merge(): static
    {
        $this->merge = true;

        return $this;
    }

    /**
     * Deep merge the prop into the value the client already has.
     *
     * @return static
     */
    public function deepMerge(): static
    {
        $this->deepMerge = true;

        return $this->merge();
    }

    /**
     * Match items on the given fields so existing ones are updated in place.
     *
     * @param string|array<int, string> $fields
     * @return static
     */
    public function matchOn(string|array $fields): static
    {
        $this->matchOn = (array) $fields;

        return $this;
    }

    /**
     * Append the prop, or the given nested paths, to the client value.
     *
     * @param bool|string|array<int|string, string> $path
     * @param string|null $matchOn
     * @return static
     */
    public function append(bool|string|array $path = true, ?string $matchOn = null): static
    {
        return $this->mergeAt(true, $path, $matchOn);
    }

    /**
     * Prepend the prop, or the given nested paths, to the client value.
     *
     * @param bool|string|array<int|string, string> $path
     * @param string|null $matchOn
     * @return static
     */
    public function prepend(bool|string|array $path = true, ?string $matchOn = null): static
    {
        return $this->mergeAt(false, $path, $matchOn);
    }

    /**
     * @return bool
     */
    public function shouldMerge(): bool
    {
        return $this->merge;
    }

    /**
     * @return bool
     */
    public function shouldDeepMerge(): bool
    {
        return $this->deepMerge;
    }

    /**
     * @return bool
     */
    public function appendsAtRoot(): bool
    {
        return $this->append && $this->mergesAtRoot();
    }

    /**
     * @return bool
     */
    public function prependsAtRoot(): bool
    {
        return !$this->append && $this->mergesAtRoot();
    }

    /**
     * @return array<int, string>
     */
    public function appendsAtPaths(): array
    {
        return $this->appendsAtPaths;
    }

    /**
     * @return array<int, string>
     */
    public function prependsAtPaths(): array
    {
        return $this->prependsAtPaths;
    }

    /**
     * @return array<int, string>
     */
    public function matchesOn(): array
    {
        return $this->matchOn;
    }

    /**
     * Record an append or prepend at the root or at nested paths.
     *
     * Paths may be given as a list, or as a map of path to match field.
     *
     * @param bool $append
     * @param bool|string|array<int|string, string> $path
     * @param string|null $matchOn
     * @return static
     */
    protected function mergeAt(bool $append, bool|string|array $path, ?string $matchOn): static
    {
        if (is_bool($path)) {
            $this->append = $append === $path;

            return $this;
        }

        if (is_array($path)) {
            foreach ($path as $key => $value) {
                is_int($key)
                    ? $this->mergeAt($append, $value, null)
                    : $this->mergeAt($append, $key, $value);
            }

            return $this;
        }

        if ($append) {
            $this->appendsAtPaths[] = $path;
        } else {
            $this->prependsAtPaths[] = $path;
        }

        if ($matchOn !== null) {
            $this->matchOn[] = "{$path}.{$matchOn}";
        }

        return $this;
    }

    /**
     * Determine if the merge applies to the whole prop.
     *
     * @return bool
     */
    protected function mergesAtRoot(): bool
    {
        return $this->appendsAtPaths === [] && $this->prependsAtPaths === [];
    }
}
