---
title: Screens
description: Add a footer, change parts of the page or use a Blade view of your own.
order: 3
key: style.screens
---

# Screens

The screens of the manual are Blade views, and you can replace any of them. Start with the configuration and the CSS, which are less work when you update, and come here when you want to add or remove parts of the screen.

## Add a footer

This is the most common case, and the package already has a place for it. Create the file `resources/views/vendor/manual/partials/footer.blade.php`:

```blade
<footer style="padding: 1.5rem; text-align: center">
    Questions? Write to <a href="mailto:help@example.com">help@example.com</a>.
</footer>
```

The footer appears at the end of every screen. This works because Laravel uses a file of this folder in place of the file with the same name in the package.

## Change a part of the screen

To change something that already exists, start with the original version. Publish the views:

```bash
php artisan vendor:publish --tag=manual-views
```

Now edit the one you need in `resources/views/vendor/manual`. **Keep only the ones you change** and delete the others, so they keep getting the updates of the package.

For example, to show a badge next to the name of the manual, add a line at the end of `partials/brand.blade.php`:

```blade
<span class="badge">Beta</span>
```

These are the files:

| File | What it shows |
|---|---|
| `layout.blade.php` | The structure of every screen |
| `page.blade.php` | A page of the manual |
| `not-found.blade.php`, `error.blade.php`, `empty.blade.php` | Page not found, page with an error and manual without pages |
| `partials/head.blade.php` | Styles, scripts and meta tags |
| `partials/topbar.blade.php`, `partials/sidebar.blade.php` | The top bar, on small screens, and the sidebar |
| `partials/brand.blade.php`, `partials/links.blade.php` | The logo with the name and the links below the menu |
| `partials/language-switcher.blade.php`, `partials/theme-toggle.blade.php` | The language menu and the theme button |
| `partials/navigation.blade.php`, `partials/search.blade.php` | The menu and the search box |
| `partials/breadcrumbs.blade.php`, `partials/toc.blade.php`, `partials/pagination.blade.php` | The breadcrumbs, the table of contents and the previous and next links |
| `partials/children.blade.php` | The list of pages of a section |
| `partials/problems.blade.php` | The warning with the pages that have an error, while `APP_DEBUG` is on |
| `partials/footer.blade.php` | Nothing. It is the place for your footer |

## Use your own view for the pages

If you want to build the page your way, instead of editing the one of the package, create a view in the application. This example, in `resources/views/manual/page.blade.php`, shows the title, the text and a link to the next page:

```blade
@extends('manual::layout')

@section('title', $document->title . ' · ' . $siteTitle)

@section('content')
<div class="manual-page">
    <h1>{{ $document->title }}</h1>

    <article class="manual-article">
        {!! $page->articleHtml() !!}
    </article>

    @if ($nextPage)
        <a href="{{ $nextPage['url'] }}">Continue in {{ $nextPage['title'] }}</a>
    @endif
</div>
@endsection
```

Then tell the manual to use it:

```php
'view' => 'manual.page',
```

By extending `manual::layout`, the page keeps the menu and the search. If you prefer the layout of your application, change the first line.

The view receives these variables:

| Variable | What it contains |
|---|---|
| `$document` | The page, a `DocumentDescriptor`: `title`, `description`, `headings` and the rest of the data |
| `$page` | The finished content, a `RenderedManualPage`: `articleHtml()`, `tableOfContents()`, `titleAnchor()`, `$page->children` with the pages of the section and `$page->editUrl` with the edit link |
| `$breadcrumbs` | The breadcrumbs, a list of `BreadcrumbItem` with `title` and `url` |
| `$previousPage`, `$nextPage` | The neighboring pages, with `title` and `url`, or `null` |

And these, available on every screen:

| Variable | What it contains |
|---|---|
| `$siteTitle` | The name of the manual |
| `$navigation` | The items of the menu |
| `$searchEndpoint` | The address of the [search](../connect/search.md), or `null` if it is off |
| `$assetsEnabled` | Whether the styles of the package are on |
| `$problems` | The pages with an error, only while `APP_DEBUG` is on |

## Add something to a single screen

The layout has two Blade stacks: `manual-head`, at the end of the `<head>`, and `manual-scripts`, at the end of the `<body>`. Use them in your view to load something only there:

```blade
@push('manual-scripts')
    <script src="{{ asset('js/rate-page.js') }}"></script>
@endpush
```

## Change the template of new pages

`manual:make` creates the pages from a template. If all your pages should have the same parts, put them in it:

```bash
php artisan vendor:publish --tag=manual-stubs
```

Edit `stubs/manual/make-doc.md`:

```md
---
{{ front_matter }}
---

# {{ title }}

{{ content }}

## Who can do it

## Step by step
```

The next page you create already comes with the two parts. Use `{{ title }}` only in the title of the text, because it comes prepared for Markdown and may break the data at the top.
