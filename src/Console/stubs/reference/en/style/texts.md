---
title: Interface texts
description: Change the words of the buttons and messages or translate them to another language.
order: 4
key: style.texts
---

# Interface texts

"Search…", "On this page", "Page not found": these are the texts of the manual itself, and not of your pages. They follow the language of the application and already come in English and Brazilian Portuguese.

## Choose the language

If the application is in one language and you want the manual in another, set it in the `.env` file:

```env
MANUAL_LOCALE=en
```

Without this line, the `APP_LOCALE` of the application applies.

## Change a text

Publish the translation files:

```bash
php artisan vendor:publish --tag=manual-lang
```

Then open `lang/vendor/manual/en/ui.php` and leave only what you want to change. Here, the search box asks a question and the caution callouts get another name:

```php
return [
    'search_placeholder' => 'What do you need?',
    'callout_caution' => 'Danger',
];
```

The texts that are not in the file still come from the package, including those created in future versions.

## Translate to another language

With the files published, copy the `en` folder and give it the code of the language, such as `es`, `fr` or `pt_PT`. Then translate the values:

```php
// lang/vendor/manual/es/ui.php
return [
    'language_name' => 'Español',
    'search_placeholder' => 'Buscar…',
    'next' => 'Siguiente',
    // ...
];
```

What is not translated yet appears in English, so you can do it little by little. `language_name` is the name of the language in the [language menu](../organize/languages.md#change-the-names-in-the-menu), used when PHP does not have the `intl` extension.

This changes only the interface. To write the pages in another language too, see [Several languages](../organize/languages.md).
