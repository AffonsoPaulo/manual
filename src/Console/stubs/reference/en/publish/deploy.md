---
title: Publish
description: What to check before, what to run on each deploy and how to keep an error from going online.
order: 1
key: publish.deploy
---

# Publish

The manual goes online with the application, because the files are part of the code. Only one command is missing in your deploy.

## Before the first time

Check three things:

1. **Who can read.** The manual is public by default. If it should not be, [restrict the access](../connect/access.md).
2. **The address of the application.** In the production `.env`, `APP_URL` must have the real address, with `https`.
3. **The development mode.** With `APP_DEBUG=false`, visitors do not see warnings about broken links or details of errors.

## On each deploy

Add `manual:build` to the end of your script, after the cache commands of Laravel:

```bash
php artisan config:cache
php artisan route:cache
php artisan manual:build
```

It checks every page and leaves them ready, so no one waits on the first visit. If a page has an error, the command ends with a failure, and most deploy tools stop there:

```
Manual build complete: 23 documents scanned, 23 visible, 23 cached pages, 23 search documents.
```

Broken links and missing images appear as warnings and do not stop the deploy. See [everything it checks](../options/commands.md#check-the-manual).

## Find the error before the deploy

It is better to know about a problem in the pull request. Include the manual in the tests of the application:

```php
public function test_the_manual_has_no_errors(): void
{
    $this->artisan('manual:build')
        ->doesntExpectOutputToContain('Broken link')
        ->assertSuccessful();
}
```

With the second line, the test also fails when someone leaves a broken link.

## Let the web server deliver the styles

The styles, scripts and fonts are served by the package, and you do not need to publish anything. If you want Nginx or Apache to deliver them without going through PHP, which is a little faster, publish them on each deploy:

```bash
php artisan vendor:publish --tag=manual-assets --force
```

> [!WARNING]
> With `--force`, the changes you have made to these files are lost. If you [replaced any](../style/css-and-scripts.md#replace-a-file-of-the-package), do not use this option.
