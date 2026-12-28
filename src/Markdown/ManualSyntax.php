<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Markdown;

use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Event\DocumentPreParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Node\Inline\Text;

/**
 * What the manual adds to Markdown: blocks, the markers in front of links, and the options of code blocks.
 * Everything is read into the syntax tree, so the page, the table of contents and the search agree.
 */
final class ManualSyntax implements ExtensionInterface {
    /** What can go in front of a link. */
    public const array MARKERS = ['button', 'icon'];

    public function register(EnvironmentBuilderInterface $environment): void {
        $renderer = new ManualBlockRenderer();

        $blocks = new ManualBlockStartParser();

        $environment->addEventListener(DocumentPreParsedEvent::class, fn(DocumentPreParsedEvent $event) => $blocks->readClosings($event->getMarkdown()->getContent()));
        $environment->addBlockStartParser($blocks, 200);
        $environment->addRenderer(ManualBlock::class, $renderer);
        $environment->addRenderer(StrayBlockEnd::class, $renderer);
        $environment->addEventListener(DocumentParsedEvent::class, $this->process(...), 1000);
    }

    private function process(DocumentParsedEvent $event): void {
        foreach (iterator_to_array($event->getDocument()->iterator(), preserve_keys: false) as $node) {
            match (true) {
                $node instanceof ManualBlock && ! $node->closed => $this->release($node),
                $node instanceof Link => $this->readMarkers($node),
                $node instanceof FencedCode => $this->readCodeOptions($node),
                default => null,
            };
        }
    }

    /**
     * Until the end of the page there is no way to know that a block has no closing tag. What
     * was read after its line goes back to where it was written.
     */
    private function release(ManualBlock $block): void {
        foreach (array_reverse(iterator_to_array($block->children(), preserve_keys: false)) as $child) {
            $block->insertAfter($child);
        }
    }

    /**
     * "[!BUTTON outline] [Text](page.md)" and "[!ICON github] [Text](page.md)".
     */
    private function readMarkers(Link $link): void {
        while (($before = $link->previous()) instanceof Text) {
            $text = $before->getLiteral();
            $end = strlen($text);

            // From the last one to the first, without reading the rest of the text again for each of them.
            while ($end > 2
                && ($start = strrpos($text, '[!', $end - strlen($text) - 2)) !== false
                && preg_match('/\G\[!(BUTTON|ICON)(?:[ \t]+([\w-]+))?\][ \t]*/i', $text, $matches, 0, $start)
                && $start + strlen($matches[0]) === $end) {
                $link->data->set('attributes/data-manual-' . strtolower($matches[1]), strtolower($matches[2] ?? ''));
                $end = $start;
            }

            if ($end > 0) {
                $before->setLiteral(substr($text, 0, $end));

                return;
            }

            $before->detach();
        }
    }

    /**
     * The words after the language: ```bash wrap tab="Linux" mark="2,4-6"
     */
    private function readCodeOptions(FencedCode $code): void {
        $info = (string) $code->getInfo();
        // Without a language, the options are the first thing in the line.
        $options = preg_match('/^(?:tab=|mark=|wrap(?:\s|$))/', $info) ? $info : (string) strstr($info, ' ');

        if ($options === $info && $info !== '') {
            $code->setInfo('');
        }

        if (preg_match('/(?:^|\s)tab=(?:"([^"]+)"|([^\s"]+))/', $options, $matches)) {
            $code->data->set('attributes/data-tab', $matches[2] ?? $matches[1]);
            $options = str_replace($matches[0], '', $options);
        }

        if (preg_match('/(?:^|\s)mark=(?:"([^"]*)"|([^\s"]+))/', $options, $matches)) {
            $code->data->set('attributes/data-mark', $matches[2] ?? $matches[1]);
            $options = str_replace($matches[0], '', $options);
        }

        if (preg_match('/(?:^|\s)wrap(?:\s|$)/', $options)) {
            $code->data->set('attributes/data-overflow', 'wrap');
        }
    }
}
