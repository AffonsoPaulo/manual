<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use ServeraCloud\Manual\Tests\TestCase;

final class CustomImagesFolderTest extends TestCase {
    protected function defineEnvironment($app): void {
        parent::defineEnvironment($app);
        $app['config']->set('manual.images.path', 'assets/imgs');
    }

    public function test_images_are_served_only_from_the_configured_folder(): void {
        $this->writeImage('a.png');
        $this->files->ensureDirectoryExists($this->docsPath . '/assets');
        $this->files->move($this->docsPath . '/_images', $this->docsPath . '/assets/imgs');
        $this->writeImage('b.png');

        $this->get('/manual/assets/imgs/a.png')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/manual/_images/b.png')->assertNotFound();
    }
}
