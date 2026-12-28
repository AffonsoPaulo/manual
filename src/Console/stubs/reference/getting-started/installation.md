---
title: Installation
description: Step-by-step guide to installing Manual in a Laravel application.
order: 1
key: getting-started.installation
---

# Installation

## Requirements

- PHP **8.3** or higher, with the `dom`, `fileinfo`, `libxml` and `mbstring` extensions
- Laravel **12** or **13**
- Optional: the `intl` extension, which names the languages in the menu of a manual in [several languages](../guides/languages.md)

## Step 1: install the package

```bash
composer require affonsopaulo/manual
```

The service provider is discovered automatically.

## Step 2: create the first pages

```bash
php artisan manual:init
```

The command creates a home page, a section and a page with Markdown examples, in the language of the application, and prints the address of the manual. Open it: the manual is live.

The starter exists in English and Brazilian Portuguese. Set `MANUAL_LOCALE` in `.env` before running it to use a language different from `APP_LOCALE`. To write in more than one, set [`languages`](./configuration.md#languages) first, and the starter is created in each of them.

Existing files are skipped. Use `--force` to overwrite them, or `--reference` to create these reference pages instead of the short starter. The reference exists only in English.

## Step 3: write

Edit the files, save and reload the browser. There is no build step: changes are detected on the next request.

Create more pages at any time with a path or a title:

```bash
php artisan manual:make "guides/First steps"
```

See [Front Matter](../guides/front-matter.md) for the options of each page.

## Optional steps

| Command | When you need it |
|---|---|
| `php artisan vendor:publish --tag=manual-config` | To change any [setting](./configuration.md). |
| `php artisan manual:build` | On deploy: validates every page and warms the cache. |
| `php artisan vendor:publish --tag=manual-assets` | To let the web server deliver the styles and scripts. |

> [!IMPORTANT]
> Published assets are copies. Run the last command again with `--force` after updating the package.
