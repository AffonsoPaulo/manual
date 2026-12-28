---
description: Add your own styles and scripts, or replace the built-in ones.
order: 3
icon: code-xml
---

# CSS and JavaScript

When [changing colors and fonts](appearance.md) isn't enough, add files of your own. They're loaded after the package's files, so your rules take priority.

## Add a CSS file

Create the file in your `public/` folder. For example, `public/css/manual.css`:

```css
@import url('https://fonts.googleapis.com/css2?family=Inter&display=swap');

/* Hide the shortcut shown in the search box */
.manual-search-kbd { display: none; }

/* Add a border to screenshots */
.manual-article img { border: 1px solid var(--border); }
```

Then add its path to the configuration file:

```php
'assets' => [
    'css' => ['css/manual.css'],
],
```

The package's classes all start with `manual-`, and the [tokens](appearance.md#tokens) are available as CSS variables: `var(--accent)`, `var(--border)` and so on. Stick to those variables, and your CSS will work in both themes.

## Add a script

Scripts work the same way. This example, saved as `public/js/manual.js`, opens external links in a new tab:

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

You can list several files, and full URLs work too.

## Replace a built-in file

If you'd rather edit one of the package's files than add rules on top, publish them:

```bash
php artisan vendor:publish --tag=manual-assets
```

Files in `public/vendor/manual` are used instead of the originals. **Keep only the ones you change** and delete the rest. The package's own versions are used for those, so they stay up to date. The one exception is `fonts.css`, which needs the `fonts` folder next to it.

## Use only your own CSS

If you want the manual to use nothing but your app's CSS, turn off all of the package's styles and scripts:

```php
'assets' => [
    'enabled' => false,
    'css' => ['css/app.css'],
],
```

You'll get completely unstyled pages, ready for your own design. Keep in mind that search, theme switching, reader preferences, code tabs, copy buttons and the menu on small screens all rely on the package's scripts, so they stop working too.

## Content Security Policy

If your app uses `Vite::useCspNonce()`, the nonce is added to the manual's scripts and inline styles. CSS files are served from your own domain, so `style-src 'self'` is enough for them.

## Browser support

The built-in styles work in Chrome and Edge 123, Firefox 121, Safari 17.5 and anything newer.
