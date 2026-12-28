---
title: Deploy and cache
description: What to run on each deploy, and why pages are never out of date.
order: 1
key: production.deploy
---

# Deploy and cache

## On each deploy

Set `APP_URL` with the `https` of production, and run after the commands that cache the configuration and the routes:

```bash
php artisan manual:build
```

It renders every page in advance and stops the deploy when a page is invalid. See [what it checks](../reference/commands.md#manualbuild).

Nothing else is required: styles, scripts and fonts are served by the package. To let the web server deliver them, which is a little faster, publish them on each deploy:

```bash
php artisan vendor:publish --tag=manual-assets --force
```

## How the cache works

The package keeps the list of pages and the HTML of each one. The key of the cache comes from the path, size and modification time of the files, so saving, adding or deleting a file is enough for the next visit to see the change. You do not need to clear anything while you write.

The cache does not depend on the host, so what `manual:build` prepares works for every domain of the application. It depends on the scheme, which is why `APP_URL` matters.

## Tune it

| Situation | Setting |
|---|---|
| More than one server | Point `cache_store` to a shared store, such as `redis` |
| Avoid rendering pages again without a change | `cache_ttl` as `null`, and `manual:clear` before `manual:build` on deploy, to remove the entries of old versions |
| Turn the cache off | `cache_ttl` as `0`. Rarely needed, since changes are always noticed |

To separate the cache of the manual from the one of the application, create a store in `config/cache.php` and set `MANUAL_CACHE_STORE=manual`:

```php
'stores' => [
    'manual' => [
        'driver' => 'redis',
        'connection' => 'default',
        'prefix' => 'manual_',
    ],
],
```
