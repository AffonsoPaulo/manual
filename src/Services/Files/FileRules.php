<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Files;

use AffonsoPaulo\Manual\Exceptions\InvalidFrontMatterException;
use AffonsoPaulo\Manual\Exceptions\ManualException;
use AffonsoPaulo\Manual\Exceptions\UnreadableDocumentException;
use AffonsoPaulo\Manual\Services\Checks\PageFieldChecker;
use AffonsoPaulo\Manual\Services\Content\FrontMatterParser;
use AffonsoPaulo\Manual\Services\ManualPathResolver;
use AffonsoPaulo\Manual\Support\ManualLanguages;
use AffonsoPaulo\Manual\Support\Video;
use Normalizer;
use Symfony\Component\Finder\Finder;

/**
 * Who can open each image, video and file to download. The "middleware" in the index.md of a folder is for everything
 * in it, and "files" has the ones of some files:
 *
 *     middleware: auth
 *     files:
 *       contract.pdf: can:read-contracts
 *
 * They add up, and are for the versions of every language. In doubt, access is denied.
 */
final class FileRules {
    public function __construct(
        private readonly ManualPathResolver $paths,
        private readonly FrontMatterParser $parser,
        private readonly PageFieldChecker $fields,
        private readonly SharedFolders $folders,
    ) {
    }

    /**
     * @param  string  $folder  Such as "_media".
     * @param  string  $path  Relative to the source folder, such as "_media/logo.svg".
     * @return list<string>|false  False when a rule could not be read.
     */
    public function of(string $folder, string $path): array|false {
        $middleware = [];

        foreach ($this->rulesOf($folder, $path) as $rule) {
            if ($rule === false) {
                return false;
            }

            array_push($middleware, ...$rule);
        }

        return array_values(array_unique($middleware));
    }

    /**
     * Whether somebody decided who can open it, even if it is everyone, as in "guide.pdf: []".
     */
    public function has(string $folder, string $path): bool {
        return $this->rulesOf($folder, $path) !== [];
    }

    /**
     * What is wrong in the rules, for "manual:build".
     *
     * @return array{errors: list<string>, warnings: list<string>}
     */
    public function problems(): array {
        $errors = [];
        $warnings = [];

        foreach ($this->roots() as $root) {
            foreach (array_unique([$this->paths->mediaFolder(), $this->paths->filesFolder()]) as $folder) {
                $base = $root . '/' . $folder;

                foreach (is_dir($base) && is_readable($base) ? Finder::create()->files()->ignoreUnreadableDirs()->name('/^index\.(?:md|md\.txt|markdown|mdx)$/i')->in($base)->sortByName() : [] as $file) {
                    $name = ltrim(substr(str_replace('\\', '/', $file->getPathname()), strlen(str_replace('\\', '/', $this->paths->rootPath()))), '/');

                    if (strtolower($file->getFilename()) !== 'index.md') {
                        $warnings[] = sprintf('"%s" protects nothing, because its name is not "index.md". Rename it.', $name);

                        continue;
                    }

                    try {
                        $rules = $this->read($file->getPathname(), $name);
                    } catch (ManualException $exception) {
                        $errors[] = $exception->getMessage() . ' Until then, nobody can open what is in this folder.';

                        continue;
                    }

                    array_push($warnings, ...$this->mistakes($name, $folder . rtrim('/' . str_replace('\\', '/', $file->getRelativePath()), '/'), $folder, $rules));
                }
            }
        }

        return ['errors' => array_values(array_unique($errors)), 'warnings' => array_values(array_unique($warnings))];
    }

    /**
     * @param  array{middleware: list<string>|null, files: array<string, list<string>>}  $rules
     * @return list<string>
     */
    private function mistakes(string $name, string $place, string $folder, array $rules): array {
        $warnings = [];

        foreach (array_unique(array_merge($rules['middleware'] ?? [], ...array_values($rules['files']))) as $middleware) {
            if (! $this->fields->middlewareExists(explode(':', $middleware, 2)[0])) {
                $warnings[] = sprintf('%s: there is no middleware named "%s", so nobody can open the files.', $name, $middleware);
            }
        }

        // As in the rules themselves, whatever the case of the letters.
        $names = $rules['files'] === [] ? [] : array_map(self::fold(...), $this->folders->all($folder));

        foreach (array_keys($rules['files']) as $file) {
            if (! in_array(self::fold($place . '/' . $file), $names, strict: true)) {
                $warnings[] = sprintf('%s: there is no "%s" in this folder, so its rule protects nothing.', $name, $file);
            }
        }

        return $warnings;
    }

    /**
     * @return list<list<string>|false>  From the outermost folder.
     */
    private function rulesOf(string $folder, string $path): array {
        $rules = [];
        // One folder may be inside the other, and the rule of the outer one is also for it.
        $outer = array_filter([$this->paths->mediaFolder(), $this->paths->filesFolder()], fn(string $other): bool => str_starts_with($folder, $other . '/'));
        $base = reset($outer) ?: $folder;

        // The name asked for may lead to another one, by a link or by what Windows accepts in the place of a name.
        foreach (array_unique(array_filter([$path, $this->folders->locate($folder, $path)['name'] ?? null])) as $written) {
            $segments = explode('/', substr(str_replace('\\', '/', $written), strlen($base) + 1));
            $file = self::fold((string) array_pop($segments));
            $places = array_map(fn(string $root): string => $root . '/' . $base, $this->roots());

            foreach ([null, ...$segments] as $segment) {
                if ($segment !== null) {
                    $places = $this->inside($places, self::fold($segment));
                }

                array_push($rules, ...$this->rulesIn($places, $file, isLast: false));
            }

            array_push($rules, ...$this->rulesIn($places, $file, isLast: true));
        }

        return $rules;
    }

    /**
     * @param  list<string>  $places  The same folder in each language.
     * @return list<list<string>|false>
     */
    private function rulesIn(array $places, string $file, bool $isLast): array {
        $rules = [];

        foreach ($places as $place) {
            if (! is_dir($place)) {
                continue;
            }

            $names = @scandir($place);

            if ($names === false) {
                $rules[] = false; // The rule may be in there.

                continue;
            }

            foreach (preg_grep('/^index\.md$/i', $names) ?: [] as $index) {
                try {
                    $read = $this->read($place . '/' . $index, $index);
                } catch (ManualException) {
                    $rules[] = false;

                    continue;
                }

                if (! $isLast) {
                    $rules[] = $read['middleware'];

                    continue;
                }

                foreach ($read['files'] as $name => $rule) {
                    $name = self::fold((string) $name);

                    // The version for the dark theme follows the light one, and the subtitles follow the video.
                    if (in_array($name, [$file, preg_replace('/\.dark(\.[^.]+)$/', '$1', $file)], strict: true)
                        || (Video::isFile($name) && preg_replace('/\.[^.]+$/', '.vtt', $name) === $file)) {
                        $rules[] = $rule;
                    }
                }
            }
        }

        return array_values(array_filter($rules, fn(array|false|null $rule): bool => $rule !== null));
    }

    /**
     * Some systems open "Finance" when the folder is "finance", and its rule has to be found too.
     *
     * @param  list<string>  $places
     * @return list<string>
     */
    private function inside(array $places, string $segment): array {
        $found = [];

        foreach ($places as $place) {
            foreach (is_dir($place) ? @scandir($place) ?: [] : [] as $name) {
                if ($name !== '.' && $name !== '..' && self::fold($name) === $segment && is_dir($place . '/' . $name)) {
                    $found[] = $place . '/' . $name;
                }
            }
        }

        return $found;
    }

    /**
     * @return array{middleware: list<string>|null, files: array<string, list<string>>}
     */
    private function read(string $path, string $name): array {
        $contents = is_readable($path) ? @file_get_contents($path) : false;

        if ($contents === false) {
            throw new UnreadableDocumentException(sprintf('The document "%s" is not readable.', $name));
        }

        $parsed = $this->parser->parse(preg_replace('/\A\xEF\xBB\xBF/', '', $contents) ?? $contents, $name);
        $settings = $parsed->attributes;
        $unknown = array_diff(array_keys($settings), ['middleware', 'files']);

        // It is not a page. What is left as text may be a rule, as when the last "---" is missing.
        if (trim($parsed->body) !== '') {
            throw new InvalidFrontMatterException(sprintf('"%s" must have only the settings, between two "---" lines.', $name));
        }

        // Ignoring one, such as "file", would leave open what was meant to be restricted.
        if ($unknown !== []) {
            throw new InvalidFrontMatterException(sprintf('"%s" does not exist in "%s", which only accepts "middleware" and "files".', reset($unknown), $name));
        }

        $files = $settings['files'] ?? [];

        if (! is_array($files) || ($files !== [] && array_is_list($files))) {
            throw new InvalidFrontMatterException(sprintf('The "files" of "%s" must have one file in each line, such as "contract.pdf: auth".', $name));
        }

        $rules = [];

        foreach ($files as $file => $middleware) {
            $middleware = is_array($middleware) ? array_values($middleware) : [$middleware];

            if (preg_match('~[/\\\\]~', (string) $file) === 1) {
                throw new InvalidFrontMatterException(sprintf('"%s", in the "files" of "%s", is in another folder. Write it in the index.md of that folder.', $file, $name));
            }

            if (array_filter($middleware, fn(mixed $one): bool => ! is_string($one) || trim($one) === '') !== []) {
                throw new InvalidFrontMatterException(sprintf('The middleware of "%s", in the "files" of "%s", must be a name or a list of names, such as [auth, can:read-contracts].', $file, $name));
            }

            $rules[(string) $file] = array_map(trim(...), $middleware);
        }

        return ['middleware' => $settings['middleware'] ?? null, 'files' => $rules];
    }

    /**
     * @return list<string>
     */
    private function roots(): array {
        return array_values(array_unique([$this->paths->rootPath(), ...array_map($this->paths->languagePath(...), ManualLanguages::byPreference())]));
    }

    private static function fold(string $name): string {
        return mb_strtolower(Normalizer::normalize($name) ?: $name);
    }
}
