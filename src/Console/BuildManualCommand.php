<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Console;

use Illuminate\Console\Command;
use ServeraCloud\Manual\Exceptions\ManualException;
use ServeraCloud\Manual\Services\ManualRepository;

final class BuildManualCommand extends Command {
    protected $signature = 'manual:build';

    protected $description = 'Validate every document and warm the cache of the manual.';

    public function handle(ManualRepository $manual): int {
        try {
            $result = $manual->build();
        } catch (ManualException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        foreach ($result['broken_links'] as $document => $links) {
            foreach ($links as $link) {
                $this->warn(sprintf('Broken link in "%s": %s', $document, $link));
            }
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
