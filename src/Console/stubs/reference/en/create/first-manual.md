---
description: Build a manual for a billing app, from the home page to the final check before publishing.
order: 2
icon: book-open
---

# Your first manual

In this tutorial, you'll write the manual for a fictional billing app. By the end, you'll have a home page and a section with two pages, linked to each other and to the app. Feel free to swap in your own app and follow along.

Before you begin, [install the package](installation.md) and open `/manual` in your browser. After each step, save the file and go back to the browser: while `APP_DEBUG` is on, the page refreshes itself.

## 1. Write the home page

The home page is where everyone starts, so it should say who the manual is for and what to read first. Open `docs/manual/index.md` and replace its contents with this:

```md
---
description: How to issue, send and cancel invoices.
---

# Billing manual

For the finance team. If this is your first time here, start with [Issue an invoice](invoices/issue-an-invoice.md).
```

The block between the `---` lines holds the page's settings. The `description` appears right below the title and in search results.

Go back to the browser. The *Issue an invoice* link is underlined in red because that page doesn't exist yet. A warning at the top says what's missing. Only you will see this, because it shows up only while `APP_DEBUG` is on.

## 2. Create the missing page

Click the red link. The *Page not found* screen shows the command that creates the page:

```bash
php artisan manual:make invoices/issue-an-invoice
```

You can also create the file in your editor, or give the command a title, as in `"invoices/Issue an invoice"`, and let it come up with the file name. It replies with the page's URL:

```
Manual document created: /app/docs/manual/invoices/issue-an-invoice.md
See it at http://localhost/manual/invoices/issue-an-invoice
```

Notice that the `invoices` folder is now a section in the menu. Open the new file and write the page:

```md
---
description: From the order to the invoice in your customer's inbox.
---

# Issue an invoice

1. Go to **Orders** and open the order.
2. Click **Issue invoice**.
3. Check the total and confirm.

[!WARNING]
Once an invoice is issued, you can't edit it. If something is wrong, [cancel it](cancel-an-invoice.md) and issue a new one.
[/WARNING]

## The button is disabled

The customer's tax ID is missing. Add it to their profile and try again.
```

Text between `[!WARNING]` and `[/WARNING]` appears in a colored box that's hard to miss. There are [four other types of callout](../write/markdown.md#callouts).

## 3. Create the second page

The warning you just wrote links to a page about canceling invoices. Create that one too:

```bash
php artisan manual:make "invoices/Cancel an invoice"
```

Then replace its contents with this:

```md
---
description: What happens to the invoice and the payment.
---

# Cancel an invoice

You can cancel an invoice up to 24 hours after [issuing it](issue-an-invoice.md).
```

The red link is gone, and the *Previous* and *Next* buttons at the bottom of each page now include the new one.

## 4. Put the pages in order

The menu is sorted alphabetically, which puts *Cancel* before *Issue*. That's backwards for someone who is just learning. To change the order, start each file name with a number and a dot:

```
docs/manual
├── index.md
└── invoices/
    ├── 1.issue-an-invoice.md
    └── 2.cancel-an-invoice.md
```

Now *Issue* comes first. The numbers don't show up in the menu or in the URL, and the links you've already written still work.

## 5. Give the section its own page

For now, clicking "Invoices" only expands and collapses the menu. To give the section a page of its own, create `docs/manual/invoices/index.md` with just a title:

```md
# Invoices
```

Click "Invoices" in the menu. The page shows a card for each page in the section, with its title and description, and it stays up to date as you add more. Later, you can [write an introduction](../organize/sections.md#create-a-section-page) and [pick an icon and a color](../organize/sections.md#section-icon-and-color).

## 6. Link to the manual from your app

Help works best where the question comes up. In the Blade view for your orders screen, add a link to the matching page:

```blade
<a href="{{ route('manual.document', 'invoices/issue-an-invoice') }}">Need help?</a>
```

It works the other way around too: pages in the manual can [link to screens in your app](../write/links.md#link-to-a-screen-in-your-app).

## 7. Check everything before publishing

Finally, run the command that checks the entire manual:

```bash
php artisan manual:build
```

```
Manual build complete: 6 documents scanned, 6 visible, 6 cached pages, 6 search documents.
```

That's your four pages plus the two in the `guide` folder that came with the installation. If there were a broken link or a missing image, the command would tell you which file it's in.

The `guide` folder is full of Markdown examples you can copy. Delete it whenever you no longer need it.

## What's next?

You now know how to create, link, sort and check pages. Where you go from here depends on your manual:

- Want a home page with buttons and cards? Take a look at [blocks](../write/blocks.md#build-a-home-page).
- Need to show what your app looks like? Add some [images](../write/images.md).
- Is the number of pages growing? Group them into [sections](../organize/sections.md).
- Want it to match your brand? Set your [colors, fonts and logo](../style/appearance.md).
- Ready to go live? Move on to [Deployment](../publish/deploy.md).
