---
title: Organizing pages
description: How folders and file names become the menu, the addresses and the reading order.
order: 3
key: writing.organizing
---

# Organizing pages

The folders are the menu. There is no list of pages to maintain.

```
docs/manual
├── _images/
├── index.md                              /manual
├── 01-invoices/
│   ├── index.md                          /manual/invoices
│   ├── 01-issuing-an-invoice.md          /manual/invoices/issuing-an-invoice
│   └── 02-canceling-an-invoice.md        /manual/invoices/canceling-an-invoice
└── 02-customers/
    ├── registering-a-customer.md         /manual/customers/registering-a-customer
    └── documents/
        └── accepted-files.md             /manual/customers/documents/accepted-files
```

Each file is a page, and each folder is a section that opens and closes in the menu. Sections can have other sections inside.

## The page of a section

`index.md` is the page of its folder:

- With only a title, it lists the pages of the section and their descriptions. The list updates itself.
- With content, it shows the content.
- Without `index.md`, the folder is still a section, but selecting it only opens the list in the menu.

The `index.md` at the root is the home page. Without it, the manual opens on its first page.

## Order

Start the name of a file or folder with two digits, as in the example. The number does not appear in the menu or in the address, and links may leave it out, so you can renumber at any time.

If you prefer not to rename files, set [`order`](front-matter.md#order) in the front matter. For a section, set it in its `index.md`.

Pages with a position come first. The others follow in alphabetical order, with "Step 2" before "Step 10".

> [!NOTE]
> Only two digits followed by a dash, underscore or space and a letter count as a position. `2024-report.md`, `404-error.md` and `2-factor.md` keep their names. To keep two digits in an address, set [`slug`](front-matter.md#slug).

## Addresses

The address is the path of the file, without `.md`. When you need another one, use [`slug`](front-matter.md#slug) for the last part or [`url`](front-matter.md#url) for all of it.

If two files lead to the same address, the first in alphabetical order keeps it. The other is left out and `manual:build` fails.

Some addresses belong to the package: `_images/…`, `_manual/search.json` and `_manual/assets/…`. In a manual with [several languages](languages.md), so does the parameter `?manual_language=`.

## Previous and next

The links at the end of each page follow the order of the menu, from one section to the next, so the manual can be read from beginning to end. [Hidden](front-matter.md#hidden) pages are skipped.

## Suggestions

- Name sections after what people want to do, such as *Invoices* and *Customers*, and not after the modules of the code.
- Keep one task per page, with a title that people would search for: *Canceling an invoice* instead of *Cancellation module*.
- Write a `description` in every page. It makes the lists of the sections and the search results useful.
