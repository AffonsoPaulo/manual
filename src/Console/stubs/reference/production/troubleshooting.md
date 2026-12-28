---
title: Troubleshooting
description: The most common problems and how to solve them.
order: 2
key: production.troubleshooting
---

# Troubleshooting

Start with `php artisan manual:build`. It finds most problems and names the file.

## A page shows an error

Its front matter is invalid, or a `route()`, `doc()` or `doc_public()` has no match. Turn `APP_DEBUG` on and reload, or see the log of the application: both have the file and the reason. The most common cause is a [text with `:` and no quotes](../writing/front-matter.md#mistakes).

## A page is not in the menu

- It has `hidden: true`.
- It has an error. See above.
- The manual has [several languages](../writing/languages.md), and the page is outside their folders or exists only in another language.

## A link is underlined in red

The file or section does not exist. Compare the address with the name of the file and, for a section, with the address of its heading. The mark appears only while `APP_DEBUG` is on.

## An image does not appear

- It must be inside `_images`, with one of the [accepted extensions](../writing/images.md#accepted-files).
- Upper and lower case letters must match. `Login.PNG` and `login.png` are the same on Windows, but not on Linux.
- If it works on your computer and not in production, see the next item.

## In production, the page has no style or images are 404

The web server may be looking for a file with that name in `public/` instead of asking Laravel. This happens with rules for `.css`, `.js` or `.png` without a fallback. In Nginx, the rule needs:

```nginx
try_files $uri /index.php?$query_string;
```

## Links start with `http` on a site with `https`

Set `APP_URL` with `https`. Behind a proxy or load balancer, also [configure the trusted proxies](https://laravel.com/docs/requests#configuring-trusted-proxies) of Laravel. Then run `manual:build` again.

## HTML disappears from the page

It is removed on purpose, because it could run scripts in the browser of the readers. If only trusted people edit the files, you can [allow it](../reference/configuration.md#markdown).

## The manual looks wrong after an update

You may have published copies of old files. Compare them with the ones of the package, or delete the ones you did not change:

- `public/vendor/manual`
- `resources/views/vendor/manual`

## The language menu shows `es` instead of `Español`

The server does not have the `intl` extension of PHP. Install it, or [write the names](../writing/languages.md#the-language-menu) in the configuration.
