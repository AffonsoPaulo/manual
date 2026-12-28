---
title: Several languages
description: Offer the same pages in more than one language, translating little by little.
order: 3
key: organize.languages
---

# Several languages

The same manual can exist in more than one language. Each person sees theirs, at the same addresses, and can switch in a menu. You do not need to have everything translated to start.

If you only want the buttons and messages in another language, and not the pages, see [Interface texts](../style/texts.md).

## Add a second language

Imagine that your manual is in English and you want to offer it in Spanish.

### 1. List the languages

In the file [`config/manual.php`](../options/configuration.md#create-the-configuration-file), write the languages. Start with the main one, which is what people with a language outside the list see:

```php
'languages' => ['en', 'es'],
```

### 2. Separate the pages in folders

Create a folder for each language, with the name you used in the list, and move everything you already have to `en`. Only the `_images` folder stays where it is:

```
docs/manual
├── _images/              images of every language
├── en/
│   ├── index.md
│   └── first-steps.md
└── es/
```

From now on, the pages outside these folders are ignored.

### 3. Translate the first page

Copy `en/first-steps.md` to `es/first-steps.md` and translate the text. **Keep the name of the file**, because it is what connects a page to its translation. If the page has a [`key`](../write/page-settings.md#give-the-page-a-fixed-name), keep it too.

Open `/manual/first-steps`. Next to the theme button, there is now a language menu. Choose *Español*, and the page changes without changing its address.

### 4. Translate the buttons

The buttons and messages of the manual already come in English and Brazilian Portuguese. For Spanish, [translate the interface](../style/texts.md#translate-to-another-language). Until you do, they appear in English.

### 5. See what is missing

`manual:build` lists the pages without a translation, and this does not make it fail:

```bash
php artisan manual:build
```

```
Not translated to "es": en/customers/register-a-customer.md
```

> [!TIP]
> In a new manual, set `languages` before running `manual:init`, and the first pages are created in the folder of each language. After that, `manual:make "First steps" --language=es` chooses which one to create in.

## Publish before translating everything

A page that has not been translated yet opens in a language that has it, with the menu and the search in that language too. The links to it work in the same way, also with `doc()` and `doc_public()`. When you create the translation, the same links start to open it.

## Translate a screenshot

The images in `_images` appear in every language. If one of them shows texts, put the translated version in the folder of the language, with the same name:

```
docs/manual
├── _images/login.png         every language
└── es/_images/login.png      only Spanish
```

The pages still write `@image/login.png`, and each language shows its own.

## How the manual chooses the language

When someone opens the manual, it looks in this order:

1. The language the person already chose in the menu, kept in a cookie called `manual_language`, which applies only to the manual.
2. The language of the application: `APP_LOCALE`, or what it set for the person with `App::setLocale()`.
3. The first of the `languages` list.

A variant counts too: someone who uses `es_MX` sees `es`. To make the manual start in a language different from that of the application, set `MANUAL_LOCALE=es` in the `.env` file.

When switching languages, the person stays on the same page. If it is not translated, they go to the home page.

## Change the names in the menu

With the `intl` extension of PHP, each language appears with its own name, such as *Español*. The country only appears when there are two variants, such as *Português (Brasil)* and *Português (Portugal)*. Without the extension, languages other than Portuguese or English appear by their code, `es`.

To choose the names, write them in the list:

```php
'languages' => ['en' => 'English', 'es' => 'Español (Latinoamérica)'],
```

## Use the language menu of your application

If the application already has a language menu, two menus would be confusing. Turn off the one of the manual:

```php
'language_switcher' => false,
```

The manual then follows only the application and ignores old choices. If the application sets the language in a middleware of its own, add it to the manual too, after `web`:

```php
'middleware' => ['web', App\Http\Middleware\SetLocale::class],
```

## How to write the code of a language

The codes follow ISO 15897, as in Laravel: `es` for the language alone, `pt_BR` or `en_GB` when the country matters. The configuration also understands `pt-br`, but the folder must be called `pt_BR`. If it is not, `manual:build` tells you the right name.
