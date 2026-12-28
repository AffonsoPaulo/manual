---
description: Examples ready to copy into any page of the manual.
---

# Writing pages

Each `.md` file is a page and each folder is a section of the menu. To create a page:

```bash
php artisan manual:make "guide/Issuing invoices"
```

## Page details

The block at the top of the file is optional:

```yaml
---
description: One-line summary, shown on the page and in the search.
order: 2
---
```

The title comes from the first `# Title` of the text. `order` sets the position in the menu. You can also start the name of the file or folder with a number and a dot, as in `1.install.md`: the number does not appear in the address. Without either, the order is alphabetical. With `hidden: true`, the page leaves the menu and the search but keeps working at its address.

## Links and images

Point to the file, and the manual takes care of the address:

```md
[Home](../index.md)
[Links and images](writing-pages.md#links-and-images)
```

Put images in the `_images` folder. The text in quotes becomes the caption:

```md
![Login screen](@image/login.png "Login screen")
```

When the name has spaces, put the address between `<` and `>`:

```md
![Login screen](<@image/login screen.png>)
```

## Callouts

```md
> [!WARNING]
> This action cannot be undone.
```

> [!WARNING]
> This action cannot be undone.

`NOTE`, `TIP`, `IMPORTANT` and `CAUTION` are also available.

## Tables and tasks

| Field | Required |
| ----- | :------: |
| Name  |   yes    |
| Phone |    no    |

- [x] Finished task
- [ ] Pending task
