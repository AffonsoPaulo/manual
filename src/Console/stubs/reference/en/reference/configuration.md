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

| Key | Accepted values | Default | Description |
|---|---|---|---|
| `source_path` | Path | `'docs/manual'` | Folder with the Markdown files, relative to the application or absolute |
| `route_prefix` | Text, or `''` | `'manual'` | Base of the addresses. `''` serves the manual [at the root](../customizing/integration.md#change-the-address) |
| `middleware` | List of middleware | `['web']` | Applied to pages, images and search. Add `'auth'` to [restrict the access](../customizing/integration.md#restrict-the-access) |

## Interface

| Key | Accepted values | Default | Description |
|---|---|---|---|
| `site_title` | Text | `APP_NAME` | Title in the sidebar and in the browser tab |
| `site_short_title` | Text or `null` | `null` | Acronym or short name shown in place of a [long title](../customizing/appearance.md#a-long-title) |
| `links` | `'Label' => 'URL or path'` | `[]` | Links below the menu |
| `edit_url` | URL with `{path}`, or `null` | `MANUAL_EDIT_URL` | "Edit this page" link. `{path}` is the path of the file inside `source_path`, with the folder of the language when there are several |
| `view` | Name of a view | `'manual::page'` | Blade view of the pages. Published [views](../customizing/views.md) do not need it |

## Languages

| Key | Accepted values | Default | Description |
|---|---|---|---|
| `locale` | `'en'`, `'pt_BR'`, another [translation](../customizing/texts.md#add-a-language) or `null` | `MANUAL_LOCALE` | Language of the interface. `null` follows the application. With several `languages`, the one readers start in |
| `languages` | `['en', 'es']` or `['en' => 'English', 'es' => 'Español']` | `[]` | [Languages of the pages](../writing/languages.md). Empty for a single one |
| `language_switcher` | `true` or `false` | `true` | `true` lets readers choose among `languages`. `false` follows only the application |

## Theme and assets

See [Appearance](../customizing/appearance.md) for examples.

| Key | Accepted values | Default | Description |
|---|---|---|---|
| `theme.mode` | `'auto'`, `'light'` or `'dark'` | `'auto'` | Theme readers start in. `'auto'` follows their system |
| `theme.toggle` | `true` or `false` | `true` | Button to switch between light and dark |
| `theme.logo` | Path, URL or `null` | `null` | Logo, inside `public/` or from another address. `null` uses the default mark |
| `theme.tokens` | `'token' => 'value'` or `'token' => ['light', 'dark']` | `[]` | Colors, fonts and measures. See [every token](../customizing/appearance.md#tokens) |
| `assets.enabled` | `true` or `false` | `true` | `false` removes every bundled style and script |
| `assets.css` | List of paths or URLs | `[]` | Styles loaded after the bundled ones |
| `assets.js` | List of paths or URLs | `[]` | Scripts loaded after the bundled ones |

## Search

| Key | Accepted values | Default | Description |
|---|---|---|---|
| `search.enabled` | `true` or `false` | `true` | `false` removes the search box and the index |
| `search.endpoint` | Text | `'_manual/search.json'` | Address of the [index](search-index.md), after the prefix. No page can use it |

## Images

| Key | Accepted values | Default | Description |
|---|---|---|---|
| `images.enabled` | `true` or `false` | `true` | `false` stops serving images, and `@image/` is no longer replaced |
| `images.path` | Relative path | `'_images'` | Folder of the images inside `source_path` |
| `images.extensions` | List of extensions | `jpg`, `jpeg`, `png`, `gif`, `webp`, `avif`, `svg` and `ico` | Files that can be served. They must be images |

## Markdown

| Key | Accepted values | Default | Description |
|---|---|---|---|
| `markdown.extensions` | List of classes | `[]` | Additional [league/commonmark](https://commonmark.thephpleague.com/) extensions |
| `markdown.options` | Options of league/commonmark | `[]` | Merged over the secure defaults below |

The options that matter most:

| Option | Accepted values | Default | Description |
|---|---|---|---|
| `html_input` | `'strip'`, `'escape'` or `'allow'` | `'strip'` | Removes the HTML of the files, shows it as text, or keeps it |
| `allow_unsafe_links` | `true` or `false` | `false` | `true` keeps links such as `javascript:` |
| `max_nesting_level` | Whole number | `100` | Limit of lists and quotes inside each other |

The others are in the [documentation of league/commonmark](https://commonmark.thephpleague.com/2.x/configuration/).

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

| Key | Accepted values | Default | Description |
|---|---|---|---|
| `cache_store` | Name of a store in `config/cache.php`, or `null` | `MANUAL_CACHE_STORE` | `null` uses the default of the application |
| `cache_ttl` | Seconds, `null` or `0` | `3600` | `null` never expires, and `0` turns the cache off. Changes in the files are noticed in every case |
