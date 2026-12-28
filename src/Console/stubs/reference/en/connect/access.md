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

## Restrict files, images and videos

A file has its own address, so the rule for the page it's on doesn't protect it. To restrict a folder inside `_files` or `_media`, create an `index.md` in it:

```
docs/manual/
└── _files/
    ├── quick-guide.pdf      everyone
    └── finance/
        ├── index.md         the rule for the folder
        ├── contract.pdf
        └── prices.xlsx
```

All that `index.md` needs is the `middleware`:

```yaml
---
middleware: auth
---
```

The rule covers everything in the folder, including subfolders, and the versions in other languages.

To restrict only some of the files in a folder, list their names under `files`:

```yaml
---
middleware: auth
files:
  contract.pdf: can:read-contracts
---
```

Rules add up: here, `prices.xlsx` asks for a login, and `contract.pdf` asks for a login and the permission. `middleware` is optional. To protect a file that sits directly in `_files`, use `files` in `_files/index.md`.

`manual:build` warns you when a file is used only on restricted pages but is open to everyone, and shows the line to add:

```
"_files/contract.pdf" is only used in restricted pages, but everyone who opens the manual can open it. Restrict it in "_files/index.md", below "files": contract.pdf: auth.
```

If it's meant to be open, write `contract.pdf: []` under `files` and the warning goes away.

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

Stick to middleware that only checks access, without writing data or depending on the URL, because it also decides what shows up in the menu and in search. Pages with `signed` never appear in either.

## Check your rules

`manual:build` lists the middleware used by your sections and pages, with the number of pages for each, and warns you about names that don't exist:

```
Pages with the middleware "auth, can:read-invoices": 6
```

When in doubt, access is denied. If a name is wrong or the file has an error, the section stays closed to everyone until you fix it. In [multilingual manuals](../organize/languages.md), a rule in one file also covers the same file in the other languages, and any translation that opens at the same URL.

## What's protected

- **Pages and search.** People only find what they're allowed to open.
- **Images, videos and [files to download](../write/files.md)**, by the rules for the whole manual and [for their folder and file](#restrict-files-images-and-videos). Rules for a section or a page don't cover them.

[!CAUTION]
The [`hidden`](../write/page-settings.md#hide-a-page) field doesn't protect anything. It only removes a page from the menu and search. Anyone with the URL can still open it.
[/CAUTION]
