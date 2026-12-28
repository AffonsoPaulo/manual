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

Whatever comes before the last slash is the folder, and the rest is the title. The command creates `invoices/issue-an-invoice.md` with the title already in place. If the folder name has a [number](../organize/sections.md#page-order), as in `1.invoices`, you don't need to type it. You can also write the folder as a sentence: `"Accounts payable/…"` finds `3.accounts-payable`, or creates `accounts-payable` if there isn't one yet. In a [multilingual manual](../organize/languages.md), the command creates the page in your app's language. Use `--language` to [pick another one or create it in all of them](../organize/languages.md#3-translate-your-first-page). A translation gets the same number as the original.

You can add [page settings](../write/page-settings.md) in the same command:

```bash
php artisan manual:make "invoices/Issue an invoice" --order=1 --key=invoices.issue --description="From the order to the invoice in your customer's inbox."
```

Shortcuts make the same command shorter. After a shortcut, the value comes after a space instead of `=`:

```bash
php artisan manual:make "invoices/Issue an invoice" -o 1 -k invoices.issue -d "From the order to the invoice in your customer's inbox."
```

These are the available options:

| Option | Shortcut | What it does | Example |
|---|---|---|---|
| `--title=` | `-t` | Uses a title other than the name you typed | `--title="Issue"` |
| `--description=` | `-d` | Sets the [description](../write/page-settings.md#description) | `--description="From order to invoice."` |
| `--order=` | `-o` | Sets the [position in the menu](../write/page-settings.md#position-in-the-menu) | `--order=1` |
| `--slug=` | `-s` | Changes the [last part of the URL](../organize/addresses.md#shorten-a-url) | `--slug=new` |
| `--url=` | `-u` | Changes the [whole URL](../organize/addresses.md#move-a-file-without-changing-its-url). Can't be combined with `--slug` | `--url=help/invoices` |
| `--key=` | `-k` | Sets a [permanent key](../write/page-settings.md#permanent-key) | `--key=invoices.issue` |
| `--draft` | `-D` | Creates the page as a [draft](../write/page-settings.md#drafts) | `--draft` |
| `--hidden` | `-H` | [Hides the page](../write/page-settings.md#hide-a-page) | `--hidden` |
| `--language=` | `-l` | Picks one of your [`languages`](../organize/languages.md). `all` creates the page in every one. Without this option, your app's language is used | `--language=all` |
| `--force` | `-f` | Overwrites the page if it already exists | `--force` |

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

Everything else is only a warning, because the page still opens. Each one names the file and, when possible, the line and the fix:

- links, images, videos and files that don't exist;
- blocks, icons and settings with the wrong name or value;
- unfinished markup, such as a block that was never closed;
- pages that still have the starting text from `manual:make`;
- files used only on restricted pages but [open to everyone](../connect/access.md#restrict-files-images-and-videos);
- untranslated pages, which `--strict` lets through.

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

Clears only the manual's cache. You'll rarely need it. See [When to clear the cache](../publish/cache.md#when-to-clear-the-cache).
