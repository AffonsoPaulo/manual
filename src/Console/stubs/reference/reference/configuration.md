---
title: Configuration
description: Every key of config/manual.php.
order: 1
key: reference.configuration
---

# Configuration

```bash
php artisan vendor:publish --tag=manual-config
```

This creates `config/manual.php`. Every key has a default, also inside groups such as `theme`, so keep only the ones you change.

## Content and address

| Key | Default | Description |
|---|---|---|
| `source_path` | `'docs/manual'` | Folder with the Markdown files, relative to the application or absolute |
| `route_prefix` | `'manual'` | Base of the addresses. Empty serves the manual [at the root](../customizing/integration.md#change-the-address) |
| `middleware` | `['web']` | Applied to pages, images and search. Add `'auth'` to [restrict the access](../customizing/integration.md#restrict-the-access) |

## Interface

| Key | Default | Description |
|---|---|---|
| `site_title` | `APP_NAME` | Title in the sidebar and in the browser tab |
| `site_short_title` | `null` | Acronym or short name shown in place of a [long title](../customizing/appearance.md#a-long-title) |
| `links` | `[]` | Links below the menu: `'Label' => 'URL or path'` |
| `edit_url` | `MANUAL_EDIT_URL` | "Edit this page" link. `{path}` is the path of the file inside `source_path`, with the folder of the language when there are several |
| `view` | `'manual::page'` | Blade view of the pages. Published [views](../customizing/views.md) do not need it |

## Languages

| Key | Default | Description |
|---|---|---|
| `locale` | `MANUAL_LOCALE` or `null` | Language of the interface. `null` follows the application. With several `languages`, the one readers start in |
| `languages` | `[]` | [Languages of the pages](../writing/languages.md), as `['en', 'es']` or `['en' => 'English', 'es' => 'Español']`. Empty for a single one |
| `language_switcher` | `true` | Lets readers choose among `languages`. Turn off to follow only the application |

## Theme and assets

See [Appearance](../customizing/appearance.md) for examples.

| Key | Default | Description |
|---|---|---|
| `theme.mode` | `'auto'` | `auto` follows the system. `light` and `dark` set the initial theme |
| `theme.toggle` | `true` | Lets readers switch between light and dark |
| `theme.logo` | `null` | Path inside `public/` or URL of the logo |
| `theme.tokens` | `[]` | Colors, fonts and measures |
| `assets.enabled` | `true` | `false` removes every bundled style and script |
| `assets.css` | `[]` | Styles loaded after the bundled ones |
| `assets.js` | `[]` | Scripts loaded after the bundled ones |

## Search

| Key | Default | Description |
|---|---|---|
| `search.enabled` | `true` | `false` removes the search box and the index |
| `search.endpoint` | `'_manual/search.json'` | Address of the [index](search-index.md), after the prefix. No page can use it |

## Images

| Key | Default | Description |
|---|---|---|
| `images.enabled` | `true` | `false` stops serving images, and `@image/` is no longer replaced |
| `images.path` | `'_images'` | Folder of the images inside `source_path`. Absolute paths are not accepted |
| `images.extensions` | `['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg', 'ico']` | Extensions that can be served |

## Markdown

| Key | Default | Description |
|---|---|---|
| `markdown.extensions` | `[]` | Additional [league/commonmark](https://commonmark.thephpleague.com/) extension classes |
| `markdown.options` | `[]` | Options of league/commonmark, merged over the secure defaults |

For example, to use footnotes:

```php
'markdown' => [
    'extensions' => [League\CommonMark\Extension\Footnote\FootnoteExtension::class],
    'options' => [],
],
```

> [!CAUTION]
> `'options' => ['html_input' => 'allow']` keeps the HTML of the files. Anyone who edits them can then run scripts in the browser of the readers.

## Cache

See [Deploy and cache](../production/deploy.md) for when to change them.

| Key | Default | Description |
|---|---|---|
| `cache_store` | `MANUAL_CACHE_STORE` or `null` | Cache store. `null` uses the default of the application |
| `cache_ttl` | `3600` | Seconds. `null` never expires, and `0` or less turns the cache off. Changes in the files are noticed in every case |
