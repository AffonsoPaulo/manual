---
description: Every key in config/manual.php, with accepted values and links to the details.
order: 1
icon: settings
---

# Configuration

The manual works without any configuration. When you want to change something, create the file, edit the key and refresh the page.

## Create the configuration file

```bash
php artisan vendor:publish --tag=manual-config
```

This creates `config/manual.php` with every key and a comment explaining each one. You can delete the keys you don't change, even inside groups like `theme`. This, for example, is a complete and valid file:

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

Keys you leave out use their default values, including any added in future versions.

[!NOTE]
If your app uses `config:cache` and `route:cache`, run both again after each change.
[/NOTE]

In the tables below, a dot separates the group from the key: `theme.logo` is the `logo` key inside `theme`, as in the example above. The last column links to the explanation of each option.

## Content and access

| Key | Accepted values | Default | What it's for |
|---|---|---|---|
| `source_path` | Path | `'docs/manual'` | [Files folder](../connect/location.md#files-folder) |
| `route_prefix` | Text or `''` | `'manual'` | [Manual URL](../connect/location.md#manual-url) |
| `domain` | Domain or `null` | `MANUAL_DOMAIN` | [Its own domain](../connect/location.md#give-your-manual-its-own-domain). `null` opens it on every domain of your app |
| `middleware` | List of middleware | `['web']` | [Access control](../connect/access.md) |

## Interface

| Key | Accepted values | Default | What it's for |
|---|---|---|---|
| `site_title` | Text | `APP_NAME` | [Manual name](../style/appearance.md#manual-name) |
| `site_short_title` | Text or `null` | `null` | [Acronym or short name](../style/appearance.md#manual-name) |
| `header` | `'split'` or `'bar'` | `'split'` | [Header](../style/layout.md#header) |
| `layout` | `'wide'` or `'centered'` | `'wide'` | [Page width](../style/layout.md#page-width) |
| `links` | `'Text' => 'URL'` | `[]` | [Links below the menu](../connect/links.md#links-back-to-your-app) |
| `social` | `'network' => 'URL'` or `['label' => …, 'icon' => …, 'url' => …]` | `[]` | [Social links](../style/layout.md#social-links) |
| `social_position` | `'end'` or `'search'` | `'end'` | [Position of the social links](../style/layout.md#social-links) |
| `page_actions` | List with `'markdown'`, `'link'` and `'edit'` | All three | [Page buttons](../style/layout.md#page-buttons) |
| `video_controls` | List with `'skip'`, `'volume'`, `'subtitles'`, `'speed'`, `'download'`, `'pip'` and `'fullscreen'` | All of them | [Video controls](../write/images.md#video-controls) |
| `edit_url` | URL with `{path}`, or `null` | `MANUAL_EDIT_URL` | ["Edit this page" button](../connect/links.md#edit-this-page-button) |
| `editor` | Name of an editor, an address with `{file}` and `{line}`, or `null` | `MANUAL_EDITOR` | [Open a warning in your editor](commands.md#open-a-warning-in-your-editor) |
| `view` | Name of a view | `'manual::page'` | [Page view](../style/screens.md#use-your-own-view) |

## Languages

| Key | Accepted values | Default | What it's for |
|---|---|---|---|
| `locale` | `'en'`, `'pt_BR'`, the code of another translation or `null` | `MANUAL_LOCALE` | [Interface language](../style/texts.md#set-the-language). `null` follows your app |
| `languages` | `['en', 'es']` or `['en' => 'English', 'es' => 'Español']` | `[]` | [Page languages](../organize/languages.md). Leave it empty if there's only one |
| `language_switcher` | `true` or `false` | `true` | [Language switcher](../organize/languages.md#use-your-apps-language-switcher) |

## Appearance

| Key | Accepted values | Default | What it's for |
|---|---|---|---|
| `theme.mode` | `'auto'`, `'light'` or `'dark'` | `'auto'` | [Starting theme](../style/appearance.md#light-and-dark-themes). `'auto'` follows the reader's system |
| `theme.toggle` | `true` or `false` | `true` | [Theme button](../style/appearance.md#light-and-dark-themes) |
| `theme.logo` | `'@media/logo.svg'`, path inside `public/`, URL or `null` | `null` | [Logo](../style/appearance.md#logo). `null` uses the default symbol |
| `theme.favicon` | Same as `theme.logo`, or a list with an image for each place | `null` | [Favicon](../style/appearance.md#favicon). `null` uses your app's |
| `theme.colors` | `'name' => 'color'` or `'name' => ['light', 'dark']` | `[]` | [Named colors](../style/appearance.md#named-colors) for sections |
| `theme.tokens` | `'token' => 'value'` or `'token' => ['light', 'dark']` | `[]` | [Colors, fonts and sizes](../style/appearance.md#tokens) |
| `section_colors` | `true` or `false` | `true` | [Section colors](../organize/sections.md#section-icon-and-color) |
| `code_overflow` | `'scroll'`, `'wrap'` or `'wide'` | `'scroll'` | [Code wider than the page](../style/layout.md#content-wider-than-the-page) |
| `table_overflow` | `'scroll'` or `'wide'` | `'scroll'` | [Tables wider than the page](../style/layout.md#content-wider-than-the-page) |
| `animations` | `true` or `false` | `true` | [Animations](../style/layout.md#animations) |
| `assets.enabled` | `true` or `false` | `true` | [Built-in styles and scripts](../style/css-and-scripts.md#use-only-your-own-css) |
| `assets.css` | List of paths inside `public/` or URLs | `[]` | [Your styles](../style/css-and-scripts.md#add-a-css-file) |
| `assets.js` | List of paths inside `public/` or URLs | `[]` | [Your scripts](../style/css-and-scripts.md#add-a-script) |

## Search

| Key | Accepted values | Default | What it's for |
|---|---|---|---|
| `search.enabled` | `true` or `false` | `true` | [Turn search on or off](../connect/search.md#change-the-url-or-turn-search-off) |
| `search.endpoint` | Text | `'_manual/search.json'` | [URL of the search file](../connect/search.md#change-the-url-or-turn-search-off) |

## Images and videos

| Key | Accepted values | Default | What it's for |
|---|---|---|---|
| `media.enabled` | `true` or `false` | `true` | Serving the manual's images and videos |
| `media.path` | Path inside `source_path` | `'_media'` | Folder for images and videos |
| `media.extensions` | List of image and video extensions | `jpg`, `jpeg`, `png`, `gif`, `webp`, `avif`, `svg`, `ico`, `mp4`, `webm`, `ogv`, `mov` and `m4v` | [Supported formats](../write/images.md#supported-formats) |

For example, to keep your images in a folder called `screens` and allow only two formats:

```php
'media' => [
    'path' => 'screens',
    'extensions' => ['png', 'webp'],
],
```

Your pages stay the same: `@media/` simply points to the new folder.

If all of your images and videos are hosted elsewhere, you can turn this feature off. `@media/` will then stop working:

```php
'media' => [
    'enabled' => false,
],
```

## Files

| Key | Accepted values | Default | What it's for |
|---|---|---|---|
| `files.enabled` | `true` or `false` | `true` | Serving [files to download](../write/files.md) |
| `files.path` | Path inside `source_path` | `'_files'` | Folder for these files |

## Markdown

| Key | Accepted values | Default | What it's for |
|---|---|---|---|
| `markdown.extensions` | List of classes | `[]` | [Add Markdown extensions](#add-markdown-extensions) |
| `markdown.options` | league/commonmark options | `[]` | [Allow HTML](#allow-html-in-pages) and other settings |

### Add Markdown extensions

The package uses [league/commonmark](https://commonmark.thephpleague.com/), which has extensions for footnotes, definition lists and more. To use one, add its class. This example turns on footnotes:

```php
'markdown' => [
    'extensions' => [
        League\CommonMark\Extension\Footnote\FootnoteExtension::class,
    ],
],
```

You can now write this on any page:

```md
You have 24 hours[^1].

[^1]: Counted from the moment the invoice is issued.
```

### Allow HTML in pages

By default, any HTML in your pages is removed. To change that, use the `html_input` option:

```php
'markdown' => [
    'options' => [
        'html_input' => 'allow',
    ],
],
```

With `'allow'`, the HTML is kept, except for a few tags such as `<script>`, `<style>` and `<iframe>`, which show up as text. With `'escape'`, the tags show up as text. With `'strip'`, the default, they're removed.

[!CAUTION]
With `'allow'`, anyone who edits the files can still run scripts in your readers' browsers, through attributes such as `onclick`. Only use it if you trust everyone who can edit the files.
[/CAUTION]

The package also sets a safe value for two other options. `allow_unsafe_links` is `false`, which removes links like `javascript:`. `max_nesting_level` is `100`, which limits how deeply lists and quotes can be nested. You'll find the rest in the [league/commonmark documentation](https://commonmark.thephpleague.com/2.x/configuration/).

## Cache

| Key | Accepted values | Default | What it's for |
|---|---|---|---|
| `cache_store` | Name of a store in `config/cache.php`, or `null` | `MANUAL_CACHE_STORE` | [Where the cache is kept](../publish/cache.md#apps-with-more-than-one-server). `null` uses your app's default |
| `cache_ttl` | Seconds, `null` or `0` | `3600` | [Cache lifetime](../publish/cache.md#cache-lifetime). `null` removes the limit and `0` turns caching off |

## Environment variables

You can set these options in your `.env` file, without creating the configuration file:

```env
APP_NAME="Billing app"
MANUAL_LOCALE=en
MANUAL_DOMAIN=help.example.com
MANUAL_EDIT_URL=https://github.com/your-company/your-app/edit/main/docs/manual/{path}
MANUAL_EDITOR=phpstorm
MANUAL_CACHE_STORE=redis
```
