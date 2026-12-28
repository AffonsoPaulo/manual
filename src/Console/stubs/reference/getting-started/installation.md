---
title: Installation
description: From an existing Laravel application to a manual you can open.
order: 1
key: getting-started.installation
---

# Installation

## Requirements

- PHP **8.3** or higher, with the `dom`, `fileinfo`, `libxml` and `mbstring` extensions
- Laravel **12** or **13**
- Optional: the `intl` extension, which names the languages in the menu of a manual in [several languages](../writing/languages.md)

## Install

```bash
composer require affonsopaulo/manual
php artisan manual:init
```

The second command creates a home page, a section and a page of Markdown examples, and prints the address of the manual. Open it: there is nothing else to register or publish.

The first pages are written in the language of the application (`APP_LOCALE`), in English or Brazilian Portuguese.

> [!IMPORTANT]
> **The manual is public by default.** If its content is not for everyone, [restrict the access](../customizing/integration.md#restrict-the-access) before publishing.

## Next steps

- [Your first manual](first-manual.md): from the starter pages to a real manual.
- [Configuration](../reference/configuration.md): every setting. The defaults are enough to start.
