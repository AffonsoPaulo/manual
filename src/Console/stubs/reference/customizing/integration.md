---
title: Integration
description: Restrict who can read, change the address and connect the manual to the application.
order: 4
key: customizing.integration
---

# Integration

## Restrict the access

The manual is public by default. `middleware` applies to the pages, the images and the search:

```php
'middleware' => ['web', 'auth'],
```

Any middleware of the application works, for example to open the manual only to a role:

```php
'middleware' => ['web', 'auth', 'role:editor'],
```

The styles and scripts of the package stay public. They have no content of the manual.

## Change the address

```php
'route_prefix' => 'help',   // /help, /help/invoices...
'route_prefix' => '',       // the manual is the home page of the site
```

With an empty prefix, the routes of your application come first and the manual receives what is left. Unknown addresses show the 404 page of the application, and `Route::fallback()` is no longer called.

If you use `route:cache`, run it again after changing the prefix.

## Link to the manual

Use the route `manual.document` with the address of the page inside the manual, or without it for the home page:

```blade
<a href="{{ route('manual.document') }}">Manual</a>
<a href="{{ route('manual.document', 'invoices/issuing-an-invoice') }}">Need help?</a>
```

## Link back to the application

`links` appear below the menu, on every page:

```php
'links' => ['Back to the system' => '/dashboard'],
```

Inside the text, use [`route()`](../writing/links.md#to-a-screen-of-the-application).

## Let people suggest changes

`edit_url` adds an "Edit this page" link that opens the file in your repository:

```env
MANUAL_EDIT_URL=https://github.com/you/app/edit/main/docs/manual/{path}
```

## Keep the files somewhere else

`source_path` accepts a folder of the application or an absolute path:

```php
'source_path' => 'content/help',
'source_path' => storage_path('manual'),
```

## Content Security Policy

If the application uses the nonce of `Vite::useCspNonce()`, the scripts and the inline style of the manual carry it too. The stylesheets come from the same domain, so `style-src 'self'` covers them.
