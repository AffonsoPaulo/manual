---
title: Interface texts
description: Change the buttons and messages of the manual, or translate them to another language.
order: 3
key: customizing.texts
---

# Interface texts

The buttons and messages follow the language of the application, in English or Brazilian Portuguese. To fix a language, whatever the one of the application, set it in `.env`:

```env
MANUAL_LOCALE=pt_BR
```

## Change a text

```bash
php artisan vendor:publish --tag=manual-lang
```

Edit `lang/vendor/manual/en/ui.php` and keep only what you change. The other texts keep coming from the package:

```php
return [
    'search_placeholder' => 'What do you need?',
];
```

## Add a language

After publishing, copy the folder `en` with the name of the language, in ISO 15897 as in the rest of Laravel: `es`, `fr`, `pt_PT`. Then translate the values of `lang/vendor/manual/es/ui.php`.

Texts left out appear in English. `language_name` is the name of the language in the [menu of languages](../writing/languages.md#the-language-menu), used when the server has no `intl` extension.

This changes only the interface. To write the pages in more than one language, see [Several languages](../writing/languages.md).
