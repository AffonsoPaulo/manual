# Manual

[![Latest Version](https://img.shields.io/packagist/v/affonsopaulo/manual)](https://packagist.org/packages/affonsopaulo/manual)
[![PHP Version](https://img.shields.io/packagist/php-v/affonsopaulo/manual)](https://packagist.org/packages/affonsopaulo/manual)
[![License](https://img.shields.io/packagist/l/affonsopaulo/manual)](https://packagist.org/packages/affonsopaulo/manual)

Turn a folder of Markdown files into a documentation site inside your Laravel app. No build step, no Node.js, no database.

![A manual made with the package, with the menu on the left and a card for each section](src/Console/stubs/reference/en/_media/home-page.webp)

- **Folders become the menu.** URLs, navigation and previous and next links all come from your files.
- **Save and see.** Come back to the browser and the page is up to date, with a warning about any broken link or misspelled block. The cache looks after itself.
- **Everything readers expect.** Search that forgives typos, light and dark themes, a table of contents, highlighted code with tabs, zoomable images, mobile and print.
- **More than text.** Home pages, cards, buttons, callouts, tabs, videos and collapsible answers, written in a Markdown-like syntax. You can create your own blocks too.
- **Access rules.** Use the middleware you already have on the whole manual, on a section, on a single page or on a file.
- **Multiple languages.** The interface follows your app, and pages can be translated at your own pace.
- **Made to be customized.** Change colors, fonts, layout and icons in the configuration file, or replace any view.

## Installation

You need PHP **8.3+** with the `dom`, `fileinfo`, `libxml` and `mbstring` extensions, and Laravel **12** or **13**.

```bash
composer require affonsopaulo/manual
php artisan manual:init
```

Open `/manual`, and you're done. The package serves its own styles, scripts and fonts.

> [!IMPORTANT]
> **The manual is public by default.** To change that, [set up access control](src/Console/stubs/reference/en/connect/access.md).

## Write a page

```bash
php artisan manual:make "invoices/Issue an invoice"
```

This creates `docs/manual/invoices/issue-an-invoice.md`. You can also create the file yourself:

```md
---
description: From the order to the invoice in your customer's inbox.
---

# Issue an invoice

Open your [orders]({{ route('orders.index') }}) and select **Issue invoice**.

![The Issue invoice button](@media/issue-button.png "At the top of the order")

[!WARNING]
You can't edit an invoice after it's issued. [Cancel it](cancel-an-invoice.md) and issue a new one.
[/WARNING]
```

The block at the top is optional. Links point to files, `{{ route() }}` points to screens in your app, images and videos come from the `_media` folder, and files to download come from `_files`, as in `[Template](@file/template.xlsx)`.

## Organize the menu

```
docs/manual
├── _media/
├── index.md                         /manual
└── 1.invoices/                      a section in the menu
    ├── index.md                     /manual/invoices
    ├── 1.issue-an-invoice.md        /manual/invoices/issue-an-invoice
    └── 2.cancel-an-invoice.md       /manual/invoices/cancel-an-invoice
```

A number and a dot at the start of a name set the position. They don't appear in the menu or in the URL.

To restrict a section, add a middleware to its `index.md`. Its pages also disappear from the menu and from search for anyone who can't open them:

```md
---
icon: receipt
color: teal
middleware: [auth, can:invoices]
---

# Invoices
```

## Make it yours

```bash
php artisan vendor:publish --tag=manual-config
```

```php
return [
    'route_prefix' => 'help',
    'middleware' => ['web', 'auth'],
    'links' => ['Back to the app' => '/dashboard'],
    'languages' => ['en', 'es'],
    'theme' => [
        'logo' => '@media/logo.svg',
        'tokens' => ['accent' => ['#0f766e', '#2dd4bf'], 'font' => 'Inter, sans-serif'],
    ],
];
```

Every key is optional. See [all of them](src/Console/stubs/reference/en/options/configuration.md).

## Deploy

```bash
php artisan manual:build
```

This checks every page, lists broken links, missing images and untranslated pages, and fills the cache. If a page is invalid, the command fails, so you can stop the deployment. With `--strict`, it fails on warnings too.

Pages with `draft: true` stay out of production until you're ready, and `redirect_from` keeps old links working when a page moves.

## Documentation

Also available in [Brazilian Portuguese](src/Console/stubs/reference/pt_BR/index.md).

**Getting started**

- [Installation](src/Console/stubs/reference/en/create/installation.md): add the package to a Laravel app and open your first page
- [Your first manual](src/Console/stubs/reference/en/create/first-manual.md): build a manual for a billing app, from the home page to the final check before publishing

**Writing pages**

- [Text, code and tables](src/Console/stubs/reference/en/write/markdown.md): everything you can use in the body of a page, with examples to copy
- [Links](src/Console/stubs/reference/en/write/links.md): link to other pages, to screens in your app and to files readers can download
- [Images and videos](src/Console/stubs/reference/en/write/images.md): show what your app looks like, with captions, zoom and dark theme versions
- [Files](src/Console/stubs/reference/en/write/files.md): PDFs, spreadsheets and other files to open or download
- [Blocks](src/Console/stubs/reference/en/write/blocks.md): build a home page and add cards, buttons and more to any page
- [Page settings](src/Console/stubs/reference/en/write/page-settings.md): set each page's description, menu position, URL and visibility

**Organizing content**

- [Menu and sections](src/Console/stubs/reference/en/organize/sections.md): group pages into folders and choose the order they appear in
- [Page URLs](src/Console/stubs/reference/en/organize/addresses.md): how URLs are built, and how to change them without breaking links
- [Multiple languages](src/Console/stubs/reference/en/organize/languages.md): offer your manual in more than one language and translate it at your own pace

**Customization**

- [Colors, fonts and logo](src/Console/stubs/reference/en/style/appearance.md): match your brand using nothing but the configuration file
- [Layout](src/Console/stubs/reference/en/style/layout.md): choose the header, page width and buttons, and what happens to wide code and tables
- [CSS and JavaScript](src/Console/stubs/reference/en/style/css-and-scripts.md): add your own styles and scripts, or replace the built-in ones
- [Views](src/Console/stubs/reference/en/style/screens.md): add a footer, change parts of a page or use your own Blade view
- [Interface text](src/Console/stubs/reference/en/style/texts.md): reword the buttons and messages, or translate them into another language

**App integration**

- [Access control](src/Console/stubs/reference/en/connect/access.md): keep your manual public, require people to sign in, or restrict only some sections and pages
- [URL and folder](src/Console/stubs/reference/en/connect/location.md): move your manual to another path or domain and keep its files wherever you like
- [Links to and from your app](src/Console/stubs/reference/en/connect/links.md): offer help on every screen, link back to your app and make pages easy to correct
- [Search](src/Console/stubs/reference/en/connect/search.md): make your pages easy to find, and use search in other parts of your app

**Publishing and maintenance**

- [Deployment](src/Console/stubs/reference/en/publish/deploy.md): what to check before you publish, what to run on each deployment and how to keep errors out of production
- [Caching](src/Console/stubs/reference/en/publish/cache.md): when to clear the cache, and how to adjust it to your app
- [Troubleshooting](src/Console/stubs/reference/en/publish/troubleshooting.md): what to do when a page disappears, a link breaks or the manual loses its styles

**Reference**

- [Configuration](src/Console/stubs/reference/en/options/configuration.md): every key in config/manual.php, with accepted values and links to the details
- [Commands](src/Console/stubs/reference/en/options/commands.md): create pages, check your manual and clear the cache

GitHub doesn't show the package's own blocks. To read these pages the way they were designed, run `php artisan manual:init --reference` in a test project.

## Contributing

Bug reports, ideas and pull requests are welcome. See the [contributing guide](CONTRIBUTING.md), and the [changelog](CHANGELOG.md) for what is new in each version.

## License

Manual is open-source software licensed under the [MIT license](LICENSE).
