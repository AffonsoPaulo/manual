---
title: Colors, fonts and logo
description: Give the manual the look of your brand with the configuration alone.
order: 1
key: style.appearance
---

# Colors, fonts and logo

With a few lines of configuration, the manual starts to look like part of your system. You do not need to write CSS for anything on this page.

If you do not have the file `config/manual.php` yet, create it:

```bash
php artisan vendor:publish --tag=manual-config
```

## Show your name

The top of the sidebar shows the name of the application, which comes from `APP_NAME`. To give the manual another name, change `site_title`:

```php
'site_title' => 'Help center',
```

A long name takes a lot of space in the sidebar and is cut on small screens. In that case, also set an acronym or a short name:

```php
'site_title' => 'Department of Education and Culture',
'site_short_title' => 'DEC',
```

The sidebar shows "DEC". The full name stays in the browser tab, appears when the mouse is over it and is read by screen readers.

## Use your logo

Put the file inside `public/` and write the path in `theme.logo`:

```php
'theme' => [
    'logo' => 'img/logo.svg',
],
```

The logo replaces the symbol next to the name. A full address, such as `https://cdn.example.com/logo.svg`, works too. Choose a version that looks good on light and dark backgrounds.

## Change the main color

The color of the links, the buttons and the active item of the menu is the token `accent`. Write two colors, the one of the light theme and the one of the dark theme:

```php
'theme' => [
    'tokens' => [
        'accent' => ['#0f766e', '#2dd4bf'],
    ],
],
```

Reload, and everything that was blue is green. The variations, such as the background of the active item, are calculated from it.

For the dark theme, prefer a lighter tone of the same color, which is easier to read on that background. If the light color makes the text of the buttons hard to read, also change `on-accent`, the color of that text.

A single value, instead of a pair, applies to both themes.

## Change the fonts

`font` is the font of the texts, `font-heading` the one of the titles and `font-mono` the one of the code:

```php
'theme' => [
    'tokens' => [
        'font' => 'Inter, sans-serif',
        'font-heading' => 'Inter, sans-serif',
    ],
],
```

> [!NOTE]
> The name alone only works if the font is installed on the computer of the reader. To be sure, load it in a [CSS file of yours](css-and-scripts.md#add-a-css-file).

## Adjust the measures

If your pages have large tables, increase the width of the text. If the titles in the menu are long, increase the sidebar:

```php
'theme' => [
    'tokens' => [
        'content-max' => '860px',
        'sidebar-w' => '300px',
        'radius' => '4px',
    ],
],
```

`radius` is the rounding of the corners. Use `0px` for square corners.

## Choose between light and dark

The manual starts in the theme of the system of the person, and a button lets them switch. To always start in light, use `light`. To always start in dark, use `dark`. The default is `auto`:

```php
'theme' => [
    'mode' => 'light',
],
```

The choice of each person still counts. If the manual should have only one theme, remove the button too:

```php
'theme' => [
    'mode' => 'light',
    'toggle' => false,
],
```

## Tokens

You have seen the most used ones. These are all of them:

| Token | Where it appears |
|---|---|
| `accent`, `on-accent` | Links, buttons and active items, and the text over them |
| `accent-strong`, `accent-subtle` | Variations of `accent`, calculated from it |
| `bg`, `surface`, `surface-hover` | Background of the page, of the sidebar and of the items under the mouse |
| `text`, `muted`, `subtle`, `border` | Texts, from the strongest to the weakest, and lines |
| `code-bg`, `code-text`, `code-border`, `inline-code-bg` | Code |
| `note`, `tip`, `important`, `warning`, `caution` | Callouts |
| `font`, `font-heading`, `font-mono` | Texts, titles and code |
| `sidebar-w`, `toc-w`, `content-max`, `topbar-h`, `radius` | Sidebar, table of contents, text, top bar and corners |

And these are the default values. Copy only the lines you want to change to `tokens`, inside `theme`:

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
> The colors of the code were chosen for a dark background. If you want a light `code-bg`, replace the file `manual.css` too. See [Replace a file of the package](css-and-scripts.md#replace-a-file-of-the-package).
