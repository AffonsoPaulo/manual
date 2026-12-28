---
description: Keep your manual public, require people to sign in, or restrict only some sections and pages.
order: 1
icon: lock
---

# Access control

By default, your manual is public: anyone with the URL can read it. That's great for an open help center, but not for an internal manual. Make this decision before you publish.

Access is controlled with middleware, as with any Laravel route. You can restrict the whole manual, a section or a single page.

## Restrict the whole manual

Add the `auth` middleware in `config/manual.php`:

```php
'middleware' => ['web', 'auth'],
```

To test it, open the manual in a private window. You should be sent to the login page. Keep `web` first, because it's what starts the session. Your app also needs a route named `login`, which `auth` sends visitors to.

## Restrict a section

Set `middleware` at the top of the section's `index.md`:

```md
---
middleware: auth
---

# Invoices and receipts
```

The rule covers every page in the folder, subfolders included. The root `index.md` is no different: a rule there covers the whole manual.

People without access don't see the section in the menu, in search, on cards or in the *Previous* and *Next* buttons. If they go straight to a URL, the middleware responds. With `auth`, that means the login page, and then back to the page they wanted.

[!NOTE]
If you link to a restricted page from your own text, everyone still sees the link and the words you wrote. What's protected is the page behind it. In cards, the item disappears from the screen, but whatever you wrote in it can still be found in search and copied with the page.
[/NOTE]

## Restrict a page

Use the same field at the top of the page:

```yaml
middleware: auth
```

Rules add up. In a section that requires signing in, a page with `can:close-month` asks for both the login and the permission.

## Require a permission

If only some of your users should be able to read something, define a gate in the `boot` method of `app/Providers/AppServiceProvider.php`:

```php
use App\Models\User;
use Illuminate\Support\Facades\Gate;

public function boot(): void
{
    Gate::define('read-invoices', fn (User $user) => $user->is_admin);
}
```

Then require it with `can`. For a section or a page:

```yaml
middleware: [auth, can:read-invoices]
```

For the whole manual:

```php
'middleware' => ['web', 'auth', 'can:read-invoices'],
```

Signed-in users who don't pass the gate get a 403 error.

## Use other middleware

Any middleware in your app works, by alias or by class name. If it takes more than one value, put it in quotes, because commas also separate the items in the list:

```yaml
middleware: [auth, "role:admin,finance"]
```

To decide what goes in the menu and in search, the package also checks this middleware while people read other pages. Stick to middleware that only checks access. One that writes to the database on every call, for example, would also write whenever the menu is built. Rate limits such as `throttle` only count when someone opens the page.

The middleware shouldn't depend on the URL or change anything the rest of the app relies on, because during this check the URL is that of the page being read. Middleware that decides by address may say one thing in the menu and another on the page. Pages with `signed` never show up in the menu or in search.

## Check your rules

`manual:build` lists the middleware used by your sections and pages, with the number of pages for each, and warns you about names that don't exist:

```
Pages with the middleware "auth, can:read-invoices": 6
```

When in doubt, access is denied. If a name is wrong or the file has an error, the section stays closed to everyone until you fix it. In [multilingual manuals](../organize/languages.md), a rule in one file also covers the same file in the other languages, and any translation that opens at the same URL.

## What's protected

- **Pages and search.** The search file only contains what that person is allowed to open.
- **Images and [files to download](../write/links.md#files-to-download)**, by the rules for the whole manual, set in the config or in the root `index.md`. Rules for a section don't apply to them, because every page shares the `_images` and `_files` folders: anyone who finds a file's URL can open it. If those files are confidential too, restrict the whole manual.

The package's CSS and JavaScript files are always public, but they don't contain any of your content.

[!CAUTION]
The [`hidden`](../write/page-settings.md#hide-a-page) field doesn't protect anything. It only removes a page from the menu and search. Anyone with the URL can still open it.
[/CAUTION]
