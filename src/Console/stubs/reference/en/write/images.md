---
description: Show what your app looks like with images and videos, captions, zoom and dark theme versions.
order: 3
icon: image
---

# Images and videos

A screenshot often explains more than a whole paragraph, and a short video shows what a still image can't. The examples on this page come from this very manual.

## Add an image

Save the file in the `_images` folder at the root of your manual. You can create subfolders if you like:

```
docs/manual/
└── _images/
    ├── configuration.webp
    ├── home-page.webp
    ├── search.webp
    └── icons/
        └── gear.svg
```

Then use `@image/` followed by the path inside that folder. This works from any page, and also for the [logo](../style/appearance.md#logo) and the [icons of social links](../style/layout.md#social-links):

```md
![The home page of the manual, with the menu on the left and a card for each section](@image/home-page.webp)
```

![The home page of the manual, with the menu on the left and a card for each section](@image/home-page.webp)

The text in square brackets describes the image. Screen readers read it aloud, and it's shown if the image fails to load, so describe what matters instead of just writing "screenshot".

`@images/` works too. You can also use relative paths, such as `../_images/search.webp`. They have the advantage of showing up in your editor and on GitHub, but they break if the page moves to another folder.

[!TIP]
If a file name contains spaces, wrap the path in `<` and `>`: `![Search](<@image/search window.webp>)`.
[/TIP]

## Captions

Add the caption in quotes after the path:

```md
![The search window showing results for "image"](@image/search.webp "Press Ctrl + K to open search")
```

![The search window showing results for "image"](@image/search.webp "Press Ctrl + K to open search")

The caption appears below the image. This only works when the image is in a paragraph of its own.

## Inline icons

An image in the middle of a sentence flows with the text. Use this to show the icon people need to click:

```md
Click ![gear](@image/icons/gear.svg) to change the text size.
```

Click ![gear](@image/icons/gear.svg) to change the text size.

## Zoom

If an image is large and the details matter, link it to itself. Readers can then click to see it enlarged:

```md
[![The configuration page, with its tables of options](@image/configuration.webp "Click to enlarge")](@image/configuration.webp)
```

[![The configuration page, with its tables of options](@image/configuration.webp "Click to enlarge")](@image/configuration.webp)

## Images for the dark theme

A light screenshot can be glaring on a dark page. To show a different image in the dark theme, save it in the same folder under the same name, with `.dark` before the extension:

```
docs/manual/
└── _images/
    ├── home-page.webp          light theme
    └── home-page.dark.webp     dark theme
```

Your page stays the same. Keep using the name of the light image:

```md
![The home page of the manual](@image/home-page.webp)
```

![The home page of the manual](@image/home-page.webp)

Click the theme button at the top of the page and the image changes with it. If there's no dark version, the same image is used in both themes.

This also works for inline icons, images with zoom and [card images](page-settings.md#card-icon-or-image). Printed pages always use the light version.

[!TIP]
You don't need two versions of everything. Start with screenshots, and with drawings that have dark lines on a transparent background, since those disappear in the dark theme. Photos look fine in both.
[/TIP]

### Images from other sites or with other names

When an image is on another site, the manual can't tell whether a dark version exists. Point to it with `#dark=`:

```md
![Sales dashboard](https://cdn.example.com/dashboard.png#dark=dashboard.dark.png "This month's sales")
```

The path starts from the light image's folder. If the dark one is somewhere else, use its full address:

```md
![Sales dashboard](https://cdn.example.com/dashboard.png#dark=https://other.example.com/dark.png)
```

You can use `#dark=` with `@image/` too, when the dark version has a different name or lives in another folder. It takes priority over a `.dark` file. On GitHub and in your editor, the light image is shown.

## Videos

You write a video just like an image, with a description and a caption. The difference is the folder: save it in `_files`, at the root of your manual, and start the path with `@file/`:

```md
![How to find a page with search](@file/how-to-search.mp4 "Press Ctrl + K and start typing")
```

![How to find a page with search](@file/how-to-search.mp4 "Press Ctrl + K and start typing")

Keep the video in a paragraph of its own, with a blank line before and after it. In the middle of a sentence, it becomes a link. The caption is optional, but the description isn't: it tells people who use a screen reader what the video shows. You can use `.mp4`, `.webm`, `.ogv`, `.mov` and `.m4v` files. `.mp4` works in the most browsers.

[!TIP]
Record one task per video, keep it under a minute, and write the steps in the text too. People in a hurry would rather read, and search only finds what's written.
[/TIP]

### YouTube and Vimeo

Paste the video's address, straight from the browser's address bar:

```md
![How to issue an invoice](https://www.youtube.com/watch?v=…)
```

To start a YouTube video partway through, add the time to the address, as in `&t=1m30s`. YouTube videos are loaded from its cookie-free address.

[!NOTE]
If your app sets a *Content Security Policy*, allow `https://www.youtube-nocookie.com` and `https://player.vimeo.com` in `frame-src`.
[/NOTE]

### Videos from other places

The full address of a video file on another site works too, and so does the path to a file in your app's `public` folder, such as `/videos/issue.mp4`. Large videos are better kept out of your repository, in one of those places or on YouTube or Vimeo.

## Supported image formats

You can use `jpg`, `jpeg`, `png`, `gif`, `webp`, `avif`, `svg` and `ico` files. To allow fewer formats, change the [list of extensions](../options/configuration.md#images).

Only files in the `_images` and [`_files`](files.md) folders are served. The rest of the manual folder is never exposed. Images from other sites (`https://…`), absolute paths (`/logo.png`) and `data:` URLs are left exactly as you wrote them.

Images follow the same access rules as pages, so if your manual is restricted, they are too. Before serving a file, the package checks that it really is inside the images folder, even when symbolic links are involved, and that it really is an image. SVG files opened directly are downloaded instead of displayed, because they can contain scripts.

## Find missing images and videos

`manual:build` warns you when a page uses an image or video that doesn't exist:

```
write/images.md: missing image in line 14: @image/Search.webp. Did you mean "@image/search.webp"?
```

It also warns you when the image in `#dark=` is missing from the manual's folder, or when a `.dark` file has no light version. Images on other sites aren't checked.

[!WARNING]
Watch out for uppercase and lowercase letters. On Windows, `Login.PNG` and `login.png` are the same file. On Linux, which most servers run, they aren't. `manual:build` catches the difference before it reaches production.
[/WARNING]
