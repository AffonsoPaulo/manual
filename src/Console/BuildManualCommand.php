<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Console;

use AffonsoPaulo\Manual\Services\Checks\ConfigChecker;
use AffonsoPaulo\Manual\Services\Content\DocumentScanner;
use AffonsoPaulo\Manual\Services\Files\FileRules;
use AffonsoPaulo\Manual\Services\Files\MediaLocator;
use AffonsoPaulo\Manual\Services\ManualPathResolver;
use AffonsoPaulo\Manual\Services\ManualRepository;
use AffonsoPaulo\Manual\Support\ManualLanguages;
use Illuminate\Console\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Yaml\Yaml;

final class BuildManualCommand extends Command {
    protected $signature = 'manual:build
        {--s|strict : Fail when there is any warning, such as a broken link}';

    protected $description = 'Validate every document and warm the cache of the manual.';

    private bool $hasWarnings = false;

    public function handle(ManualRepository $manual, ManualPathResolver $paths, ConfigChecker $config, FileRules $rules, DocumentScanner $scanner, MediaLocator $media): int {
        $languages = ManualLanguages::all();
        $status = self::SUCCESS;
        $this->hasWarnings = false; // Tests call the command more than once.
        $routes = [];

        foreach ($config->warnings() as $message) {
            $this->warn('config/manual.php: ' . $message);
        }

        $results = [];

        foreach ($languages ?: [null] as $language) {
            $results[] = [$language, ManualLanguages::using($language, fn(): array => $manual->build())];
        }

        $isEmpty = array_filter($results, fn(array $result): bool => $result[1]['documents'] > 0 || $result[1]['errors'] !== []) === [];

        $isOutside = $languages !== [] && (glob($paths->rootPath() . '/*.md') ?: []) !== [];

        if ($isEmpty && ! $isOutside) {
            $this->warn(sprintf('No documents found in "%s". Run "php artisan manual:init" to start from a template, or check manual.source_path.', $paths->rootPath()));
        }

        foreach ($results as [$language, $result]) {
            if ($language !== null) {
                $this->line(sprintf('<comment>%s</comment>', $language));
                $routes[$language] = $result['routes'];
            }

            $status = max($status, $this->report($result, $paths->mediaPath()));
        }

        $this->reportTranslations($routes);

        foreach ($rules->problems() as $kind => $messages) {
            foreach ($messages as $message) {
                $kind === 'errors' ? $this->error(OutputFormatter::escape($message)) : $this->warn($message);
                $status = $kind === 'errors' ? self::FAILURE : $status;
            }
        }

        foreach ($media->subtitleProblems() as $message) {
            $this->warn($message);
        }

        $this->reportFiles($results, $rules, $paths, [...(array) config('manual.middleware', []), ...$scanner->middlewareOfTheManual() ?: []]);

        $folders = implode('|', array_map(fn(string $language): string => preg_quote($language, '~') . '[/\\\\]', $languages));
        $downloads = implode('|', array_map(fn(string $folder): string => preg_quote($folder, '~') . '/', [$paths->mediaFolder(), $paths->filesFolder()]));

        // Notepad may add ".txt", which Windows hides.
        foreach (is_dir($paths->rootPath()) ? Finder::create()->files()->ignoreUnreadableDirs()->notPath(['~(?:^|[/\\\\])_~', '~^(?:' . $folders . ')?(?:' . $downloads . ')~'])->name('/\.(?:md\.txt|markdown|mdx)$/i')->in($paths->rootPath())->sortByName() : [] as $file) {
            $this->warn(sprintf('"%s" is not a page, because its name does not end in ".md". Rename it.', str_replace('\\', '/', $file->getRelativePathname())));
        }

        if ($isOutside) {
            $this->warn(sprintf('Pages in "%s" outside the folders of the languages are ignored. Move each page and section to the one of its language, such as "%s".', $paths->rootPath(), $languages[0]));
        }

        foreach (glob($paths->rootPath() . '/*', GLOB_ONLYDIR) ?: [] as $folder) {
            $name = basename($folder);
            $expected = ManualLanguages::canonical($name);

            // Windows and macOS find the folder anyway, but Linux does not.
            if ($name !== $expected && in_array($expected, $languages, strict: true)) {
                $this->warn(sprintf('Rename the folder "%s" to "%s", the ISO 15897 name of the language.', $name, $expected));
            }
        }

        if ($status === self::SUCCESS && $this->hasWarnings && $this->option('strict')) {
            $this->error('With --strict, the warnings above are errors.');

            return self::FAILURE;
        }

        return $status;
    }

    public function warn($string, $verbosity = null): void {
        $this->hasWarnings = true;

        parent::warn(OutputFormatter::escape($string), $verbosity);
    }

    /**
     * @param  array<string, array<string, string>>  $routes  Files by route, for each language.
     */
    private function reportTranslations(array $routes): void {
        $known = [];

        foreach ($routes as $language => $files) {
            // Not array_merge(), which renumbers addresses such as "2024".
            $known += array_map(fn(string $file): string => $language . '/' . $file, $files);
        }

        foreach ($routes as $language => $files) {
            foreach (array_diff_key($known, $files) as $file) {
                // "en/guide.md" and "pt_BR/guide.md", when only one of them has a "slug".
                $isSameFile = in_array(substr($file, strpos($file, '/') + 1), $files, strict: true);
                $this->line(sprintf($isSameFile ? 'Not the translation of the same file in "%s", because only the same "slug" or "url" makes the address equal: %s' : 'Not translated to "%s": %s', $language, $file));
            }
        }
    }

    /**
     * A file has its own address, so the rule of a page does not protect what the page shows.
     *
     * @param  list<array{string|null, array<string, mixed>}>  $results
     * @param  list<string>  $manual  The middleware of the whole manual.
     */
    private function reportFiles(array $results, FileRules $rules, ManualPathResolver $paths, array $manual): void {
        $pages = [];

        foreach ($results as [$language, $result]) {
            foreach ($result['used'] as $page => $used) {
                foreach (['media', 'files'] as $kind) {
                    foreach ($used[$kind] as $file) {
                        $pages[$kind][$file][ltrim($language . '/' . $page, '/')] = $used['middleware'] === false ? false : array_values(array_diff($used['middleware'], $manual));
                    }
                }
            }
        }

        foreach ($pages as $kind => $files) {
            $folder = $kind === 'media' ? $paths->mediaFolder() : $paths->filesFolder();

            foreach ($files as $file => $middlewareOfPages) {
                $file = (string) $file;

                if (! $rules->has($folder, $file)) {
                    // One page that everyone opens is enough: there, the file is for everyone.
                    if (! in_array([], $middlewareOfPages, strict: true)) {
                        $known = array_unique(array_filter($middlewareOfPages), SORT_REGULAR);
                        $this->warn(sprintf(
                            '"%s" is only used in restricted pages, but everyone who opens the manual can open it. Restrict it in "%s/index.md"%s.',
                            $file,
                            dirname($file),
                            count($known) === 1 ? sprintf(', below "files": %s', trim(Yaml::dump([basename($file) => count($only = reset($known)) === 1 ? $only[0] : $only], 1))) : '',
                        ));
                    }

                    continue;
                }

                $own = $rules->of($folder, $file);

                foreach ($kind === 'media' && $own !== false ? $middlewareOfPages : [] as $page => $middleware) {
                    if ($middleware !== false && array_diff($own, $manual, $middleware) !== []) {
                        $this->warn(sprintf('%s: some readers of this page cannot open "%s", which has the middleware "%s".', $page, $file, implode(', ', $own)));
                    }
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function report(array $result, string $mediaPath): int {
        foreach ($result['warnings'] as $document => $messages) {
            foreach ($messages as $message) {
                $this->warn(sprintf('%s: %s', $document, $message));
            }
        }

        foreach ($result['restricted'] as $middleware => $pages) {
            $middleware === ''
                ? $this->warn(sprintf('Nobody can open %d pages, because the middleware of their section has an error.', $pages))
                : $this->line(sprintf('Pages with the middleware "%s": %d', $middleware, $pages));
        }

        foreach ($result['drafts'] as $draft) {
            $this->line(sprintf('Draft, which only appears while APP_DEBUG is on: %s', $draft));
        }

        foreach ($result['orphan_media'] as $image) {
            $this->warn(sprintf('"%s" has no light version, so it is never shown.', $image));
        }

        if (preg_grep('/^missing (?:image|video)\b/', array_merge(...array_values($result['warnings']))) !== []) {
            $this->warn(sprintf('Only images and videos inside "%s" are served, and upper and lower case letters must match.', $mediaPath));
        }

        foreach ($result['errors'] as $error) {
            $this->error(OutputFormatter::escape($error->message));
        }

        if ($result['errors'] !== []) {
            return self::FAILURE;
        }

        $this->info(sprintf(
            'Manual build complete: %d documents scanned, %d visible, %d cached pages, %d search documents.',
            $result['documents'],
            $result['visible_documents'],
            $result['cached_pages'],
            $result['search_documents'],
        ));

        return self::SUCCESS;
    }
}
