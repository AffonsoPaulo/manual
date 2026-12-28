<?php

declare(strict_types=1);

return [
    // Folder with the Markdown files. Relative paths start at the application root.
    'source_path' => 'docs/manual',

    // Base URL of the manual. An empty string serves it at the application root.
    'route_prefix' => 'manual',

    // The manual is public by default. Add 'auth' (or any other middleware) to restrict it.
    'middleware' => ['web'],

    'site_title' => env('APP_NAME', 'Documentation'),

    // Acronym or short name shown in the sidebar and in the top bar when the title is long.
    // The browser tab keeps the full title.
    'site_short_title' => null,

    // Interface language: 'en', 'pt_BR' or any published translation. null follows the locale of the application.
    'locale' => env('MANUAL_LOCALE'),

    // Languages of the pages, such as ['en', 'es']: the pages of each one go in the folder with its name,
    // inside source_path. Readers see the language of the application, or the first of the list.
    // Names follow ISO 15897, as in Laravel: 'pt_BR' and not 'pt-br'.
    // Use ['en' => 'English', 'es' => 'Español'] to choose the names shown to readers.
    // Empty for pages in a single language.
    'languages' => [],

    // Lets readers choose among these languages in the manual. Turn off when the application already
    // has a switcher: the manual then follows only the language of the application.
    'language_switcher' => true,

    // Links shown below the navigation, as 'Label' => 'URL or path'.
    'links' => [],

    // Adds an "edit this page" link, e.g. 'https://github.com/you/app/edit/main/docs/manual/{path}'.
    // {path} is the path of the file inside source_path.
    'edit_url' => env('MANUAL_EDIT_URL'),

    'theme' => [
        // 'auto' follows the system; 'light' and 'dark' set the initial theme.
        'mode' => 'auto',

        // Lets readers switch between light and dark.
        'toggle' => true,

        // Path or URL of a logo that replaces the default mark.
        'logo' => null,

        // CSS custom properties, without the leading dashes. Use a pair for different light and dark values:
        // 'accent' => ['#0f766e', '#2dd4bf'], 'font' => 'Inter, sans-serif', 'content-max' => '800px'
        'tokens' => [],
    ],

    'assets' => [
        // Turn off to replace every bundled style and script with your own.
        'enabled' => true,

        // Extra files loaded after the bundled ones, as paths inside public/ or full URLs.
        'css' => [],
        'js' => [],
    ],

    // Blade view of the documentation pages.
    'view' => 'manual::page',

    'markdown' => [
        // Additional league/commonmark extension classes, resolved from the container.
        'extensions' => [],

        // league/commonmark options, merged over the secure defaults.
        'options' => [],
    ],

    'search' => [
        'enabled' => true,
        'endpoint' => '_manual/search.json',
    ],

    'images' => [
        'enabled' => true,
        'path' => '_images',
        'extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg', 'ico'],
    ],

    // null uses the default cache store of the application.
    'cache_store' => env('MANUAL_CACHE_STORE'),

    // Seconds. null never expires: "manual:clear" removes entries of old versions. 0 or less turns the cache off.
    // File changes are noticed in every case.
    'cache_ttl' => 3600,
];
