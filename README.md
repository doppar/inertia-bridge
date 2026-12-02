<p align="center">
    <a href="https://doppar.com" target="_blank">
        <img src="https://raw.githubusercontent.com/doppar/doppar/7138fb0e72cd55256769be6947df3ac48c300700/public/logo.png" width="400">
    </a>
</p>

<p align="center">
<a href="https://github.com/doppar/inertia-bridge/actions/workflows/ci.yml"><img src="https://github.com/doppar/inertia-bridge/actions/workflows/ci.yml/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/doppar/inertia-bridge"><img src="https://img.shields.io/packagist/dt/doppar/inertia-bridge" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/doppar/inertia-bridge"><img src="https://img.shields.io/packagist/v/doppar/inertia-bridge" alt="Latest Stable Version"></a>
<a href="https://github.com/doppar/inertia-bridge/blob/main/LICENSE"><img src="https://img.shields.io/github/license/doppar/inertia-bridge" alt="License"></a>
</p>

## About Doppar Inertia Bridge

The Doppar Inertia Bridge is the server-side adapter for [Inertia.js](https://inertiajs.com). It lets you build single-page React, Vue and Svelte apps while routing, controllers, validation and authorization stay in Doppar: a controller returns a page component and its props instead of an Odo view.

The bridge implements the Inertia 3 protocol, including partial reloads, deferred, optional, merge and once props, validation errors and error bags, flash data, asset versioning, history encryption and server-side rendering. `php pool frontend:install` sets it all up for you.

```php
use Doppar\InertiaBridge\Facades\Inertia;

#[Route(uri: '/users', name: 'users.index')]
public function index(): Response
{
    return Inertia::render('Users/Index', [
        'users' => User::all(),
        'stats' => Inertia::defer(fn() => Stats::summary()),
    ]);
}
```

## Documentation

Read the documentation from doppar official site [Doppar Inertia Bridge](https://doppar.com/versions/4.x/doppar-inertia-bridge)

---

## Contributing

Thank you for considering contributing to the Doppar framework! The contribution guide can be found in the [Doppar documentation](https://doppar.com/versions/4.x/contributions).

## Code of Conduct

In order to ensure that the Doppar community is welcoming to all, please review and abide by the [Code of Conduct](https://doppar.com/versions/4.x/contributions#code-of-conduct).

## Security Vulnerabilities

Please review [our security policy](https://github.com/doppar/framework/security/policy) on how to report security vulnerabilities.

## License

The Doppar Inertia Bridge is open-sourced software licensed under the [MIT license](LICENSE).
