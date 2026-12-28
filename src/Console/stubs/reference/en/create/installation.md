---
title: Installation
description: Add the package to a Laravel application and open the first page.
order: 1
key: create.installation
---

# Installation

## Before you start

You need an application with Laravel **12** or **13** and PHP **8.3** or later. PHP needs the extensions `dom`, `fileinfo`, `libxml` and `mbstring`, which almost every installation already has.

If you plan to write the manual in [more than one language](../organize/languages.md), the `intl` extension is worth having too. With it, the menu shows the name of each language, such as *Español*. It is optional.

## Install the package

In the folder of the application, install the package with Composer:

```bash
composer require affonsopaulo/manual
```

Then create the first pages:

```bash
php artisan manual:init
```

The command shows the files it created and, at the end, the address of the manual:

```
created guide/index.md
created guide/writing-pages.md
created index.md
Manual scaffold complete: 3 created, 0 overwritten, 0 skipped.
Edit the files in /app/docs/manual
See them at http://localhost/manual
```

Open the address. The manual already works, with a home page and an example section. The pages come in the language of the application, set in `APP_LOCALE`, in English or Brazilian Portuguese.

## What was created

Everything is in `docs/manual`, an ordinary folder of the application, which you add to Git with the rest of the code:

```
docs/manual
├── _images/               screenshots and other images
├── index.md               the home page
└── guide/                 a section of the menu
    ├── index.md
    └── writing-pages.md   examples to copy
```

Try it: open `index.md`, change a sentence, save and reload the page. This is how you work with the manual all the time.

> [!IMPORTANT]
> **The manual is public by default.** Anyone who reaches the address can read it. If the content is only for your team or for people with an account, [choose who can read it](../connect/access.md) before publishing.

## Have this documentation on your computer

The pages you are reading also come with the package. To have them at hand, create them in a test project, and not in the application where you write your manual, because they would mix with your pages:

```bash
php artisan manual:init --reference
```

## The next step

The example pages show that everything works, but they do not talk about your system yet. In [Your first manual](first-manual.md), you replace the example with real content.
