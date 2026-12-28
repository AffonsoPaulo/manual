---
description: Move your manual away from /manual and keep its files wherever you like.
order: 2
icon: map-pin
---

# URL and folder

## Manual URL

By default, your manual is at `/manual`. To put it somewhere else, change `route_prefix`:

```php
'route_prefix' => 'help',
```

The home page is now at `/help`, and every other page follows: `/help/invoices/issue-an-invoice`. Links between pages and links created with `route()` adjust themselves.

[!NOTE]
If your app uses `config:cache` and `route:cache`, run both again after making this change, in that order.
[/NOTE]

## Serve the manual from the root of your site

If your app exists only to serve the documentation, leave the prefix empty:

```php
'route_prefix' => '',
```

Your manual is now at `/`. Your app's own routes still take priority, and the manual handles everything else. In a new project, that means you'll need to remove the `/` route that comes in `routes/web.php`.

URLs that don't match any page show your app's 404 page. In this mode, routes defined with `Route::fallback()` are no longer called.

## Files folder

Your files live in `docs/manual`. To use a different folder in your project, change `source_path`:

```php
'source_path' => 'content/help',
```

If the files are outside your project or uploaded by another system, use the full path:

```php
'source_path' => storage_path('manual'),
```

Move your existing files to the new folder. From then on, `manual:init` and `manual:make` create pages there.
