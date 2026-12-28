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

The logo is a path inside `public/` or a full URL. In `tokens`, a pair holds the light and the dark value.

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

These are all of them, with the default values. Set only the ones you want to change:

```php
'tokens' => [
    'accent'         => ['#2563eb', '#7aa2ff'],
    'accent-strong'  => 'color-mix(in oklab, var(--accent), var(--text) 25%)',
    'accent-subtle'  => 'color-mix(in srgb, var(--accent) 9%, var(--bg))',
    'on-accent'      => ['#ffffff', '#0b1120'],
    'bg'             => ['#ffffff', '#0f1420'],
    'surface'        => ['#f8f9fb', '#151b29'],
    'surface-hover'  => ['#eef0f4', '#1e2637'],
    'text'           => ['#111827', '#e5e9f0'],
    'muted'          => ['#4b5563', '#a9b3c4'],
    'subtle'         => ['#646c7a', '#8d98ab'],
    'border'         => ['#e2e5ea', '#283246'],
    'code-bg'        => ['#0d1117', '#0a0e17'],
    'code-text'      => '#abb2bf',
    'code-border'    => ['#0d1117', '#283246'],
    'inline-code-bg' => ['#f1f3f6', '#1e2637'],
    'note'           => ['#1d4ed8', '#7aa2ff'],
    'tip'            => ['#047857', '#4ade9f'],
    'important'      => ['#6d28d9', '#b79cff'],
    'warning'        => ['#92400e', '#fbbf4d'],
    'caution'        => ['#b91c1c', '#ff8f8f'],
    'font'           => "'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif",
    'font-heading'   => "'Outfit', system-ui, -apple-system, 'Segoe UI', sans-serif",
    'font-mono'      => "'JetBrains Mono', 'Cascadia Code', Consolas, monospace",
    'sidebar-w'      => '272px',
    'toc-w'          => '208px',
    'content-max'    => '736px',
    'topbar-h'       => '56px',
    'radius'         => '10px',
],
```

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
