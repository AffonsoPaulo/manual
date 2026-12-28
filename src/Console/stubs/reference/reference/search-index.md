---
title: Search index
description: How the search finds pages, and the JSON you can use in other places.
order: 3
key: reference.search-index
---

# Search index

The search box opens with `Ctrl K` (`⌘ K` on a Mac) and needs no server: the browser downloads an index and searches in it. Every word must be found, ignoring case and accents. Page titles come first, then section titles, descriptions and content, and the start of a word comes before the middle of one.

## The address

`/manual/_manual/search.json`, with the same [`middleware`](../customizing/integration.md#restrict-the-access) as the pages. You can use it in other places, such as a help box inside a screen of the application:

```js
const { documents } = await fetch('/manual/_manual/search.json').then(response => response.json());

const results = documents.filter(page => page.title.toLowerCase().includes('invoice'));
```

With [several languages](../writing/languages.md), the index has only the pages in the language of the reader. Add `?manual_language=es` to choose it.

## The content

```json
{
  "generated_at": "2026-01-15T14:32:00+00:00",
  "documents": [
    {
      "title": "Issuing an invoice",
      "description": "From the order to the invoice in the inbox of the customer.",
      "sections": [{ "title": "When the button is disabled", "anchor": "when-the-button-is-disabled" }],
      "content": "Open Orders and choose the order…",
      "path": "invoices/issuing-an-invoice",
      "url": "https://example.com/manual/invoices/issuing-an-invoice"
    }
  ]
}
```

| Field | Content |
|---|---|
| `title` | Title of the page |
| `description` | The `description` of the front matter, or `null` |
| `sections` | Headings of the page. Add `#` and the `anchor` to the `url` to link to one |
| `content` | The text, without the Markdown |
| `path` | Address inside the manual |
| `url` | Full address |

[Hidden](../writing/front-matter.md#hidden) pages are left out. The index is made from the current files on each request, so it is never out of date.
