---
description: Show what your app looks like with images and videos, captions, zoom and dark theme versions.
order: 3
icon: image
---

# Images and videos

A screenshot often explains more than a whole paragraph, and a short video shows what a still image can't. The examples on this page come from this very manual.

## Add an image

Save the file in the `_media` folder at the root of your manual, which holds both images and videos. You can create subfolders if you like:

```
docs/manual/
└── _media/
    ├── configuration.webp
    ├── home-page.webp
    ├── how-to-search.mp4
    ├── search.webp
    └── icons/
        └── gear.svg
```

Then use `@media/` followed by the path inside that folder. This works from any page, and also for the [logo](../style/appearance.md#logo) and the [icons of social links](../style/layout.md#social-links):

```md
![The home page of the manual, with the menu on the left and a card for each section](@media/home-page.webp)
```

![The home page of the manual, with the menu on the left and a card for each section](@media/home-page.webp)

The text in square brackets describes the image. Screen readers read it aloud, and it's shown if the image fails to load, so describe what matters instead of just writing "screenshot".

You can also use relative paths, such as `../_media/search.webp`. They have the advantage of showing up in your editor and on GitHub, but they break if the page moves to another folder.

[!TIP]
If a file name contains spaces, wrap the path in `<` and `>`: `![Search](<@media/search window.webp>)`.
[/TIP]

### Images from other places

The address of an image on another site works too, and so does the path to a file in your app's `public` folder, which starts with a slash:

```md
![Sales dashboard](https://example.com/dashboard.png)

![Company logo](/img/logo.png)
```

## Captions

Add the caption in quotes after the path:

```md
![The search window showing results for "image"](@media/search.webp "Press Ctrl + K to open search")
```

![The search window showing results for "image"](@media/search.webp "Press Ctrl + K to open search")

The caption appears below the image. This only works when the image is in a paragraph of its own.

## Inline icons

An image in the middle of a sentence flows with the text. Use this to show the icon people need to click:

```md
Click ![gear](@media/icons/gear.svg) to change the text size.
```

Click ![gear](@media/icons/gear.svg) to change the text size.

## Zoom

If an image is large and the details matter, link it to itself. Readers can then click to see it enlarged:

```md
[![The configuration page, with its tables of options](@media/configuration.webp "Click to enlarge")](@media/configuration.webp)
```

[![The configuration page, with its tables of options](@media/configuration.webp "Click to enlarge")](@media/configuration.webp)

## Images for the dark theme

A light screenshot can be glaring on a dark page. To show a different image in the dark theme, save it in the same folder under the same name, with `.dark` before the extension:

```
docs/manual/
└── _media/
    ├── home-page.webp          light theme
    └── home-page.dark.webp     dark theme
```

Your page stays the same. Keep using the name of the light image:

```md
![The home page of the manual](@media/home-page.webp)
```

![The home page of the manual](@media/home-page.webp)

Click the theme button at the top of the page and the image changes with it. If there's no dark version, the same image is used in both themes.

This also works for inline icons, images with zoom and [card images](page-settings.md#card-icon-or-image). Printed pages always use the light version.

[!TIP]
You don't need two versions of everything. Start with screenshots, and with drawings that have dark lines on a transparent background, since those disappear in the dark theme. Photos look fine in both.
[/TIP]

### Images from other sites or with other names

When an image is on another site, point to its dark version with `#dark=`:

```md
![Sales dashboard](https://cdn.example.com/dashboard.png#dark=dashboard.dark.png "This month's sales")
```

The path starts from the light image's folder. If the dark one is somewhere else, use its full address:

```md
![Sales dashboard](https://cdn.example.com/dashboard.png#dark=https://other.example.com/dark.png)
```

You can use `#dark=` with `@media/` too, when the dark version has a different name or lives in another folder. It takes priority over a `.dark` file. On GitHub and in your editor, the light image is shown.

## Videos

You write a video just like an image, with a description and a caption, and keep it in the same `_media` folder:

```md
![How to find a page with search](@media/how-to-search.mp4 "Press Ctrl + K and start typing")
```

![How to find a page with search](@media/how-to-search.mp4 "Press Ctrl + K and start typing")

Keep the video in a paragraph of its own, with a blank line before and after it. In the middle of a sentence, it becomes a link. The caption is optional, but the description isn't: it tells people who use a screen reader what the video shows.

[!TIP]
Record one task per video, keep it under a minute, and write the steps in the text too. People in a hurry would rather read, and search only finds what's written.
[/TIP]

### YouTube and Vimeo

Paste the video's address, straight from the browser's address bar:

```md
![How to issue an invoice](https://www.youtube.com/watch?v=…)
```

To start a YouTube video partway through, add the time to the address, as in `&t=1m30s`. YouTube and Vimeo videos keep the player of their own site.

[!NOTE]
If your app sets a *Content Security Policy*, allow `https://www.youtube-nocookie.com` and `https://player.vimeo.com` in `frame-src`.
[/NOTE]

### Videos from other places

The full address of a video file on another site works too, and so does the path to a file in your app's `public` folder, such as `/videos/issue.mp4`. Large videos are better kept out of your repository, in one of those places or on YouTube or Vimeo.

### Subtitles

Subtitles let people follow a video when they can't hear it or have the sound off. Save a `.vtt` file with the same name as the video, in the same folder:

```
docs/manual/
└── _media/
    ├── how-to-search.mp4
    └── how-to-search.vtt
```

The file starts with `WEBVTT`. Then comes each line of text, with its start and end in minutes, seconds and milliseconds:

```
WEBVTT

00:00.000 --> 00:01.000
Press Ctrl + K on any page.

00:01.000 --> 00:02.200
The search window opens with suggestions.
```

Your page stays the same, and the player gets a button that shows the subtitles. Try it on the [video above](#videos). What a reader chooses applies to every video in the manual.

Subtitles work for videos in the `_media` folder. If yours are in `.srt`, convert them to `.vtt`. Many video editors export both.

### Video controls

The player follows your manual's colors and comes with every control. To hide one, take it out of the `video_controls` list in `config/manual.php`. This, for example, leaves out download and picture-in-picture:

```php
'video_controls' => ['skip', 'volume', 'subtitles', 'speed', 'fullscreen'],
```

| Value | Control |
|---|---|
| `'skip'` | Buttons that go back and forward 5 seconds. The arrow keys do the same, and still work without them |
| `'volume'` | Sound and volume |
| `'subtitles'` | [Subtitles](#subtitles) button, on videos that have them |
| `'speed'` | Speed, under the gear |
| `'download'` | Download the video, under the gear |
| `'pip'` | Picture-in-picture, under the gear: the video keeps playing in a small window on top of the others. Only shown in browsers that support it |
| `'fullscreen'` | Full screen |

An empty list leaves only *play* and the timeline. The list doesn't apply to YouTube and Vimeo videos.

[!NOTE]
Hiding the download doesn't protect the video: anyone who can watch it can also save the file from the browser.
[/NOTE]

## A version for each language

In [multilingual manuals](../organize/languages.md), every language shares the images and videos in the `_media` folder at the root. If one of them has text or narration, save the translated version under the same name, in the language's own `_media` folder:

```
docs/manual/
├── _media/
│   ├── how-to-search.mp4      every language
│   └── search.webp            every language
├── en/
└── es/
    └── _media/
        ├── how-to-search.mp4  Spanish only
        └── search.webp        Spanish only
```

The address is the same on every page, whatever its language. Spanish readers see the version in `es/_media`, and everyone else sees the one at the root:

```md
![Cómo encontrar una página](@media/how-to-search.mp4 "Pulsa Ctrl + K y escribe")
```

Descriptions and captions are part of the page, so you translate them with it. The buttons of the player follow the language of the [interface](../style/texts.md).

If only the subtitles change, one video is enough: keep it at the root and put the translated subtitles in the language's folder, such as `es/_media/how-to-search.vtt`.

For YouTube and Vimeo, use the address of the video in that language on each page.

## Supported formats

- **Images:** `jpg`, `jpeg`, `png`, `gif`, `webp`, `avif`, `svg` and `ico`
- **Videos:** `mp4`, `webm`, `ogv`, `mov` and `m4v`. `mp4` works in the most browsers

To allow fewer formats, change the [list of extensions](../options/configuration.md#images-and-videos).

Everyone who can open the manual can see its images and videos. To restrict some of them, [add a rule](../connect/access.md#restrict-files-images-and-videos).

## Find missing images and videos

`manual:build` warns you when a page uses an image or video that doesn't exist:

```
write/images.md: missing image in line 14: @media/Search.webp. Did you mean "@media/search.webp"?
```

It also warns you when the image in `#dark=` is missing from the manual's folder, or when a `.dark` file has no light version. Images on other sites aren't checked.

[!WARNING]
Watch out for uppercase and lowercase letters. On Windows, `Login.PNG` and `login.png` are the same file. On Linux, which most servers run, they aren't. `manual:build` catches the difference before it reaches production.
[/WARNING]
