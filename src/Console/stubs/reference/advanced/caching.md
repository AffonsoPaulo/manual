---
title: Caching
description: How the manifest and page cache layers work, and how to configure and control them.
order: 1
key: advanced.caching
---

# Caching

Manual uses two independent cache layers to keep responses fast without needing a dedicated cache server or queue worker.

---

## The manifest cache

The manifest cache stores the entire scanned document graph for the source directory: every document descriptor (title, route, front matter, headings, plain text), and the resolved links between them. The navigation tree and the search index are built from it.

**Cache key:** derived from the `source_path` value and an **inventory signature** — a hash of every file path and its size and modification time (`mtime`) in the source directory.

**Automatic invalidation:** any file added, removed, or saved invalidates the manifest on the next request. The page is re-scanned transparently — no manual intervention is required in development.

---

## The page cache

Each rendered document is cached individually, keyed on:

- The manifest signature (see above).
- The document's relative path.

Because every page cache key includes the manifest signature, **any file change rebuilds the manifest and effectively invalidates all page caches**. Each page is then re-rendered the next time it is requested, or all at once by running `manual:build`.

Cached URLs do not depend on the host, so a cache warmed by `manual:build` is valid for every domain that serves the application. They depend on the scheme: `APP_URL` must start with `https` when the site does.

---

## Cache configuration

```php
// config/manual.php
'cache_store' => env('MANUAL_CACHE_STORE'),
'cache_ttl'   => 3600,
```

### `cache_store`

The Laravel cache store to use. `null` (the default) falls back to the application's default store. To use a dedicated store:

```env
MANUAL_CACHE_STORE=redis
```

Using a persistent store like Redis or Memcached in production means the cache survives deployments (until `manual:build` or `manual:clear` is run).

### `cache_ttl`

How long items remain in cache before expiring.

| Value | Behaviour |
|---|---|
| `3600` (default) | Items expire after one hour and are re-rendered on the next request. |
| `null` | Items never expire. File changes are still noticed, and `manual:clear` removes the entries of old versions. |
| `0` or negative | Cache is bypassed entirely. Every request re-renders. |

File changes are detected on every request, so local development needs no special setting.

---

## Artisan commands

### `manual:build`

Scans the source directory, validates all routes, renders every page, and warms both cache layers. Run this after each deployment:

```bash
php artisan manual:build
```

Output:

```
Manual build complete: 15 documents scanned, 15 visible, 15 cached pages, 15 search documents.
```

The command lists every invalid document and exits with a non-zero code, making it safe to use in CI pipelines. Links to Markdown files that do not exist, and images missing from the images folder, are listed as warnings.

### `manual:clear`

Flushes every cache key managed by the package. The next request triggers a full re-scan and re-render:

```bash
php artisan manual:clear
```

Use this when you want to force a full rebuild without waiting for the TTL to expire, or after changing configuration values that affect rendering.

---

## Recommended production setup

1. Set `cache_store` to a persistent driver (`redis`, `memcached`, or `database`).
2. Set `cache_ttl` to `null` so pages are only re-rendered when files change or `manual:build` is run.
3. Add `php artisan manual:clear` and `php artisan manual:build` to your deployment script, so entries of previous versions are removed and the cache is warm after each release.
