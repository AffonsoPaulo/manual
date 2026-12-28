---
title: Address and folder of the manual
description: Replace /manual with another address and keep the files where you prefer.
order: 2
key: connect.location
---

# Address and folder of the manual

## Choose the address of the manual

The manual opens at `/manual`. To use another address, change `route_prefix`:

```php
'route_prefix' => 'help',
```

The home page is now `/help`, and the others follow: `/help/invoices/issue-an-invoice`. The links between the pages and those created with `route()` adjust by themselves.

> [!NOTE]
> If the application uses `php artisan route:cache`, run the command again after this change.

## Use the manual as the whole site

If the application exists only to show the documentation, leave the prefix empty:

```php
'route_prefix' => '',
```

The manual now opens at `/`. The routes of your application still come first, and the manual gets what is left. For this reason, delete the `/` route that comes in `routes/web.php` in a new application.

An address that belongs to no page shows the 404 error of the application. A route created with `Route::fallback()` is no longer called.

## Keep the files in another folder

The files are in `docs/manual`. To change this, write a folder of the application in `source_path`:

```php
'source_path' => 'content/help',
```

Or a full path, if the files are outside it or are sent by another system:

```php
'source_path' => storage_path('manual'),
```

Move the files you already have to the new folder. The commands `manual:init` and `manual:make` now create the pages there.
