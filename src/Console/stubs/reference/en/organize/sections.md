---
title: Menu and sections
description: Group the pages in folders and choose the order in which they appear.
order: 1
key: organize.sections
---

# Menu and sections

The menu of the manual is your folder of files. There is no list of pages to maintain: when you create, move or delete a file, the menu changes with it.

## Create a section

Create a folder and put pages in it:

```
docs/manual
├── index.md
├── invoices/
│   ├── cancel-an-invoice.md
│   └── issue-an-invoice.md
└── customers/
    └── register-a-customer.md
```

The menu now has the sections "Customers" and "Invoices", which open and close. The name comes from the folder: `terms-of-use` appears as "Terms Of Use". The next part shows how to write another one.

A section can have others inside. Create `customers/documents/`, and "Documents" appears inside "Customers".

## Give the section a page

With nothing else, selecting a section only opens the list in the menu. To give it a page, create an `index.md` file in the folder. You can write only a title:

```md
# Sales invoices
```

The page lists everything in the section, with the descriptions, and updates by itself. The title also becomes the name of the section in the menu. This is how you write "Terms of use", or a name with accents.

If you prefer an introduction of your own, write the text after the title. The page then shows your text instead of the list.

The `index.md` at the root is the home page of the manual. If it does not exist, the manual opens on the first page of the menu.

## Choose the order

By default, the order is alphabetical, with "Step 2" before "Step 10". To choose yours, start the names with a number and a dot:

```
docs/manual
├── index.md
├── 1.invoices/
│   ├── index.md
│   ├── 1.issue-an-invoice.md
│   └── 2.cancel-an-invoice.md
└── 2.customers/
    └── register-a-customer.md
```

"Invoices" now comes before "Customers". The numbers do not appear in the menu or in the address: `1.issue-an-invoice.md` is still at `/manual/invoices/issue-an-invoice`. You can renumber whenever you want, because [the links ignore them too](../write/links.md#lead-to-another-page).

If you do not want to rename the files, set `order` at the top of the page. For a section, set it in its `index.md`:

```md
---
order: 1
---

# Sales invoices
```

`order` counts more than the number in the name. The pages with a position come first, and the others follow in alphabetical order.

> [!NOTE]
> The number can have any number of digits. Without the dot it is part of the name, so `2024-report.md` and `404-error.md` stay as they are.

## Choose a color for a section

Set `color` in the `index.md` of the section. The names `violet`, `teal`, `pink`, `orange`, `green` and `slate` are ready to use, and you can add yours:

```php
'section_colors' => true,
'theme' => [
    'colors' => ['finance' => ['#0f766e', '#2dd4bf']],
],
```

## Guide the reading

At the foot of each page, the *Previous* and *Next* links follow the order of the menu and go from one section to the next. Someone who is learning can read the manual from beginning to end, so think of the order as that of a course. [Hidden](../write/page-settings.md#hide-a-page) pages are skipped.

## Choose good names

Some ideas that usually work:

- Name the sections after what people want to do, such as "Invoices" and "Customers", and not after the modules of the code.
- Cover one task per page, with the title someone would search for: "Cancel an invoice", and not "Cancellation module".
- Write a [`description`](../write/page-settings.md#summarize-the-page) on every page. It is what makes the lists of the sections useful.
