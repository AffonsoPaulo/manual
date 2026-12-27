<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Console;

use Illuminate\Console\Command;
use ServeraCloud\Manual\Exceptions\ManualException;
use ServeraCloud\Manual\Services\DocumentWriter;
use ServeraCloud\Manual\Services\ManualPathResolver;
use ServeraCloud\Manual\Support\ManualLanguages;
use ServeraCloud\Manual\Support\ManualText;

final class InitDocCommand extends Command {
    protected $signature = 'manual:init
        {--reference : Create the complete package reference (in English) instead of the short starter}
        {--force : Overwrite scaffold files that already exist}';

    protected $description = 'Create the first pages of the manual, ready to be edited.';

    /** File names of each starter, in the same order. */
    private const array STARTER_NAMES = [
        'en' => ['guide/', 'writing-pages'],
        'pt_BR' => ['guia/', 'como-escrever'],
    ];

    public function handle(ManualPathResolver $paths, DocumentWriter $writer): int {
        $count = ['created' => 0, 'overwritten' => 0, 'skipped' => 0];
        // The reference exists only in English, so it is not repeated in every language.
        $languages = $this->option('reference') ? [ManualLanguages::current()] : ManualLanguages::byPreference();

        try {
            $writer->ensureDirectory($paths->imagesPath());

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
        $directory = $this->option('reference') ? 'reference' : 'starter/' . ManualText::locale();
        $results = [];

        if (! $writer->bundledDirectoryExists($directory)) {
            $directory = 'starter/en';
        }

        $names = $this->sharedNames(basename($directory));

        foreach ($writer->bundledFiles($directory) as $relativePath) {
            $target = $paths->resolveDocumentPath(strtr($relativePath, $names));
            $result = ! $writer->exists($target->absolutePath)
                ? 'created'
                : ($this->option('force') ? 'overwritten' : 'skipped');

            if ($result !== 'skipped') {
                $writer->write($target->absolutePath, strtr($writer->stub($directory . '/' . $relativePath), $names));
            }

            $this->line(sprintf('<%1$s>%2$s</%1$s> %3$s', $result === 'skipped' ? 'comment' : 'info', $result, ltrim($language . '/' . $target->relativePath, '/')));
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
