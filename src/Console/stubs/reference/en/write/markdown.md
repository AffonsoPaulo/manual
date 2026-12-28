---
title: Text, code and tables
description: Everything you can use in the text of a page, with examples to copy.
order: 1
key: write.markdown
---

# Text, code and tables

The pages are written in Markdown, the same format as the README files on GitHub. If you have written one, you know almost everything on this page. If not, copy the examples and change the text.

## The basics

A blank line separates paragraphs. The rest are simple marks around the text:

```md
Select **Issue invoice** and check the *total*. The file is called `invoice.pdf`.

- One item
- Another item

1. First step
2. Second step
```

This is the result:

Select **Issue invoice** and check the *total*. The file is called `invoice.pdf`.

- One item
- Another item

1. First step
2. Second step

A good convention is to use bold for what appears on the screen, such as the name of a button, and backticks for what the person types.

## Divide the page with titles

Start the page with a single `#`, which is its title. Use `##` for the parts and `###` for the divisions of a part:

```md
# Issue an invoice

## Before you start

## Issue

### Issue several at once
```

When the page has two parts or more, the table of contents "On this page" appears next to the text and follows the reading. It shows the titles from `##` to `####`.

Each title also has an address of its own. Move the mouse over one of them and select the `#` that appears to open that address, which you can send to someone. To point to a title from another page, see [Lead to a part of the page](links.md#lead-to-a-part-of-the-page).

## Highlight a warning

Some information cannot get lost in the middle of the text. Write a quote, with `>`, and start with the type of the callout:

```md
> [!WARNING]
> An issued invoice cannot be edited.
```

> [!WARNING]
> An issued invoice cannot be edited.

There are five types. Choose by what happens if the person does not read it:

> [!NOTE]
> `[!NOTE]`: useful information. Nothing goes wrong without it.

> [!TIP]
> `[!TIP]`: a better or faster way to do it.

> [!IMPORTANT]
> `[!IMPORTANT]`: without this, it does not work.

> [!WARNING]
> `[!WARNING]`: without this, the person may have a problem.

> [!CAUTION]
> `[!CAUTION]`: without this, the person may lose data or cause damage.

The type is always written in English, and the name appears in the language of the manual. A quote without a type is still an ordinary quote.

## Show code

Put the code between two lines with three backticks and write the language on the first one:

````md
```php
Invoice::issue($order);
```
````

```php
Invoice::issue($order);
```

The language sets the colors and appears at the top of the box, next to a button to copy. To show a text without colors, such as the output of a command, use `text`.

## Compare in a table

Tables are for comparing items with the same characteristics. Separate the columns with `|`:

```md
| Plan  | Price | Active |
| ----- | ----: | :----: |
| Basic |    10 |  yes   |
| Team  |    40 |  yes   |
```

| Plan  | Price | Active |
| ----- | ----: | :----: |
| Basic |    10 |  yes   |
| Team  |    40 |  yes   |

The colons on the second line align the column: to the right with `----:`, to the center with `:---:`. On small screens, a wide table scrolls sideways without taking the page with it.

## List tasks

For a checklist, start the items with `[ ]` or `[x]`:

```md
- [x] Customer registered
- [ ] Invoice issued
```

- [x] Customer registered
- [ ] Invoice issued

The boxes show what you wrote. Readers cannot check them.

## Use HTML or other features

If you write HTML in a page, it is removed. This is on purpose: a `<script>` tag in a file could run code in the browser of the readers. If only people you trust edit the manual, you can [allow HTML](../options/configuration.md#allow-html-in-the-pages).

For features Markdown does not have, such as footnotes, [add an extension](../options/configuration.md#add-features-to-markdown).
