---
description: Add the package to a Laravel app and open your first page.
order: 1
icon: download
---

# Installation

## Requirements

- Laravel **12** or **13**
- PHP **8.3** or later, with the `dom`, `fileinfo`, `libxml` and `mbstring` extensions, which most installations already have enabled

If your manual will be available in [more than one language](../organize/languages.md), consider installing the `intl` extension too. It's optional, and it lets the menu show each language by its own name, such as *Español*.

## Install the package

From the root of your project, install the package with Composer:

```bash
composer require affonsopaulo/manual
```

Then generate the first pages:

```bash
php artisan manual:init
```

The command lists the files it created, followed by the URL of your manual:

```
created guide/index.md
created guide/writing-pages.md
created index.md
Manual scaffold complete: 3 created, 0 overwritten, 0 skipped.
Edit the files in /app/docs/manual
See them at http://localhost/manual
```

Open that URL in your browser. Your manual is up and running, with a home page and an example section. The pages are created in the language set in `APP_LOCALE`, either English or Brazilian Portuguese.

## What was created

Everything lives in `docs/manual`, a regular folder in your project that you commit to Git along with your code:

```
docs/manual
├── _images/               screenshots and other images
├── index.md               the home page
└── guide/                 a section in the menu
    ├── index.md
    └── writing-pages.md   examples to copy
```

Try it out: open `index.md`, change a sentence, save and go back to the browser, where the page refreshes itself. That's all there is to the everyday workflow.

[!IMPORTANT]
**Manuals are public by default.** Anyone with the URL can read yours. If it's meant for your team or for people with an account, [restrict access](../connect/access.md) before you publish it.
[/IMPORTANT]

## Read this documentation locally

The pages you're reading ship with the package. If you'd like a local copy, don't generate it in the project where you're writing your own manual, because the files would get mixed up with yours. Use a test project instead:

```bash
php artisan manual:init --reference
```

## Next step

The example pages prove that everything works, but they don't say anything about your app yet. You'll fix that in [Your first manual](first-manual.md).
