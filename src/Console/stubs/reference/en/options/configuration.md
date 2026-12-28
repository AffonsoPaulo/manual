---
title: Configuration
description: Each key of config/manual.php, with the values it accepts and where to learn to use it.
order: 1
key: options.configuration
---

# Configuration

The manual works without any configuration. When you want to change something, create the file, change the key and reload the page.

## Create the configuration file

```bash
php artisan vendor:publish --tag=manual-config
```

The command creates `config/manual.php` with every key and an explanation of each one. You can delete those you do not change, also inside groups such as `theme`. This is a complete and valid file:

```php
<?php

return [
    'site_title' => 'Help center',
    'middleware' => ['web', 'auth'],
    'theme' => [
        'logo' => 'img/logo.svg',
    ],
];
```

The missing keys use the default value, including those created in future versions.

> [!NOTE]
> If the application uses `config:cache` and `route:cache`, run both commands again after each change.

In the tables below, the name of each group comes before the dot: `theme.logo` is the key `logo` inside `theme`, as in the example. The last column leads to the page that teaches how to use the option.

## Content and access

| Key | Accepted values | Default | What it is for |
|---|---|---|---|
| `source_path` | Path | `'docs/manual'` | [Folder of the files](../connect/location.md#keep-the-files-in-another-folder) |
| `route_prefix` | Text, or `''` | `'manual'` | [Address of the manual](../connect/location.md#choose-the-address-of-the-manual) |
| `middleware` | List of middleware | `['web']` | [Who can read](../connect/access.md) |

## Interface

| Key | Accepted values | Default | What it is for |
|---|---|---|---|
| `site_title` | Text | `APP_NAME` | [Name of the manual](../style/appearance.md#show-your-name) |
| `site_short_title` | Text or `null` | `null` | [Acronym or short name](../style/appearance.md#show-your-name) |
| `links` | `'Text' => 'address'` | `[]` | [Links below the menu](../connect/links.md#go-back-from-the-manual-to-the-system) |
| `edit_url` | Address with `{path}`, or `null` | `MANUAL_EDIT_URL` | ["Edit this page" link](../connect/links.md#let-people-suggest-corrections) |
| `view` | Name of a view | `'manual::page'` | [View of the pages](../style/screens.md#use-your-own-view-for-the-pages) |

## Languages

| Key | Accepted values | Default | What it is for |
|---|---|---|---|
| `locale` | `'en'`, `'pt_BR'`, the code of another translation or `null` | `MANUAL_LOCALE` | [Language of the interface](../style/texts.md#choose-the-language). `null` follows the application |
| `languages` | `['en', 'es']` or `['en' => 'English', 'es' => 'Español']` | `[]` | [Languages of the pages](../organize/languages.md). Empty for a single one |
| `language_switcher` | `true` or `false` | `true` | [Language menu](../organize/languages.md#use-the-language-menu-of-your-application) |

## Appearance

| Key | Accepted values | Default | What it is for |
|---|---|---|---|
| `theme.mode` | `'auto'`, `'light'` or `'dark'` | `'auto'` | [Starting theme](../style/appearance.md#choose-between-light-and-dark). `'auto'` follows the system of the person |
| `theme.toggle` | `true` or `false` | `true` | [Theme button](../style/appearance.md#choose-between-light-and-dark) |
| `theme.logo` | Path inside `public/`, address or `null` | `null` | [Logo](../style/appearance.md#use-your-logo). `null` uses the default symbol |
| `theme.colors` | `'name' => 'color'` or `'name' => ['light', 'dark']` | `[]` | Named colors for the sections |
| `theme.tokens` | `'token' => 'value'` or `'token' => ['light', 'dark']` | `[]` | [Colors, fonts and measures](../style/appearance.md#tokens) |
| `section_colors` | `true` or `false` | `true` | Color of each section, set with `color` in its `index.md` |
| `assets.enabled` | `true` or `false` | `true` | [Styles and scripts of the package](../style/css-and-scripts.md#start-from-scratch) |
| `assets.css` | List of paths inside `public/` or addresses | `[]` | [Your styles](../style/css-and-scripts.md#add-a-css-file) |
| `assets.js` | List of paths inside `public/` or addresses | `[]` | [Your scripts](../style/css-and-scripts.md#add-a-script) |

## Search

| Key | Accepted values | Default | What it is for |
|---|---|---|---|
| `search.enabled` | `true` or `false` | `true` | [Turn the search on or off](../connect/search.md#change-the-address-or-turn-it-off) |
| `search.endpoint` | Text | `'_manual/search.json'` | [Address of the search file](../connect/search.md#change-the-address-or-turn-it-off) |

## Images

| Key | Accepted values | Default | What it is for |
|---|---|---|---|
| `images.enabled` | `true` or `false` | `true` | Serve the images of the manual |
| `images.path` | Path inside `source_path` | `'_images'` | Folder of the images |
| `images.extensions` | List of image extensions | `jpg`, `jpeg`, `png`, `gif`, `webp`, `avif`, `svg` and `ico` | [Accepted files](../write/images.md#which-files-work) |

For example, to keep the images in a folder called `screens` and accept only two types:

```php
'images' => [
    'path' => 'screens',
    'extensions' => ['png', 'webp'],
],
```

On the pages, `@image/` stays the same and now looks in the new folder.

If all your images are on another site, turn off this part of the package. `@image/` stops working:

```php
'images' => [
    'enabled' => false,
],
```

## Markdown

| Key | Accepted values | Default | What it is for |
|---|---|---|---|
| `markdown.extensions` | List of classes | `[]` | [Add features to Markdown](#add-features-to-markdown) |
| `markdown.options` | Options of league/commonmark | `[]` | [Allow HTML](#allow-html-in-the-pages) and other adjustments |

### Add features to Markdown

The package uses [league/commonmark](https://commonmark.thephpleague.com/), which has extensions for footnotes, description lists and other features. To use one, add the class. This example turns on footnotes:

```php
'markdown' => [
    'extensions' => [
        League\CommonMark\Extension\Footnote\FootnoteExtension::class,
    ],
],
```

Now you can write on any page:

```md
The limit is 24 hours[^1].

[^1]: Counted from the issue date.
```

### Allow HTML in the pages

By default, the HTML written in a page is removed. The option `html_input` changes this:

```php
'markdown' => [
    'options' => [
        'html_input' => 'allow',
    ],
],
```

`'allow'` keeps the HTML, `'escape'` shows the tags as text, and `'strip'`, the default, removes them.

> [!CAUTION]
> With `'allow'`, whoever edits the files can run scripts in the browser of the readers. Use it only if you trust all of these people.

Two other options have a safe value set by the package. `allow_unsafe_links` is `false` and removes links such as `javascript:`. `max_nesting_level` is `100` and limits how many lists and quotes can be inside each other. The rest are in the [documentation of league/commonmark](https://commonmark.thephpleague.com/2.x/configuration/).

## Store the finished pages

| Key | Accepted values | Default | What it is for |
|---|---|---|---|
| `cache_store` | Name of a store of `config/cache.php`, or `null` | `MANUAL_CACHE_STORE` | [Where to store](../publish/cache.md#if-the-application-runs-on-more-than-one-server). `null` uses the default of the application |
| `cache_ttl` | Seconds, `null` or `0` | `3600` | [For how long](../publish/cache.md#if-the-pages-almost-never-change). `null` has no limit, and `0` turns it off |

## Environment variables

These four can be set in `.env`, without creating the configuration file:

```env
APP_NAME="Billing system"
MANUAL_LOCALE=en
MANUAL_EDIT_URL=https://github.com/your-company/system/edit/main/docs/manual/{path}
MANUAL_CACHE_STORE=redis
```
