---
description: Add a footer, change parts of a page or use your own Blade view.
order: 4
icon: layout-template
---

# Views

The manual is built from Blade views, and you can replace any of them. Before you do, check whether the [configuration file](layout.md) or some [CSS](css-and-scripts.md) would do the job, since both are easier to live with when you update the package. Reach for the views when you need to add or remove parts of a page.

## Add a footer

This is the most common change, and there's already a spot reserved for it. Create `resources/views/vendor/manual/partials/footer.blade.php`:

```blade
<footer style="padding: 1.5rem; text-align: center">
    Questions? Email us at <a href="mailto:help@example.com">help@example.com</a>.
</footer>
```

The footer appears at the bottom of every page. This works because Laravel uses the files in this folder instead of the package's files with the same name.

## Change part of a page

To change something that's already there, start from the original view. Publish the views:

```bash
php artisan vendor:publish --tag=manual-views
```

Then edit the one you need in `resources/views/vendor/manual`. **Keep only the ones you change** and delete the rest. The package's own versions are used for those, so they stay up to date.

For example, to show a badge next to the manual's name, add a line at the end of `partials/brand.blade.php`:

```blade
<span class="badge">Beta</span>
```

These are the files you can change:

| File | What it shows |
|---|---|
| `layout.blade.php` | The structure shared by every page |
| `page.blade.php` | A page of the manual |
| `home.blade.php` | The home page with `layout: home` |
| `not-found.blade.php`, `error.blade.php`, `empty.blade.php` | Page not found, page with an error and manual with no pages |
| `partials/head.blade.php` | Styles, scripts and meta tags |
| `partials/topbar.blade.php`, `partials/sidebar.blade.php` | The top bar and the sidebar |
| `partials/brand.blade.php`, `partials/links.blade.php` | The logo and name, and the links below the menu |
| `partials/social.blade.php` | Social links |
| `partials/language-switcher.blade.php`, `partials/theme-toggle.blade.php` | The language menu and the theme button |
| `partials/reading-settings.blade.php`, `partials/shortcuts.blade.php` | The reading settings and the list of shortcuts |
| `partials/navigation.blade.php` | The menu |
| `partials/search-button.blade.php`, `partials/search.blade.php` | The search button and dialog |
| `partials/search-keys.blade.php` | The search shortcut, such as Ctrl + K |
| `partials/breadcrumbs.blade.php`, `partials/dates.blade.php` | Breadcrumbs and dates |
| `partials/toc.blade.php`, `partials/page-actions.blade.php` | The outline and the page buttons |
| `partials/pagination.blade.php` | The *Previous* and *Next* buttons |
| `partials/children.blade.php` | The cards for the pages in a section |
| `partials/cards.blade.php` | Each card, on every page that has them |
| `partials/video.blade.php` | The player of each [video](../write/images.md#videos) |
| `partials/problems.blade.php` | The warnings at the top of the page, shown while `APP_DEBUG` is on |
| `partials/footer.blade.php` | Nothing. It's reserved for your footer |
| `blocks/` | One view for each [block](../write/blocks.md#create-your-own-block), such as `blocks/hero.blade.php` |

## Use your own view

If you'd rather build the page from scratch than edit the package's version, create a view in your app. This example, saved as `resources/views/manual/page.blade.php`, shows the title, the content, the cards of a section without text and a link to the next page:

```blade
@extends('manual::layout')

@section('title', $document->title . ' · ' . $siteTitle)

@section('content')
<div class="manual-page">
    <h1>{{ $document->title }}</h1>

    <article class="manual-article">
        {!! $page->articleHtml() !!}
    </article>

    @includeWhen($page->children !== [] && trim($page->articleHtml()) === '', 'manual::partials.children', ['children' => $page->children])

    @if ($nextPage)
        <a href="{{ $nextPage['url'] }}">Next page: {{ $nextPage['title'] }}</a>
    @endif
</div>
@endsection
```

Then set it in the configuration file:

```php
'view' => 'manual.page',
```

Since it extends `manual::layout`, the menu and search are still there. A home page with `layout: home` doesn't use this view: to change it, edit `home.blade.php`. To use your app's own layout, change the first line.

Your view receives these variables:

| Variable | What it holds |
|---|---|
| `$document` | The page's data, as a `DocumentDescriptor`: `title`, `description`, `headings` and more |
| `$page` | The rendered content, as a `RenderedManualPage`: `articleHtml()`, `tableOfContents()`, `titleAnchor()`, `$page->children` with the pages in the section, `$page->actions` with the buttons you chose, `markdown()` with the original text and `$page->editUrl` with the edit link |
| `$breadcrumbs` | The breadcrumbs, as a list of `BreadcrumbItem` with `title` and `url` |
| `$previousPage`, `$nextPage` | The previous and next pages, with `title` and `url`, or `null` |

These are available in every view:

| Variable | What it holds |
|---|---|
| `$siteTitle` | The manual's name |
| `$navigation` | The menu items |
| `$searchEndpoint` | The URL of the [search](../connect/search.md) file, or `null` if search is off |
| `$assetsEnabled` | Whether the package's styles are on |
| `$problems`, `$warnings` | The pages with errors and the warnings for the current page, only while `APP_DEBUG` is on |

## Load files from your view

The layout has two Blade stacks: `manual-head`, at the end of `<head>`, and `manual-scripts`, at the end of `<body>`. Use them in your view to load a file only where that view is used:

```blade
@push('manual-scripts')
    <script src="{{ asset('js/rate-page.js') }}"></script>
@endpush
```

## Change the template for new pages

`manual:make` creates pages from a template. If yours should all have the same structure, edit it:

```bash
php artisan vendor:publish --tag=manual-stubs
```

You'll find the file at `stubs/manual/make-doc.md`:

```md
---
{{ front_matter }}
---

# {{ title }}

{{ content }}

## Who can do this

## Steps
```

From now on, new pages start with those two parts. Only use `{{ title }}` in the heading: its value is prepared for Markdown and could break the YAML at the top of the file.
