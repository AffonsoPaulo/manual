---
description: 'Set each page''s description, menu position, URL and visibility.'
order: 5
icon: settings-2
---

# Page settings

A page needs nothing but text. When you want to adjust something, such as its position in the menu, add a settings block at the top of the file, between two `---` lines:

```md
---
description: From the order to the invoice in your customer's inbox.
order: 1
---

# Issue an invoice
```

This block is known as *front matter*. It's written in YAML and has to be the very first thing in the file. Every field is optional, and most pages only need a `description`.

## Description

Use `description` for a sentence that helps people tell whether they're on the right page:

```yaml
description: From the order to the invoice in your customer's inbox.
```

It appears below the title, on cards, in the manual's search results and in search engines like Google. If you only fill in one field, make it this one.

## Dates

To let readers know how current a page is, add the date it was published and the date it was last updated:

```yaml
published: 2026-03-12
updated: 2026-12-03
```

The dates appear below the description, formatted for the language of the page. In the file, always write them as year, month and day. Both fields are optional, and you can use one without the other. If the two dates are the same, only the published date is shown.

## Card icon or image

A section page shows a card for each of its pages. A card can have an icon (`icon: download`), an image (`image: installation.svg`) or just text.

```yaml
icon: download
```

[!CARDS columns=2]
- [!ICON download] [](../create/installation.md)
[/CARDS]

To use an image instead of the icon:

```yaml
image: installation.svg
```

For `icon`, use the name of a [Lucide icon](https://lucide.dev/icons). For `image`, use a file from the `_images` folder. If you set both, the image wins. To keep the cards the same height, use the same option for every page in a section.

## Short title for the menu

The menu uses the page's title. If it's too long, set a shorter one with `title`:

```md
---
title: Issue
---

# Issue an invoice to a customer
```

The menu, breadcrumbs, search and browser tab will now say "Issue". The page itself shows both, with the `title` at the top and the heading from the text right below it.

If a page has neither a `title` nor a `#` heading, the file name is used.

## Position in the menu

Set `order` to a whole number. Lower numbers come first:

```yaml
order: 1
```

You can also sort pages by file name, which is usually more convenient. Both options are covered in [Page order](../organize/sections.md#page-order).

## Hide a page

Use `hidden` for pages that should only be reached through a direct link:

```yaml
hidden: true
```

The page disappears from the menu, cards, search and the *Previous* and *Next* buttons, but its URL still works. To show it again, set the field to `false` or delete the line.

In a folder's `index.md`, `hidden` applies only to that page. To hide the whole section, use it on every page.

[!CAUTION]
Hiding a page doesn't protect it. Anyone with the URL can still open it. To restrict your content, choose [who can read it](#who-can-read-it).
[/CAUTION]

## Drafts

While you're still working on a page, set `draft`:

```yaml
draft: true
```

While `APP_DEBUG` is on, it works like any other page, with a notice at the top. In production, it's as if the file weren't there: its URL says *Page not found*. That lets you commit a page before it's finished. To publish it, delete the line.

In multilingual manuals, a draft translation gives way to the page in the other language until it's ready.

## Who can read it

To restrict a page, use `middleware`, just as you would on a Laravel route:

```yaml
middleware: [auth, can:read-invoices]
```

In a folder's `index.md`, the rule covers the whole section. [Access control](../connect/access.md) explains how it works.

## URL

A page's URL comes from its file name and folders. Two fields let you change it:

```yaml
slug: new             # changes only the last part: /manual/invoices/new
url: help/invoices    # changes the whole path: /manual/help/invoices
```

Use one or the other, never both. If the page used to have a different URL, put it in [`redirect_from`](../organize/addresses.md#change-a-url-without-losing-old-links), and anyone who follows the old one ends up in the right place. [Page URLs](../organize/addresses.md) explains when each one is useful.

## Permanent key

A `key` identifies a page no matter where its file is:

```yaml
key: invoices.issue
```

Links written with [`doc('invoices.issue')`](links.md#links-that-dont-depend-on-the-file-path) will never break. Each key belongs to a single page, or to a page and its [translations](../organize/languages.md).

## Page buttons

Every page has buttons to copy it as Markdown, copy its link and, if you've set the [edit URL](../connect/links.md#edit-this-page-button), edit it. To choose which ones appear on a particular page, use `page_actions`:

```yaml
page_actions: [link]
```

The options are `markdown`, `link` and `edit`. Use `[]` to hide them all. To change the entire manual at once, use the [configuration file](../style/layout.md#page-buttons).

## Set everything when you create the page

`manual:make` accepts the most common fields as options, so you don't have to remember the syntax:

```bash
php artisan manual:make "invoices/Issue an invoice" --order=1 --description="From the order to the invoice in your customer's inbox."
```

The full list is in [Commands](../options/commands.md#create-a-page).

## Page errors

If a value is invalid, only that page goes down. The rest of the manual keeps working. In its place, readers see an error screen which, while `APP_DEBUG` is on, shows the file and the reason. `manual:build` lists every page with an error and fails.

The usual suspect is a missing space after the colon:

```yaml
order:1    # wrong
order: 1   # right
```

In `title` and `description` you can write freely, even with a colon, a `#` or a quoted word at the start. In the other fields, text with a colon or a `#` needs quotes.

Also check that:

- `order` is a whole number;
- `hidden` and `draft` are `true` or `false`;
- dates have a year, month and day;
- `middleware` is in lowercase and has a value;
- `slug`, `url` and `key` aren't empty;
- `slug` doesn't contain a `/`. To change the whole path, use `url`;
- `url` is only a path, such as `help/invoices`, and not `https://…`;
- dates and decimal numbers in `redirect_from` are in quotes;
- the files used in `[!INCLUDE]` exist;
- the file is under 1 MB and isn't a symbolic link to somewhere outside the manual's folder.

A misspelled name, such as `titel` instead of `title`, doesn't take the page down, but the field does nothing. When that happens, and `APP_DEBUG` is on, a warning at the top of the page tells you the right name. The exception is `middleware`: misspelling it takes the page down, so that it's never open by mistake.

## All fields

| Field | Accepted values | What it's for |
|---|---|---|
| `title` | Text | [Short title for the menu](#short-title-for-the-menu) |
| `description` | Text | [Description](#description) |
| `published`, `updated` | A date, such as `2026-12-03` | [Dates](#dates) |
| `order` | Whole number | [Position in the menu](#position-in-the-menu) |
| `hidden` | `true` or `false` | [Hide the page](#hide-a-page) |
| `draft` | `true` or `false` | [Drafts](#drafts) |
| `middleware` | Name or list of middleware | [Who can read it](#who-can-read-it) |
| `slug`, `url` | Text | [URL](#url) |
| `redirect_from` | An old URL or a list of them | [Change a URL without losing old links](../organize/addresses.md#change-a-url-without-losing-old-links) |
| `key` | Text | [Permanent key](#permanent-key) |
| `icon` | Icon name | Icon for the [card](#card-icon-or-image) or the [section](../organize/sections.md#section-icon-and-color) |
| `image` | A file in the `_images` folder | Image for the [card](#card-icon-or-image) |
| `page_actions` | A list with `markdown`, `link` and `edit` | [Page buttons](#page-buttons) |
| `color` | A name, such as `teal`; hex, `rgb()`, `hsl()` or `oklch()`; or a list with the light and dark colors | [Section color](../organize/sections.md#section-icon-and-color). Only in a folder's `index.md` |
| `layout` | `home` | [Home page](blocks.md#build-a-home-page). Only in the root `index.md` |
