---
title: Your first manual
description: Build a small manual for a billing system, from the first page to the check before publishing.
order: 2
key: getting-started.first-manual
---

# Your first manual

This tutorial builds the manual of a billing system. At the end you will have a section with two pages, linked to each other and to the application. You need the package [installed](installation.md).

## 1. Write the home page

Open `docs/manual/index.md`, the page people see first, and replace its content:

```md
---
description: How to issue, send and cancel invoices.
---

# Billing manual

For the finance team. If this is your first time here, start with [Issuing an invoice](invoices/issuing-an-invoice.md).
```

Save and reload `/manual`. The link is underlined in red because the page does not exist yet. This warning appears only while `APP_DEBUG` is on.

The folder `guide` came with the starter. `guide/writing-pages.md` has examples to copy, so keep it while you learn and delete the folder later.

## 2. Create a page

```bash
php artisan manual:make "invoices/Issuing an invoice"
```

```
Manual document created: /app/docs/manual/invoices/issuing-an-invoice.md
See it at http://localhost/manual/invoices/issuing-an-invoice
```

The command turns the title into a file name and `invoices` into a section of the menu. Creating the file by hand works just as well. Now write the page:

```md
---
description: From the order to the invoice in the inbox of the customer.
---

# Issuing an invoice

1. Open **Orders** and choose the order.
2. Select **Issue invoice**.
3. Check the total and confirm.

> [!WARNING]
> An issued invoice cannot be edited. If something is wrong, [cancel it](canceling-an-invoice.md) and issue another.

## When the button is disabled

The order has no customer document. Add it to the customer and try again.
```

## 3. Create a second page

```bash
php artisan manual:make "invoices/Canceling an invoice"
```

```md
---
description: What happens to the invoice and to the payment.
---

# Canceling an invoice

You can cancel an invoice up to 24 hours after [issuing it](issuing-an-invoice.md).
```

The red links are now fixed.

## 4. Put the pages in order

The menu is alphabetical, so *Canceling* comes before *Issuing*. Start the file names with two digits:

```
docs/manual
├── index.md
└── invoices/
    ├── 01-issuing-an-invoice.md
    └── 02-canceling-an-invoice.md
```

The numbers do not appear in the menu or in the addresses, and the links you wrote keep working.

## 5. Give the section a page

Create `docs/manual/invoices/index.md` with only a title:

```md
# Invoices
```

The section now has a page of its own, which lists the others with their descriptions.

## 6. Point the application to the manual

In any Blade view, link to the page that explains the screen:

```blade
<a href="{{ route('manual.document', 'invoices/issuing-an-invoice') }}">Need help?</a>
```

The other way around, [link from the manual to a screen](../writing/links.md#to-a-screen-of-the-application) with the name of its route.

## 7. Check before publishing

```bash
php artisan manual:build
```

The command lists broken links and missing images, and fails if a page is invalid. Add it to your [deploy](../production/deploy.md).

## Where to go from here

- [Organizing pages](../writing/organizing.md) when the manual grows.
- [Images](../writing/images.md) to add screenshots.
- [Appearance](../customizing/appearance.md) to use your colors and logo.
