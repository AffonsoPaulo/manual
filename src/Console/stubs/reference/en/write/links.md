---
description: Link to other pages, to screens in your app and to files readers can download.
order: 2
icon: link
---

# Links

You never have to write URLs in your manual. Point to a file, a route or a page's key, and the package works out the right URL. That way, your links keep working even if the manual moves to a different address.

## Link to another page

For a page in the same folder, use the file name:

```md
If something is wrong, [cancel the invoice](cancel-an-invoice.md).
```

For a page in another folder, start with `@/`, the root of your manual:

```md
First, [add the customer](@/customers/add-a-customer.md) or read [everything about customers](@/customers).
```

The `.md` is optional, and a folder leads to its `index.md`. The path is the same on every page, so the link still works if you move the page it's on to another folder.

Paths with `../`, such as `../customers/add-a-customer.md`, work too. They open in your editor and on GitHub, which `@/` doesn't, but they break if the page moves to another folder.

Without the `@`, `/customers` is a URL in your app, not in the manual.

If you [number your files](../organize/sections.md#page-order) to sort the pages, you can leave the number out: `cancel-an-invoice.md` finds `2.cancel-an-invoice.md`. That way, reordering pages never breaks a link in the manual. Links without the number don't work in your editor or on GitHub, though.

[!TIP]
If a file name contains spaces, wrap the path in `<` and `>`: `[Steps](<first steps.md>)`. If it contains a `#`, write `%23`: `[C#](C%23.md)`.
[/TIP]

## Link to part of a page

Add a `#` followed by the heading, in lowercase and with hyphens instead of spaces:

```md
See [what to do when the button is disabled](issue-an-invoice.md#the-button-is-disabled).
```

Within the same page, the `#` part is enough: `[Issue the invoice](#issue-the-invoice)`.

Accents are optional. You can keep them, as GitHub does, or leave them out.

Changing the heading also changes the link. To keep it the same, write it after the heading. It doesn't appear on the page:

```md
## What to do when the button is disabled {#disabled-button}
```

## Link to a screen in your app

Instead of telling people to "go to the Orders menu", take them there. Use the route name, just as you would in a Blade view:

```md
Open your [orders]({{ route('orders.index') }}) and pick one.
```

If the URL of that screen ever changes, the link changes with it.

Routes with required parameters won't work here. Everyone sees the same page, so there's no way to know which order a particular reader has in mind. Link to the list instead.

## Files to download

Spreadsheets, PDFs and other files go in the `_files` folder at the root of your manual:

```
docs/manual
├── _files/
│   └── import-template.xlsx
└── index.md
```

On any page, link to them with `@file/`:

```md
Fill in the [import template](@file/import-template.xlsx) and upload it on the customers screen.
```

PDFs, images (except SVG), audio and videos open in the browser, and everything else is downloaded. Any type of file works, so only put things in this folder that readers are allowed to have. The people who can see your [images](../connect/access.md) are the ones who can download them.

## Links that don't depend on the file path

If your files move around a lot, you'll have to fix the links that use their paths every time. To avoid that, give the page a permanent identifier with `key`:

```md
---
key: invoices.issue
---

# Issue an invoice
```

Then use that key with `doc()` on any page:

```md
[Issue an invoice]({{ doc('invoices.issue') }})
```

From then on, you can rename or move the file without breaking the link.

If the page doesn't have a `key`, use `doc_public()` with its path in the manual's URL:

```md
[Issue an invoice]({{ doc_public('invoices/issue-an-invoice') }})
```

Inside code blocks, like the ones on this page, `{{ }}` is shown exactly as you wrote it.

## Find broken links

While `APP_DEBUG` is on, links to pages that don't exist are underlined in red, and a warning at the top of the page lists them. To check the whole manual, including links to part of a page, run:

```bash
php artisan manual:build
```

```
invoices/issue-an-invoice.md: broken link in line 12: cancel-invoice.md. Did you mean "cancel-an-invoice.md"?
invoices/issue-an-invoice.md: missing file in line 18: @file/template.xlsx
```

A broken link doesn't stop a page from opening. An error in `route()`, `doc()` or `doc_public()`, such as the name of a route that doesn't exist, is more serious: the page is taken down until you fix it, and `manual:build` fails. See [Page errors](page-settings.md#page-errors).
