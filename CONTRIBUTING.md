# Contributing

Thanks for helping! Bug reports, ideas, documentation fixes and code are all welcome, in English or Portuguese.

## Report a bug

[Open an issue](https://github.com/AffonsoPaulo/manual/issues) with:

- what you did, what you expected and what happened
- the smallest Markdown page that shows the problem
- your PHP, Laravel and Manual versions, and the browser if it's something on the screen

**Found a security problem?** Don't open an issue. [Report it privately](https://github.com/AffonsoPaulo/manual/security/advisories/new) instead, so it can be fixed before anyone else knows about it.

## Suggest a change

For anything bigger than a small fix, open an issue first. That way we can agree on the idea before you spend time on it.

## Set up the project

You need PHP 8.3 or later and Composer. There is no build step: the CSS and JavaScript in `resources/dist` are edited by hand.

```bash
git clone https://github.com/AffonsoPaulo/manual.git
cd manual
composer install
```

To see your changes in the browser, use the package from a Laravel app. In that app, run:

```bash
composer config repositories.manual path ../manual
composer require "affonsopaulo/manual:*@dev"
php artisan manual:init --reference
```

The path is the folder where you cloned the project. The last command adds the full documentation to the app, which is handy for trying every feature.

## Where things are

| Folder | What's in it |
|---|---|
| `src` | The PHP code |
| `config` | The configuration file, with a comment on each option |
| `resources/views` and `resources/dist` | The pages, styles and scripts |
| `resources/lang` | The interface text |
| `src/Console/stubs/starter` | The first pages created by `manual:init` |
| `src/Console/stubs/reference` | The documentation |
| `tests` | The tests |

## Before you open a pull request

```bash
composer test
composer analyse
```

Both must pass. GitHub runs them again on every supported version of PHP and Laravel, on Linux and Windows.

Also check that:

- a bug fix or a new feature comes with a test
- new interface text is in both `en` and `pt_BR`
- the documentation covers what changed, in both languages
- changes to the screen work in the light and dark themes, on a phone and with the keyboard
- new behavior can be adjusted or turned off when people may want something different
- the change is in `CHANGELOG.md` if users will notice it

## Write documentation

The documentation is a tutorial. Show how to do something, with an example to copy, and leave out how it works inside. Write each language naturally instead of translating word for word.

Pages with the same name in `en` and `pt_BR` need the same structure. The tests check this.

## Write commits

Use [conventional commits](https://www.conventionalcommits.org), in English, and explain why the change is needed:

```text
fix: keep the search open when the window loses focus

Switching to another app to copy a word closed the search and lost what was typed.
```

Keep each pull request to one subject.

By contributing, you agree that your work is released under the [MIT license](LICENSE).
