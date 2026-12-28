---
title: Appearance
description: Logo, colors, fonts, measures and your own styles and scripts.
order: 1
key: customizing.appearance
---

# Appearance

Start with the configuration, which survives package updates. [Publish it](../reference/configuration.md) and change `theme`:

```php
'theme' => [
    'logo' => 'img/logo.svg',
    'tokens' => [
        'accent' => ['#0f766e', '#2dd4bf'],
        'font' => 'Inter, sans-serif',
        'content-max' => '800px',
    ],
],
```

The logo is a path inside `public/` or a full URL. In `tokens`, a pair holds the light and the dark value. The default values are at the top of `layout.css`, in the package.

## A long title

The sidebar shows the whole `site_title`, and the top bar of small screens cuts it. If the title is long, set an acronym or a short name for both:

```php
'site_title' => 'Department of Education and Culture',
'site_short_title' => 'DEC',
```

The browser tab keeps the full title, which also appears when the mouse is over the short one and is read by screen readers.

## Tokens

| Token | Used for |
|---|---|
| `accent`, `on-accent` | Links, active items and buttons, and the text over them. `accent-strong` and `accent-subtle` follow it |
| `bg`, `surface`, `surface-hover` | Page, sidebar and hovered items |
| `text`, `muted`, `subtle`, `border` | Texts, from strongest to weakest, and lines |
| `code-bg`, `code-text`, `code-border`, `inline-code-bg` | Code |
| `note`, `tip`, `important`, `warning`, `caution` | Callouts |
| `font`, `font-heading`, `font-mono` | Texts, titles and code |
| `sidebar-w`, `toc-w`, `content-max`, `topbar-h`, `radius` | Measures |

> [!NOTE]
> A font that is not installed on the computer of the reader must be loaded by a stylesheet of yours. The colors of highlighted code suit a dark `code-bg`: for a light one, replace `manual.css` too.

## Light and dark

By default the manual follows the system, and a button lets readers switch. Set `theme.mode` to `light` or `dark` to choose where they start, and `theme.toggle` to `false` to remove the button.

## Your own CSS and JavaScript

These files are loaded after the ones of the package. Paths are relative to `public/`:

```php
'assets' => [
    'css' => ['css/manual.css'],
    'js' => ['js/manual.js'],
],
```

The classes of the package start with `manual-`. For example, to hide the shortcut hint in the search box:

```css
.manual-search-kbd { display: none; }
```

Set `assets.enabled` to `false` to remove every bundled style and script and start from nothing.

To edit the bundled files, publish them to `public/vendor/manual`. **Keep only the ones you change**, so the others keep following the package. The exception is `fonts.css`, which needs the `fonts` folder next to it:

```bash
php artisan vendor:publish --tag=manual-assets
```

The bundled interface supports Chrome and Edge 123, Firefox 121, Safari 17.5 and later.
