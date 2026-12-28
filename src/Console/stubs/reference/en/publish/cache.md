---
title: Cache
description: Why the pages are never out of date and when it is worth changing something.
order: 2
key: publish.cache
---

# Cache

Turning Markdown into a page takes a little time, so the package does it once and keeps the result. You do not need to take care of this: when you save, create or delete a file, the next visit already sees the change.

This works because the package compares the name, the size and the modification date of the files. If something changed, it makes the pages again.

The result does not depend on the domain, so what `manual:build` prepares applies to every domain of the application. It depends on the address being `http` or `https`, which is why `APP_URL` must be right.

The default suits most applications. The next parts are for the other cases.

## If the application runs on more than one server

Use a cache that every server can see, such as Redis. This way, each page is prepared only once:

```env
MANUAL_CACHE_STORE=redis
```

The value is the name of a store of `config/cache.php`. Without it, the manual uses the default cache of the application.

## If you want a cache only for the manual

Create a store in `config/cache.php`:

```php
'stores' => [
    'manual' => [
        'driver' => 'redis',
        'connection' => 'default',
        'prefix' => 'manual_',
    ],
],
```

And set `MANUAL_CACHE_STORE=manual`.

## If the pages almost never change

A stored page is valid for one hour and is then made again, even without changes. To keep it without a limit, change `cache_ttl` in `config/manual.php`:

```php
'cache_ttl' => null,
```

What belongs to old versions no longer leaves by itself, so clear it on the deploy, before preparing the pages:

```bash
php artisan manual:clear
php artisan manual:build
```

A number sets the limit in seconds: `86400` is one day. With `0`, nothing is stored, which is rarely useful.

## When to clear it

Changes in the files never need clearing. Run `manual:clear` when you change something the package cannot see, such as the code of a [Markdown extension](../options/configuration.md#add-features-to-markdown) of yours. It deletes only what belongs to the manual and does not touch the rest of the cache of the application.
