---
title: Front matter
description: The optional block at the top of a file that sets the title, position, address and visibility of the page.
order: 2
key: writing.front-matter
---

# Front matter

A YAML block at the very top of the file, between two lines of `---`:

```md
---
description: From the order to the invoice in the inbox of the customer.
order: 1
---

# Issuing an invoice
```

It is optional, and so is every field. Most pages only need a `description`.

| Field | Type | Without it |
|---|---|---|
| [`title`](#title) | text | The first `# heading`, then the file name |
| [`description`](#description) | text | No summary |
| [`order`](#order) | whole number | The two digits before the file name, then alphabetical order |
| [`hidden`](#hidden) | `true` or `false` | `false` |
| [`slug`](#slug) | text without `/` | The file name |
| [`url`](#url) | text | The path of the file |
| [`key`](#key) | text | No key |

## `title`

The name in the menu, in the breadcrumbs, in the search and in the browser tab. The first heading is usually enough. Set `title` when the menu needs a shorter text: the page then shows both, the `title` in the header and the heading in the content.

## `description`

One line about the page. It appears below the title, in the list of pages of the section, in the results of the search and in the description that search engines read.

## `order`

The position in the section, lowest first. It wins over the number in the file name. See [Order](organizing.md#order).

## `hidden`

`hidden: true` takes the page out of the menu, of the search and of the previous and next links. Use it for drafts, or for pages that should be reached only by a link.

> [!CAUTION]
> Hidden is not private: anyone with the address can open the page. To protect content, [restrict the access](../customizing/integration.md#restrict-the-access).

## `slug`

Replaces the last part of the address. With `slug: new`, `invoices/issuing-an-invoice.md` opens at `/manual/invoices/new`.

## `url`

Replaces the whole path of the address. With `url: help/invoices`, the same file opens at `/manual/help/invoices`, wherever it is.

Use it to keep an old address after moving a file. The position in the menu still follows the folder.

## `key`

A name that never changes, used to [link with `doc()`](links.md#to-a-page-that-may-move). Names with dots, such as `invoices.issue`, are easy to read. A key belongs to a single page of the manual, or to a page and its [translations](languages.md).

## Mistakes

A page with an invalid value is left out of the manual, and the others keep working. Its address shows an error, with the file and the reason while `APP_DEBUG` is on. `manual:build` lists every invalid page and fails.

`order` must be a whole number, `hidden` must be `true` or `false`, and `slug`, `url` and `key` cannot be empty.

The most common one is a text with `:` and no quotes:

```yaml
description: "Taxes: how they are calculated"
```
