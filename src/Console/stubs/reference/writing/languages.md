---
title: Several languages
description: Offer the same pages in more than one language, and let readers choose.
order: 6
key: writing.languages
---

# Several languages

Each language has its own folder, and readers see the one they prefer at the same address:

```
docs/manual
├── _images/                  images of every language
├── en/
│   └── first-steps.md        /manual/first-steps
└── es/
    └── first-steps.md        /manual/first-steps
```

If you only want the buttons and messages in another language, and not the pages, see [Interface texts](../customizing/texts.md).

## Add a language

These steps add Spanish to a manual written in English:

1. [Publish the configuration](../reference/configuration.md) and list the languages. Readers whose language is not on the list see the first one.

   ```php
   'languages' => ['en', 'es'],
   ```

2. Move the pages you already have to `docs/manual/en`. Leave `_images` where it is. Pages outside the folders of the languages are ignored.

3. Copy the pages to `docs/manual/es` and translate the text. **Keep the file names**: they are what connects a page to its translation. Keep the `key` too, if there is one.

4. [Translate the interface](../customizing/texts.md#add-a-language). English and Brazilian Portuguese are ready.

5. See what is left:

   ```bash
   php artisan manual:build
   ```

   ```
   Not translated to "es": en/customers/registering-a-customer.md
   ```

In a new manual, set `languages` before `manual:init`, and the first pages are created in each language. After that, `manual:make "First steps" --language=es` chooses the language of the page.

## Names of the languages

Languages and folders are named by ISO 15897, as in Laravel: `es` for the language alone, `pt_BR` or `en_GB` when the country matters. The configuration also understands `pt-br`, but the folder must be `pt_BR`. `manual:build` warns about other spellings.

## Which language readers see

1. The one they chose in the menu of the manual.
2. The one of the application: `APP_LOCALE`, or what `App::setLocale()` sets for the visitor. `MANUAL_LOCALE` replaces it, if set. A variant also counts, so `es_MX` sees `es`.
3. The first of the list.

### The language menu

It appears next to the theme button when there are two or more languages. The choice is kept in a cookie, `manual_language`, and applies only to the manual. Changing the language keeps the reader on the same page, or opens the home page when that page is not translated.

Each language appears by its own name, such as *Español*, when PHP has the `intl` extension. The country is included only to tell variants apart: *Português (Brasil)* and *Português (Portugal)*. Without `intl`, languages other than English and Portuguese appear by their code. You can also write the names yourself:

```php
'languages' => ['en' => 'English', 'es' => 'Español (Latinoamérica)'],
```

### If the application already has a language menu

Turn off the one of the manual, which then follows only the application and ignores choices made before:

```php
'language_switcher' => false,
```

If the application sets the language in a middleware of its own, add it to [`middleware`](../customizing/integration.md#restrict-the-access).

## Pages without a translation

You can publish before translating everything. A page without a translation opens in a language that has it, with the menu and the search in that language too.

Links are the exception, because they only look for pages in the same language:

- A link from a translated page to one that is not translated does not work, and `manual:build` lists it as broken.
- `doc()` and `doc_public()` leave the whole page out, and the build fails.

So translate first the pages that others link to.

## Images

`_images` is shared by every language. To translate a screenshot, put a file with the same name in the folder of the language, such as `es/_images/login.png`. The other images keep coming from the shared folder.
