<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Console;

use AffonsoPaulo\Manual\Exceptions\ManualException;
use AffonsoPaulo\Manual\Services\Content\DocumentWriter;
use AffonsoPaulo\Manual\Services\ManualPathResolver;
use AffonsoPaulo\Manual\Support\ManualLanguages;
use AffonsoPaulo\Manual\Support\ManualText;
use Illuminate\Console\Command;

final class InitDocCommand extends Command {
    protected $signature = 'manual:init
        {--r|reference : Create the complete package reference instead of the short starter}
        {--f|force : Overwrite scaffold files that already exist}';

    protected $description = 'Create the first pages of the manual, ready to be edited.';

    /** File names of each starter, in the same order. */
    private const array STARTER_NAMES = [
        'en' => ['guide/', 'writing-pages'],
        'pt_BR' => ['guia/', 'como-escrever'],
    ];

    public function handle(ManualPathResolver $paths, DocumentWriter $writer): int {
        $count = ['created' => 0, 'overwritten' => 0, 'skipped' => 0];
        $languages = ManualLanguages::byPreference();

        try {
            $writer->ensureDirectory($paths->mediaPath());

            foreach ($languages as $language) {
                foreach (ManualLanguages::using($language, fn(): array => $this->scaffold($paths, $writer, (string) $language)) as $result) {
                    $count[$result]++;
                }
            }
        } catch (ManualException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Manual scaffold complete: %d created, %d overwritten, %d skipped.',
            $count['created'],
            $count['overwritten'],
            $count['skipped'],
        ));
        $this->line('Edit the files in ' . (count($languages) > 1 ? $paths->rootPath() : $paths->sourcePath()));
        $this->line('See them at ' . route('manual.document'));

        return self::SUCCESS;
    }

    /**
     * @return list<'created'|'overwritten'|'skipped'>
     */
    private function scaffold(ManualPathResolver $paths, DocumentWriter $writer, string $language): array {
        $bundle = $this->option('reference') ? 'reference' : 'starter';
        $translation = $writer->bundledDirectoryExists($bundle . '/' . ManualText::locale()) ? ManualText::locale() : 'en';
        $directory = $bundle . '/' . $translation;
        // The reference already has the same names in every language.
        $names = $bundle === 'starter' ? $this->sharedNames($translation) : [];
        $results = [];

        foreach ($writer->bundledFiles($directory) as $relativePath) {
            // Images and files have one folder for every language.
            $shared = match (true) {
                str_starts_with($relativePath, '_media/') => $paths->mediaPath() . substr($relativePath, strlen('_media')),
                str_starts_with($relativePath, '_files/') => $paths->filesPath() . substr($relativePath, strlen('_files')),
                default => null,
            };
            $target = $shared !== null
                ? $shared
                : $paths->resolveDocumentPath(strtr($relativePath, $names))->absolutePath;
            $result = ! $writer->exists($target)
                ? 'created'
                : ($this->option('force') ? 'overwritten' : 'skipped');

            if ($result !== 'skipped') {
                $contents = $writer->stub($directory . '/' . $relativePath);
                $writer->write($target, $shared !== null ? $contents : strtr($contents, $names));
            }

            $this->line(sprintf('<%1$s>%2$s</%1$s> %3$s', $result === 'skipped' ? 'comment' : 'info', $result, ltrim(($shared !== null ? '' : $language . '/') . strtr($relativePath, $names), '/')));
            $results[] = $result;
        }

        return $results;
    }

    /**
     * Translations share the file name, so every language uses the names of the first one.
     *
     * @return array<string, string>
     */
    private function sharedNames(string $starter): array {
        $first = ManualLanguages::using(ManualLanguages::all()[0] ?? null, ManualText::locale(...));

        return isset(self::STARTER_NAMES[$starter])
            ? array_combine(self::STARTER_NAMES[$starter], self::STARTER_NAMES[$first] ?? self::STARTER_NAMES['en'])
            : [];
    }
}
