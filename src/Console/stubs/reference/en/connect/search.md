---
title: Search
description: How the search finds the pages and how to use it in other parts of the system.
order: 4
key: connect.search
---

# Search

The search is ready to use. Press `Ctrl K` (`⌘ K` on a Mac) on any page of the manual and type.

## Help people find things

All the words typed must be on the page. Upper case letters and accents make no difference, so "resume" finds "Résumé".

The results come in this order: pages with the words in the title, in the titles of the parts, in the description and, last, in the text. A word that starts with what was typed comes before one that only contains it. To make a page easy to find, use in the title and in the [`description`](../write/page-settings.md#summarize-the-page) the words people use, and not those of the code.

[Hidden](../write/page-settings.md#hide-a-page) pages do not appear in the search.

## Use the search on a screen of the application

The browser downloads a file with the content of the pages and searches in it, without a search server. You can use the same file to make, for example, a help box inside the system:

```blade
<input type="search" id="help" placeholder="How can we help?">
<ul id="results"></ul>

<script type="module">
    const response = await fetch('/manual/_manual/search.json');
    const { documents } = await response.json();

    document.querySelector('#help').addEventListener('input', event => {
        const text = event.target.value.toLowerCase();
        const found = text ? documents.filter(page => page.title.toLowerCase().includes(text)) : [];

        document.querySelector('#results').replaceChildren(...found.map(page => {
            const link = Object.assign(document.createElement('a'), { href: page.url, textContent: page.title });
            const item = document.createElement('li');
            item.append(link);

            return item;
        }));
    });
</script>
```

Each item of `documents` is a page:

```json
{
  "generated_at": "2026-01-15T14:32:00+00:00",
  "documents": [
    {
      "title": "Issue an invoice",
      "description": "From the order to the invoice in the inbox of the customer.",
      "sections": [{ "title": "When the button is disabled", "anchor": "when-the-button-is-disabled" }],
      "content": "Open Orders and choose the order…",
      "path": "invoices/issue-an-invoice",
      "url": "https://example.com/manual/invoices/issue-an-invoice"
    }
  ]
}
```

Some details help when using this data:

- `description` is `null` when the page does not have one.
- `sections` are the titles of the page. Join `url`, `#` and `anchor` to lead straight to one of them.
- `content` is the text without the Markdown marks.
- `path` is what the route [`manual.document`](links.md#offer-help-on-a-screen) receives.

The file follows the same [access rules](access.md) as the pages and is made from the current files, so it is never out of date. In a manual with [several languages](../organize/languages.md), it brings only the language of the person. To choose one, use `search.json?manual_language=es`.

## Change the address or turn it off

If the address of the file gets in the way of something in your application, change its end, the part that comes after `/manual`:

```php
'search' => [
    'endpoint' => 'search.json',
],
```

No page can have the same address. To remove the search box and the file:

```php
'search' => [
    'enabled' => false,
],
```
