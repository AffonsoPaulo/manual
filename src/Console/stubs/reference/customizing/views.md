---
title: Views
description: Add a footer, change the structure of the screens or replace the page view.
order: 2
key: customizing.views
---

# Views

Publish the views when the [configuration](appearance.md) is not enough:

```bash
php artisan vendor:publish --tag=manual-views
```

The files in `resources/views/vendor/manual` replace the ones of the package. **Keep only the files you change** and delete the others, so they keep following the updates.

## Example: a footer

`partials/footer.blade.php` is empty on purpose and appears at the end of every screen:

```blade
<footer style="padding: 1.5rem; text-align: center">
    Questions? Write to <a href="mailto:help@example.com">help@example.com</a>.
</footer>
```

## Files

| View | Purpose |
|---|---|
| `layout.blade.php` | Structure shared by every screen |
| `page.blade.php` | Page of the manual |
| `not-found.blade.php`, `error.blade.php`, `empty.blade.php` | 404, error and manual without pages |
| `partials/head.blade.php` | Styles, scripts and meta tags |
| `partials/topbar.blade.php`, `partials/sidebar.blade.php` | Top bar of small screens and sidebar |
| `partials/brand.blade.php`, `partials/links.blade.php` | Logo and title, and the links below the menu |
| `partials/language-switcher.blade.php`, `partials/theme-toggle.blade.php` | Language menu and theme button |
| `partials/navigation.blade.php`, `partials/search.blade.php` | Menu and search |
| `partials/breadcrumbs.blade.php`, `partials/toc.blade.php`, `partials/pagination.blade.php` | Parts of the page around the content |
| `partials/children.blade.php` | List of pages of a section |
| `partials/problems.blade.php` | Notice with the invalid pages, while `APP_DEBUG` is on |
| `partials/footer.blade.php` | Empty, for your footer |

The layout also has the Blade stacks `manual-head` and `manual-scripts`.

## Variables

Every screen receives:

| Variable | Content |
|---|---|
| `$siteTitle` | Title of the manual |
| `$navigation` | Items of the menu |
| `$searchEndpoint` | Address of the [search index](../reference/search-index.md), or `null` when the search is off |
| `$assetsEnabled` | Value of `assets.enabled` |
| `$problems` | Invalid pages, only while `APP_DEBUG` is on |

`page.blade.php` also receives:

| Variable | Type | Content |
|---|---|---|
| `$page` | `RenderedManualPage` | The page, with `articleHtml()`, `titleAnchor()`, `tableOfContents()`, `$children` and `$editUrl` |
| `$document` | `DocumentDescriptor` | Title, address, headings and front matter |
| `$breadcrumbs` | `list<BreadcrumbItem>` | Items with `title` and `url` |
| `$previousPage`, `$nextPage` | `array{title: string, url: string}\|null` | Neighbors in reading order |

To use a view with another name for the pages, set it in the configuration:

```php
'view' => 'manual.page',  // resources/views/manual/page.blade.php
```

## Content of new pages

`manual:make` writes new pages from a template. Publish it to include, for example, the sections every page of yours must have:

```bash
php artisan vendor:publish --tag=manual-stubs
```

Edit `stubs/manual/make-doc.md`. The placeholders are `{{ front_matter }}`, `{{ title }}` and `{{ content }}`. The title is escaped for Markdown, so use it in the heading and not in the front matter.
