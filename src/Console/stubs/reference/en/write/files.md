---
description: Offer PDFs, spreadsheets and other files for readers to open or download.
order: 4
icon: paperclip
---

# Files

A spreadsheet template, a contract, a guide to print: anything readers need to open or download can live alongside your manual. Images and videos shown on a page have [a folder of their own](images.md). The files on this page are real, so go ahead and click them.

## Add a file

Save the file in the `_files` folder at the root of your manual. You can create subfolders if you like:

```
docs/manual/
├── _files/
│   ├── import-template.xlsx
│   └── quick-guide.pdf
└── index.md
```

Then, on any page, use `@file/` followed by the path inside that folder:

```md
[!FILE url="@file/quick-guide.pdf" title="Quick guide"]
```

[!FILE url="@file/quick-guide.pdf" title="Quick guide"]

The icon, type and size come from the file itself. Replace the file and they change with it. Without a `title`, the file name is shown.

## In a sentence

When the file is part of a sentence, use an ordinary link:

```md
Fill in the [import template](@file/import-template.xlsx) and upload it on the customers screen.
```

Fill in the [import template](@file/import-template.xlsx) and upload it on the customers screen.

[!TIP]
If a file name contains spaces, wrap the path in `<` and `>`: `[Contract](<@file/contract 2026.pdf>)`. In `[!FILE]`, the quotes are enough: `url="@file/contract 2026.pdf"`.
[/TIP]

## As a button

To make it stand out, put `[!BUTTON]` in front of the link:

```md
[!BUTTON] [Download the template](@file/import-template.xlsx)
```

[!BUTTON] [Download the template](@file/import-template.xlsx)

## What opens and what downloads

| Type | What happens on click |
|---|---|
| PDF | Opens in a new tab |
| Images, except SVG | Open in a new tab |
| Audio and video | Play in a new tab |
| Everything else | Downloads |

In `[!FILE]`, the icon on the right shows whether the file opens or downloads, as with this spreadsheet:

[!FILE url="@file/import-template.xlsx" title="Import template"]

To play a video inside the page, [write it like an image](images.md#videos).

## Files from other places

`[!FILE]` also takes an address on another site, or a file in your app's `public` folder. The size isn't shown for these:

```md
[!FILE url="https://example.com/prices.pdf" title="Price list"]

[!FILE url="/downloads/contract.pdf" title="Contract"]
```

## A file for each language

In multilingual manuals, every language shares the `_files` folder at the root. To offer a translated version, save it under the same name, in the language's own `_files` folder:

```
docs/manual/
├── _files/
│   └── quick-guide.pdf      every language
├── en/
└── es/
    └── _files/
        └── quick-guide.pdf  Spanish only
```

On your pages, the address is still `@file/quick-guide.pdf`, and each reader gets the file in their language.

## Who can download

Everyone who can open the manual. To restrict a folder or a file, create an `index.md` with the rule:

```yaml
---
files:
  contract.pdf: auth
---
```

[Restrict files, images and videos](../connect/access.md#restrict-files-images-and-videos) shows you how.

[!WARNING]
The rule for a section or a page doesn't protect the files on it. Without a rule of its own, anyone with a file's address can open it.
[/WARNING]

To turn files off or rename the folder, see the [configuration](../options/configuration.md#files).

## Find missing files

`manual:build` warns you when a page uses a file that doesn't exist:

```
write/files.md: missing file in line 24: @file/quick-gide.pdf. Did you mean "@file/quick-guide.pdf"?
```

While `APP_DEBUG` is on, the same warning appears at the top of the page. Uppercase and lowercase letters matter.
