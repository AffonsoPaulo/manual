---
title: Page addresses
description: Where the address of a page comes from and how to change it without breaking the links.
order: 2
key: organize.addresses
---

# Page addresses

The address of a page is the path of the file inside the folder of the manual, without `.md`:

```
index.md                           /manual
invoices/index.md                  /manual/invoices
invoices/01-issue-an-invoice.md    /manual/invoices/issue-an-invoice
```

Most of the time, you do not need to think about this. This page is for when you do.

## Shorten the address of a page

A file with a name that is clear to you may have a long address. With `slug`, you change only the last part and keep the name of the file:

```md
---
slug: new
---

# Issue an invoice
```

If the file is in `invoices/`, the page now opens at `/manual/invoices/new`.

`slug` is also how you keep two digits that are part of the name, and not of the order. The file `10-tips.md` opens at `/manual/tips`. With `slug: 10-tips`, it opens at `/manual/10-tips`.

## Keep the address of a page that moved

Imagine that people already have `/manual/help/invoices` in their bookmarks, and you want to reorganize the files. Move the file wherever you want and write the old address in it, in `url`:

```md
---
url: help/invoices
---

# Sales invoices
```

The address stays the same, and the position in the menu follows the new folder. `url` replaces the whole path, always inside the manual.

The links written with the path of the file, such as `[invoices](../invoices/index.md)`, must point to the new place. `manual:build` tells you which ones.

## When two files have the same address

It can happen with `invoices/01-issue.md` and `invoices/02-issue.md`, for example. The first in alphabetical order keeps the address, the other is left out of the manual, and `manual:build` fails and names both. Rename one of them or give it a `slug`.

## Reserved addresses

The manual uses some addresses to work: `_images/…` for the images, `_manual/assets/…` for the styles and scripts and `_manual/search.json` for the search. No page can take these places. In a manual with several languages, the parameter `?manual_language=` is also taken.

To change the `/manual` part, which applies to every page, see [Choose the address of the manual](../connect/location.md).
