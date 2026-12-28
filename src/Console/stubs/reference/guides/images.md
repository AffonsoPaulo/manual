---
title: Images
description: Add images to your documentation pages using the @image/ alias or relative paths.
order: 5
key: guides.images
---

# Images

Place image files inside the `_images` directory at the root of your `source_path`:

```
docs/manual/
└── _images/
    ├── screenshot.png
    ├── banner.webp
    └── icons/
        └── arrow.svg
```

The package serves images automatically through the same URL prefix and middleware as your documents. No separate routes or controllers need to be configured.

With [several languages](./languages.md), this folder is shared by all of them. To translate an image, put a file with the same name in the folder of the language, such as `es/_images/screenshot.png`.

---

## The `@image/` alias

The recommended way to reference images is the `@image/` alias. It always resolves to the configured images directory, regardless of how deeply nested the current page is:

```md
![Login screen](@image/screenshot.png)
![Next](@image/icons/arrow.svg)
```

When the name has spaces, put the address of the image or page between `<` and `>`:

```md
![Login screen](<@image/login screen.png>)
```

`@images/` (plural) works identically:

```md
![Login screen](@images/screenshot.png)
```

**Why use the alias?**

Relative paths depend on the depth of the page: `index.md` needs `_images/screenshot.png`, while `guides/api/errors.md` needs `../../_images/screenshot.png`. They break when you move files. The `@image/` alias makes every image reference the same regardless of where the page lives.

---

## Captions

An image alone in its paragraph is displayed as a figure. The text in quotes becomes the caption:

```md
![Login screen](@image/login.png "Login screen on the first access")
```

An image in the middle of a sentence stays in the line, which suits icons.

To open the full image on click, link to it in the same way:

```md
[![Login screen](@image/login.png "Select to enlarge")](@image/login.png)
```

---

## Relative paths

If you prefer relative paths, reference images relative to the current document's location:

```md
![Screenshot](_images/screenshot.png)
```

From a page inside a subdirectory (e.g. `getting-started/installation.md`):

```md
![Screenshot](../_images/screenshot.png)
```

The package resolves all relative image paths and rewrites the `src` attribute to the correct served URL automatically.

---

## External and absolute URLs

The following are passed through **unchanged** and served as-is:

- URLs with a protocol: `https://example.com/image.png`
- Absolute paths: `/public/logo.png`
- Data URIs: `data:image/png;base64,...`

---

## Supported extensions

By default the package serves: `jpg`, `jpeg`, `png`, `gif`, `webp`, `avif`, `svg`, `ico`.

Requests for any other extension return a 404, even if the file exists on disk. Change the list under `images.extensions` in `config/manual.php`.

---

## Configuration

```php
// config/manual.php
'images' => [
    'enabled'    => true,
    'path'       => '_images',
    'extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg', 'ico'],
],
```

| Key | Description |
|---|---|
| `images.enabled` | Set to `false` to disable image serving entirely. `@image/` aliases will not be rewritten and image routes will return 404. |
| `images.path` | The subdirectory inside `source_path` where images are stored. Must be a relative path. |
| `images.extensions` | The allowlist of file extensions the image controller will serve. |

---

## Security

The image controller validates every request before serving a file:

- **Null bytes** in the path are rejected immediately.
- **Path traversal** segments (`.` and `..`) are rejected — it is not possible to escape the images directory.
- The **resolved file path** is verified to be inside `images.path` using `realpath()`.
- The **MIME type** of the file is verified to start with `image/` using PHP's `finfo` extension.
- **SVG** files opened directly are downloaded instead of displayed, because they can carry scripts. They work normally inside the pages.

Images inherit the same middleware as your documents, including any authentication middleware you have configured.
