---
description: Choose the header, page width and buttons, and what happens to wide code and tables.
order: 2
icon: panel-left
---

# Layout

The options on this page live in `config/manual.php` and control how things are arranged on the screen.

## Header

By default, the manual's name sits at the top of the menu, and search goes in a bar above the content. If you'd rather have a single bar across the whole screen, use `bar`:

```php
'header' => 'bar',
```

The default is `split`.

## Page width

By default, the menu sits against the edge of the screen and the content fills the remaining space, up to a comfortable reading width. To center everything and make the text narrower, use `centered`:

```php
'layout' => 'centered',
```

The default is `wide`. Readers can switch between the two in the reading settings, under the gear button.

## Social links

To show your social profiles, add their URLs to `social`:

```php
'social' => [
    'github' => 'https://github.com/your-account',
    'linkedin' => 'https://www.linkedin.com/company/your-company',
],
```

The icons appear at the right end of the top bar, before the language menu, in the order you listed them. The links open in a new tab. On small screens, the icons move to the bottom of the menu. If `social` is empty, nothing is shown.

You can use `github`, `linkedin`, `instagram`, `x`, `youtube` and `facebook`.

For any other link, such as your blog, set the name, icon and URL yourself:

```php
'social' => [
    'github' => 'https://github.com/your-account',
    [
        'label' => 'Blog',
        'icon' => '@media/blog.svg',
        'url' => 'https://example.com/blog',
    ],
],
```

`icon` is an SVG file in the `_media` folder or, without the `@media/`, one you already have in `public/`. It's shown in the same color as the other icons, in both light and dark themes. The name appears on hover, and screen readers read it aloud.

If you'd rather have the icons next to the search box, change their position:

```php
'social_position' => 'search',
```

This only works with the `split` header.

## Page buttons

Each page can have up to three buttons. They sit beside the text, below the outline, and again at the end of the page. Choose which ones to show with `page_actions`:

```php
'page_actions' => ['markdown', 'link', 'edit'],
```

| Button | What it does |
|---|---|
| `markdown` | Copies the page as Markdown |
| `link` | Copies a link to the page |
| `edit` | Opens the file for editing. Only appears if you've set the [edit URL](../connect/links.md#edit-this-page-button) |

All three are shown by default. Use `[]` to hide them all. You can also [choose the buttons for a single page](../write/page-settings.md#page-buttons).

## Content wider than the page

Lines of code and tables can be wider than the text. You decide what happens to each:

```php
'code_overflow' => 'scroll',
'table_overflow' => 'wide',
```

| Value | What happens | Works with |
|---|---|---|
| `scroll` | The block gets a scroll bar. This is the default | Code and tables |
| `wrap` | Long lines continue on the next line | Code |
| `wide` | The block extends into the empty space beside the text. If it still doesn't fit, it gets a scroll bar | Code and tables |

To wrap the lines of a single block, add [`wrap`](../write/markdown.md#code-blocks) to it. Readers can also turn wrapping on and off with a button on the block itself.

## Animations

The menu, theme switch and dialogs have short animations. To turn them off:

```php
'animations' => false,
```

People who have asked their system to reduce motion never see the animations, whatever this is set to.

## Reader preferences

Your configuration decides how the manual looks the first time someone opens it. At the top, each reader can choose a theme and use the gear button to change the text size and page width. They can also hide the menu to make more room for the text. These preferences are saved in the browser.

There are keyboard shortcuts too:

| Shortcut | What it does |
|---|---|
| `Ctrl + K` or `/` | Opens search. On a Mac, `⌘ + K` |
| `Ctrl + Enter` | In search, opens the result in another tab. On a Mac, `⌘ + Enter` |
| `←` and `→` | Go to the previous or next page |
| `?` | Shows the list of shortcuts |
| `Esc` | Closes whatever is open |

Single-key shortcuts can be turned off from the list of shortcuts.
