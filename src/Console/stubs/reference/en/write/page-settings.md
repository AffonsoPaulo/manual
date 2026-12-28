---
title: Page settings
description: Set the summary, the position, the address and the visibility of a page at the top of the file.
order: 4
key: write.page-settings
---

# Page settings

A page works with only the text. When you need to adjust something, such as the position in the menu, write a block at the top of the file, between two `---` lines:

```md
---
description: From the order to the invoice in the inbox of the customer.
order: 1
---

# Issue an invoice
```

The block, also called *front matter*, is written in YAML and must be the first thing in the file. Every field is optional, and most pages only use `description`.

## Summarize the page

Write in `description` a sentence that helps people decide whether this is where they want to be:

```yaml
description: From the order to the invoice in the inbox of the customer.
```

It appears in four places: below the title of the page, in the list of the section, in the search results and in search engines, such as Google. This makes it the field most worth filling in.

## Show a shorter title in the menu

The menu uses the first title of the text. If it is long, set another one in `title`:

```md
---
title: Issue
---

# Issue an invoice to a customer
```

The menu, the breadcrumbs, the search and the browser tab show "Issue". On the page, both appear: the `title` at the top and the title of the text right below.

Without `title` and without any `#` in the text, the page uses the name of the file.

## Choose the position in the menu

`order` is a whole number, and the lowest come first:

```yaml
order: 1
```

You can also order by the name of the files, which is usually more practical. See both ways in [Choose the order](../organize/sections.md#choose-the-order).

## Hide a page

While you write a draft, or for a page that should only be opened from a link, use `hidden`:

```yaml
hidden: true
```

The page leaves the menu, the search and the previous and next links, but the address keeps working. To show it again, use `false` or delete the line.

> [!CAUTION]
> A hidden page is not private: anyone with the address can open it. To protect the content, [choose who can read](../connect/access.md).

## Change the address

The address comes from the name of the file and of the folders. If you want another, there are two fields:

```yaml
slug: new             # changes only the end: /manual/invoices/new
url: help/invoices    # changes everything: /manual/help/invoices
```

Use one of them, not both. In [Page addresses](../organize/addresses.md), you see when each one helps.

## Give the page a fixed name

`key` is a name that does not change when the file moves:

```yaml
key: invoices.issue
```

With it, the links written with [`doc('invoices.issue')`](links.md#lead-to-a-page-that-may-move) never break. Each name belongs to a single page, or to a page and its [translations](../organize/languages.md).

## Create the page already adjusted

The `manual:make` command accepts the same fields as options, so you do not have to remember the syntax:

```bash
php artisan manual:make "invoices/Issue an invoice" --order=1 --description="From the order to the invoice in the inbox."
```

See all of them in [Commands](../options/commands.md#create-a-page).

## When a page has an error

If a value is not valid, only that page leaves the manual. The others keep working. Its address shows an error screen, with the file and the reason while `APP_DEBUG` is on. `manual:build` lists every page with an error and fails.

The most common case is a text with `:`, which YAML reads as another field. Use quotation marks:

```yaml
description: "Taxes: how they are calculated"
```

Also check that `order` is a whole number, that `hidden` is `true` or `false` and that `slug`, `url` and `key` are not empty. `slug` cannot have `/`: to change the whole path, use `url`.
