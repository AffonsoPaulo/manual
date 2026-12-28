---
title: Your first manual
description: Build the manual of a billing system, from the home page to the check before publishing.
order: 2
key: create.first-manual
---

# Your first manual

In this tutorial, you write the manual of an imaginary billing system. At the end, it has a home page and a section with two pages, linked to each other and to the application. If your system is different, change the names and follow the same steps.

You need the package [installed](installation.md) and the address `/manual` open in the browser. At each step, save and reload to see the result.

## 1. Write the home page

The home page is the first one people see. Say who the manual is for and where to start. Open `docs/manual/index.md` and replace the content with this:

```md
---
description: How to issue, send and cancel invoices.
---

# Billing manual

For the finance team. If this is your first time here, start with [Issue an invoice](invoices/issue-an-invoice.md).
```

The block between the `---` lines holds information about the page. The `description` appears right below the title and also in the search results.

Reload the manual. The link to *Issue an invoice* is underlined in red, because that page does not exist yet. It is a warning for you, which only appears while `APP_DEBUG` is on.

## 2. Create the missing page

You can create the file by hand or ask the package:

```bash
php artisan manual:make "invoices/Issue an invoice"
```

The command turns the title into a file name and answers with the address of the page:

```
Manual document created: /app/docs/manual/invoices/issue-an-invoice.md
See it at http://localhost/manual/invoices/issue-an-invoice
```

The folder `invoices` became a section of the menu. Now open the file and write the page:

```md
---
description: From the order to the invoice in the inbox of the customer.
---

# Issue an invoice

1. Open **Orders** and choose the order.
2. Select **Issue invoice**.
3. Check the total and confirm.

> [!WARNING]
> An issued invoice cannot be edited. If something is wrong, [cancel it](cancel-an-invoice.md) and issue another.

## When the button is disabled

The order is missing the document of the customer. Add it to their record and try again.
```

The quote that starts with `[!WARNING]` becomes a warning box, hard to miss. There are [four other types](../write/markdown.md#highlight-a-warning).

## 3. Create the second page

The warning you wrote points to a page about cancelling, so create it too:

```bash
php artisan manual:make "invoices/Cancel an invoice"
```

```md
---
description: What happens to the invoice and to the payment.
---

# Cancel an invoice

You can cancel an invoice up to 24 hours after you [issue it](issue-an-invoice.md).
```

Reload: the red links are gone, and the two pages have *Previous* and *Next* links at the foot.

## 4. Put the pages in order

The menu follows the alphabetical order, so *Cancel* appears before *Issue*. For someone who is learning, the opposite makes more sense. Rename the files, starting with a number and a dot:

```
docs/manual
├── index.md
└── invoices/
    ├── 1.issue-an-invoice.md
    └── 2.cancel-an-invoice.md
```

*Issue* now comes first. The numbers do not appear in the menu or in the addresses, and the links you already wrote keep working.

## 5. Give the section a page

So far, "Invoices" only opens and closes in the menu. To give it a page of its own, create `docs/manual/invoices/index.md` with only a title:

```md
# Invoices
```

Select "Invoices" in the menu. The page lists the other two, each with its description, and will update when you create more.

## 6. Take people from the application to the manual

Help is most useful in the place where the question comes up. In the Blade view of the orders screen, create a link to the page that explains it:

```blade
<a href="{{ route('manual.document', 'invoices/issue-an-invoice') }}">Need help?</a>
```

The opposite way is also possible: a page of the manual can [lead to a screen of the application](../write/links.md#lead-to-a-screen-of-the-application).

## 7. Check everything before publishing

Finally, ask the package to check the whole manual:

```bash
php artisan manual:build
```

```
Manual build complete: 6 documents scanned, 6 visible, 6 cached pages, 6 search documents.
```

These are your four pages and the two of the `guide` folder, which came with the installation. If there were a broken link or a missing image, the command would say in which file.

The `guide` folder has Markdown examples to copy. Keep it while you learn and delete it when you no longer need it.

## Where to go now

You can already create, link, order and check pages. What comes next depends on what your manual needs:

- To show the screens of the system, add [images](../write/images.md).
- When there are many pages, see how to [organize the sections](../organize/sections.md).
- To use the logo and the colors of your brand, go to [Colors, fonts and logo](../style/appearance.md).
- To go online, follow [Publish](../publish/deploy.md).
