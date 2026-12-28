---
title: Manual
description: Turn a folder of Markdown files into a documentation site inside your Laravel application.
order: 0
key: home
---

# Manual

With this package, the documentation lives next to the code. You write Markdown files in a folder of the application, and they become a site with a menu, a search, light and dark themes and links between the pages.

For example, create the file `docs/manual/invoices/issue-an-invoice.md`:

```md
# Issue an invoice

Open **Orders**, choose the order and select **Issue invoice**.
```

Save it, and the page is already at `/manual/invoices/issue-an-invoice`, inside the "Invoices" section of the menu and available in the search. You do not register routes, compile anything or maintain a list of pages.

## Where to start

If the package is not installed yet, go to [Installation](create/installation.md). It takes one command and a few minutes.

Then follow [Your first manual](create/first-manual.md). You will build a small but complete manual, and go through almost everything the package does.

From there, the sections follow the life of a manual, in the order you usually need them:

1. **[Write the pages](write/index.md)**: format the text, create links and add images.
2. **[Organize the content](organize/index.md)**: group the pages in sections, choose addresses and offer more than one language.
3. **[Make it yours](style/index.md)**: use your colors, your logo and your words.
4. **[Connect to the application](connect/index.md)**: decide who can read and take people from a screen to its explanation.
5. **[Publish and maintain](publish/index.md)**: go online safely and solve problems.

You can read from beginning to end, with the links at the foot of each page. If you already know the package and only want the name of an option, go straight to [Every option](options/index.md).
