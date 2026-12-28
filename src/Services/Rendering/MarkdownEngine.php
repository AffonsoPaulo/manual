<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Rendering;

use AffonsoPaulo\Manual\Markdown\ManualSyntax;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Container\Container;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Parser\MarkdownParser;

/**
 * The single Markdown setup, shared by the page renderer and the metadata extractor.
 */
final class MarkdownEngine {
    private ?Environment $environment = null;

    public function __construct(
        private readonly Container $container,
        private readonly ConfigRepository $config,
    ) {
    }

    public function toHtml(string $markdown): string {
        return (string) (new MarkdownConverter($this->environment()))->convert($markdown);
    }

    public function parse(string $markdown): Document {
        return (new MarkdownParser($this->environment()))->parse($markdown);
    }

    private function environment(): Environment {
        if ($this->environment !== null) {
            return $this->environment;
        }

        $environment = new Environment([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 100,
            ...(array) $this->config->get('manual.markdown.options', []),
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new GithubFlavoredMarkdownExtension());
        $environment->addExtension(new ManualSyntax());

        foreach ((array) $this->config->get('manual.markdown.extensions', []) as $extension) {
            $environment->addExtension($this->container->make($extension));
        }

        // Last of all, so ids set by extensions are respected.
        $environment->addEventListener(DocumentParsedEvent::class, new HeadingAnchors(), -1000);

        return $this->environment = $environment;
    }
}
