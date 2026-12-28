---
description: Move your manual to another path or domain and keep its files wherever you like.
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

## Give your manual its own domain

To open your manual at an address of its own, such as `help.example.com`, set the domain in your `.env` file:

```env
MANUAL_DOMAIN=help.example.com
```

`route_prefix` still applies. Leave it empty to open the manual at the root of the domain:

| `route_prefix` | `domain` | Page URL |
|---|---|---|
| `'manual'` | `null` | `example.com/manual/invoices` |
| `''` | `'help.example.com'` | `help.example.com/invoices` |
| `'manual'` | `'help.example.com'` | `help.example.com/manual/invoices` |

The domain has to point to the same app, both in your DNS and in your web server, and it needs an `https` certificate. The manual no longer opens on your other domains, and the old URL doesn't redirect.

Links to your app's screens, including the ones in `links`, now use `APP_URL`, so make sure it holds your app's real URL.

### Stay signed in across domains

If your manual [requires a login](access.md), share the session with your app. In your `.env` file, set the main domain with a dot in front:

```env
SESSION_DOMAIN=.example.com
```

With an empty prefix, the login screen also has to open on your app's domain, because the manual's domain only has manual pages. In `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->redirectGuestsTo(fn () => config('app.url') . '/login');
})
```

After signing in, readers go back to the page they were trying to open.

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
