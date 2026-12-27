---
title: Writing
description: Callouts, code blocks, tables and task lists.
order: 6
key: guides.writing
---

# Writing

Pages accept [GitHub Flavored Markdown](https://github.github.com/gfm/). Raw HTML is removed.

## Callouts

Start a quote with the type of the callout:

```md
> [!WARNING]
> This action cannot be undone.
```

> [!NOTE]
> Useful information that people should notice.

> [!TIP]
> Advice for doing things better.

> [!IMPORTANT]
> What people need to know to succeed.

> [!WARNING]
> Something that needs attention to avoid problems.

> [!CAUTION]
> A risk with negative consequences.

A quote without a type is displayed as a regular quote.

## Code

Name the language after the opening fence to highlight the code and show the label. Use `text` to turn highlighting off:

````md
```php
Route::get('/', HomeController::class);
```
````

## Tables

Colons in the separator line set the alignment of each column:

```md
| Plan  | Price | Active |
| ----- | ----: | :----: |
| Basic |    10 |  yes   |
```

| Plan  | Price | Active |
| ----- | ----: | :----: |
| Basic |    10 |  yes   |

## Task lists

```md
- [x] Finished
- [ ] Pending
```

- [x] Finished
- [ ] Pending
