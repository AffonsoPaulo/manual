<?php

declare(strict_types=1);

return [
    'source_path' => 'docs/manual',

    'route_prefix' => 'manual',

    'site_title' => env('APP_NAME', 'Documentation'),

    // Interface language: 'pt_BR', 'en' or any published translation. null follows the application locale.
    'locale' => env('MANUAL_LOCALE', 'pt_BR'),

    // When false, an invalid document is reported and left out instead of taking the whole manual down.
    // "manual:build" always fails on invalid documents.
    'strict' => env('MANUAL_STRICT', false),

    'cache_store' => env('MANUAL_CACHE_STORE'),

    'cache_ttl' => 3600,

    'view' => 'manual::page',

    // The manual is public by default. Add 'auth' (or any other middleware) to restrict it.
    'middleware' => ['web'],

    'assets' => [
        'enabled' => true,
    ],

    'search' => [
        'enabled' => true,
        'endpoint' => '_manual/search.json',
    ],

    'images' => [
        'enabled' => true,
        'path' => '_images',
        'extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico'],
    ],
];
