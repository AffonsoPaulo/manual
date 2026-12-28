---
description: Create pages, check your manual and clear the cache.
order: 2
icon: terminal
---

# Commands

The package comes with four commands. Day to day, you'll use two of them: `manual:make` to create pages and `manual:build` to check your manual.

## Create a manual

```bash
php artisan manual:init
```

Creates the first pages in your app's language. If you've already set more than one language in [`languages`](../organize/languages.md), it creates the pages in each of them.

Existing files are left alone. To restore the originals, use `--force`, which **overwrites anything you've written in them**:

```bash
php artisan manual:init --force
```

To generate this documentation instead of the starter pages, use `--reference`.

## Create a page

```bash
php artisan manual:make "invoices/Issue an invoice"
```

Whatever comes before the last slash is the folder, and the rest is the title. The command creates `invoices/issue-an-invoice.md` with the title already in place. If the folder name has a [number](../organize/sections.md#page-order), as in `1.invoices`, you don't need to type it. You can also write the folder as a sentence: `"Accounts payable/…"` finds `3.accounts-payable`, or creates `accounts-payable` if there isn't one yet. In a [multilingual manual](../organize/languages.md), a translation gets the same number as the original.

You can add [page settings](../write/page-settings.md) in the same command:

```bash
php artisan manual:make "invoices/Issue an invoice" --order=1 --key=invoices.issue --description="From the order to the invoice in your customer's inbox."
```

These are the available options:

| Option | What it does | Example |
|---|---|---|
| `--title=` | Uses a title other than the name you typed | `--title="Issue"` |
| `--description=` | Sets the [description](../write/page-settings.md#description) | `--description="From order to invoice."` |
| `--order=` | Sets the [position in the menu](../write/page-settings.md#position-in-the-menu) | `--order=1` |
| `--slug=` | Changes the [last part of the URL](../organize/addresses.md#shorten-a-url) | `--slug=new` |
| `--url=` | Changes the [whole URL](../organize/addresses.md#move-a-file-without-changing-its-url). Can't be combined with `--slug` | `--url=help/invoices` |
| `--key=` | Sets a [permanent key](../write/page-settings.md#permanent-key) | `--key=invoices.issue` |
| `--draft` | Creates the page as a [draft](../write/page-settings.md#drafts) | `--draft` |
| `--hidden` | [Hides the page](../write/page-settings.md#hide-a-page) | `--hidden` |
| `--language=` | Picks one of your [`languages`](../organize/languages.md). Without it, your app's language is used | `--language=es` |
| `--force` | Overwrites the page if it already exists | `--force` |

If your pages always have the same structure, [change the template](../style/screens.md#change-the-template-for-new-pages).

## Check the manual

```bash
php artisan manual:build
```

Reads every page, reports any problems and caches everything. Run it before you publish and on every [deployment](../publish/deploy.md).

Problems that take a page down make the command fail, with a non-zero exit code:

- an invalid value in the [page settings](../write/page-settings.md#page-errors);
- a URL or `key` used by two pages;
- a `route()`, `doc()` or `doc_public()` that points to something that doesn't exist;
- an [`[!INCLUDE]`](../write/blocks.md#reuse-text-on-several-pages) whose file doesn't exist.

Everything else is only a warning, because the page still opens:

- links to files, or parts of pages, that don't exist, and links to [drafts](../write/page-settings.md#drafts);
- links and images with spaces in the address, which appear as text, table rows with more cells than the header, and headings, lists, tables or bold that appear as text because a space or line is missing;
- HTML and helpers that would disappear or show up as text, and settings outside the start of the file;
- images, videos and [files to download](../write/files.md) that don't exist, or whose names differ in uppercase and lowercase letters;
- [dark theme versions](../write/images.md#images-for-the-dark-theme) that don't exist or have no light version;
- [blocks](../write/blocks.md), options, values and link markers that don't exist, blocks that were never closed, a `[!TAB]` outside `[!TABS]`, `[!CARDS]` items without a link, and block names in Portuguese, such as `[!ATENÇÃO]`;
- [videos](../write/images.md#videos) without a description, in the middle of a sentence, or with the address of a YouTube or Vimeo page that isn't a video;
- syntax from other tools, such as `[[Page]]`, `:::note` and `!!! note`, with what to write instead;
- files that would never appear in the manual, such as `page.md.txt` and `page.markdown`;
- misspelled [page settings](../write/page-settings.md), such as `titel`, and settings that do nothing on that page;
- [icons](../write/page-settings.md#card-icon-or-image) and [middleware](../connect/access.md) that don't exist;
- an [old address](../organize/addresses.md) that already belongs to another page;
- [code tabs](../write/markdown.md#code-tabs) with the same name in the same group, and [marked lines](../write/markdown.md) the code doesn't have;
- [section colors](../organize/sections.md#section-icon-and-color) that aren't valid, or hex values without quotes;
- values in `config/manual.php` that don't exist, such as `'header' => 'top'` or the name of a middleware or view that isn't in your app;
- pages that still have the text `manual:make` puts in a new page, unless they are drafts;
- untranslated pages (which `--strict` lets through) and misnamed language folders, in multilingual manuals.

While `APP_DEBUG` is on, each page also shows its own warnings at the top as you write, except the one about the text of a new page.

To make the command fail on warnings too, use `--strict`:

```bash
php artisan manual:build --strict
```

### Open a warning in your editor

On your computer, with `APP_ENV=local`, the file name next to each warning on the page opens the file at the right line in VS Code. To use another editor, set it in your `.env` file:

```env
MANUAL_EDITOR=phpstorm
```

The names are `vscode`, `vscode-insiders`, `vscodium`, `cursor`, `windsurf`, `antigravity`, `kiro`, `trae`, `zed`, `phpstorm`, `idea`, `sublime`, `textmate` and `nova`. For any other editor, write its address, such as `myeditor://open?file={file}&line={line}`. If you already set `editor` in `config/app.php`, the manual uses it.

In other environments with `APP_DEBUG` on, the file opens at your [`edit_url`](../connect/links.md#edit-this-page-button).

## Clear the cache

```bash
php artisan manual:clear
```

Removes the manual's cache, including older versions, and nothing else. You'll rarely need it, because changes to your files are detected automatically. See [When to clear the cache](../publish/cache.md#when-to-clear-the-cache).
