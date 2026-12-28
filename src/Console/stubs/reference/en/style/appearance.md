---
description: Match your brand using nothing but the configuration file.
order: 1
icon: swatch-book
---

# Colors, fonts and logo

Everything on this page happens in `config/manual.php`, with no CSS involved. If you don't have that file yet, create it with this command:

```bash
php artisan vendor:publish --tag=manual-config
```

## Manual name

The name at the top of the menu comes from `APP_NAME`. To use a different one, set `site_title`:

```php
'site_title' => 'Help center',
```

Long names take up a lot of room and get cut off on small screens. If yours is long, add an acronym or a shorter version:

```php
'site_title' => 'Department of Education and Culture',
'site_short_title' => 'DEC',
```

The menu now shows "DEC". The full name still appears in the browser tab and on hover, and screen readers read it aloud.

## Logo

Save the file in the manual's `_media` folder and set its path in `theme.logo`:

```php
'theme' => [
    'logo' => '@media/logo.svg',
],
```

Your logo replaces the symbol next to the name. If your app already has the file in `public/`, use its path inside that folder, such as `img/logo.svg`. A full URL works too. Pick a version that's easy to see on both light and dark backgrounds.

## Favicon

The icon on the browser tab is set in `theme.favicon`, which takes the same paths as the logo:

```php
'theme' => [
    'favicon' => '@media/favicon.svg',
],
```

Use a simple, square image, in `svg`, `png` or `ico`, that people can still recognize at a small size. For the browser tab, one is enough.

If people save the manual to the home screen of their phones, give an image for each place. Include only the ones you have:

```php
'theme' => [
    'favicon' => [
        'ico' => '@media/favicon.ico',
        'svg' => '@media/favicon.svg',
        'png' => '@media/favicon-32.png',
        'apple-touch' => '@media/apple-touch-icon.png',
        'icon-192' => '@media/icon-192.png',
        'icon-512' => '@media/icon-512.png',
        'icon-mask' => '@media/icon-mask.png',
    ],
],
```

| Image | Where it appears | Size |
|---|---|---|
| `ico` | Browser tab, in older browsers | 32 × 32 |
| `svg` | Browser tab, sharp on any screen | Any |
| `png` | Browser tab, in browsers that don't use SVG | 32 × 32 |
| `apple-touch` | Home screen of an iPhone or iPad | 180 × 180 |
| `icon-192` | Home screen on Android | 192 × 192 |
| `icon-512` | Opening screen when the manual is installed as an app | 512 × 512 |
| `icon-mask` | Android phones that crop icons to a circle or another shape. Leave a margin around the drawing | 512 × 512 |

Without this option, browsers show your app's `favicon.ico`.

## Main color

The `accent` token sets the color of links, buttons and the active menu item. Give it two colors, one for the light theme and one for the dark theme:

```php
'theme' => [
    'tokens' => [
        'accent' => ['#0f766e', '#2dd4bf'],
    ],
],
```

Refresh the page, and everything that was blue is now green. Related shades, such as the background of the active item and the glow at the top of each page, are calculated from this color. Sections with [their own color](../organize/sections.md#section-icon-and-color) aren't affected.

For the dark theme, choose a lighter shade of the same color to keep enough contrast. If the text on buttons becomes hard to read, change its color with `on-accent`.

If you set just one value, it's used for both themes.

## Named colors

If several sections share a color, give it a name in `theme.colors`:

```php
'theme' => [
    'colors' => [
        'finance' => ['#0f766e', '#2dd4bf'],
        'support' => '#b45309',
    ],
],
```

Then use that name in each section's `index.md`:

```yaml
color: finance
```

If the color ever changes, you only have to update it in one place. The same rules apply as for any [section color](../organize/sections.md#section-icon-and-color): a single value is adjusted for each theme, and a pair is used as is.

You can also change one of the built-in colors. Just use its name, such as `teal`, with your own value.

## Fonts

Use `font` for body text, `font-heading` for headings and `font-mono` for code:

```php
'theme' => [
    'tokens' => [
        'font' => 'Inter, sans-serif',
        'font-heading' => 'Inter, sans-serif',
    ],
],
```

[!NOTE]
Naming a font isn't enough to make it work. It has to be installed on the reader's computer or loaded by the page. To load it, use your own [CSS file](css-and-scripts.md#add-a-css-file).
[/NOTE]

## Sizes

If your menu has long titles, make the sidebar wider. If your lines of text feel too long, make the content narrower:

```php
'theme' => [
    'tokens' => [
        'sidebar-w' => '300px',
        'content-max' => '760px',
        'radius' => '4px',
    ],
],
```

`radius` controls how rounded the corners are. For square corners, use `0px`.

If wide tables or code are the problem, you don't need to change the content width. See [Content wider than the page](layout.md#content-wider-than-the-page).

## Light and dark themes

By default, the manual follows each reader's system theme. The button at the top switches between light, dark and system. To choose the starting theme yourself, set it to `light` or `dark`. The default is `auto`:

```php
'theme' => [
    'mode' => 'light',
],
```

Anyone who has already picked a theme keeps it. If your manual should only have one theme, remove the button as well:

```php
'theme' => [
    'mode' => 'light',
    'toggle' => false,
],
```

## Tokens

There are more tokens than the ones covered so far. Here's the full list:

| Token | Where it's used |
|---|---|
| `accent`, `on-accent`, `accent-subtle` | Links, buttons and active items; the text on top of them; the background of the active item |
| `bg`, `surface`, `surface-raised`, `surface-hover` | Backgrounds of the page, the menu, cards and dialogs, and items on hover |
| `text`, `body`, `muted` | Headings, body text and secondary text |
| `border`, `border-strong` | Lines; the border of controls on hover |
| `code-bg` | Background of code blocks |
| `code-keyword`, `code-string`, `code-number`, `code-name`, `code-comment` | Syntax highlighting |
| `note`, `tip`, `important`, `warning`, `caution` | Callouts |
| `font`, `font-heading`, `font-mono` | Fonts for body text, headings and code |
| `sidebar-w`, `toc-w`, `content-max`, `topbar-h`, `radius` | Width of the menu, outline and content, height of the top bar, and corners |

These are the default values. Copy only the lines you want to change into `tokens`, inside `theme`:

```php
'tokens' => [
    'accent'         => ['#2456d6', '#8fb0ff'],
    'on-accent'      => ['#ffffff', '#0c0f18'],
    'accent-subtle'  => 'color-mix(in srgb, var(--accent) 9%, var(--bg))',
    'bg'             => ['#ffffff', 'color-mix(in oklab, var(--accent) 3%, #121317)'],
    'surface'        => ['color-mix(in oklab, var(--accent) 1.2%, #f8f9fb)', 'color-mix(in oklab, var(--accent) 2.5%, #0b0c0f)'],
    'surface-raised' => ['#ffffff', 'color-mix(in oklab, var(--accent) 4%, #17191e)'],
    'surface-hover'  => ['color-mix(in oklab, var(--accent) 2%, #f1f2f5)', 'color-mix(in oklab, var(--accent) 5%, #1c1e24)'],
    'text'           => ['#14161c', '#f1f2f6'],
    'body'           => ['#343843', '#ced1da'],
    'muted'          => ['#585d6b', '#a3a8b6'],
    'border'         => ['color-mix(in oklab, var(--accent) 4%, #e3e5ea)', 'color-mix(in oklab, var(--accent) 6%, #25272e)'],
    'border-strong'  => ['#83879a', '#737889'],
    'code-bg'        => ['color-mix(in oklab, var(--accent) 1%, #f8f9fb)', 'color-mix(in oklab, var(--accent) 2.5%, #0c0d10)'],
    'code-keyword'   => ['#a5308f', '#e39bd5'],
    'code-string'    => ['#1d6f42', '#8dd0a6'],
    'code-number'    => ['#96500b', '#e8b384'],
    'code-name'      => ['#2456d6', '#9dbaff'],
    'code-comment'   => ['#66666f', '#8f9099'],
    'note'           => ['#4c5a75', '#a9b6d0'],
    'tip'            => ['#1d7a4c', '#7ccf9f'],
    'important'      => ['#2456d6', '#8fb0ff'],
    'warning'        => ['#a16207', '#e6b450'],
    'caution'        => ['#c0322b', '#ff8f86'],
    'font'           => "'Geist', system-ui, 'Segoe UI', sans-serif",
    'font-heading'   => 'var(--font)',
    'font-mono'      => "'JetBrains Mono', Consolas, monospace",
    'sidebar-w'      => '272px',
    'toc-w'          => '212px',
    'content-max'    => '880px',
    'topbar-h'       => '60px',
    'radius'         => '8px',
],
```

Backgrounds and lines carry a hint of the main color. If you prefer a neutral gray, set fixed colors for those tokens.
