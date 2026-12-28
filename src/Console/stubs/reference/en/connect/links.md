---
description: Offer help on every screen, link back to your app and make pages easy to correct.
order: 3
icon: arrow-left-right
---

# Links to and from your app

Nobody enjoys hunting for help. The closer the link is to the question, the more people will use your manual.

## Help links on your screens

The `manual.document` route takes the path of a page, without `/manual`:

```blade
<a href="{{ route('manual.document', 'invoices/issue-an-invoice') }}">Need help?</a>
```

For the home page, leave the path out:

```blade
<a href="{{ route('manual.document') }}">Manual</a>
```

You can also link straight to part of a page. Use the link behind the `#` next to each heading:

```blade
<a href="{{ route('manual.document', 'invoices/issue-an-invoice') }}#the-button-is-disabled">
    Why can't I issue this invoice?
</a>
```

## Links back to your app

Use `links` for anything you want to show below the menu on every page:

```php
'links' => [
    'Back to the app' => '/dashboard',
    'Contact support' => 'https://example.com/support',
],
```

Inside a page, you can also [link to specific screens](../write/links.md#link-to-a-screen-in-your-app).

## "Edit this page" button

If your code is on GitHub, GitLab or any service that lets you edit files in the browser, you can show an "Edit this page" button on every page. In your `.env` file, set the edit URL with `{path}` in place of the file:

```env
MANUAL_EDIT_URL=https://github.com/your-company/your-app/edit/main/docs/manual/{path}
```

On *Issue an invoice*, for example, the button opens `…/docs/manual/invoices/1.issue-an-invoice.md`, ready to edit. In multilingual manuals, `{path}` includes the language folder.

Without this line, the button doesn't appear. To show it only on certain pages, see [Page buttons](../write/page-settings.md#page-buttons).
