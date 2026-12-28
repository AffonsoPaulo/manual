---
title: Customization
description: Replace views, swap assets, protect routes, and adapt the manual to your application.
order: 3
key: advanced.customization
---

# Customization

Start with the configuration, which survives package updates. Publish views only for structural changes.

---

## Colors, fonts and measures

Every visual value is a CSS custom property that you can set in `config/manual.php`. A pair holds the light and the dark value:

```php
'theme' => [
    'logo' => 'img/logo.svg',
    'tokens' => [
        'accent' => ['#0f766e', '#2dd4bf'],
        'font' => 'Inter, sans-serif',
        'content-max' => '800px',
    ],
],
```

| Token | Used for |
|---|---|
| `accent`, `on-accent` | Links, active items and buttons, and the text over them. `accent-strong` and `accent-subtle` follow it |
| `bg`, `surface`, `surface-hover` | Page, sidebar and hovered items |
| `text`, `muted`, `subtle`, `border` | Texts, from strongest to weakest, and lines |
| `code-bg`, `code-text`, `code-border`, `inline-code-bg` | Code |
| `note`, `tip`, `important`, `warning`, `caution` | Callouts |
| `font`, `font-heading`, `font-mono` | Font families |
| `sidebar-w`, `toc-w`, `content-max`, `topbar-h`, `radius` | Measures |

> [!NOTE]
> Fonts other than the bundled ones must be loaded by a stylesheet listed in `assets.css`. The colors of highlighted code suit a dark `code-bg`: for a light one, replace `manual.css` too.

---

## Your own CSS and JavaScript

Files listed here are loaded after the bundled ones. Paths are relative to `public/`:

```php
'assets' => [
    'css' => ['css/manual.css'],
    'js' => ['js/manual.js'],
],
```

Set `assets.enabled` to `false` to remove every bundled style and script. To edit the bundled files instead, publish them to `public/vendor/manual`:

```bash
php artisan vendor:publish --tag=manual-assets
```

---

## Views

```bash
php artisan vendor:publish --tag=manual-views
```

The published files in `resources/views/vendor/manual` replace the bundled ones. **Keep only the files you change** and delete the others, so they keep following the package updates.

| View | Purpose |
|---|---|
| `layout.blade.php` | Structure shared by every screen |
| `page.blade.php` | Documentation page |
| `not-found.blade.php`, `error.blade.php`, `empty.blade.php` | 404, error and manual without pages |
| `partials/head.blade.php` | Styles, scripts and meta tags |
| `partials/brand.blade.php` | Logo and title |
| `partials/language-switcher.blade.php`, `partials/theme-toggle.blade.php` | Language menu and theme button |
| `partials/footer.blade.php` | Empty by default: publish it to add a footer to every screen |
| `partials/*.blade.php` | Sidebar, navigation, search, breadcrumbs, table of contents, pagination and others |

The layout also has the Blade stacks `manual-head` and `manual-scripts`.

### View variables

Every screen receives `$siteTitle`, `$navigation`, `$searchEndpoint` (`null` when the search is disabled), `$assetsEnabled` and `$problems` (invalid documents, only while `app.debug` is on). `page.blade.php` also receives:

| Variable | Type | Description |
|---|---|---|
| `$page` | `RenderedManualPage` | The full page, including `articleHtml()`, `titleAnchor()`, `tableOfContents()`, `$children` and `$editUrl`. |
| `$document` | `DocumentDescriptor` | Metadata of the current document (title, route, headings, front matter). |
| `$breadcrumbs` | `list<BreadcrumbItem>` | Items with `title` and `url`. |
| `$previousPage`, `$nextPage` | `array{title: string, url: string}\|null` | Neighbors in reading order. |

---

## Content template

Change the content that `manual:make` writes in new pages:

```bash
php artisan vendor:publish --tag=manual-stubs
```

Edit `stubs/manual/make-doc.md`. The placeholders are `{{ front_matter }}`, `{{ title }}` and `{{ content }}`. The title is escaped for Markdown: use it in the `# heading`, not in the front matter.

---

## Translating the interface

The interface follows the locale of the application and ships in English and Brazilian Portuguese. Set `MANUAL_LOCALE` to fix a language, or publish the texts to change them or add a language:

```bash
php artisan vendor:publish --tag=manual-lang
```

To add Spanish, copy `lang/vendor/manual/en` to `lang/vendor/manual/es` and translate the values of `ui.php`. Folders are named by ISO 15897, as in the rest of Laravel: `es`, `pt_BR`, `en_GB`. Texts left out appear in English.

This changes only the interface. To write the pages in more than one language, see [Several languages](../guides/languages.md).

---

## Protecting documentation with authentication

Set the `middleware` config key to add authentication or any other middleware to every documentation route, including images and the search endpoint:

```php
'middleware' => ['web', 'auth'],
```

Any middleware supported by Laravel can be used. For example, to restrict access to users with a specific role using Spatie Laravel Permission:

```php
'middleware' => ['web', 'auth', 'role:editor'],
```

> Because images share the same middleware as documents, authenticated documentation means authenticated images — no workaround needed.

---

## Using a custom source directory

Point `source_path` to any directory. Both absolute and relative paths (resolved from `base_path()`) are accepted:

```php
'source_path' => 'content/docs',           // → {project_root}/content/docs
'source_path' => storage_path('docs'),     // → {project_root}/storage/docs
'source_path' => '/var/www/shared-docs',   // → absolute path
```

---

## Changing the route prefix

```php
'route_prefix' => 'docs',   // serves at /docs
'route_prefix' => '',        // serves at the application root /
```

When the prefix is empty, documentation competes with the rest of your application's routes. The package registers its routes after your application routes boot, so your routes take precedence.

---

## Using a dedicated cache store

Isolate documentation cache from the rest of your application by pointing `cache_store` to a separate store defined in `config/cache.php`:

```php
// config/manual.php
'cache_store' => 'redis-docs',
```

```php
// config/cache.php
'stores' => [
    'redis-docs' => [
        'driver'     => 'redis',
        'connection' => 'default',
        'prefix'     => 'manual_',
    ],
],
```

This lets you flush documentation caches (`manual:clear`) without affecting other parts of the application.
