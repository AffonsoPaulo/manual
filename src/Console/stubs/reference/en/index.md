---
title: Manual
description: Turn a folder of Markdown files into a documentation site inside your Laravel app.
layout: home
---

[!HERO]
# Your app's documentation, inside your app

Turn a folder of Markdown files into a documentation site inside your Laravel app.

[!BUTTON] [Install](create/installation.md)
[!BUTTON outline] [Follow the tutorial](create/first-manual.md)

[!ASIDE]
```bash tab="Install"
composer require affonsopaulo/manual
php artisan manual:init
```

```bash tab="Create a page"
php artisan manual:make "Getting started"
```

```bash tab="Check"
php artisan manual:build
```
[/ASIDE]
[/HERO]

[!CONTINUE]

## What would you like to do?
[!CARDS from=sections]

## How it works

Manual keeps your documentation right next to your code. Write Markdown files in a folder of your project, and they become a full site with a menu, search, light and dark themes, and links between pages.

For example, create `docs/manual/invoices/issue-an-invoice.md`:

```md
# Issue an invoice

Go to **Orders**, open the order and click **Issue invoice**.
```

Save the file and you're done. The page is live at `/manual/invoices/issue-an-invoice`, listed under "Invoices" in the menu and ready to be found in search. There are no routes to register, nothing to compile and no list of pages to maintain.
