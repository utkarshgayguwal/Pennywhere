<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | On a server, visitors reach the app through a web server that passes on
    | their address. Without this, everyone would share one address, and the
    | sign-in limits would block all of them together. Use "*" only when
    | nothing but that web server can reach the app.
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
