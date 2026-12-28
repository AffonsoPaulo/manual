---
description: Group pages into folders and choose the order they appear in.
order: 1
icon: list-tree
---

# Menu and sections

The menu mirrors your folder structure. There's no list of pages to maintain: create, move or delete a file and the menu updates itself.

## Create a section

Create a folder and put some pages in it:

```
docs/manual
├── index.md
├── customers/
│   └── add-a-customer.md
└── invoices/
    ├── cancel-an-invoice.md
    └── issue-an-invoice.md
```

The menu now has two sections, "Customers" and "Invoices", which people can expand and collapse. The name comes from the folder: `accounts-payable`, for example, becomes "Accounts Payable". To write it your own way, create a section page, as shown below.

Sections can be nested. If you create `customers/documents/`, "Documents" appears inside "Customers".

## Create a section page

Until a section has its own page, clicking its name only expands and collapses the menu. To create that page, add an `index.md` file to the folder. A title is all it needs:

```md
# Invoices and receipts
```

The page shows a card for each item in the section, with its title and description, and keeps itself up to date. Its title also becomes the section's name in the menu.

Cards alone don't tell newcomers much, though. It's better to write an introduction that explains what the section covers and where to start. Once the file has text, the cards are no longer added automatically. Place them wherever you want with `[!CARDS from=pages]`:

```md
---
description: Issue, cancel and look up invoices.
---

# Invoices and receipts

Learn how to issue an invoice, fix mistakes and look up old ones. If you're new here, start with [Issue an invoice](issue-an-invoice.md).

## In this section
[!CARDS from=pages]
```

The `index.md` at the root is your manual's home page, and it can have [a header, buttons and cards](../write/blocks.md#build-a-home-page). If you don't have one, the manual opens on the first page in the menu.

## Section icon and color

An icon and a color help people keep their bearings. Set them at the top of the section's `index.md`:

```md
---
icon: receipt
color: teal
---

# Invoices and receipts
```

The icon appears in the menu, on cards and in search results. Use the name of any [Lucide icon](https://lucide.dev/icons).

The color is used for the icon, the active menu item and the section's pages. These come ready to use, with a shade for each theme:

`violet`, `teal`, `pink`, `orange`, `green` and `slate`.

If none of them fits, use your exact brand color. You can write it as hex, `rgb()`, `hsl()` or `oklch()`:

```yaml
color: "#0f766e"
```

[!WARNING]
Always put hex values in quotes. Without them, YAML treats the `#` as the start of a comment, and the color is ignored.
[/WARNING]

If you give a single color, the manual makes it lighter or darker in each theme when needed, so that text stays readable. To choose both shades yourself, put the light theme's first and the dark theme's second. They're used exactly as you wrote them:

```yaml
color: ["#0f766e", "#2dd4bf"]
```

Using the same color in several sections? [Give it a name](../style/appearance.md#named-colors) in the configuration file.

Sections without a `color` use the manual's main color. The same happens if the value isn't valid, and `manual:build` warns you about it.

If you'd rather have a single color throughout, turn section colors off in the configuration file:

```php
'section_colors' => false,
```

## Restrict a section

To show a section only to certain people, set `middleware` in its `index.md`:

```yaml
middleware: auth
```

People without access won't come across it in the menu or in search. See the options in [Access control](../connect/access.md#restrict-a-section).

## Page order

Pages are sorted alphabetically by default, with "Step 2" before "Step 10". To set your own order, start the names with a number and a dot:

```
docs/manual
├── index.md
├── 1.invoices/
│   ├── index.md
│   ├── 1.issue-an-invoice.md
│   └── 2.cancel-an-invoice.md
└── 2.customers/
    └── add-a-customer.md
```

"Invoices" now comes before "Customers". The numbers don't appear in the menu or the URL: `1.issue-an-invoice.md` is still at `/manual/invoices/issue-an-invoice`. You can renumber your files at any time, because [links ignore the numbers too](../write/links.md#link-to-another-page).

If you'd rather not rename files, set `order` at the top of the page or, for a section, in its `index.md`:

```md
---
order: 1
---

# Invoices and receipts
```

`order` takes priority over the number in the file name. Items with a position come first, followed by everything else in alphabetical order.

[!NOTE]
The number can have as many digits as you like. Leading zeros are optional: `01.` and `1.` are the same position, but `01.` also keeps your files in order in places that list them alphabetically, such as GitHub.

Without the dot, a number is just part of the name, so `404-error.md` and `2024-report.md` aren't affected.
[/NOTE]

## Reading order

The *Previous* and *Next* buttons at the bottom of each page follow the menu and carry on from one section to the next. People can read your manual from start to finish, like a course, so it's worth planning the order with that in mind. [Hidden pages](../write/page-settings.md#hide-a-page) are skipped.

## Tips for choosing names

- Name sections after what people are looking for, such as "Invoices" and "Customers", not after the modules in your code.
- Cover one task per page, and title it with the words someone would search for: "Cancel an invoice" rather than "Cancellation module".
- Give every page a [`description`](../write/page-settings.md#description). Without one, its card shows only the title.
