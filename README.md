# Manual

[![Latest Version](https://img.shields.io/packagist/v/affonsopaulo/manual)](https://packagist.org/packages/affonsopaulo/manual)
[![PHP Version](https://img.shields.io/packagist/php-v/affonsopaulo/manual)](https://packagist.org/packages/affonsopaulo/manual)
[![License](https://img.shields.io/packagist/l/affonsopaulo/manual)](https://packagist.org/packages/affonsopaulo/manual)

A Laravel package that turns a directory of Markdown files into a searchable documentation site inside your application. No build step, no Node.js, no database.

- **The folders are the navigation.** URLs, sidebar, breadcrumbs, and previous and next links come from the files.
- **Save and reload.** Changes appear on the next request, and the cache takes care of itself.
- **Ready to read.** Search, light and dark themes, table of contents, highlighted code, callouts, mobile and print.
- **In your languages.** The interface follows Laravel, and the pages can exist in several languages, with a menu for readers to choose.
- **Customizable.** Colors, fonts, logo, links and Markdown extensions in the configuration file, and every view can be replaced.

## Installation

Requires PHP **8.3+** with the `dom`, `fileinfo`, `libxml` and `mbstring` extensions, and Laravel **12** or **13**. The `intl` extension is optional: it names the languages in the [language menu](#several-languages).

The interface and the first pages follow the language of Laravel (`APP_LOCALE`). English and Brazilian Portuguese are included, and you can [add others](#translations).

```bash
composer require affonsopaulo/manual
php artisan manual:init
```

Open `/manual`. That is all: styles, scripts and fonts are served by the package.

> [!IMPORTANT]
> **The manual is public by default.** To restrict it, add `auth` to `middleware` in the [configuration](#configuration).

## Contents

- [Writing pages](#writing-pages)
- [Front matter](#front-matter)
- [URLs and navigation](#urls-and-navigation)
- [Links and images](#links-and-images)
- [Several languages](#several-languages)
- [Search](#search)
- [Commands](#commands)
- [Configuration](#configuration)
- [Customization](#customization)
- [Cache and deploy](#cache-and-deploy)

## Writing pages

Create a page with a path or simply with its title:

```bash
php artisan manual:make "guides/First steps"
```

```
Manual document created: /app/docs/manual/guides/first-steps.md
See it at https://your-app.test/manual/guides/first-steps
```

You can also create the `.md` file by hand: the command is only a shortcut. The text is [GitHub Flavored Markdown](https://github.github.com/gfm/), plus callouts:

```md
> [!WARNING]
> This action cannot be undone.
```

The types are `NOTE`, `TIP`, `IMPORTANT`, `WARNING` and `CAUTION`. Raw HTML is removed.

While `app.debug` is on, the manual shows a notice listing the files with problems and underlines broken links in red.

## Front matter

An optional YAML block at the top of the file. Every field is optional:

```yaml
---
description: Learn how to sign in for the first time.
order: 2
---

# First steps
```

| Field         | Description                                                                                                                   |
| ------------- | ----------------------------------------------------------------------------------------------------------------------------- |
| `title`       | Page title. Falls back to the first `# heading`, then to the file name.                                                       |
| `description` | One-line summary shown below the title, in the search and in the list of pages of the section.                                |
| `order`       | Position in the navigation. Falls back to the two digits before the file name. Pages without either come after, in alphabetical order, with "Step 2" before "Step 10".                 |
| `hidden`      | `true` removes the page from the navigation and the search. Anyone with the address can still open it.                        |
| `slug`        | Replaces the last segment of the URL: `guides/installation.md` with `slug: setup` becomes `/manual/guides/setup`.             |
| `url`         | Replaces the whole path of the URL: `url: reference/install` becomes `/manual/reference/install`.                             |
| `key`         | Stable identifier for the `doc()` [helper](#links-and-images).                                                                |

## URLs and navigation

```
docs/manual
├── _images/                  images
├── index.md                  /manual
└── guides/                   section in the sidebar
    ├── index.md              /manual/guides
    ├── first-steps.md        /manual/guides/first-steps
    └── api/                  sections can be nested
        └── errors.md         /manual/guides/api/errors
```

- `index.md` is the page of its folder. If it has only a title, it lists the pages of the section.
- To order pages and sections, start the name with two digits: `01-install.md`, `02-guides/`. The number does not appear in the address or in the menu, and links may leave it out.
- `order` does the same without renaming the file, and wins over the number. For a section, set it in its `index.md`.
- A folder without `index.md` still becomes a section, without a page of its own.
- Without a root `index.md`, the manual opens on its first page.

## Links and images

Link to the file, with an optional section. The package writes the right address:

```md
[First steps](guides/first-steps.md)
[How to sign in](../guides/first-steps.md#how-to-sign-in)
```

Put images in `_images` and use `@image/` from any page. The text in quotes becomes the caption:

```md
![Login screen](@image/login.png "Login screen")
```

When the name has spaces, put the address of the image or page between `<` and `>`:

```md
![Login screen](<@image/login screen.png>)
```

Helpers write addresses that depend on the application. They are ignored inside code:

| Helper                          | Address of                                    |
| ------------------------------- | --------------------------------------------- |
| `{{ route('dashboard') }}`      | A named route of the application              |
| `{{ doc('guides.first') }}`     | The page with `key: guides.first`             |
| `{{ doc_public('guides') }}`    | The page at that path, relative to the prefix |

## Several languages

The pages can exist in more than one language. List them in the configuration, and keep the pages of each one in a folder with its name:

```php
'languages' => ['en', 'es'],
```

```
docs/manual
├── _images/                  images of every language
├── en/
│   └── first-steps.md        /manual/first-steps
└── es/
    └── first-steps.md        /manual/first-steps
```

Folders are named by ISO 15897, as in Laravel: `es`, or `pt_BR` and `en_GB` when the country matters. **Give the translations the same file name**: the address is the same in every language, and only the content changes.

**What readers see**

- They start in the language of the application, set by `APP_LOCALE` or `App::setLocale()`. If it is not on the list, they see the first one.
- A menu next to the theme button changes the language. The choice is kept in a cookie and applies only to the manual. If your application already has a language switcher, set `'language_switcher' => false` and the manual follows only the application.
- A page without a translation is shown in a language that has it, instead of a 404. Links to it from translated pages do not work until it is translated, and `manual:build` lists them.

**What to know when writing**

- `manual:init` creates the first pages in every language, and `manual:make "First steps" --language=es` chooses the language of the page.
- `manual:build` checks every language and lists what is not translated.
- To translate an image, put a file with the same name in `es/_images`.
- The interface is translated separately: for languages other than English and Portuguese, see [Translations](#translations).
- The menu shows each language by its own name, such as `Español`, when PHP has the `intl` extension. To choose the names, use `['en' => 'English', 'es' => 'Español']`.

## Search

The search box opens with `Ctrl K` (`⌘ K` on a Mac). It ignores case and accents, and ranks page titles first, then section titles, descriptions and content. The start of a word comes before the middle of one.

It reads a JSON index at `/manual/_manual/search.json`, which you can use for your own integrations. Each document has `title`, `description`, `sections` (`title` and `anchor`), `content`, `path` and `url`. Hidden pages are left out. With several languages, add `?manual_language=es` to choose one.

## Commands

| Command                | What it does                                                                                       |
| ---------------------- | -------------------------------------------------------------------------------------------------- |
| `manual:init`          | Creates the first pages. `--reference` creates the complete package reference. `--force` overwrites. |
| `manual:make {name}`   | Creates a page. Accepts `--title`, `--description`, `--order`, `--slug`, `--url`, `--key`, `--language`, `--hidden` and `--force`. |
| `manual:build`         | Validates every page, lists broken links (also to sections) missing images and pages without a translation, and warms the cache. Fails on invalid pages. |
| `manual:clear`         | Removes the cache of the manual.                                                                   |

## Configuration

```bash
php artisan vendor:publish --tag=manual-config
```

| Key                 | Default                      | Description                                                                              |
| ------------------- | ---------------------------- | ---------------------------------------------------------------------------------------- |
| `source_path`       | `'docs/manual'`              | Folder with the Markdown files, relative to the application or absolute                  |
| `route_prefix`      | `'manual'`                   | Base URL. An empty string serves the manual at the root, replacing `Route::fallback()`   |
| `middleware`        | `['web']`                    | Applied to pages, images and search. Add `'auth'` to restrict the manual                 |
| `site_title`        | `APP_NAME`                   | Title in the sidebar and in the browser tab                                              |
| `locale`            | `MANUAL_LOCALE` or `null`    | `null` follows the application. Set `'en'`, `'pt_BR'` or your own [translation](#translations) to fix it |
| `languages`         | `[]`                         | Languages of the pages, as `['en', 'es']`. See [Several languages](#several-languages)   |
| `language_switcher` | `true`                       | Lets readers choose the language. Turn off to follow only the application                |
| `links`             | `[]`                         | Links below the navigation: `'Label' => 'URL or path'`                                   |
| `edit_url`          | `MANUAL_EDIT_URL`            | "Edit this page" link, e.g. `https://github.com/you/app/edit/main/docs/manual/{path}`. `{path}` includes the folder of the language |
| `theme.mode`        | `'auto'`                     | `auto` follows the system. `light` and `dark` set the initial theme                      |
| `theme.toggle`      | `true`                       | Lets readers switch the theme                                                            |
| `theme.logo`        | `null`                       | Path or URL of the logo                                                                  |
| `theme.tokens`      | `[]`                         | Colors, fonts and measures. See [Customization](#customization)                          |
| `assets.enabled`    | `true`                       | `false` removes every bundled style and script                                           |
| `assets.css`, `.js` | `[]`                         | Extra files loaded after the bundled ones                                                |
| `view`              | `'manual::page'`             | Blade view of the pages                                                                  |
| `markdown.extensions` | `[]`                       | Additional league/commonmark extension classes                                           |
| `markdown.options`  | `[]`                         | Merged over the secure defaults of league/commonmark                                     |
| `search.enabled`    | `true`                       | Turns the search on or off                                                               |
| `search.endpoint`   | `'_manual/search.json'`      | Path of the index. Reserved while the search is on                                       |
| `images.enabled`    | `true`                       | Turns image serving on or off                                                            |
| `images.path`       | `'_images'`                  | Folder inside `source_path`                                                              |
| `images.extensions` | `jpg`, `png`, `svg`…         | Extensions that can be served                                                            |
| `cache_store`       | `MANUAL_CACHE_STORE`         | `null` uses the default store                                                            |
| `cache_ttl`         | `3600`                       | Seconds. `null` never expires. `0` or less turns the cache off. Changes are always noticed |

## Customization

Start with the configuration, which survives updates. A pair in `tokens` holds the light and the dark value:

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

Every token is listed at the top of [`layout.css`](resources/dist/layout.css).

To go further, publish what you want to change. **Keep only the files you edit**, so the others keep following the package. The exception is `fonts.css`, which needs the `fonts` folder next to it:

| Tag             | Publishes                                         | To                             |
| --------------- | ------------------------------------------------- | ------------------------------ |
| `manual-views`  | Layout, pages and one partial for each component  | `resources/views/vendor/manual` |
| `manual-lang`   | Interface texts. Keep only the ones you change    | `lang/vendor/manual`           |
| `manual-stubs`  | Template used by `manual:make`                    | `stubs/manual`                 |
| `manual-assets` | Styles, scripts and fonts                         | `public/vendor/manual`         |

`partials/footer.blade.php` is empty on purpose: publish it to add a footer to every screen. The layout has the stacks `manual-head` and `manual-scripts`. Pages receive `$page`, `$document`, `$navigation`, `$breadcrumbs`, `$previousPage`, `$nextPage`, `$siteTitle`, `$searchEndpoint`, `$assetsEnabled` and `$problems`.

The bundled interface supports Chrome and Edge 123, Firefox 121, Safari 17.5 and later. Your own views and styles can support older browsers.

Run `php artisan manual:init --reference` in a test application to read the complete reference.

### Translations

To add a language, or change any text, publish the texts and copy the folder `en` with the name of the language, in ISO 15897 as in the rest of Laravel:

```bash
php artisan vendor:publish --tag=manual-lang
```

For Spanish, translate the values of `lang/vendor/manual/es/ui.php` and set `APP_LOCALE=es`. Texts left out appear in English. If your application changes the language for each visitor with `App::setLocale()`, the interface of the manual changes with it. For the pages, see [Several languages](#several-languages).

## Cache and deploy

The cache is keyed by the path, size and modification time of the files, so any change is picked up on the next request. Cached pages do not depend on the host, only on the scheme: set `APP_URL` with the `https` of production.

Add the build to your deploy, to warm the cache and stop when a page is invalid:

```bash
php artisan manual:build
```

## License

Manual is open-source software licensed under the [MIT license](LICENSE).
