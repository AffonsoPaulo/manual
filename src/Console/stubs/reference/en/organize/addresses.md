---
description: How URLs are built, and how to change them without breaking links.
order: 2
icon: signpost
---

# Page URLs

A page's URL is its file path inside the manual folder, without the `.md`:

```
index.md                           /manual
invoices/index.md                  /manual/invoices
invoices/1.issue-an-invoice.md     /manual/invoices/issue-an-invoice
```

Most of the time, you won't need to think about it. This page is for the exceptions.

## Shorten a URL

Sometimes a clear file name makes for a URL that's too long. With `slug`, you can change just the last part of the URL without renaming the file:

```md
---
slug: new
---

# Issue an invoice
```

If the file is in `invoices/`, the page is now at `/manual/invoices/new`.

## Move a file without changing its URL

Say plenty of people have bookmarked `/manual/help/invoices`, and you want to reorganize your files. Move the file wherever you like and put the old URL in `url`:

```md
---
url: help/invoices
---

# Invoices and receipts
```

The URL stays the same, while the page's position in the menu follows its new folder. The `url` field replaces the whole path, always within the manual.

Links written with the file path, like `[invoices](../invoices/index.md)`, still need to be updated. `manual:build` tells you which ones.

## Change a URL without losing old links

When a URL has to change, put the old one in `redirect_from`. Anyone who follows it is sent to the page:

```md
---
redirect_from: help/invoices
---

# Invoices and receipts
```

If you renamed a folder, do this once, in its `index.md`: old links to the pages inside it keep working too. In a [multilingual manual](languages.md), rename the folder or the page in every language. `redirect_from` in just one of them is enough.

If the page has moved more than once, use a list: `[help/invoices, old-invoices]`. The `/manual` at the start is optional. If another page uses one of them, that page opens instead, and `manual:build` lets you know.

## Two pages with the same URL

This happens, for example, with `invoices/1.issue.md` and `invoices/2.issue.md`. The first one alphabetically keeps the URL, the other is left out of the manual, and `manual:build` fails and names both files. To fix it, rename one of them or give it a `slug`.

## Reserved URLs

The manual uses a few URLs itself: `_images/…` for images, `_files/…` for files, `_manual/assets/…` for styles and scripts, and `_manual/search.json` for search. Your pages can't use them. In multilingual manuals, the `?manual_language=` parameter is reserved too.

To change the `/manual` part, which applies to every page, see [Manual URL](../connect/location.md#manual-url).
