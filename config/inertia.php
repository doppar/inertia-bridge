<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Root View
    |--------------------------------------------------------------------------
    |
    | The Odo view rendered on the first (full page) visit. It must output
    | the #inertiaHead directive in its <head> and #inertia in its <body>.
    |
    */

    'root_view' => 'app',

    /*
    |--------------------------------------------------------------------------
    | Server-Side Rendering
    |--------------------------------------------------------------------------
    |
    | While the Vite dev server runs, pages are rendered through its
    | "/__inertia_ssr" endpoint. Otherwise they are posted to the SSR server
    | at "url", started with `php pool inertia:start-ssr`.
    |
    | SSR is attempted outside the dev server only while "bundle" exists, so
    | an app that never built one pays nothing. Set "bundle" to null when
    | the SSR server runs on another host. A page whose render fails is
    | still served, rendered in the browser instead.
    |
    */

    'ssr' => [
        'enabled' => env('INERTIA_SSR', true),
        'url' => env('INERTIA_SSR_URL', 'http://127.0.0.1:13714'),
        'bundle' => storage_path('framework/ssr/main.js'),
        'runtime' => env('INERTIA_SSR_RUNTIME', 'node'),
        'timeout' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | History Encryption
    |--------------------------------------------------------------------------
    |
    | Encrypt the page data the client stores in the browser history, so it
    | cannot be read back after logout. Requires a secure (HTTPS) origin.
    |
    */

    'history' => [
        'encrypt' => env('INERTIA_ENCRYPT_HISTORY', false),
    ],

];
