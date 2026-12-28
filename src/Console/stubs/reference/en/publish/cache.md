---
description: When to clear the cache, and how to adjust it to your app.
order: 2
icon: database-zap
---

# Caching

The manual keeps finished pages in a cache so they open faster. You don't have to manage it: save, create or delete a file, and the next visit shows the new version.

The defaults suit most apps. This page covers the exceptions.

## Apps with more than one server

Use a cache that all of your servers share, such as Redis:

```env
MANUAL_CACHE_STORE=redis
```

The value is the name of a store in `config/cache.php`. Without this line, the manual uses your app's default cache.

## A separate cache for the manual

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

Then set `MANUAL_CACHE_STORE=manual`.

## Cache lifetime

Each page stays in the cache for an hour. If your content hardly ever changes, you can remove the time limit in `config/manual.php`:

```php
'cache_ttl' => null,
```

Without a time limit, old versions aren't removed automatically, so clear the cache on each deployment before building the pages:

```bash
php artisan manual:clear
php artisan manual:build
```

To set a different limit, give the value in seconds: `86400` is one day. With `0`, nothing is cached, which is rarely a good idea.

## When to clear the cache

You never have to clear the cache after editing the manual's files. Run `manual:clear` when you change something the package can't detect, such as the code of a [Markdown extension](../options/configuration.md#add-markdown-extensions) or the view of a [block](../write/blocks.md#create-your-own-block). It only clears the manual's cache and leaves the rest of your app's cache alone.
