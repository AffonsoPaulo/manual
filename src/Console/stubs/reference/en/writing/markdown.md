---
title: Markdown
description: Callouts, code, tables, tasks and what is left out.
order: 1
key: writing.markdown
---

# Markdown

Pages accept [GitHub Flavored Markdown](https://github.github.com/gfm/), so what you already use in a README works here.

## Callouts

Start a quote with the type of the callout:

```md
> [!WARNING]
> An issued invoice cannot be edited.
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
Invoice::issue($order);
```
````

```php
Invoice::issue($order);
```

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
- [x] Customer registered
- [ ] Invoice issued
```

- [x] Customer registered
- [ ] Invoice issued

## Headings

The first `# heading` is the title of the page. Sections with `##`, `###` and `####` form the table of contents, which appears when there are two or more.

Every heading has a link of its own. Point to it from [another page](links.md#to-a-section), or copy the address from the `#` next to the heading.

## HTML

Raw HTML is removed, because it could run scripts in the browser of the readers. To add syntax to Markdown, such as footnotes, use an [extension](../reference/configuration.md#markdown).
