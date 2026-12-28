# Manual

[![Latest Version](https://img.shields.io/packagist/v/affonsopaulo/manual)](https://packagist.org/packages/affonsopaulo/manual)
[![PHP Version](https://img.shields.io/packagist/php-v/affonsopaulo/manual)](https://packagist.org/packages/affonsopaulo/manual)
[![License](https://img.shields.io/packagist/l/affonsopaulo/manual)](https://packagist.org/packages/affonsopaulo/manual)

A user manual inside your Laravel application, written in Markdown. Put `.md` files in a folder and get a searchable site at `/manual`. No build step, no Node.js, no database.

- **The folders are the menu.** Addresses, sidebar, breadcrumbs, and previous and next links come from the files.
- **Save and reload.** Changes appear on the next request, and the cache takes care of itself.
- **Ready to read.** Search, light and dark themes, table of contents, highlighted code, callouts, mobile and print.
- **In your languages.** The interface follows Laravel, and the pages can exist in several languages, with a menu for readers to choose.
- **Yours.** Colors, fonts, logo and links in the configuration file, and every view can be replaced.

## Installation

Requires PHP **8.3+** with the `dom`, `fileinfo`, `libxml` and `mbstring` extensions, and Laravel **12** or **13**.

```bash
composer require affonsopaulo/manual
php artisan manual:init
```

Open `/manual`. That is all: styles, scripts and fonts are served by the package.

> [!IMPORTANT]
> **The manual is public by default.** To restrict it, [add `auth` to `middleware`](src/Console/stubs/reference/en/connect/access.md).

## A page

```bash
php artisan manual:make "invoices/Issuing an invoice"
```

The command creates `docs/manual/invoices/issuing-an-invoice.md`. You can also create the file by hand:

```md
---
description: From the order to the invoice in the inbox of the customer.
---

# Issuing an invoice

Open the [orders]({{ route('orders.index') }}) and select **Issue invoice**.

![Issue invoice button](@image/issue-button.png "At the top of the order")

> [!WARNING]
> An issued invoice cannot be edited. [Cancel it](canceling-an-invoice.md) and issue another.
```

The block at the top is optional. Links point to files, `{{ route() }}` points to screens of your application, and images come from the `_images` folder.

## The menu

```
docs/manual
├── _images/
├── index.md                              /manual
└── 01-invoices/                          section in the menu
    ├── index.md                          /manual/invoices
    ├── 01-issuing-an-invoice.md          /manual/invoices/issuing-an-invoice
    └── 02-canceling-an-invoice.md        /manual/invoices/canceling-an-invoice
```

Two digits before a name set the position, and do not appear in the menu or in the address.

## Configuration

```bash
php artisan vendor:publish --tag=manual-config
```

```php
return [
    'route_prefix' => 'help',
    'middleware' => ['web', 'auth'],
    'links' => ['Back to the system' => '/dashboard'],
    'languages' => ['en', 'es'],
    'theme' => [
        'logo' => 'img/logo.svg',
        'tokens' => ['accent' => ['#0f766e', '#2dd4bf'], 'font' => 'Inter, sans-serif'],
    ],
];
```

These are examples: every key is optional. See [all of them](src/Console/stubs/reference/en/options/configuration.md).

## Deploy

```bash
php artisan manual:build
```

Checks every page, lists broken links, missing images and pages without a translation, prepares the cache, and fails when a page is invalid.

## Documentation

Also in [Brazilian Portuguese](src/Console/stubs/reference/pt_BR/index.md).

**Create the manual**

- [Installation](src/Console/stubs/reference/en/create/installation.md)
- [Your first manual](src/Console/stubs/reference/en/create/first-manual.md), a tutorial from the first page to the check before publishing

**Write the pages**

- [Text, code and tables](src/Console/stubs/reference/en/write/markdown.md)
- [Links](src/Console/stubs/reference/en/write/links.md)
- [Images](src/Console/stubs/reference/en/write/images.md)
- [Page settings](src/Console/stubs/reference/en/write/page-settings.md): summary, position, address and visibility

**Organize the content**

- [Menu and sections](src/Console/stubs/reference/en/organize/sections.md)
- [Page addresses](src/Console/stubs/reference/en/organize/addresses.md)
- [Several languages](src/Console/stubs/reference/en/organize/languages.md)

**Make it yours**

- [Colors, fonts and logo](src/Console/stubs/reference/en/style/appearance.md)
- [CSS and JavaScript](src/Console/stubs/reference/en/style/css-and-scripts.md)
- [Screens](src/Console/stubs/reference/en/style/screens.md): footer and Blade views
- [Interface texts](src/Console/stubs/reference/en/style/texts.md) and translations

**Connect to the application**

- [Who can read](src/Console/stubs/reference/en/connect/access.md)
- [Address and folder of the manual](src/Console/stubs/reference/en/connect/location.md)
- [Between the manual and the application](src/Console/stubs/reference/en/connect/links.md)
- [Search](src/Console/stubs/reference/en/connect/search.md)

**Publish and maintain**

- [Publish](src/Console/stubs/reference/en/publish/deploy.md)
- [Cache](src/Console/stubs/reference/en/publish/cache.md)
- [Common problems](src/Console/stubs/reference/en/publish/troubleshooting.md)

**Every option**

- [Configuration](src/Console/stubs/reference/en/options/configuration.md)
- [Commands](src/Console/stubs/reference/en/options/commands.md)

To read these pages in the package itself, run `php artisan manual:init --reference` in a test application.

## License

Manual is open-source software licensed under the [MIT license](LICENSE).
