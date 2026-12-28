---
title: CSS and JavaScript
description: Add your own styles and scripts or replace those of the package.
order: 2
key: style.css-and-scripts
---

# CSS and JavaScript

When the [colors and measures](appearance.md) are not enough, you can add files of your own. They are loaded after those of the package, so your rules win.

## Add a CSS file

Create the file inside `public/`, for example `public/css/manual.css`:

```css
@import url('https://fonts.googleapis.com/css2?family=Inter&display=swap');

/* Hides the shortcut shown in the search box */
.manual-search-kbd { display: none; }

/* Gives the screenshots a border */
.manual-article img { border: 1px solid var(--border); }
```

Then add the path to the configuration:

```php
'assets' => [
    'css' => ['css/manual.css'],
],
```

The classes of the package start with `manual-`, and the [tokens](appearance.md#tokens) are available as variables: `var(--accent)`, `var(--border)` and so on. Use them so your CSS works in both themes.

## Add a script

It works the same way. This example, in `public/js/manual.js`, opens the links to other sites in another tab:

```js
document.querySelectorAll('.manual-article a[href^="http"]').forEach(link => {
    if (link.host !== location.host) {
        link.target = '_blank';
        link.rel = 'noopener';
    }
});
```

```php
'assets' => [
    'css' => ['css/manual.css'],
    'js' => ['js/manual.js'],
],
```

You can list several files and also full addresses.

## Replace a file of the package

To edit a file of the package instead of adding rules, publish the copies:

```bash
php artisan vendor:publish --tag=manual-assets
```

The files in `public/vendor/manual` are now used in place of the originals. **Keep only the ones you change** and delete the others, so they keep getting the improvements of the package. The exception is `fonts.css`, which needs the `fonts` folder next to it.

## Start from scratch

If the manual should use only the CSS of your application, turn off every style and script of the package:

```php
'assets' => [
    'enabled' => false,
    'css' => ['css/app.css'],
],
```

The pages are left without any style, ready for yours. The search, the theme button and the menu of small screens depend on the scripts of the package and stop working too.

## If the application uses a Content Security Policy

The scripts and the inline style of the manual receive the nonce of `Vite::useCspNonce()`, if the application uses it. The CSS files come from the same domain, so `style-src 'self'` already allows them.

## Browsers

The look of the package works in Chrome and Edge 123, Firefox 121, Safari 17.5 and later versions.
