---
title: Commands
description: Every Artisan command and its options.
order: 2
key: reference.commands
---

# Commands

## `manual:init`

Creates the first pages, in the language of the application. With several [`languages`](../writing/languages.md), in each of them.

| Option | What it does |
|---|---|
| `--reference` | Creates these reference pages, in English or Brazilian Portuguese, instead of the short starter |
| `--force` | Overwrites files that already exist. Without it, they are skipped |

## `manual:make`

Creates a page. The name can be a title or a path, with folders:

```bash
php artisan manual:make "invoices/Issuing an invoice" --order=1
```

The title becomes a clean file name, `invoices/issuing-an-invoice.md`. If the folder has a [number](../writing/organizing.md#order), as in `01-invoices`, the page goes there.

| Option | What it does |
|---|---|
| `--title=` | Sets the title, when it is not the name |
| `--description=` | Sets the [`description`](../writing/front-matter.md#description) |
| `--order=` | Sets the [`order`](../writing/front-matter.md#order) |
| `--slug=` | Sets the [`slug`](../writing/front-matter.md#slug) |
| `--url=` | Sets the [`url`](../writing/front-matter.md#url) |
| `--key=` | Sets the [`key`](../writing/front-matter.md#key) |
| `--hidden` | Creates the page [`hidden`](../writing/front-matter.md#hidden) |
| `--language=` | Chooses one of the `languages`. Without it, the one of the application |
| `--force` | Overwrites the page if it exists |

## `manual:build`

Checks every page and prepares the cache. Use it on each [deploy](../production/deploy.md) and in your tests:

```
Manual build complete: 23 documents scanned, 23 visible, 23 cached pages, 23 search documents.
```

| It finds | Result |
|---|---|
| Invalid pages: front matter, repeated address or `key`, helper without a match | Fails, with an exit code other than zero |
| Broken links, also to sections | Warning |
| Images that do not exist, or with a difference in upper and lower case | Warning |
| Pages without a translation, with several languages | Listed |
| Language folders with a name out of the standard | Warning |

## `manual:clear`

Removes the cache of the manual, including entries of old versions, and nothing else from the store. Changes in the files do not need it. Use it after changing something the package cannot notice, such as the code of a Markdown extension of yours.
