---
description: Build a home page and add cards, buttons and more to any page.
order: 4
icon: layout-template
---

# Blocks

Blocks add things that Markdown doesn't have, such as cards, buttons and page headers. Most blocks start with `[!NAME]` and end with `[/NAME]`:

```md
## Read next
[!CARDS columns=2]
- [Images](images.md)
- [!ICON github] [Project on GitHub](https://github.com/) Report a problem.
[/CARDS]
```

## Read next
[!CARDS columns=2]
- [Images](images.md)
- [!ICON github] [Project on GitHub](https://github.com/) Report a problem.
[/CARDS]

Blocks work on any page and appear in the order you write them. Repeat them and mix them with text as much as you like.

## Syntax

There are only three rules:

- **Blocks with content** have an opening and a closing tag, each on its own line: `[!CARDS]` and `[/CARDS]`.
- **Blocks without content** take up a single line, like `[!CONTINUE]` and `[!CARDS from=sections]`.
- **Link markers** go in front of a link and only affect that link, like `[!BUTTON]` and `[!ICON github]`.

Options go inside the square brackets, as in `[!CARDS columns=2]`. If a value contains spaces, put it in double quotes. For quotes inside the value, use curly ones: `title="Is “free” shipping free?"`. If you misspell a name or forget to close a block while `APP_DEBUG` is on, a warning at the top of the page tells you the line and, whenever possible, how to fix it.

## Page header

`[!HERO]` creates an eye-catching area at the top of a page, with the first paragraph in larger text. Anything inside `[!ASIDE]` goes in a side column, and the rest stays with the text:

```md
[!HERO]
# How can we help?

Find step-by-step instructions for every task.

[!BUTTON] [Get started](../create/installation.md)
[!BUTTON outline] [Learn about links](links.md)

[!ASIDE]
![A page of the manual](@image/home-page.webp)
[/ASIDE]
[/HERO]
```

[!HERO]
## How can we help?

Find step-by-step instructions for every task.

[!BUTTON] [Get started](../create/installation.md)
[!BUTTON outline] [Learn about links](links.md)

[!ASIDE]
![A page of the manual](@image/home-page.webp)
[/ASIDE]
[/HERO]

`[!ASIDE]` can hold an image, code tabs or text. Without it, the header has a single column. To put it on the left, write it before the title. On phones, the columns stack in the order they appear in the file.

## Buttons

Put `[!BUTTON]` in front of a link to turn it into a button. Buttons on consecutive lines sit side by side:

```md
[!BUTTON] [Install](../create/installation.md)
[!BUTTON outline] [Follow the tutorial](../create/first-manual.md)
```

[!BUTTON] [Install](../create/installation.md)
[!BUTTON outline] [Follow the tutorial](../create/first-manual.md)

## Collapsible answers

`[!DETAILS]` shows only a title until someone clicks it. It's great for FAQs, and for details that not everyone needs:

```md
[!DETAILS title="The customer didn't get the invoice"]
Ask them to check their spam folder. If it isn't there, [send it again](links.md).
[/DETAILS]

[!DETAILS title="The total is wrong"]
Cancel the invoice and issue a new one. You can't change the total afterwards.
[/DETAILS]
```

[!DETAILS title="The customer didn't get the invoice"]
Ask them to check their spam folder. If it isn't there, [send it again](links.md).
[/DETAILS]

[!DETAILS title="The total is wrong"]
Cancel the invoice and issue a new one. You can't change the total afterwards.
[/DETAILS]

Search looks inside these blocks, and a link to a heading in one of them opens it. When the page is printed, they're all open.

## Content tabs

If the instructions depend on the reader's system, plan or role, put each version in its own tab:

```md
[!TABS]
[!TAB title="Windows"]
1. Open the installer you downloaded.
2. Click **Next** until it's done.
[/TAB]
[!TAB title="macOS"]
Drag the app to your **Applications** folder.
[/TAB]
[/TABS]
```

[!TABS]
[!TAB title="Windows"]
1. Open the installer you downloaded.
2. Click **Next** until it's done.
[/TAB]
[!TAB title="macOS"]
Drag the app to your **Applications** folder.
[/TAB]
[/TABS]

Picking a tab also switches every other group that has a tab of the same name, even on other pages. If all you have is one code block per tab, [`tab` on the code block itself](markdown.md#code-tabs) is shorter.

## Videos

Give the URL of the video, and a title that says what it shows:

```md
[!VIDEO url="https://www.youtube.com/watch?v=…" title="How to issue an invoice"]
```

This works with YouTube, Vimeo and `.mp4`, `.webm`, `.ogv`, `.mov` and `.m4v` files. Put your own files in the [`_files`](links.md#files-to-download) folder and use `url="@file/issue.mp4"`, or use the path to a file in your `public` folder, such as `/videos/issue.mp4`. YouTube videos are loaded from its cookie-free address.

[!NOTE]
If your app sets a Content Security Policy, allow `https://www.youtube-nocookie.com` and `https://player.vimeo.com` in `frame-src`.
[/NOTE]

## Reuse text on several pages

Rather than pasting the same warning into ten pages, save it once in the manual's `_includes` folder, for example as `docs/manual/_includes/backup.md`:

```md
[!WARNING]
Make a backup before you continue.
[/WARNING]
```

Then use `[!INCLUDE]` wherever it should appear:

```md
[!INCLUDE file="backup.md"]
```

The text becomes part of the page, just as if you'd written it there: headings, blocks, search and all. That also means its links start from the page that includes it. For links that work from any folder, start the path with a `/`, as in `/invoices/index.md`.

If the file doesn't exist, the page is taken down until you fix the name. Files in this folder never become pages. In [multilingual manuals](../organize/languages.md), each language can have its own `_includes` folder. Anything that isn't there comes from the `_includes` folder at the root, which all languages share.

## Card images

To show an image instead of the icon, put it in front of the link:

```md
[!CARDS]
- ![](@image/store.webp) [Store](https://example.com) See the plans.
[/CARDS]
```

## Automatic cards

With `from=sections`, you get a card for every section in the menu without having to write the list:

```md
[!CARDS from=sections columns=2 only="write,publish"]
```

[!CARDS from=sections columns=2 only="write,publish"]

Each card takes its name, description, icon and color from the section's `index.md`, and the cards follow the order of the menu:

```yaml
---
title: Invoices
description: Issue, cancel and look up invoices.
icon: receipt
color: teal
order: 1
---
```

Without `only`, every section is shown. To leave one out, use `except=invoices`. On a section page, `from=pages` shows the pages in that section.

## Build a home page

Your home page is the `index.md` at the root of the manual. With `layout: home`, it takes up the full width and has no outline:

```md
---
title: Help center
layout: home
---

[!HERO align=center]
# How can we help?

Find step-by-step instructions for every task.
[/HERO]

[!CONTINUE]

## What would you like to do?
[!CARDS from=sections]

## Didn't find what you need?

Get in touch with support.
```

Without `layout: home`, `index.md` looks like any other page.

## All blocks

| Block | What it shows | Options |
|---|---|---|
| `[!HERO]` | An eye-catching area at the top of the page | `align=center` |
| `[!ASIDE]` | A column next to the text, inside `[!HERO]` | None |
| `[!CARDS]` | A card for each link in the list | `columns`, `icons`, `descriptions` |
| `[!CARDS from=sections]` | A card for each section | Same as `[!CARDS]`, plus `only` and `except` |
| `[!CARDS from=pages]` | A card for each page in the same section | Same as `[!CARDS]` |
| `[!CARDS from=recent]` | The pages with the latest `updated` dates, or `published` without one. Shows 3 unless you set a `limit` | Same as `[!CARDS]`, plus `limit` |
| `[!CONTINUE]` | The last page the reader opened | `title`, `icons`, `descriptions` |
| `[!NOTE]`, `[!TIP]`, `[!IMPORTANT]`, `[!WARNING]`, `[!CAUTION]` | [Callouts](markdown.md#callouts) | `title` |
| `[!DETAILS]` | A title that [opens and closes](#collapsible-answers) its content | `title` |
| `[!TABS]` and `[!TAB]` | [Content tabs](#content-tabs) | `title`, on `[!TAB]` |
| `[!VIDEO]` | A [video](#videos) | `url`, `title` |
| `[!INCLUDE]` | The [text of another file](#reuse-text-on-several-pages) | `file` |

To hide the icons or descriptions on cards, use `icons=false` or `descriptions=false`.

## Create your own block

You can add your own blocks with a Blade view. For a `[!CONTACT]` block, create `resources/views/vendor/manual/blocks/contact.blade.php`. The view receives the formatted text in `$content` and the options in `$options`:

```blade
<div class="contact">
    <h2>{{ $options['title'] ?? 'Contact us' }}</h2>
    {{ $content }}
</div>
```

To change one of the built-in blocks, create a file with its name, such as `cards.blade.php`. After creating or editing a block's view, run [`manual:clear`](../publish/cache.md#when-to-clear-the-cache).
