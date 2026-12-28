---
title: Images
description: Show the screens of the system, with captions, icons in the text and images that enlarge.
order: 3
key: write.images
---

# Images

A screenshot explains in a second what would take a paragraph. On this page, you add the first one and learn what else you can do.

## Add an image

Save the file in the `_images` folder, at the root of the manual. You can create folders inside it:

```
docs/manual/
└── _images/
    ├── login.png
    └── invoices/
        └── issue-button.png
```

Then show the image on any page with `@image/` and the path inside that folder:

```md
![The Issue invoice button, at the right corner of the order](@image/invoices/issue-button.png)
```

The text between brackets is read to people who cannot see the image and appears if it does not load. Describe what matters in it, and not only "screenshot".

`@images/` works too. You can use a relative path, such as `../_images/login.png`, which appears in your editor and on GitHub, but it breaks when the page changes folder.

> [!TIP]
> If the name of the file has spaces, put the path between `<` and `>`: `![Login](<@image/login screen.png>)`.

## Add a caption

Write the caption between quotation marks, after the path:

```md
![Login screen](@image/login.png "What you see on the first access")
```

The caption appears below the image. This applies to images alone in their paragraph.

## Show an icon in the middle of the text

An image inside a sentence stays in the line, with the words. Use it to show the icon the person has to look for:

```md
Select ![the trash icon](@image/trash.png) to delete the draft.
```

## Let people enlarge it

To let people see the details of a large image, make it a link to itself:

```md
[![Login screen](@image/login.png "Select to enlarge")](@image/login.png)
```

## Which files work

The manual shows `jpg`, `jpeg`, `png`, `gif`, `webp`, `avif`, `svg` and `ico`. To accept fewer types, change the [list of extensions](../options/configuration.md#images).

Only the `_images` folder is served, so the rest of the folder of the manual is not exposed. Images from other sites (`https://…`), absolute paths (`/logo.png`) and `data:` addresses stay as you wrote them.

The images follow the same access rules as the pages: in a restricted manual, they are restricted too. Before serving, the package checks that the file really is in the images folder, even with symbolic links, and that the content is an image. An SVG file opened directly is downloaded instead of displayed, because it may contain scripts.

## Find missing images

`manual:build` warns when a page uses an image that does not exist:

```
Missing image in "invoices/issue-an-invoice.md": @image/invoices/Issue-button.png
```

> [!WARNING]
> Upper and lower case letters make a difference. `Login.PNG` and `login.png` are the same file on Windows, but not on Linux, where most applications run. `manual:build` points out this difference before it reaches production.
