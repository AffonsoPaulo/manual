<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\Console\PromptsForMissingInput;
use Illuminate\Support\Str;
use ServeraCloud\Manual\Data\ResolvedDocumentPath;
use ServeraCloud\Manual\Exceptions\DocumentAlreadyExistsException;
use ServeraCloud\Manual\Exceptions\InvalidFrontMatterException;
use ServeraCloud\Manual\Exceptions\ManualException;
use ServeraCloud\Manual\Exceptions\UnwritableDocumentException;
use ServeraCloud\Manual\Services\DocumentScanner;
use ServeraCloud\Manual\Services\DocumentWriter;
use ServeraCloud\Manual\Services\ManualPathResolver;
use ServeraCloud\Manual\Support\ManualLanguages;
use ServeraCloud\Manual\Support\ManualText;
use ServeraCloud\Manual\Support\ManualUrl;
use ServeraCloud\Manual\Support\NumberedName;
use Symfony\Component\Yaml\Yaml;

final class MakeDocCommand extends Command implements PromptsForMissingInput {
    protected $aliases = ['make:manual'];

    protected $signature = 'manual:make
        {name : Path inside manual.source_path, or the title of the page, e.g. "guides/First steps"}
        {--title= : The page title}
        {--slug= : Replace the last segment of the URL}
        {--url= : Replace the whole URL path}
        {--order= : Position in the navigation}
        {--description= : One-line summary shown on the page and in the search}
        {--key= : Stable identifier for the doc() helper}
        {--language= : Language of the page, one of manual.languages}
        {--draft : Show the page only while APP_DEBUG is on}
        {--hidden : Leave the page out of the navigation and the search}
        {--force : Overwrite the document if it already exists}';

    protected $description = 'Create a page of the manual.';

    public function handle(ManualPathResolver $paths, DocumentWriter $writer, DocumentScanner $scanner): int {
        $language = $this->option('language') === null ? ManualLanguages::current() : ManualLanguages::canonical((string) $this->option('language'));

        if ($this->option('language') !== null && ! in_array($language, ManualLanguages::all(), strict: true)) {
            $this->error(sprintf('The language "%s" is not in manual.languages.', $language));

            return self::FAILURE;
        }

        return ManualLanguages::using($language, fn(): int => $this->create($paths, $writer, $scanner));
    }

    private function create(ManualPathResolver $paths, DocumentWriter $writer, DocumentScanner $scanner): int {
        try {
            $this->checkAddress();
            [$name, $title] = $this->fileNameAndTitle((string) $this->argument('name'));
            $target = $paths->resolveDocumentPath($this->inNumberedFolders($name, $paths->sourcePath()));
            $exists = $writer->exists($target->absolutePath);

            if ($exists && ! $this->option('force')) {
                throw new DocumentAlreadyExistsException(sprintf(
                    'The manual document "%s" already exists. Use --force to overwrite it.',
                    $target->relativePath,
                ));
            }

            $writer->write($target->absolutePath, $this->contents(
                $writer->stub('make-doc.md'),
                $this->textOption('title') ?? $title ?? $target->suggestedTitle(),
            ));
        } catch (ManualException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf('Manual document %s: %s', $exists ? 'overwritten' : 'created', $target->absolutePath));

        return $this->reportUrl($scanner, $target);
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
            || ! preg_match(preg_match('/\.md$/i', trim($name)) ? '/\s|[^\x00-\x7F]/' : '/\s|[^\x00-\x7F]|^(?:\d+\.)?[A-Z][a-z]+$/', $matches[2])) {
            return [$name, null];
        }

        $title = NumberedName::without(trim($matches[2]));
        $slug = Str::slug($title);
        // "4. Error codes" keeps its position: 4.error-codes.
        $number = rtrim(substr(trim($matches[2]), 0, -strlen($title)));

        return $slug === '' ? [$name, null] : [$matches[1] . $number . $slug, $title];
    }

    /**
     * "guides/intro" goes to the folder "1.guides" when it exists, instead of creating a second section.
     */
    private function inNumberedFolders(string $name, string $folder): string {
        $segments = explode('/', str_replace('\\', '/', $name));
        $file = array_pop($segments);

        foreach ($segments as &$segment) {
            if (! is_dir($folder . '/' . $segment)) {
                // The ones with "_", such as "_images", have no pages.
                $folders = preg_grep('/^_/', array_map(basename(...), glob(addcslashes($folder, '[]{}*?') . '/*', GLOB_ONLYDIR) ?: []), PREG_GREP_INVERT) ?: [];
                $same = array_filter($folders, fn(string $existing): bool => NumberedName::without($existing) === $segment);
                // As the menu shows it: "Accounts payable" for "3.accounts-payable".
                $similar = array_filter($folders, fn(string $existing): bool => Str::slug($segment) !== '' && Str::slug(NumberedName::without($existing)) === Str::slug($segment));
                $segment = [...$same, ...$similar][0] ?? $segment;
            }

            $folder .= '/' . $segment;
        }

        return implode('/', [...$segments, $file]);
    }

    private function contents(string $stub, string $title): string {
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
                $this->error($error->message);

                return self::FAILURE;
            }
        }

        $document = $manifest->documentForRelativePath($target->relativePath);

        if ($document !== null) {
            $this->line('See it at ' . ManualUrl::document($document->routePath));
        }

        return self::SUCCESS;
    }

    private function textOption(string $name): ?string {
        $value = $this->option($name);

        if (! is_string($value)) {
            return null;
        }

        if (str_contains($value, "\0")) {
            throw new UnwritableDocumentException(sprintf('The "--%s" option cannot contain null bytes.', $name));
        }

        return trim($value) === '' ? null : trim($value);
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
