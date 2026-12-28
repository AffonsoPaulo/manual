---
description: Reword the buttons and messages, or translate them into another language.
order: 5
icon: message-square-text
---

# Interface text

"Search", "On this page", "Page not found": that's the text of the manual's interface, as opposed to the text of your pages. It follows your app's language and comes in English and Brazilian Portuguese.

## Set the language

If the manual should use a different language from your app, set it in your `.env` file:

```env
MANUAL_LOCALE=pt_BR
```

Without this line, the manual uses your app's `APP_LOCALE`.

## Change the wording

Publish the language files:

```bash
php artisan vendor:publish --tag=manual-lang
```

Then open `lang/vendor/manual/en/ui.php` and keep only the lines you want to change. In this example, the search asks a question, both on the button and in the field it opens, and caution callouts get a different title:

```php
return [
    'search_placeholder' => 'What do you need?',
    'search_label' => 'What do you need?',
    'callout_caution' => 'Danger',
];
```

Anything that isn't in the file still comes from the package, including text added in future versions.

## Translate into another language

With the files published, copy the `en` folder and name the copy after the new language's code, such as `es`, `fr` or `pt_PT`. Then translate the values:

```php
// lang/vendor/manual/es/ui.php
return [
    'language_name' => 'Español',
    'search_placeholder' => 'Buscar',
    'search_label' => 'Buscar en el manual',
    'next' => 'Siguiente',
    // ...
];
```

Anything you haven't translated yet appears in English, so there's no need to do it all at once. `language_name` is the name shown in the [language menu](../organize/languages.md#language-names) when PHP doesn't have the `intl` extension.

This only translates the interface. To translate your pages as well, see [Multiple languages](../organize/languages.md).
