---
title: Links
description: Take people to another page, to a part of it or to a screen of the application.
order: 2
key: write.links
---

# Links

In a manual, you do not need to write addresses. Point to the file, to the route or to the name of the page, and the package finds the address. This way, the links stay right when the manual moves.

## Lead to another page

Write the path of the file, starting from the file you are in:

```md
If something is wrong, [cancel the invoice](cancel-an-invoice.md).
```

For a page of another folder, go up with `../`:

```md
First, [register the customer](../customers/register-a-customer.md).
```

These links also work in your editor and on GitHub, because they are paths of real files.

If you use [numbers to order](../organize/sections.md#choose-the-order) the pages, you can leave them out: `cancel-an-invoice.md` finds `02-cancel-an-invoice.md`. The links do not break when you change the order.

> [!TIP]
> A file name with spaces must go between `<` and `>`: `[Steps](<first steps.md>)`. The character `#` in a name becomes `%23`: `[C#](C%23.md)`.

## Lead to a part of the page

Add `#` and the title of the part, in lower case and with dashes instead of spaces:

```md
See [what to do if the button is disabled](issue-an-invoice.md#when-the-button-is-disabled).
```

On the same page, `#` is enough: `[Issue](#issue)`.

In titles with accents, you can keep them, as on GitHub, or leave them out.

## Lead to a screen of the application

Instead of "open the Orders menu", you can take the person there. Use the name of the route, as in a Blade view:

```md
Open the [orders]({{ route('orders.index') }}) and choose one.
```

If the address of the screen changes, the link follows.

Routes with parameters do not work here, because the page is the same for everyone and does not know which order the person wants to see. Lead to the screen that lists the orders.

## Lead to a page that may move

If you move files often, the paths must be corrected at each change. To avoid this, give the page a name that does not change, the `key`:

```md
---
key: invoices.issue
---

# Issue an invoice
```

Then use `doc()` with that name, on any page:

```md
[Issue an invoice]({{ doc('invoices.issue') }})
```

Now the file can change its name and folder, and the link stays right.

For a page without a `key`, use `doc_public()` with its address inside the manual:

```md
[Issue an invoice]({{ doc_public('invoices/issue-an-invoice') }})
```

Inside code, as in the examples of this page, `{{ }}` appears as it was written.

## Find broken links

While you write, with `APP_DEBUG` on, a link to a file that does not exist appears underlined in red. To check the whole manual, including links to parts of a page, run:

```bash
php artisan manual:build
```

```
Broken link in "invoices/issue-an-invoice.md": cancel.md
```

A link like this does not stop the page from opening. An error in `route()`, `doc()` or `doc_public()`, such as the name of a route that does not exist, is more serious: the page is left out of the manual until it is fixed, and `manual:build` fails. See [When a page has an error](page-settings.md#when-a-page-has-an-error).
