---
description: What to do when a page disappears, a link breaks or the manual loses its styles.
order: 3
icon: life-buoy
---

# Troubleshooting

Always start with this command. It catches most problems and tells you which file they're in:

```bash
php artisan manual:build
```

If it doesn't find anything, look for your problem below.

## A page shows an error screen

Either one of the page's settings is invalid, or a `route()`, `doc()`, `doc_public()` or `[!INCLUDE]` points to something that doesn't exist. To see the reason, turn on `APP_DEBUG` and refresh. In production, check your app's log, which has the same details.

Most of the time, it's [a missing space after the colon](../write/page-settings.md#page-errors).

## A page isn't in the menu

Open its URL. What you see tells you why:

- **An error screen**: see the previous section.
- **The page opens normally**: it has `hidden: true`.
- **A login page or a 403 error**: the page or its section has an [access rule](../connect/access.md). If nobody can open it, run `manual:build`: it points out middleware that doesn't exist. It can't check the permission in `can:`, so compare that with the one in your application.
- **Page not found**: in production, it may be a [draft](../write/page-settings.md#drafts). In [multilingual manuals](../organize/languages.md), the file is outside the language folders. Otherwise, check that its name ends in `.md`: Windows may hide a `.txt` at the end, which `manual:build` points out.

If the page opens in another language, it hasn't been translated yet.

## A link is underlined in red

The file it points to doesn't exist. Check the name and the folder. Files to download must be in the `_files` folder, with [`@file/`](../write/links.md#files-to-download) in the link. The red underline only appears while `APP_DEBUG` is on.

## An image doesn't show up

Make sure it's in the `_images` folder and in one of the [supported formats](../write/images.md#supported-formats).

If it works on your computer but not on the server, compare the uppercase and lowercase letters in its name. If those match, see the next section.

## The manual has no styles or images on the server

Your web server may be looking for every `.css`, `.js` and `.png` file in `public/` without passing the request on to Laravel. In Nginx, the rule for those files needs this line:

```nginx
try_files $uri /index.php?$query_string;
```

## Links start with `http` on an `https` site

Set `APP_URL` with `https`. If there's a proxy or load balancer in front of your app, [configure Laravel to trust it](https://laravel.com/docs/requests#configuring-trusted-proxies). Then run `manual:build` again.

## A block shows up as text

If a page shows `[!CARDS]` instead of the cards, check that:

- the tag is on a line of its own, with its options written as `name="value"`;
- the name is spelled correctly. While `APP_DEBUG` is on, a warning at the top of the page tells you what wasn't recognized;
- the [block's view](../write/blocks.md#create-your-own-block) is in the right folder, if it's one of yours.

If the content appears but isn't formatted, you're missing the closing `[/CARDS]`.

## The HTML I wrote is gone

For security reasons, the package removes HTML from pages. If only people you trust edit the files, you can [allow HTML](../options/configuration.md#allow-html-in-pages).

## The manual looks broken after an update

You probably have old copies of the package's files in your project. Check these folders:

- `public/vendor/manual`
- `resources/views/vendor/manual`

Delete the files you haven't changed. Compare the others with the current versions in `vendor/affonsopaulo/manual/resources`.

## The menu shows `es` instead of `Español`

PHP on your server doesn't have the `intl` extension, and the interface hasn't been translated into that language. Install the extension, or [set the names yourself](../organize/languages.md#language-names) in the configuration file.
