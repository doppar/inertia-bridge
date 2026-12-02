<?php

namespace Doppar\InertiaBridge\Tests\Unit;

use Doppar\InertiaBridge\PropsResolver;
use Doppar\InertiaBridge\Tests\TestCase;

class PropsResolverTest extends TestCase
{
    /**
     * @param array<string, mixed> $props
     * @param array<string, string> $headers
     * @param array<string, mixed> $shared
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function resolve(array $props, array $headers = [], array $shared = []): array
    {
        return (new PropsResolver($this->request($headers), 'Users/Index'))->resolve($shared, $props);
    }

    public function test_closures_are_resolved_and_dot_keys_are_nested(): void
    {
        [$props] = $this->resolve([
            'title' => fn() => 'Users',
            'auth.user' => fn() => ['name' => 'Arif'],
            'auth.role' => 'admin',
        ]);

        $this->assertSame(['title' => 'Users', 'auth' => ['user' => ['name' => 'Arif'], 'role' => 'admin']], $props);
    }

    public function test_callable_strings_are_kept_as_plain_values(): void
    {
        [$props] = $this->resolve(['fn' => 'strlen']);

        $this->assertSame(['fn' => 'strlen'], $props);
    }

    public function test_optional_and_deferred_props_are_left_out_of_a_full_visit(): void
    {
        $inertia = $this->inertia();

        [$props, $metadata] = $this->resolve([
            'users' => [1, 2],
            'lazy' => $inertia->optional(fn() => $this->fail('Optional prop must not resolve.')),
            'stats' => $inertia->defer(fn() => $this->fail('Deferred prop must not resolve.')),
            'chart' => $inertia->defer(fn() => [], 'charts'),
        ]);

        $this->assertSame(['users' => [1, 2]], $props);
        $this->assertSame(['default' => ['stats'], 'charts' => ['chart']], $metadata['deferredProps']);
    }

    public function test_partial_reload_only_resolves_the_requested_props(): void
    {
        $inertia = $this->inertia();

        [$props] = $this->resolve([
            'users' => fn() => $this->fail('Unrequested prop must not resolve.'),
            'lazy' => $inertia->optional(fn() => 'loaded'),
            'errors' => $inertia->always(fn() => ['name' => 'Required']),
        ], $this->partial('Users/Index', ['X-Inertia-Partial-Data' => 'lazy']));

        $this->assertSame(['lazy' => 'loaded', 'errors' => ['name' => 'Required']], $props);
    }

    public function test_partial_reload_reaches_nested_paths_and_honours_except(): void
    {
        [$props] = $this->resolve([
            'auth' => ['user' => ['name' => 'Arif', 'email' => 'arif@example.com'], 'role' => 'admin'],
            'users' => [1],
        ], $this->partial('Users/Index', [
            'X-Inertia-Partial-Data' => 'auth.user',
            'X-Inertia-Partial-Except' => 'auth.user.email',
        ]));

        $this->assertSame(['auth' => ['user' => ['name' => 'Arif']]], $props);
    }

    public function test_partial_headers_for_another_component_are_ignored(): void
    {
        [$props] = $this->resolve(['users' => [1], 'teams' => [2]], $this->partial('Teams/Index', ['X-Inertia-Partial-Data' => 'teams']));

        $this->assertSame(['users' => [1], 'teams' => [2]], $props);
    }

    public function test_merge_metadata_is_collected_with_match_keys(): void
    {
        $inertia = $this->inertia();

        [, $metadata] = $this->resolve([
            'posts' => $inertia->merge(fn() => [['id' => 1]])->matchOn('id'),
            'feed' => $inertia->merge(['data' => []])->prepend('data'),
            'settings' => $inertia->deepMerge(['theme' => 'dark']),
        ]);

        $this->assertSame(['posts'], $metadata['mergeProps']);
        $this->assertSame(['feed.data'], $metadata['prependProps']);
        $this->assertSame(['settings'], $metadata['deepMergeProps']);
        $this->assertSame(['posts.id'], $metadata['matchPropsOn']);
    }

    public function test_reset_props_do_not_report_merge_metadata(): void
    {
        [, $metadata] = $this->resolve(
            ['posts' => $this->inertia()->merge([1])],
            $this->partial('Users/Index', ['X-Inertia-Partial-Data' => 'posts', 'X-Inertia-Reset' => 'posts'])
        );

        $this->assertArrayNotHasKey('mergeProps', $metadata);
    }

    public function test_once_props_are_skipped_when_the_client_already_has_them(): void
    {
        $once = fn() => $this->inertia()->once(fn() => ['BD', 'US'])->as('countries');

        [$props, $metadata] = $this->resolve(['list' => $once()]);
        $this->assertSame(['list' => ['BD', 'US']], $props);
        $this->assertSame(['countries' => ['prop' => 'list', 'expiresAt' => null]], $metadata['onceProps']);

        [$props, $metadata] = $this->resolve(['list' => $once()], ['X-Inertia' => 'true', 'X-Inertia-Except-Once-Props' => 'countries']);
        $this->assertSame([], $props);
        $this->assertSame(['countries' => ['prop' => 'list', 'expiresAt' => null]], $metadata['onceProps']);

        [$props] = $this->resolve(['list' => $once()->fresh()], ['X-Inertia' => 'true', 'X-Inertia-Except-Once-Props' => 'countries']);
        $this->assertSame(['list' => ['BD', 'US']], $props);
    }

    public function test_once_prop_expiry_is_reported_in_milliseconds(): void
    {
        $before = (int) (microtime(true) * 1000);

        [, $metadata] = $this->resolve(['token' => $this->inertia()->once(fn() => 'abc')->until(60)]);

        $expiresAt = $metadata['onceProps']['token']['expiresAt'];
        $this->assertGreaterThanOrEqual($before + 60_000, $expiresAt);
        $this->assertLessThan($before + 62_000, $expiresAt);
    }

    public function test_shared_prop_keys_are_reported(): void
    {
        [$props, $metadata] = $this->resolve(['title' => 'Users'], [], ['auth.user' => 'Arif', 'app' => 'Doppar']);

        $this->assertEquals(['auth' => ['user' => 'Arif'], 'app' => 'Doppar', 'title' => 'Users'], $props);
        $this->assertSame(['auth', 'app'], $metadata['sharedProps']);
    }

    public function test_json_serializable_values_are_serialized(): void
    {
        $value = new class implements \JsonSerializable {
            public function jsonSerialize(): array
            {
                return ['id' => 7];
            }
        };

        [$props] = $this->resolve(['user' => $value]);

        $this->assertSame(['user' => ['id' => 7]], $props);
    }
}
