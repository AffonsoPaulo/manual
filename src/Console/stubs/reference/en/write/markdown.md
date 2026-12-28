---
description: Everything you can use in the body of a page, with examples to copy.
order: 1
icon: type
---

# Text, code and tables

Pages are written in Markdown, the same format as README files on GitHub. If you've written a README before, you'll feel right at home. If not, copy the examples and replace the text.

## Basic formatting

Leave a blank line between paragraphs. To break a line without starting a new one, end it with `\`. For everything else, a few simple marks are enough:

```md
Click **Issue invoice** and check the *total*. The file is saved as `invoice.pdf`.

- One item
- Another item

1. First step
2. Second step
```

Here's the result:

Click **Issue invoice** and check the *total*. The file is saved as `invoice.pdf`.

- One item
- Another item

1. First step
2. Second step

A good rule of thumb is to use bold for things people see on the screen, such as button names, and backticks for things they type. Windows paths need backticks too, or some of the backslashes disappear.

## Headings

Every page starts with a single `#`, which is its title. Use `##` for the main parts and `###` for anything inside them. Leave a space after the `#`, as well as after the `-` and the `1.` of a list:

```md
# Issue an invoice

## Before you start

## Issue the invoice

### Issue several invoices at once
```

Once a page has two or more parts, it gets an "On this page" outline that follows along as people read. It sits next to the text, or becomes a menu at the top on smaller screens. The outline includes headings from `##` to `####`.

For step-by-step instructions, number the parts: `## 1. Install the package`, `## 2. Create a page`. With two or more, each number becomes a marker beside the text, as in [Your first manual](../create/first-manual.md).

Every heading has its own link. Hover over it and click the `#` to open that link, which you can copy and share. To use it on another page of the manual, see [Link to part of a page](links.md#link-to-part-of-a-page).

## Callouts

When people really shouldn't miss something, put it between `[!WARNING]` and `[/WARNING]`:

```md
[!WARNING]
Once an invoice is issued, you can't edit it.
[/WARNING]
```

[!WARNING]
Once an invoice is issued, you can't edit it.
[/WARNING]

There are five types. To choose one, think about what happens if someone skips it:

[!NOTE]
`[!NOTE]`: useful to know, but they'll be fine without it.
[/NOTE]

[!TIP]
`[!TIP]`: a better or faster way to do the same thing.
[/TIP]

[!IMPORTANT]
`[!IMPORTANT]`: it won't work without this.
[/IMPORTANT]

[!WARNING]
`[!WARNING]`: ignoring this could cause a problem.
[/WARNING]

[!CAUTION]
`[!CAUTION]`: ignoring this could cause data loss or serious damage.
[/CAUTION]

The type is always written in English, but the callout's title appears in the language of the manual. For a title of your own, write `[!WARNING title="No going back"]`. You can use lists, code and links inside a callout. GitHub's syntax, `> [!WARNING]`, works too, but without a title of its own.

## Code blocks

Put your code between two lines of three backticks and name the language on the first one:

````md
```php
Invoice::issue($order);
```
````

```php
Invoice::issue($order);
```

The language sets the syntax highlighting and appears at the top of the block, next to the copy button. Without a language, or with `text`, the code appears without colors, which suits the output of a command.

If a line doesn't fit, the block gets a scroll bar and a button that turns on line wrapping. To have the lines wrapped from the start, add `wrap` after the language:

````md
```bash wrap
php artisan manual:make "invoices/Issue an invoice" --order 1 --description "From the order to the invoice in your customer's inbox." --key invoices.issue
```
````

Wrapped lines are indented so they don't look like a new command, and the added line breaks aren't included when someone copies the code. To change this for the whole manual, see [Content wider than the page](../style/layout.md#content-wider-than-the-page).

To draw attention to certain lines, list their numbers in `mark`:

````md
```php mark="2,4-5"
$invoice = Invoice::issue($order);
$invoice->send();

Log::info('Invoice sent.');
return $invoice;
```
````

```php mark="2,4-5"
$invoice = Invoice::issue($order);
$invoice->send();

Log::info('Invoice sent.');
return $invoice;
```

## Code tabs

Tabs come in handy when there's more than one way to do something, or when several snippets form a short sequence. Name each block with `tab` and place them one after another:

````md
```bash tab="Install"
composer require affonsopaulo/manual
php artisan manual:init
```

```bash tab="Create a page"
php artisan manual:make "Getting started"
```

```bash tab="Check"
php artisan manual:build
```
````

Here's the result:

```bash tab="Install"
composer require affonsopaulo/manual
php artisan manual:init
```

```bash tab="Create a page"
php artisan manual:make "Getting started"
```

```bash tab="Check"
php artisan manual:build
```

Any text between two blocks splits them into separate groups. A single block with `tab` doesn't become a tab: the name simply replaces the language at the top, which is handy for showing a file name.

To put text and images in tabs, use the [`[!TABS]`](blocks.md#content-tabs) block.

When someone picks a tab, every other group with a tab of the same name switches along with it. Try changing the package manager here:

```bash tab="npm"
npm install
npm run build
```

```bash tab="pnpm"
pnpm install
pnpm build
```

```bash tab="yarn"
yarn install
yarn build
```

This group follows along:

```bash tab="npm"
npm run dev
```

```bash tab="pnpm"
pnpm dev
```

```bash tab="yarn"
yarn dev
```

The copy button only copies the open tab. Search covers all of them, and when the page is printed, they appear one below the other.

## Tables

Tables work well for comparing things that share the same properties. Separate the columns with `|`:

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

The second row, with the dashes, is required, and so is a blank line after the table. The colons in it set the alignment: `----:` aligns a column to the right and `:----:` centers it. To write a `|` inside a cell, even in code, use `\|`. If a table is too wide for the page, only the table scrolls. You can also [let it take up more room](../style/layout.md#content-wider-than-the-page).

## Task lists

To make a checklist, start each item with `[ ]` or `[x]`:

```md
- [x] Customer added
- [ ] Invoice issued
```

- [x] Customer added
- [ ] Invoice issued

The checkboxes are just for show. Readers can't check them off.

## HTML and other features

For security reasons, any HTML in your pages is removed. A `<script>` tag, for instance, could run code in your readers' browsers. The same happens to any word between `<` and `>`, such as `<name>`. To show it, put it between backticks or write `\<name>`. If only people you trust edit the manual, you can [allow HTML](../options/configuration.md#allow-html-in-pages).

You don't need HTML for buttons, cards or page headers, because there are [blocks](blocks.md) for those. For features such as footnotes, [add a Markdown extension](../options/configuration.md#add-markdown-extensions).
