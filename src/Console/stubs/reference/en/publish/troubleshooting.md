---
title: Common problems
description: What to do when a page disappears, a link breaks or the styles do not load.
order: 3
key: publish.troubleshooting
---

# Common problems

Always start with this command. It finds most problems and says in which file they are:

```bash
php artisan manual:build
```

If it points out nothing, look below for what you are seeing.

## A page shows an error screen

Some value at the top of the file is not valid, or a `route()`, `doc()` or `doc_public()` points to something that does not exist. To know which, turn on `APP_DEBUG` and reload. In production, see the log of the application, which has the same details.

It is almost always a [text with `:` without quotation marks](../write/page-settings.md#when-a-page-has-an-error).

## A page does not appear in the menu

Open its address. What appears shows the cause:

- **An error screen**: see the previous item.
- **The normal page**: it has `hidden: true`.
- **Page not found**: in a manual with [several languages](../organize/languages.md), the file is outside the folders of the languages. If that is not it, check that the name ends in `.md`.

If the page opens in another language, it has not been translated yet.

## A link is underlined in red

The file does not exist. Compare the link with the name of the file, including the folder. The mark only appears while `APP_DEBUG` is on.

## An image does not appear

Check that it is in the `_images` folder and has one of the [accepted extensions](../write/images.md#which-files-work).

If it appears on your computer and not on the server, compare the upper and lower case letters of the name. If they are the same, see the next item.

## On the server, the manual appears without styles or images

The web server may be looking in `public/` for everything that ends in `.css`, `.js` or `.png`, without asking Laravel. In Nginx, the rule for these files needs this line:

```nginx
try_files $uri /index.php?$query_string;
```

## The links start with `http` on a site with `https`

Put `https` in `APP_URL`. If there is a proxy or load balancer in front of the application, [tell Laravel to trust it](https://laravel.com/docs/requests#configuring-trusted-proxies). Then run `manual:build` again.

## The HTML I wrote is gone

The package removes the HTML of the pages for safety. If only people you trust edit the files, you can [allow it](../options/configuration.md#allow-html-in-the-pages).

## The manual looks strange after an update

You probably have old copies of files of the package. Look in these folders:

- `public/vendor/manual`
- `resources/views/vendor/manual`

Delete the files you did not change. Compare the ones you changed with those of the package, in `vendor/affonsopaulo/manual/resources`.

## The menu shows `es` instead of `Español`

The PHP of the server does not have the `intl` extension. Install it or [write the names](../organize/languages.md#change-the-names-in-the-menu) in the configuration.
