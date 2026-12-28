<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Console;

use AffonsoPaulo\Manual\Data\DocumentDescriptor;
use AffonsoPaulo\Manual\Data\ResolvedDocumentPath;
use AffonsoPaulo\Manual\Exceptions\DocumentAlreadyExistsException;
use AffonsoPaulo\Manual\Exceptions\InvalidFrontMatterException;
use AffonsoPaulo\Manual\Exceptions\ManualException;
use AffonsoPaulo\Manual\Exceptions\UnwritableDocumentException;
use AffonsoPaulo\Manual\Services\Content\DocumentScanner;
use AffonsoPaulo\Manual\Services\Content\DocumentWriter;
use AffonsoPaulo\Manual\Services\ManualPathResolver;
use AffonsoPaulo\Manual\Support\FileLabel;
use AffonsoPaulo\Manual\Support\ManualLanguages;
use AffonsoPaulo\Manual\Support\ManualText;
use AffonsoPaulo\Manual\Support\ManualUrl;
use AffonsoPaulo\Manual\Support\NumberedName;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\PromptsForMissingInput;
use Illuminate\Support\Str;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Yaml\Yaml;

final class MakeDocCommand extends Command implements PromptsForMissingInput {
    protected $aliases = ['make:manual'];

    protected $signature = 'manual:make
        {name : Path inside manual.source_path, or the title of the page, e.g. "guides/First steps"}
        {--t|title= : The page title}
        {--s|slug= : Replace the last segment of the URL}
        {--u|url= : Replace the whole URL path}
        {--o|order= : Position in the navigation}
        {--d|description= : One-line summary shown on the page and in the search}
        {--k|key= : Stable identifier for the doc() helper}
        {--l|language= : Language of the page, one of manual.languages, or "all"}
        {--D|draft : Show the page only while APP_DEBUG is on}
        {--H|hidden : Leave the page out of the navigation and the search}
        {--f|force : Overwrite the document if it already exists}';

    protected $description = 'Create a page of the manual.';

    /** The last one shown. */
    private ?string $address = null;

    private bool $inEveryLanguage = false;

    /** @var list<string>  Folders of the sections that this command created. */
    private array $newSections = [];

    public function handle(ManualPathResolver $paths, DocumentWriter $writer, DocumentScanner $scanner): int {
        // Tests call the command more than once.
        $this->address = null;
        $this->inEveryLanguage = false;
        $this->newSections = [];
        $written = $this->textOption('language');
        $language = $written === null ? ManualLanguages::current() : ManualLanguages::canonical($written);

        if (in_array($written === null ? null : strtolower($written), ['all', '*'], strict: true) && ManualLanguages::all() !== []) {
            return $this->createInEveryLanguage($paths, $writer, $scanner);
        }

        if ($written !== null && ! in_array($language, ManualLanguages::all(), strict: true)) {
            $this->error(OutputFormatter::escape(sprintf('The language "%s" is not in manual.languages.', $language)));

            return self::FAILURE;
        }

        return ManualLanguages::using($language, fn(): int => $this->create($paths, $writer, $scanner));
    }

    /**
     * The first one is the language of the application, and the others copy from it what has to be the same.
     */
    private function createInEveryLanguage(ManualPathResolver $paths, DocumentWriter $writer, DocumentScanner $scanner): int {
        $created = 0;
        $this->inEveryLanguage = true;

        foreach (ManualLanguages::byPreference() as $language) {
            try {
                $status = ManualLanguages::using($language, fn(): int => $this->create($paths, $writer, $scanner));
            } catch (DocumentAlreadyExistsException $exception) {
                $this->line(sprintf('<comment>%s</comment>: %s', $language, OutputFormatter::escape($exception->getMessage())));

                continue;
            }

            if ($status !== self::SUCCESS) {
                return $status;
            }

            $created++;
        }

        return $created === 0 ? self::FAILURE : self::SUCCESS;
    }

    private function create(ManualPathResolver $paths, DocumentWriter $writer, DocumentScanner $scanner): int {
        try {
            $this->checkAddress();
            // "guides/" is the page "guides".
            [$name, $title] = $this->fileNameAndTitle(rtrim((string) $this->argument('name'), " \t\n\r/\\") ?: (string) $this->argument('name'));
            [$name, $folders] = $this->inNumberedFolders($name, $paths);
            $section = $this->sectionOf($name, $paths);
            $isSection = $section !== null;
            $name = $section ?? $name;
            $target = $paths->resolveDocumentPath($name);
            $exists = $writer->exists($target->absolutePath);

            // The page of a folder that already exists keeps the title that was typed.
            if ($target->isIndex && ! $isSection) {
                $title = $folders[implode('/', $target->directorySegments)] ?? null;
            }

            if ($exists && ! $this->option('force')) {
                throw new DocumentAlreadyExistsException(sprintf(
                    'The manual document "%s" already exists. Use --force to overwrite it.',
                    $target->relativePath,
                ));
            }

            $owner = $this->textOption('url') ?? $this->textOption('slug') ?? $this->ownerOf($target, $scanner);

            if ($owner instanceof DocumentDescriptor) {
                throw new DocumentAlreadyExistsException(sprintf('"%s" already is the page of this address.', $owner->relativePath));
            }

            $writer->write($target->absolutePath, $this->contents(
                $writer->stub('make-doc.md'),
                $this->textOption('title') ?? $title ?? $target->suggestedTitle(),
                $this->sharedWith($target, $scanner),
            ));

            $this->writeSections($folders, $paths, $writer, $scanner);
        } catch (ManualException $exception) {
            // In the other languages, the page may still be missing.
            if ($this->inEveryLanguage && $exception instanceof DocumentAlreadyExistsException) {
                throw $exception;
            }

            $this->error(OutputFormatter::escape($exception->getMessage()));

            return self::FAILURE;
        }

        $this->info(sprintf('Manual document %s: %s', $exists ? 'overwritten' : 'created', $target->absolutePath));

        return $this->reportUrl($scanner, $target);
    }

    /**
     * Another page with the address that the file would have, as "billing.md" for "billing/index.md".
     */
    private function ownerOf(ResolvedDocumentPath $target, DocumentScanner $scanner): ?DocumentDescriptor {
        $owner = $scanner->scanPortable()->documentForRoute(ManualPathResolver::routePathOf($target->relativePath));

        return $owner?->relativePath === $target->relativePath ? null : $owner;
    }

    /**
     * @param  array<string, string|null>  $folders
     */
    private function writeSections(array $folders, ManualPathResolver $paths, DocumentWriter $writer, DocumentScanner $scanner): void {
        foreach ($folders as $folder => $title) {
            $index = $paths->resolveDocumentPath($folder . '/index.md');

            $owner = $this->ownerOf($index, $scanner);

            if ($owner !== null) {
                $this->line(sprintf('To make "%s" the page of this section, move it to "%s". The address stays the same.', $owner->relativePath, $index->relativePath));
            }

            if ($owner !== null || $title === null || $writer->exists($index->absolutePath)) {
                continue;
            }

            // A page that readers do not see yet does not show its section either.
            $settings = implode('', array_map(fn(string $name): string => $name . ": true\n", array_filter(['draft', 'hidden'], fn(string $name): bool => (bool) $this->option($name))));
            $writer->write($index->absolutePath, ($settings === '' ? '' : "---\n" . $settings . "---\n\n") . '# ' . $this->escapeMarkdown($title) . "\n");
            $this->newSections[] = (string) $folder;
            $this->info(sprintf('Section "%s" created%s: %s', $title, $this->option('draft') ? ', also as a draft' : '', $index->absolutePath));
        }
    }

    /**
     * Before the file exists, or the next try would need --force.
     */
    private function checkAddress(): void {
        $url = $this->textOption('url');

        if ($url !== null && $this->textOption('slug') !== null) {
            throw new InvalidFrontMatterException('Use --slug or --url, and not both: --url already is the whole address.');
        }

        if ($url !== null && preg_match('~^https?://~i', $url) === 1) {
            throw new InvalidFrontMatterException('The --url option must be only the path of the page, such as "help/invoices".');
        }
    }

    /**
     * @return array<string, array{string, string}>
     */
    protected function promptForMissingArgumentsUsing(): array {
        return ['name' => ['What is the path or title of the page?', 'E.g. guides/First steps']];
    }

    /**
     * A name written as a title becomes a clean file name: "guides/First steps" creates guides/first-steps.md.
     *
     * @return array{string, string|null}
     */
    private function fileNameAndTitle(string $name): array {
        if (! preg_match('~^(.*?)([^/\\\\]+?)(?:\.md)?$~isu', trim($name), $matches)
            || ! (preg_match('/\.md$/i', trim($name)) ? preg_match('/\s|[^\x00-\x7F]/', $matches[2]) : $this->isTitle($matches[2]))) {
            return [$name, null];
        }

        $title = NumberedName::without(trim($matches[2]));
        $slug = $this->slug($title);
        // "4. Error codes" keeps its position: 4.error-codes.
        $number = rtrim(substr(trim($matches[2]), 0, -strlen($title)));

        return $slug === '' ? [$name, null] : [$matches[1] . $number . $slug, $title];
    }

    /**
     * "Billing", "Check-in" and "First steps" are titles. "billing", "check-in", "FAQ" and "README_old" are already names.
     */
    private function isTitle(string $name): bool {
        return preg_match('/\s|[^\x00-\x7F]|^(?:\d+\.)?[A-Z](?:[a-z]+|[A-Za-z0-9]*(?:-[A-Za-z0-9]+)+)$/', $name) === 1;
    }

    /**
     * The point of "1.10" stays as a separator, or it would be the same name as "11.0".
     */
    private function slug(string $title): string {
        return Str::slug((string) preg_replace('/(?<=\d)[.,](?=\d)/', '-', $title));
    }

    /**
     * "guides/intro" goes to the folder "1.guides" when it exists, instead of creating a second section. The names of the
     * other languages count too, so a translation has the same position.
     *
     * @return array{string, array<string, string|null>}  The path, and the new folders, with the title that a name cannot tell.
     */
    private function inNumberedFolders(string $name, ManualPathResolver $paths): array {
        $segments = array_map(trim(...), explode('/', str_replace('\\', '/', $name)));
        $file = (string) array_pop($segments);
        $languages = array_diff(ManualLanguages::all(), [ManualLanguages::current()]);
        $roots = [$paths->sourcePath(), ...array_map($paths->languagePath(...), array_values($languages))];
        $path = '';
        $titles = [];

        foreach ($segments as $segment) {
            if (in_array($segment, ['', '.', '..'], strict: true)) {
                $path .= '/' . $segment;

                continue;
            }

            $existing = $this->sameName($segment, $roots, $path, GLOB_ONLYDIR);
            $title = NumberedName::without($segment);
            $slug = $this->slug($title);

            if ($existing === null && $slug !== '' && $this->isTitle($segment)) {
                $existing = rtrim(substr($segment, 0, -strlen($title))) . $slug;

                $path .= '/' . $existing;
                $titles[ltrim($path, '/')] = FileLabel::of($existing) === $title ? null : $title;

                continue;
            }

            $path .= '/' . ($existing ?? $segment);

            // Created just now in the previous language. An older page of the section is shown here until its translation.
            if ($existing !== null && in_array(ltrim($path, '/'), $this->newSections, strict: true)) {
                $titles[ltrim($path, '/')] = FileLabel::of($existing) === $title ? null : $title;
            }

            if ($existing === null) {
                $titles[ltrim($path, '/')] = null;
            }
        }

        $basename = (string) preg_replace('/\.md$/i', '', $file);
        $numbered = NumberedName::position($basename) === null ? $this->sameName($basename, $roots, $path, 0) : null;

        return [substr($path . '/' . ($numbered ?? $file), 1), $titles];
    }

    /**
     * "guides" is the page of the folder "guides" when it has none. Beside it, the menu would show the two.
     */
    private function sectionOf(string $name, ManualPathResolver $paths): ?string {
        $path = ltrim(str_replace('\\', '/', $name), '/');
        $parent = str_contains($path, '/') ? '/' . dirname($path) : '';
        $folder = preg_match('/\.md$/i', $path) === 1 || is_file($paths->sourcePath() . '/' . $path . '.md')
            ? null
            : $this->sameName(NumberedName::without(basename($path)), [$paths->sourcePath()], $parent, GLOB_ONLYDIR);
        $section = ltrim($parent . '/' . $folder, '/');

        $pattern = addcslashes($paths->sourcePath() . '/' . $section, '[]{}*?');

        return $folder !== null && ! is_file($paths->sourcePath() . '/' . $section . '/index.md') && [...glob($pattern . '/*.md') ?: [], ...glob($pattern . '/*/*.md') ?: []] !== []
            ? $section . '/index'
            : null;
    }

    /**
     * @param  list<string>  $roots
     */
    private function sameName(string $written, array $roots, string $path, int $flags): ?string {
        foreach ($roots as $root) {
            $names = array_map(basename(...), glob(addcslashes($root . $path, '[]{}*?') . ($flags === GLOB_ONLYDIR ? '/*' : '/*.md'), $flags) ?: []);
            // The ones with "_", such as "_media", have no pages.
            $names = preg_grep('/^_/', $names, PREG_GREP_INVERT) ?: [];
            $plain = fn(string $name): string => NumberedName::without($flags === GLOB_ONLYDIR ? $name : substr($name, 0, -3));
            $same = [...array_intersect($names, [$written]), ...array_filter($names, fn(string $name): bool => $plain($name) === $written)];
            // A folder may be written as the menu shows it: "Accounts payable" for "3.accounts-payable". "C++" is not "C#".
            $similar = $flags === GLOB_ONLYDIR && $this->slug($written) !== '' && ! preg_match('/[#+]/', $written)
                ? array_filter($names, fn(string $name): bool => ! preg_match('/[#+]/', $name) && $this->slug($plain($name)) === $this->slug($written))
                : [];
            $found = [...$same, ...$similar][0] ?? null;

            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    /**
     * What a translation has in common with the page that already exists in another language. By its address, the manual
     * knows that they are the same page.
     *
     * @return array<string, mixed>
     */
    private function sharedWith(ResolvedDocumentPath $target, DocumentScanner $scanner): array {
        $names = ['order', 'slug', 'url', 'key', 'icon', 'image', 'color', 'layout', 'draft', 'hidden'];
        $shared = array_intersect_key($scanner->settingsInOtherLanguage($target->relativePath), array_flip($names));

        // Colors without quotes are kept as text, with a space for the warning. In the copy they get the quotes.
        if (is_string($shared['color'] ?? null)) {
            $color = trim($shared['color']);
            $shared['color'] = str_starts_with($color, '[') ? array_map(fn(string $part): string => trim($part, " []\"'"), explode(',', (string) preg_replace('/\].*/s', '', $color))) : $color;
        }

        return $shared;
    }

    /**
     * @param  array<string, mixed>  $shared
     */
    private function contents(string $stub, string $title, array $shared): string {
        $title = trim((string) preg_replace('/\s+/u', ' ', $title));

        $frontMatter = array_filter([
            'description' => $this->textOption('description'),
            'order' => $this->orderOption(),
            'slug' => $this->textOption('slug'),
            'url' => $this->textOption('url'),
            'key' => $this->textOption('key'),
            'draft' => $this->option('draft') ? true : null,
            'hidden' => $this->option('hidden') ? true : null,
        ], fn(mixed $value): bool => $value !== null);

        // A new address takes the place of the one of the original.
        $frontMatter += isset($frontMatter['slug']) || isset($frontMatter['url']) ? array_diff_key($shared, ['slug' => '', 'url' => '']) : $shared;

        $lines = array_filter([
            $frontMatter === [] ? null : trim(Yaml::dump($frontMatter, 10, 2, Yaml::DUMP_MULTI_LINE_LITERAL_BLOCK)),
            isset($frontMatter['description']) ? null : '# description: ' . ManualText::get('stub.description'),
            isset($frontMatter['order']) ? null : '# order: 1',
        ]);

        return strtr($stub, [
            '{{ front_matter }}' => implode("\n", $lines),
            '{{ title }}' => $this->escapeMarkdown($title),
            '{{ content }}' => ManualText::get('stub.content'),
        ]);
    }

    /**
     * Keeps the title literal, escaping only the characters Markdown would interpret in a heading.
     */
    private function escapeMarkdown(string $text): string {
        return (string) preg_replace(
            '/[\\\\`*\[\]<>&~{}]|(?<![\p{L}\p{N}])_|_(?![\p{L}\p{N}])|(?<!\S)#/u',
            '\\\\$0',
            $text,
        );
    }

    /**
     * Reads the manual back, so the author knows at once whether the page really works.
     */
    private function reportUrl(DocumentScanner $scanner, ResolvedDocumentPath $target): int {
        $manifest = $scanner->scanPortable();

        foreach ($manifest->errors as $error) {
            // When two pages clash, the error may belong to the other one, which leaves the manual.
            if ($error->relativePath === $target->relativePath || str_contains($error->message, '"' . $target->relativePath . '"')) {
                $this->error(OutputFormatter::escape($error->message));

                return self::FAILURE;
            }
        }

        $document = $manifest->documentForRelativePath($target->relativePath);

        // The same in every language.
        if ($document !== null && $this->address !== $document->routePath) {
            $this->address = $document->routePath;
            $this->line('See it at ' . ManualUrl::document($document->routePath));
        }

        return self::SUCCESS;
    }

    private function textOption(string $name): ?string {
        $value = $this->option($name);

        // Artisan::call() may bring a number.
        $value = is_int($value) ? (string) $value : $value;

        if (! is_string($value)) {
            return null;
        }

        if (str_contains($value, "\0")) {
            throw new UnwritableDocumentException(sprintf('The "--%s" option cannot contain null bytes.', $name));
        }

        // "-t=Title" comes with the "=", which only the long names take out.
        $value = trim((string) preg_replace('/\A=/', '', $value));

        return $value === '' ? null : $value;
    }

    private function orderOption(): ?int {
        $order = $this->textOption('order');

        if ($order === null) {
            return null;
        }

        if (! preg_match('/^-?\d+$/', $order)) {
            throw new UnwritableDocumentException('The "--order" option must be an integer.');
        }

        return (int) $order;
    }
}
