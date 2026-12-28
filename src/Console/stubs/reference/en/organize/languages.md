---
description: Offer your manual in more than one language and translate it at your own pace.
order: 3
icon: languages
---

# Multiple languages

A single manual can be available in several languages. Everyone sees the content in their own language at the same URL, and they can switch languages from the menu. You don't have to translate everything before you start.

If you only want to change the language of the buttons and messages, not of the pages, see [Interface text](../style/texts.md).

## Add a language

Let's say your manual is in English and you want to offer a Spanish version.

### 1. List your languages

Add the languages to [`config/manual.php`](../options/configuration.md#create-the-configuration-file). The first one is the main language, used when a reader's language isn't available:

```php
'languages' => ['en', 'es'],
```

### 2. Split the pages into folders

Create a folder for each language, named with the same code you used in the list, and move everything you have into `en`. Folders that start with `_`, such as `_media` and `_includes`, stay where they are:

```
docs/manual
├── _media/                  images and videos for every language
├── en/
│   ├── index.md
│   └── getting-started.md
└── es/
```

From now on, pages outside these folders are ignored.

### 3. Translate your first page

Copy `en/getting-started.md` to `es/getting-started.md` and translate the text. **Keep the file name the same**, along with the `slug` or `url` if there is one: a page is matched with its translation by the URL, which has to be the same. If the page has a [`key`](../write/page-settings.md#permanent-key), keep that too.

If you'd rather start from an empty page, repeat the path and give the translated title. The command copies from the original what has to stay the same, such as the `slug`, the `key` and the icon:

```bash
php artisan manual:make getting-started --language es --title "Primeros pasos"
```

To create a new page in every language at once, use `all`. Languages that already have the page keep theirs:

```bash
php artisan manual:make invoices/issue --language all
```

Open `/manual/getting-started`. There's now a language menu at the top, next to the theme button. Choose *Español*: the content changes and the URL stays the same.

### 4. Translate the interface

The manual's buttons and messages come in English and Brazilian Portuguese. For Spanish, you'll need to [translate the interface](../style/texts.md#translate-into-another-language). Until you do, that text appears in English.

### 5. See what's left to translate

`manual:build` lists the pages that haven't been translated yet. These are only warnings, so the command doesn't fail:

```bash
php artisan manual:build
```

```
Not translated to "es": en/customers/add-a-customer.md
```

[!TIP]
Starting from scratch? Set `languages` before you run `manual:init`, and the first pages will be created in each language's folder. After that, use `manual:make "Getting started" --language en` to choose the language of a new page.
[/TIP]

## Publish before everything is translated

A page without a translation opens in a language it does exist in, with the menu and search in that same language. Links to it work as usual, including those written with `doc()` and `doc_public()`. As soon as you add the translation, those links open it instead.

## Screenshots for each language

Images and videos in `_media` are shared by every language. If one of them contains text, put the translated version in the language's folder under the same name:

```
docs/manual
├── _media/login.png         every language
└── es/_media/login.png      Spanish only
```

Nothing changes in your pages. Keep writing `@media/login.png`, and each language shows its own version. The same goes for [files to download](../write/files.md), in the `_files` folder.

If the image has a [dark theme version](../write/images.md#images-for-the-dark-theme), translate both. When a language's folder only has the light one, it's used in both themes, so a screenshot never switches language along with the theme.

## How the language is chosen

When someone opens the manual, it looks for a language in this order:

1. The one they picked from the menu.
2. Your app's language: `APP_LOCALE`, or whatever was set with `App::setLocale()`.
3. The first language in your `languages` list.

Regional variants are recognized too, so someone using `es_MX` sees the `es` version. To open the manual in a different language from your app, set `MANUAL_LOCALE=es` in your `.env` file.

When people switch languages, they stay on the same page. If that page hasn't been translated yet, they're taken to the home page.

## Language names

With PHP's `intl` extension, each language appears under its own name, such as *Español*. The country is only shown when you have two variants, such as *English (United States)* and *English (United Kingdom)*. Without the extension, a language appears as a code, like `es`, unless the [interface has been translated](../style/texts.md#translate-into-another-language) into it.

To choose the names yourself, add them to the list:

```php
'languages' => ['en' => 'English', 'es' => 'Español (Latinoamérica)'],
```

## Use your app's language switcher

If your app already has a language switcher, turn off the manual's so there aren't two:

```php
'language_switcher' => false,
```

The manual then follows your app's language and ignores any earlier choices. If one of your middleware sets the language, add it to the manual as well, after `web`:

```php
'middleware' => ['web', App\Http\Middleware\SetLocale::class],
```

## Language codes

Codes follow ISO 15897, the same standard Laravel uses: `es` for a language, and `pt_BR` or `en_GB` when the region matters. You can write `pt-br` in the configuration file, but the folder has to be named `pt_BR`. If it isn't, `manual:build` tells you the correct name.
