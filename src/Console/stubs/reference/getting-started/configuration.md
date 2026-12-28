---
title: Configuration
description: Complete reference for every key in config/manual.php.
order: 2
key: getting-started.configuration
---

# Configuration

Publish the configuration file with:

```bash
php artisan vendor:publish --tag=manual-config
```

This creates `config/manual.php`. You only need to keep the keys you change.

---

## `source_path`

**Default:** `'docs/manual'`

The directory the package scans for Markdown files. This is the only directory that matters — all other paths are derived from it.

Relative paths are resolved from `base_path()`. Absolute paths are used as-is:

```php
'source_path' => 'docs/manual',            // → {project_root}/docs/manual
'source_path' => storage_path('docs'),     // → absolute path
'source_path' => '/var/www/docs',          // → absolute path
```

> **Change this first.** If your project has docs in a different location, `source_path` is the only thing you need to update.

---

## `route_prefix`

**Default:** `'manual'`

The URL prefix for every route the package registers: documents, images, and the search endpoint.

```php
'route_prefix' => 'docs',    // → /docs, /docs/getting-started, ...
'route_prefix' => '',        // → /, /getting-started, ... (serves at the root)
```

> When set to an empty string, documentation routes are registered at the application root. Make sure they do not conflict with other routes in your application. Unknown addresses show the 404 page of the application, and `Route::fallback()` is not called.

---

## `site_title`

**Default:** `env('APP_NAME', 'Documentation')`

The title shown in the sidebar and in the browser tab. By default it reads from your application's `APP_NAME` environment variable.

---

## `locale`

**Default:** `env('MANUAL_LOCALE')`, that is, `null`

The language of the interface. `null` follows the locale of the application. Set `en`, `pt_BR` or any translation published with the `manual-lang` tag to use a language different from the application. With several `languages`, it is the one readers start in.

---

## `languages`

**Default:** `[]`

The languages of the pages, such as `['en', 'es']`. The pages of each one go in the folder with its name inside `source_path`, and readers see the language of the application or the first of the list. Names follow ISO 15897: `es`, `pt_BR`, `en_GB`. Use `['en' => 'English', 'es' => 'Español']` to choose the names shown to readers. Leave it empty for pages in a single language. See [Several languages](../guides/languages.md).

---

## `language_switcher`

**Default:** `true`

Shows a menu where readers choose among the `languages`, when there are two or more. Set it to `false` if the application already has a language switcher: the manual then follows only the language of the application.

---

## `theme`

| Key | Default | Description |
|---|---|---|
| `theme.mode` | `'auto'` | `auto` follows the system. `light` and `dark` set the initial theme. |
| `theme.toggle` | `true` | Lets readers switch between light and dark. |
| `theme.logo` | `null` | Path or URL of a logo that replaces the default mark. |
| `theme.tokens` | `[]` | CSS custom properties. See [Customization](../advanced/customization.md#colors-fonts-and-measures). |

---

## `links`

**Default:** `[]`

Links shown below the navigation, as `'Label' => 'URL or path'`:

```php
'links' => ['Back to the system' => '/dashboard'],
```

---

## `edit_url`

**Default:** `env('MANUAL_EDIT_URL')`

Adds an "edit this page" link. `{path}` is replaced by the file path:

```env
MANUAL_EDIT_URL=https://github.com/you/app/edit/main/docs/manual/{path}
```

With several languages, `{path}` starts with the folder of the language, as in `es/first-steps.md`.

---

## `markdown`

`markdown.extensions` lists additional league/commonmark extension classes, and `markdown.options` is merged over the secure defaults of the parser:

```php
'markdown' => [
    'extensions' => [League\CommonMark\Extension\Footnote\FootnoteExtension::class],
    'options' => [],
],
```

> [!CAUTION]
> Raw HTML is removed by default. Setting `html_input` to `allow` lets anyone who edits the files run scripts in the browser of the readers.

---

## `cache_store`

**Default:** `env('MANUAL_CACHE_STORE')` (falls back to the application's default cache store)

The Laravel cache store to use for the manifest cache and all page caches. Set `MANUAL_CACHE_STORE` in `.env` to use a dedicated store:

```env
MANUAL_CACHE_STORE=redis
```

Leave unset to use the application's default store. See [Caching](../advanced/caching.md) for details on the two cache layers.

---

## `cache_ttl`

**Default:** `3600` (one hour)

Controls how long cached content is kept before being re-rendered on the next request.

| Value | Behaviour |
|---|---|
| `3600` | Cached for one hour. |
| `null` | Cached forever. File changes are still noticed, and `manual:clear` removes the entries of old versions. |
| `0` or negative | Cache bypassed on every request. File changes are detected in every case, so this is rarely needed. |

---

## `view`

**Default:** `'manual::page'`

The Blade view used to render every documentation page. Views published with the `manual-views` tag are used without changing this key. Set it only to use a view with another name:

```php
'view' => 'manual.page',  // resources/views/manual/page.blade.php
```

See [Customization](../advanced/customization.md) for the full list of variables passed to the view.

---

## `middleware`

**Default:** `['web']`

The middleware stack applied to **all** routes registered by the package — documents, images, and the search endpoint. To protect documentation behind authentication, add your auth middleware here:

```php
'middleware' => ['web', 'auth'],
```

Any middleware that Laravel supports can be used.

---

## `assets`

| Key | Default | Description |
|---|---|---|
| `assets.enabled` | `true` | Set to `false` to replace every bundled style and script with your own. |
| `assets.css` | `[]` | Extra stylesheets loaded after the bundled ones. |
| `assets.js` | `[]` | Extra scripts loaded after the bundled ones. |

---

## `search.enabled`

**Default:** `true`

Enables or disables the JSON search endpoint. When disabled, the endpoint is not registered and the search UI is hidden.

## `search.endpoint`

**Default:** `'_manual/search.json'`

The URL path of the search JSON endpoint, relative to the route prefix. With the default prefix, the endpoint is at `/manual/_manual/search.json`.

> This path is **reserved** while search is enabled — do not create a document at the same path. See [Search](../advanced/search.md) for the full payload structure.

---

## `images.enabled`

**Default:** `true`

Enables or disables image serving. When disabled, requests to image URLs return 404 and `@image/` aliases in Markdown are not rewritten.

## `images.path`

**Default:** `'_images'`

The subdirectory inside `source_path` where image files are stored. Must be a relative path — absolute paths are ignored and the default is used. With several languages, it is shared by all of them, and each one can replace images in a folder with the same name inside its own.

## `images.extensions`

**Default:** `['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg', 'ico']`

The list of file extensions the image controller will serve. Requests for any other extension return 404, regardless of whether the file exists on disk.
