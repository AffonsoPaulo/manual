# Changelog

## 2.0.1 (2026-12-28)

The package page on Packagist has an up-to-date description and links to the website, the documentation and the place to report problems. Nothing changes in your manual.

## 2.0.0 (2026-12-28)

Manual has a new look, ready-made blocks, videos, several languages and access rules for each page. It's also easier to write: Manual tells you what is wrong and how to fix it.

### What you do differently

| | Before | Now |
|---|---|---|
| **Install** | Install the package, then publish its styles | Install the package. The styles are already there |
| **Get started** | The command created 14 items, with the package's own documentation inside your manual | It creates a home page and a sample section, in English or Brazilian Portuguese |
| **Create a page** | Type the path, then the title | Type it the way you would say it: `"Billing/Pay an invoice"` |
| **Order the menu** | Set the position inside each page | Number the file name: `1.install.md`. Setting it in the page still works |
| **Show an image** | The `_images` folder and `@image/` | The `_media` folder and `@media/`, for images and videos |
| **Show a video** | Not possible | The same way as an image, with your own file, YouTube or Vimeo |
| **Offer a file** | Keep it outside the manual | The `_files` folder and `@file/` |
| **Hold back an unfinished page** | Hide it, but anyone with the link could open it | Mark it as a draft, and it stays out of production |
| **Restrict access** | The whole manual or nothing | The manual, a section, a page or a file |
| **Change the URL of a page** | The old link stopped working | Tell the page its old URL, and readers are taken to the new one |
| **Change colors, fonts and logo** | Edit the package's views and styles | Choose them in the configuration file |
| **Find mistakes** | Open the pages and look | A warning on the page, with the line and a suggestion |

### New for writers

- **Ready-made blocks:** cards, buttons, colored callouts, tabs, answers that open and close, files to download and a home page with a hero. You can create your own too.
- **Repeated text:** write it once and use it on several pages.
- **Step by step:** numbered headings become steps.
- **Code:** tabs, file names and highlighted lines.
- **Images:** captions, zoom and a version for the dark theme.
- **Videos:** subtitles, playback speed, full screen and the controls you choose.
- **Icons and colors** for each section, with every Lucide icon.
- **Dates** showing when a page was published and updated.
- **Shorter links:** start from the root of the manual with `@/`, or point to a specific part of a page.
- **Warnings while you write:** broken links, missing images, misspelled names and syntax from other tools, such as Obsidian and Docusaurus. One click opens the file in your editor.
- **Pages that refresh themselves** when you save and go back to the browser.
- **A mistake on one page** no longer takes down the whole manual.

### New for readers

- **A new look** on computers and phones, with light and dark themes.
- **Search in its own window** (Ctrl + K). It goes straight to the right part of the page, ignores accents, and copes with typos, singulars and plurals.
- **Several languages:** each reader picks their own. Pages that haven't been translated yet open in another language.
- **Pick up where you left off,** on the home page and in search.
- **Reading settings:** text size and page width.
- **Copy** the link or the text of a page, or use the edit button to suggest a correction.
- **Keyboard shortcuts,** better printing, and support for screen readers and high contrast.

### New for whoever runs the manual

- **Your own domain,** such as `help.example.com`.
- **Customization:** header, width, logo, favicon, social links, links to your app and interface text.
- **A check before you publish:** one command lists everything that needs attention.
- **More PHP versions:** works on PHP 8.3 and later. It used to require 8.5.
- **Documentation rewritten** as a tutorial, in English and Brazilian Portuguese.

### Upgrading from version 1

Your text, the URLs of your pages and the links between them keep working. You only need to:

1. **Rename the folder** `_images` to `_media`.
2. **Replace** `@image/` and `@images/` with `@media/` in your pages. Manual warns you about any you miss.
3. **Publish the configuration file again** if you have a copy of it, and bring your changes over. `images` is now called `media`.
4. **Redo your customization** if you copied the views or styles into your project. The old ones don't work with the new look.
5. **Review your integration** if your app uses the manual's search data, route names or PHP classes. Some names have changed, and the namespace is now `AffonsoPaulo\Manual`.

Two details to look at:

- Code blocks without a language are no longer colored. To color one, write the language on its first line, as in ` ```php `.
- A number and a dot at the start of a file or folder name now set its position, and are left out of the URL.

## 1.x

See the [tags on GitHub](https://github.com/AffonsoPaulo/manual/tags).
