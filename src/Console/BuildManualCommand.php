<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Console;

use Illuminate\Console\Command;
use ServeraCloud\Manual\Exceptions\ManualException;
use ServeraCloud\Manual\Services\ManualPathResolver;
use ServeraCloud\Manual\Services\ManualRepository;

final class BuildManualCommand extends Command {
    protected $signature = 'manual:build';

    protected $description = 'Validate every document and warm the cache of the manual.';

    public function handle(ManualRepository $manual, ManualPathResolver $paths): int {
        try {
            $result = $manual->build();
        } catch (ManualException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($result['documents'] === 0 && $result['errors'] === []) {
            $this->warn(sprintf('No documents found in "%s". Check manual.source_path.', $paths->sourcePath()));
        }

        foreach (['Broken link' => 'broken_links', 'Missing image' => 'missing_images'] as $label => $problem) {
            foreach ($result[$problem] as $document => $references) {
                foreach ($references as $reference) {
                    $this->warn(sprintf('%s in "%s": %s', $label, $document, $reference));
                }
            }
        }

        if ($result['missing_images'] !== []) {
            $this->warn(sprintf('Only images inside "%s" are served, and upper and lower case letters must match.', $paths->imagesPath()));
        }

        foreach ($result['errors'] as $error) {
            $this->error($error->message);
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
