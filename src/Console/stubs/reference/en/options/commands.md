---
title: Commands
description: Create pages, check the manual and clear the cache, with every option.
order: 2
key: options.commands
---

# Commands

The package has four commands. Day to day, you use two: `manual:make` to create pages and `manual:build` to check them. Their messages are in English.

## Start a manual

```bash
php artisan manual:init
```

Creates the first pages, in the language of the application. If you have already set several [`languages`](../organize/languages.md), it creates them in each one.

The files that already exist are kept. To go back to the originals, use `--force`, which **deletes what you wrote in them**:

```bash
php artisan manual:init --force
```

To create this documentation instead of the first pages, use `--reference`.

## Create a page

```bash
php artisan manual:make "invoices/Issue an invoice"
```

What comes before the last slash is the folder, and the rest is the title. The command creates `invoices/issue-an-invoice.md` with the title already written. If the folder has a [number](../organize/sections.md#choose-the-order), such as `01-invoices`, the page goes to it, and you do not need to type the number.

You can set the [page settings](../write/page-settings.md) on the same line:

```bash
php artisan manual:make "invoices/Issue an invoice" --order=1 --key=invoices.issue --description="From the order to the invoice in the inbox."
```

Every option:

| Option | What it does | Example |
|---|---|---|
| `--title=` | Uses a title different from the name | `--title="Issue"` |
| `--description=` | [Summarizes the page](../write/page-settings.md#summarize-the-page) | `--description="From the order to the invoice."` |
| `--order=` | [Chooses the position](../write/page-settings.md#choose-the-position-in-the-menu) | `--order=1` |
| `--slug=` | [Changes the end of the address](../organize/addresses.md#shorten-the-address-of-a-page) | `--slug=new` |
| `--url=` | [Changes the whole address](../organize/addresses.md#keep-the-address-of-a-page-that-moved) | `--url=help/invoices` |
| `--key=` | [Gives a fixed name](../write/page-settings.md#give-the-page-a-fixed-name) | `--key=invoices.issue` |
| `--hidden` | [Hides from the menu and the search](../write/page-settings.md#hide-a-page) | `--hidden` |
| `--language=` | Chooses one of the [`languages`](../organize/languages.md). Without it, that of the application | `--language=es` |
| `--force` | Replaces the page, if it already exists | `--force` |

To have new pages come with the parts you always use, [change the template](../style/screens.md#change-the-template-of-new-pages).

## Check the manual

```bash
php artisan manual:build
```

Reads every page, says what is wrong and leaves everything ready for the visits. Run it before publishing and on each [deploy](../publish/deploy.md).

Some problems make the command fail, with an exit code other than zero. They are the ones that leave a page out of the manual:

- an invalid value at the [top of the file](../write/page-settings.md#when-a-page-has-an-error);
- an address or a `key` that two pages use;
- a `route()`, `doc()` or `doc_public()` that finds nothing.

Others are only warnings, because the page still opens:

- links to files or parts of pages that do not exist;
- images that do not exist or with a difference between upper and lower case;
- pages without a translation and folders of languages with the wrong name, in a manual with several languages.

## Clear the cache

```bash
php artisan manual:clear
```

Deletes what the manual stored, including from old versions, and nothing else. You almost never need it, because changes in the files are noticed by themselves. See [When to clear it](../publish/cache.md#when-to-clear-it).
