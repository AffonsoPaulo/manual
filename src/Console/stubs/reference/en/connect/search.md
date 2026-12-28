---
description: Make your pages easy to find, and use search in other parts of your app.
order: 4
icon: search
---

# Search

Search works out of the box. On any page of the manual, press `Ctrl + K` (`⌘ + K` on a Mac) and start typing.

Even before you type, you'll see the last page you read and a few suggestions. Results take you to a page, or straight to the part where your words appear. Inside a section, you can also limit the search to that section.

## Get better results

Search finds the pages that contain every word you typed. Uppercase letters and accents don't matter, so "resume" finds "Résumé". Singular finds plural and the other way around, as with "company" and "companies".

Small typos are fine too, in words of four letters or more: a letter that is missing, extra, wrong or out of order. This only happens when no word in the manual starts with what you typed.

Pages with those words in the title come first. Next come matches in headings, in the description and, last of all, in the text. Words that start with what you typed rank above words that merely contain it.

To make a page easy to find, write its title and [`description`](../write/page-settings.md#description) with the words your readers use, not the ones in your code. [Hidden pages](../write/page-settings.md#hide-a-page) don't show up in search.

## Add search to a screen in your app

The contents of your pages are available in a JSON file. You can use it to build, say, a help box inside your app:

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

[!NOTE]
If the manual has [its own domain](location.md#give-your-manual-its-own-domain), use the full address in `fetch` and add `*_manual/search.json` to `paths` in `config/cors.php`, which `php artisan config:publish cors` creates. Otherwise the browser blocks the request, because it goes to another domain.
[/NOTE]

Each entry in `documents` is a page:

```json
{
  "generated_at": "2026-01-15T14:32:00+00:00",
  "documents": [
    {
      "title": "Issue an invoice",
      "description": "From the order to the invoice in your customer's inbox.",
      "sections": [
        { "title": "Issue an invoice", "anchor": "issue-an-invoice", "start": 0 },
        { "title": "The button is disabled", "anchor": "the-button-is-disabled", "start": 398 }
      ],
      "content": "Issue an invoice Go to Orders and open the order…",
      "path": "invoices/issue-an-invoice",
      "url": "https://example.com/manual/invoices/issue-an-invoice"
    }
  ]
}
```

A few notes on the fields:

- `description` is `null` when the page doesn't have one.
- `sections` lists the headings on the page, starting with its title. To link straight to one, join `url`, `#` and `anchor`. `start` is the position in `content` where that part begins.
- `content` is the text without any Markdown formatting.
- `path` is the value the [`manual.document`](links.md#help-links-on-your-screens) route expects.

The file follows the same [access rules](access.md) as your pages. In [multilingual manuals](../organize/languages.md), it only includes the reader's language. To request another one, use `search.json?manual_language=es`.

## Change the URL or turn search off

If the file's URL clashes with something in your app, change the part that comes after `/manual`:

```php
'search' => [
    'endpoint' => 'search.json',
],
```

None of your pages can use that URL. To turn off search and stop serving the file:

```php
'search' => [
    'enabled' => false,
],
```
