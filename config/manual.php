<?php

declare(strict_types=1);

return [
    // Folder with the Markdown files. Relative paths start at the application root.
    'source_path' => 'docs/manual',

    // Base URL of the manual. An empty string serves it at the application root.
    'route_prefix' => 'manual',

    // Domain of its own, such as 'help.example.com'. null opens the manual in every domain of the application.
    // To open it at the root of that domain, leave route_prefix empty.
    'domain' => env('MANUAL_DOMAIN'),

    // Middleware of the whole manual, which is public by default. Add 'auth' (or any other) to restrict it.
    // To restrict only a section or a page, write "middleware" at the top of its file.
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

    // true lets readers choose among these languages in the manual. false follows only the language of the
    // application, for those that already have a switcher.
    'language_switcher' => true,

    // Header: 'split' (the name in the menu and a bar above the page) or 'bar' (one bar across the whole screen).
    'header' => 'split',

    // Page width: 'wide' or 'centered'. Readers can switch between them.
    'layout' => 'wide',

    // Links shown below the navigation, as 'Label' => 'URL or path'.
    'links' => [],

    // Social links, opened in a new tab: 'github', 'linkedin', 'instagram', 'x', 'youtube' and 'facebook', as
    // 'github' => 'https://github.com/you'. For any other one: ['label' => 'Blog', 'icon' => '@media/blog.svg', 'url' => '…'],
    // with an SVG from the "_media" folder ('@media/blog.svg') or inside public/.
    'social' => [],

    // Position of the social links: 'end' of the bar or beside the 'search'. Only for the 'split' header.
    'social_position' => 'end',

    // Buttons of each page: 'markdown' copies it, 'link' copies its address and 'edit' opens the file (needs edit_url).
    // A page can have its own list, as "page_actions: [link]". An empty list hides them all.
    'page_actions' => ['markdown', 'link', 'edit'],

    // Controls of the video player, besides play and the line of time. Take out the ones you do not want: 'skip' goes
    // back and forward five seconds, and 'pip' is picture in picture. Players of YouTube and Vimeo do not change.
    'video_controls' => ['skip', 'volume', 'subtitles', 'speed', 'download', 'pip', 'fullscreen'],

    // Adds an "edit this page" button, e.g. 'https://github.com/you/app/edit/main/docs/manual/{path}'.
    // {path} is the path of the file inside source_path.
    'edit_url' => env('MANUAL_EDIT_URL'),

    // Editor that opens the file of a warning while APP_ENV is local, such as 'vscode', 'cursor' or 'phpstorm', or an
    // address with {file} and {line}. null follows 'editor' of config/app.php, or uses 'vscode'. Elsewhere, edit_url opens.
    'editor' => env('MANUAL_EDITOR'),

    'theme' => [
        // Theme readers start in: 'auto' (follows their system), 'light' or 'dark'.
        'mode' => 'auto',

        // true or false: shows the button that switches between light, dark and the system.
        'toggle' => true,

        // Logo: '@media/logo.svg' (from the "_media" folder), a path inside public/ or a URL. null uses the default mark.
        'logo' => null,

        // Icon of the browser tab, written like the logo. null keeps the favicon.ico of the application. For one image in
        // each place: ['ico' => …, 'svg' => …, 'png' => …, 'apple-touch' => …, 'icon-192' => …, 'icon-512' => …, 'icon-mask' => …]
        'favicon' => null,

        // Named colors for the sections, used in their index.md as "color: finance". One color is adjusted to each
        // theme, and a pair is used as it is: 'finance' => ['#0f766e', '#2dd4bf'], 'support' => '#b45309'
        // violet, teal, pink, orange, green and slate are ready to use.
        'colors' => [],

        // CSS custom properties, without the leading dashes. Use a pair for different light and dark values:
        // 'accent' => ['#0f766e', '#2dd4bf'], 'font' => 'Inter, sans-serif', 'content-max' => '800px'
        // Every token is listed in the reference (Colors, fonts and logo) and at the top of layout.css.
        'tokens' => [],
    ],

    // true lets each section have the "color" of its index.md. false uses the main color in the whole manual.
    'section_colors' => true,

    // Code wider than the page: 'scroll', 'wrap' (long lines continue below) or 'wide' (uses the space beside the text).
    'code_overflow' => 'scroll',

    // Tables wider than the page: 'scroll' or 'wide'.
    'table_overflow' => 'scroll',

    // false turns off every animation. People who ask their system for less motion never see them.
    'animations' => true,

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

        // league/commonmark options, merged over the secure defaults: 'html_input' => 'strip' ('escape' or 'allow'),
        // 'allow_unsafe_links' => false and 'max_nesting_level' => 100.
        'options' => [],
    ],

    'search' => [
        'enabled' => true,

        // Address of the index, after route_prefix.
        'endpoint' => '_manual/search.json',
    ],

    // Images and videos shown in the pages: ![Description](@media/screen.png).
    'media' => [
        'enabled' => true,

        // Folder inside source_path.
        'path' => '_media',
        'extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg', 'ico', 'mp4', 'webm', 'ogv', 'mov', 'm4v'],
    ],

    // Files to download, such as spreadsheets and PDFs: [Template](@file/template.xlsx).
    'files' => [
        'enabled' => true,

        // Folder inside source_path.
        'path' => '_files',
    ],

    // Name of a store in config/cache.php. null uses the default one of the application.
    'cache_store' => env('MANUAL_CACHE_STORE'),

    // Seconds. null never expires: "manual:clear" removes entries of old versions. 0 or less turns the cache off.
    // File changes are noticed in every case.
    'cache_ttl' => 3600,
];
