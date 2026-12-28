---
title: Images
description: Where to put images, how to show them and which files are accepted.
order: 5
key: writing.images
---

# Images

Put the files in `_images`, at the root of the manual, and use `@image/` in any page:

```
docs/manual/
└── _images/
    ├── login.png
    └── invoices/
        └── issue-button.png
```

```md
![Issue invoice button](@image/invoices/issue-button.png)
```

`@images/` works too. Relative paths such as `../_images/login.png` are also accepted, but they break when the page moves to another folder.

When the name has spaces, put the address between `<` and `>`:

```md
![Login screen](<@image/login screen.png>)
```

## Captions

An image alone in its paragraph becomes a figure, and the text in quotes is the caption:

```md
![Login screen](@image/login.png "Login screen on the first access")
```

An image in the middle of a sentence stays in the line, which suits icons and buttons.

To open the full image when people select it, link to the image:

```md
[![Login screen](@image/login.png "Select to enlarge")](@image/login.png)
```

> [!TIP]
> The text in brackets is read to people who do not see the image. Describe what matters in it, and not only "screenshot".

## Accepted files

`jpg`, `jpeg`, `png`, `gif`, `webp`, `avif`, `svg` and `ico`. Change the list in [`images.extensions`](../reference/configuration.md#images).

Only the images folder is served. `manual:build` lists the images it does not find, including names with a difference between upper and lower case, which would work on Windows and fail on Linux.

Images from other sites (`https://…`), absolute paths (`/logo.png`) and `data:` addresses are left as written.

## Security

Images follow the same `middleware` as the pages, so in a restricted manual they are restricted too. The package also checks that the file is inside the images folder, even through symbolic links, and that its content is an image. SVG files opened directly are downloaded instead of displayed, because they can carry scripts.
