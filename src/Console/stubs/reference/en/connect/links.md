---
title: Between the manual and the application
description: Offer help on each screen, go back from the manual to the system and receive suggestions from readers.
order: 3
key: connect.links
---

# Between the manual and the application

A manual people have to look for is rarely read. Take them to the right page from the screen where the question comes up.

## Offer help on a screen

The route `manual.document` receives the address of a page, without `/manual`:

```blade
<a href="{{ route('manual.document', 'invoices/issue-an-invoice') }}">Need help?</a>
```

For the home page, leave the address out:

```blade
<a href="{{ route('manual.document') }}">Manual</a>
```

You can also lead to a part of the page, with the address that the `#` next to each title shows:

```blade
<a href="{{ route('manual.document', 'invoices/issue-an-invoice') }}#when-the-button-is-disabled">
    Why can't I issue it?
</a>
```

## Go back from the manual to the system

Add to `links` the places people go back to. They appear below the menu, on every page:

```php
'links' => [
    'Back to the system' => '/dashboard',
    'Talk to support' => 'https://example.com/support',
],
```

Inside the text of a page, you can [lead to a specific screen](../write/links.md#lead-to-a-screen-of-the-application).

## Let people suggest corrections

If the code is on GitHub, GitLab or another place with editing on the web, show an "Edit this page" link on each page. Set the edit address in `.env`, with `{path}` in place of the file:

```env
MANUAL_EDIT_URL=https://github.com/your-company/system/edit/main/docs/manual/{path}
```

On the page *Issue an invoice*, the link opens `…/docs/manual/invoices/01-issue-an-invoice.md`, ready to edit. In a manual with several languages, `{path}` includes the folder of the language.

Without this line, the link does not appear.
