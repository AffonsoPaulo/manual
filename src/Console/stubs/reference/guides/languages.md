---
title: Several languages
description: Write the pages in more than one language.
order: 7
key: guides.languages
---

# Several languages

By default the pages have a single language. To offer more, list them in `config/manual.php`:

```php
'languages' => ['en', 'es'],
```

Then keep the pages of each language in a folder with its name:

```
docs/manual
├── _images/                  ← images of every language
├── en/
│   ├── index.md
│   └── first-steps.md
└── es/
    ├── index.md
    └── first-steps.md
```

Languages and folders are named by ISO 15897, as in Laravel: the language alone (`es`) or with the country when it matters (`pt_BR`, `en_GB`). In the configuration `pt-br` also works and means `pt_BR`, but the folder must be `pt_BR`. `manual:build` warns about folders with another spelling.

Pages outside these folders are ignored. When you turn the option on in an existing manual, move the pages to the folder of their language.

---

## Step by step

Adding Spanish to a manual written in English:

1. Publish the configuration, if you have not yet, and list the languages. The first one is shown to readers whose language is not on the list:

   ```bash
   php artisan vendor:publish --tag=manual-config
   ```

   ```php
   'languages' => ['en', 'es'],
   ```

2. Move the pages and folders you already have to `docs/manual/en`. Leave `_images` where it is.
3. Copy the first pages to `docs/manual/es` with the same file names, and translate the text inside.
4. Translate the interface, which comes in English and Brazilian Portuguese. Publish the texts, copy `lang/vendor/manual/en` to `lang/vendor/manual/es` and translate `ui.php`:

   ```bash
   php artisan vendor:publish --tag=manual-lang
   ```

5. See what is left to translate:

   ```bash
   php artisan manual:build
   ```

You can publish before translating everything: the address of a page without a translation shows it in a language that has it. Links are the exception: in a translated page, a link to a page that is not translated yet does not work. `manual:build` lists them as broken, so translate those pages first or leave the links out for now.

---

## Which language readers see

The manual starts in the language of the application, that is, `APP_LOCALE` or whatever `App::setLocale()` sets for the request. A variant also works: `es_MX` shows `es`. If the language is not on the list, the first one is used.

### The language menu

A menu next to the theme button lets readers change the language. The choice is kept in the `manual_language` cookie, applies only to the manual, and comes before the language of the application. When the page is not translated to the chosen language, the manual opens at its home page.

The menu shows each language by its own name, such as `Español`, taken from Unicode CLDR through the `intl` extension of PHP. The country appears only when the list has two variants of the same language, as in `Português (Brasil)` and `Português (Portugal)`.

Without `intl`, the name comes from `language_name` in the translation of the interface, and a language without a translation appears as its code. To choose the names yourself, on any server:

```php
'languages' => ['en' => 'English', 'es' => 'Español'],
```

### Using the switcher of the application

If the application already lets people choose a language, turn the menu off:

```php
'language_switcher' => false,
```

The manual then follows only the application, and ignores choices made before in the menu. If the application sets the language in a middleware of its own, add it to the `middleware` key.

---

## Addresses and missing translations

The address is the same in every language, so give the translations the same file name and translate the title inside the page.

A page without a translation is shown in a language that has it, instead of a 404 error, with the whole screen in that language. The navigation and the search never mix languages.

---

## Links and images

Links work inside each language: write `[First steps](first-steps.md)` as usual. When the target is not translated, the link does not work, and `manual:build` lists it as broken. The helpers `doc()` and `doc_public()` are stricter: the page that uses them is left out, and the build fails. Give the translations of a page the same `key`.

Images in `_images` are shared by every language. To translate one, put a file with the same name in the folder of the language, such as `es/_images/login.png`.

---

## Commands

- `manual:init` creates the first pages in every language, with the same file names. `--reference` creates the reference only in the current language, because it exists only in English.
- `manual:make "First steps" --language=es` chooses the language. Without the option, the page is created in the language of the application.
- `manual:build` checks every language and lists the pages that are not translated.
