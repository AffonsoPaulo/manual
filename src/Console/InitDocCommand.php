<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use ServeraCloud\Manual\Exceptions\ManualException;
use ServeraCloud\Manual\Services\DocumentWriter;
use ServeraCloud\Manual\Services\ManualPathResolver;
use ServeraCloud\Manual\Support\ManualText;

final class InitDocCommand extends Command {
    protected $signature = 'manual:init
        {--reference : Create the complete package reference (in English) instead of the short starter}
        {--force : Overwrite scaffold files that already exist}';

    protected $description = 'Create the first pages of the manual, ready to be edited.';

    public function handle(Filesystem $files, ManualPathResolver $paths, DocumentWriter $writer): int {
        $directory = $this->option('reference') ? 'reference' : 'starter/' . ManualText::locale();

        if (! $writer->bundledDirectoryExists($directory)) {
            $directory = 'starter/en';
        }

        $count = ['created' => 0, 'overwritten' => 0, 'skipped' => 0];

        try {
            $files->ensureDirectoryExists($paths->imagesPath());

            foreach ($writer->bundledFiles($directory) as $relativePath) {
                $target = $paths->resolveDocumentPath($relativePath);
                $result = ! $writer->exists($target->absolutePath)
                    ? 'created'
                    : ($this->option('force') ? 'overwritten' : 'skipped');

                if ($result !== 'skipped') {
                    $writer->write($target->absolutePath, $writer->stub($directory . '/' . $relativePath));
                }

                $this->line(sprintf('<%1$s>%2$s</%1$s> %3$s', $result === 'skipped' ? 'comment' : 'info', $result, $target->relativePath));
                $count[$result]++;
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
        $this->line('Edit the files in ' . $paths->sourcePath());
        $this->line('See them at ' . route('manual.document'));

        return self::SUCCESS;
    }
}
