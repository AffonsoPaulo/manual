---
description: What to check before you publish, what to run on each deployment and how to keep errors out of production.
order: 1
icon: cloud-upload
---

# Deployment

Your manual ships with your app, because its files are part of your code. All you need to do is add one command to your deployment.

## Before your first deployment

Check three things:

1. **Access.** Manuals are public by default. If yours shouldn't be, [restrict access](../connect/access.md).
2. **App URL.** In your production `.env` file, `APP_URL` has to be the real URL, including `https`.
3. **Debug mode.** With `APP_DEBUG=false`, visitors don't see broken link warnings or error details.

## On every deployment

Add `manual:build` to the end of your script, after Laravel's cache commands:

```bash
php artisan config:cache
php artisan route:cache
php artisan manual:build
```

It checks every page and caches it, so nobody has to wait on the first visit:

```
Manual build complete: 23 documents scanned, 23 visible, 23 cached pages, 23 search documents.
```

If a page has an error, the command fails, which stops the deployment in most tools. Broken links, missing images and unclosed blocks only produce warnings. To stop the deployment for those as well, add `--strict`. Here's [everything it checks](../options/commands.md#check-the-manual).

## Catch errors before you deploy

It's better to find a problem while it's still in a pull request. Add the manual to your app's tests:

```php
public function test_the_manual_has_no_errors(): void
{
    $this->artisan('manual:build --strict')->assertSuccessful();
}
```

With `--strict`, the test also fails when there's nothing worse than a warning, such as a broken link.

## Serve styles from your web server

The package serves its own styles, scripts and fonts, so you don't have to publish anything. If you'd like Nginx or Apache to deliver those files without going through PHP, which is slightly faster, publish them on every deployment:

```bash
php artisan vendor:publish --tag=manual-assets --force
```

[!WARNING]
`--force` overwrites any changes you've made to those files. If you've [replaced one of them](../style/css-and-scripts.md#replace-a-built-in-file), don't use it.
[/WARNING]
