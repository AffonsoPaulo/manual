---
title: Who can read
description: Keep the manual open, only for people with an account or only for a group.
order: 1
key: connect.access
---

# Who can read

The manual starts open: anyone who reaches the address can read it. This is good for a public help center and bad for an internal manual. Decide before publishing.

The access is controlled by the middleware of the application, the same you use in the routes, in the `middleware` key of `config/manual.php`.

## Only for people with an account

Add `auth`:

```php
'middleware' => ['web', 'auth'],
```

Open the manual in a private window. Instead of the page, you go to the login screen of the application. Keep `web` in first place, because it is what recognizes the session of the person.

## Only for a group

If not every user can read it, create a permission, in the `boot` method of `app/Providers/AppServiceProvider.php`:

```php
use App\Models\User;
use Illuminate\Support\Facades\Gate;

public function boot(): void
{
    Gate::define('read-manual', fn (User $user) => $user->is_admin);
}
```

And require that permission in the manual:

```php
'middleware' => ['web', 'auth', 'can:read-manual'],
```

People with an account but without the permission get a 403 error. Any other middleware of the application works in the same way.

## What is protected

The pages, the images and the search index follow the same rule, so none of them reveals the content to people who cannot read it.

The style and script files of the package stay public. They have nothing of your manual.

> [!CAUTION]
> The rule applies to the whole manual. Using [`hidden`](../write/page-settings.md#hide-a-page) on a page only takes it out of the menu and the search, and does not stop anyone from opening it.
