---
description: Examples you can copy. Delete this page when you no longer need it.
icon: pen-line
---

# Writing pages

Every `.md` file is a page, and every folder is a section in the menu. To create a page:

```bash
php artisan manual:make "guide/Issue an invoice"
```

## Page settings

The block at the top of the file is optional:

```md
---
description: A sentence shown at the top of the page, on cards and in search.
order: 2
---

# Issue an invoice
```

The title comes from the line that starts with `#`. The position in the menu comes from `order`, or from a number in the file name, as in `2.issue-an-invoice.md`. Without either, pages are sorted alphabetically.

## Links and images

Write the path to the file, and the manual takes care of the URL:

```md
[Home page](../index.md)
[Callouts](writing-pages.md#callouts)
```

Save images in the `_images` folder. The text in quotes is the caption:

```md
![Login screen](@image/login.png "Login screen")
```

## Callouts

```md
[!WARNING]
This can't be undone.
[/WARNING]
```

[!WARNING]
This can't be undone.
[/WARNING]

You can also use `NOTE`, `TIP`, `IMPORTANT` and `CAUTION`.

## Tables and task lists

```md
| Field | Required |
| ----- | :------: |
| Name  |   yes    |
| Phone |    no    |

- [x] Finished task
- [ ] Pending task
```

| Field | Required |
| ----- | :------: |
| Name  |   yes    |
| Phone |    no    |

- [x] Finished task
- [ ] Pending task

## Code tabs

Place code blocks right after one another and give each one a name with `tab`:

````md
```bash tab="npm"
npm install
```

```bash tab="pnpm"
pnpm install
```
````

```bash tab="npm"
npm install
```

```bash tab="pnpm"
pnpm install
```

## Want to see more?

There are also blocks for collapsible answers, tabs, videos, cards and home pages. They're all explained in the package's documentation, which is a manual too. To read it, run this command in a test project, so it doesn't get mixed up with your own pages:

```bash
php artisan manual:init --reference
```
