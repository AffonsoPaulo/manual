---
title: Links
description: Link to pages, sections and screens of the application without writing addresses.
order: 4
key: writing.links
---

# Links

## To a page

Point to the file, relative to the current one. The package writes the address:

```md
[Canceling an invoice](canceling-an-invoice.md)
[Registering a customer](../customers/registering-a-customer.md)
```

These links also work in your editor and on GitHub.

Leave out the two digits of the [order](organizing.md#order) if you want to: `canceling-an-invoice.md` finds `02-canceling-an-invoice.md`.

When the name of the file has spaces, put the address between `<` and `>`: `[Steps](<first steps.md>)`. Write `#` as `%23`: `[C#](C%23.md)`.

## To a section

Add `#` and the heading in lower case, without accents and with dashes instead of spaces:

```md
[When the button is disabled](issuing-an-invoice.md#when-the-button-is-disabled)
```

## To a screen of the application

Use the name of the route, and the link follows the application if the address changes:

```md
Open the [orders]({{ route('orders.index') }}).
```

## To a page that may move

Give the page a [`key`](front-matter.md#key), such as `key: invoices.issue`, and use it in the link:

```md
[Issuing an invoice]({{ doc('invoices.issue') }})
```

It keeps working when the file is moved or renamed.

`doc_public()` does the same with the address of the page inside the manual, for pages without a key:

```md
[Issuing an invoice]({{ doc_public('invoices/issuing-an-invoice') }})
```

## Broken links

| Link | What happens |
|---|---|
| To a file or section that does not exist | The page opens, with the link underlined in red while `APP_DEBUG` is on. `manual:build` lists it as a warning |
| `route()`, `doc()` or `doc_public()` without a match | The page is left out, as with any [mistake in the front matter](front-matter.md#mistakes), and `manual:build` fails |

Inside code, `{{ }}` is shown as written, as in the examples above.
