<?php

namespace Doppar\InertiaBridge;

use Doppar\InertiaBridge\Props\AlwaysProp;
use Doppar\InertiaBridge\Props\DeferProp;
use Doppar\InertiaBridge\Props\OptionalProp;
use Doppar\InertiaBridge\Props\Prop;
use Doppar\InertiaBridge\Props\Contracts\Mergeable;
use Doppar\InertiaBridge\Props\Contracts\Onceable;
use Doppar\InertiaBridge\Support\Header;
use JsonSerializable;
use Phaseolies\Http\Request;
use Phaseolies\Http\Response;

class PropsResolver
{
    /**
     * @var bool
     */
    protected bool $isPartial;

    /**
     * @var bool
     */
    protected bool $isInertia;

    /**
     * @var array<int, string>|null
     */
    protected ?array $only;

    /**
     * @var array<int, string>|null
     */
    protected ?array $except;

    /**
     * @var array<int, string>
     */
    protected array $resetProps;

    /**
     * @var array<int, string>
     */
    protected array $loadedOnceProps;

    /**
     * @var array<string, mixed>
     */
    protected array $metadata = [
        'sharedProps' => [],
        'mergeProps' => [],
        'prependProps' => [],
        'deepMergeProps' => [],
        'matchPropsOn' => [],
        'deferredProps' => [],
        'onceProps' => [],
    ];

    /**
     * @param Request $request
     * @param string $component
     */
    public function __construct(Request $request, string $component)
    {
        $this->isInertia = $request->isInertia();
        $this->isPartial = $this->isInertia && $request->header(Header::PARTIAL_COMPONENT) === $component;
        $this->only = $this->isPartial ? $this->parseHeader($request, Header::PARTIAL_ONLY) : null;
        $this->except = $this->isPartial ? $this->parseHeader($request, Header::PARTIAL_EXCEPT) : null;
        $this->resetProps = $this->parseHeader($request, Header::RESET) ?? [];
        $this->loadedOnceProps = $this->parseHeader($request, Header::EXCEPT_ONCE_PROPS) ?? [];
    }

    /**
     * Resolve the shared and page props and collect the page metadata.
     *
     * @param array<string, mixed> $shared
     * @param array<string, mixed> $props
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    public function resolve(array $shared, array $props): array
    {
        foreach (array_keys($shared) as $key) {
            $this->metadata['sharedProps'][] = strstr((string) $key, '.', true) ?: (string) $key;
        }

        $this->metadata['sharedProps'] = array_values(array_unique($this->metadata['sharedProps']));

        $resolved = $this->resolveProps($this->unpackDotProps([...$shared, ...$props]));

        return [$resolved, array_filter($this->metadata, fn (array $value) => $value !== [])];
    }

    /**
     * Resolve a level of the props tree, collecting metadata along the way.
     *
     * @param array<array-key, mixed> $props
     * @param string $prefix
     * @param bool $parentWasResolved
     * @return array<array-key, mixed>
     */
    protected function resolveProps(array $props, string $prefix = '', bool $parentWasResolved = false): array
    {
        $result = [];

        foreach ($props as $key => $prop) {
            $path = $prefix === '' ? (string) $key : "{$prefix}.{$key}";

            if ($this->isPartial && !$parentWasResolved && !$prop instanceof AlwaysProp && !$this->matchesPartialRequest($path)) {
                continue;
            }

            if (!$this->isPartial && $this->excludeFromFullVisit($prop, $path)) {
                continue;
            }

            $value = $this->resolveValue($prop);

            if ($value instanceof Prop) {
                $prop = $value;

                if (!$this->isPartial && $this->excludeFromFullVisit($prop, $path)) {
                    continue;
                }

                $value = $this->resolveValue($prop);
            }

            $this->collectMetadata($prop, $path);

            $result[$key] = is_array($value)
                ? $this->resolveProps($value, $path, $parentWasResolved || !is_array($prop))
                : $value;
        }

        return $result;
    }

    /**
     * Resolve a prop into a plain value the page can be encoded with.
     *
     * @param mixed $value
     * @return mixed
     */
    protected function resolveValue(mixed $value): mixed
    {
        if (!is_object($value)) {
            return $value;
        }

        if ($value instanceof Prop) {
            $value = $value();
        } elseif (is_callable($value)) {
            $value = app()->call($value);
        }

        $value = Response::toSerializable($value);

        return $value instanceof JsonSerializable ? $value->jsonSerialize() : $value;
    }

    /**
     * Determine if a prop is left out of a full visit, collecting the metadata
     * the client needs to load it later.
     *
     * @param mixed $prop
     * @param string $path
     * @return bool
     */
    protected function excludeFromFullVisit(mixed $prop, string $path): bool
    {
        if ($prop instanceof OptionalProp) {
            if ($prop instanceof DeferProp && !$this->wasLoadedByClient($prop, $path)) {
                $this->metadata['deferredProps'][$prop->group()][] = $path;
            }

            $this->collectMetadata($prop, $path);

            return true;
        }

        if ($this->isInertia && $this->wasLoadedByClient($prop, $path)) {
            $this->collectOnceMetadata($prop, $path);

            return true;
        }

        return false;
    }

    /**
     * Determine if the client already holds an unexpired copy of a once prop.
     *
     * @param mixed $prop
     * @param string $path
     * @return bool
     */
    protected function wasLoadedByClient(mixed $prop, string $path): bool
    {
        return $prop instanceof Onceable
            && $prop->shouldResolveOnce()
            && !$prop->shouldBeRefreshed()
            && in_array($prop->getKey() ?? $path, $this->loadedOnceProps, true);
    }

    /**
     * Collect the merge and once metadata of a prop.
     *
     * @param mixed $prop
     * @param string $path
     * @return void
     */
    protected function collectMetadata(mixed $prop, string $path): void
    {
        if ($prop instanceof Mergeable && $prop->shouldMerge()) {
            $this->collectMergeMetadata($prop, $path);
        }

        $this->collectOnceMetadata($prop, $path);
    }

    /**
     * Collect how a mergeable prop is merged into the client value.
     *
     * @param Mergeable $prop
     * @param string $path
     * @return void
     */
    protected function collectMergeMetadata(Mergeable $prop, string $path): void
    {
        if (in_array($path, $this->resetProps, true) || !$this->includesMetadataFor($path)) {
            return;
        }

        if ($prop->shouldDeepMerge()) {
            $this->metadata['deepMergeProps'][] = $path;
        } elseif ($prop->appendsAtRoot()) {
            $this->metadata['mergeProps'][] = $path;
        } elseif ($prop->prependsAtRoot()) {
            $this->metadata['prependProps'][] = $path;
        } else {
            foreach ($prop->appendsAtPaths() as $appendPath) {
                $this->metadata['mergeProps'][] = "{$path}.{$appendPath}";
            }

            foreach ($prop->prependsAtPaths() as $prependPath) {
                $this->metadata['prependProps'][] = "{$path}.{$prependPath}";
            }
        }

        foreach ($prop->matchesOn() as $field) {
            $this->metadata['matchPropsOn'][] = "{$path}.{$field}";
        }
    }

    /**
     * Collect the key and expiry the client caches a once prop under.
     *
     * @param mixed $prop
     * @param string $path
     * @return void
     */
    protected function collectOnceMetadata(mixed $prop, string $path): void
    {
        if (!$prop instanceof Onceable || !$prop->shouldResolveOnce() || !$this->includesMetadataFor($path)) {
            return;
        }

        $this->metadata['onceProps'][$prop->getKey() ?? $path] = [
            'prop' => $path,
            'expiresAt' => $prop->expiresAt(),
        ];
    }

    /**
     * Determine if a path takes part in the current partial request.
     *
     * A path matches when it is, contains, or leads to a requested path.
     *
     * @param string $path
     * @return bool
     */
    protected function matchesPartialRequest(string $path): bool
    {
        if ($this->only !== null && !$this->matchesAny($path, $this->only) && !$this->leadsToAny($path, $this->only)) {
            return false;
        }

        return $this->except === null || !$this->matchesAny($path, $this->except);
    }

    /**
     * Determine if a path contributes metadata to the current response.
     *
     * @param string $path
     * @return bool
     */
    protected function includesMetadataFor(string $path): bool
    {
        if (!$this->isPartial) {
            return true;
        }

        if ($this->only !== null && !$this->matchesAny($path, $this->only)) {
            return false;
        }

        return $this->except === null || !$this->matchesAny($path, $this->except);
    }

    /**
     * Determine if a path is one of the given paths or nested inside one.
     *
     * @param string $path
     * @param array<int, string> $paths
     * @return bool
     */
    protected function matchesAny(string $path, array $paths): bool
    {
        foreach ($paths as $candidate) {
            if ($path === $candidate || str_starts_with($path, "{$candidate}.")) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine if a path is an ancestor of one of the given paths.
     *
     * @param string $path
     * @param array<int, string> $paths
     * @return bool
     */
    protected function leadsToAny(string $path, array $paths): bool
    {
        foreach ($paths as $candidate) {
            if (str_starts_with($candidate, "{$path}.")) {
                return true;
            }
        }

        return false;
    }

    /**
     * Expand top-level dot-notation keys into nested arrays.
     *
     * @param array<array-key, mixed> $props
     * @return array<array-key, mixed>
     */
    protected function unpackDotProps(array $props): array
    {
        foreach ($props as $key => $value) {
            if (!is_string($key) || !str_contains($key, '.')) {
                continue;
            }

            unset($props[$key]);

            $segments = explode('.', $key);
            $last = array_pop($segments);
            $target = &$props;

            foreach ($segments as $segment) {
                if (!isset($target[$segment]) || !is_array($target[$segment])) {
                    $target[$segment] = $this->resolveValue($target[$segment] ?? []);
                }

                if (!is_array($target[$segment])) {
                    $target[$segment] = [];
                }

                $target = &$target[$segment];
            }

            $target[$last] = $value;
            unset($target);
        }

        return $props;
    }

    /**
     * Parse a comma separated header into a list of values.
     *
     * @param Request $request
     * @param string $name
     * @return array<int, string>|null
     */
    protected function parseHeader(Request $request, string $name): ?array
    {
        $values = array_filter(array_map('trim', explode(',', (string) $request->header($name))), fn (string $value) => $value !== '');

        return $values === [] ? null : array_values($values);
    }
}
