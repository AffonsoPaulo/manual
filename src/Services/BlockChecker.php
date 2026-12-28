<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use ServeraCloud\Manual\Data\DocumentDescriptor;
use ServeraCloud\Manual\Markdown\ManualBlock;
use ServeraCloud\Manual\Markdown\StrayBlockEnd;

/**
 * Blocks that will not appear as the author expects, with the line of each one.
 */
final class BlockChecker {
    private const array SOURCES = ['sections', 'pages', 'recent'];

    public function __construct(
        private readonly MarkdownEngine $markdown,
        private readonly BlockRenderer $blocks,
    ) {
    }

    /**
     * @return list<string>
     */
    public function warnings(DocumentDescriptor $document): array {
        $warnings = [];

        foreach ($this->markdown->parse($document->markdown)->iterator() as $node) {
            $problem = match (true) {
                $node instanceof StrayBlockEnd => sprintf('[/%s] closes a block that was not opened.', strtoupper($node->name)),
                $node instanceof ManualBlock => $this->problem($node),
                $node instanceof FencedCode => $this->repeatedTab($node),
                default => null,
            };

            if ($problem !== null) {
                $line = (int) $node->getStartLine() + $document->contentLine - 1;
                $warnings[] = sprintf('line %d: %s', $line, $problem);
            }
        }

        return $warnings;
    }

    /**
     * The choice of the reader is kept by the name of the tab.
     */
    private function repeatedTab(FencedCode $code): ?string {
        $name = $code->data->get('attributes/data-tab', null);

        for ($other = $code->previous(); $name !== null && $other instanceof FencedCode; $other = $other->previous()) {
            $tab = $other->data->get('attributes/data-tab', null);

            if ($tab === $name) {
                return sprintf('two tabs of the same group are named "%s". Give each one its own name.', $name);
            }

            if ($tab === null) {
                break;
            }
        }

        return null;
    }

    private function problem(ManualBlock $block): ?string {
        $name = strtoupper($block->name);
        $source = $block->options['from'] ?? null;

        return match (true) {
            $this->blocks->view($block->name) === null => sprintf('there is no block named [!%s].', $name),
            ! $block->closed && $block->needsContent() => sprintf('[!%s] was opened and never closed. Add [/%s] after its content.', $name, $name),
            $block->name === 'cards' && $source !== null && ! in_array($source, self::SOURCES, strict: true) => sprintf(
                '"from=%s" does not exist in [!CARDS]. Use %s.',
                $source,
                implode(', ', self::SOURCES),
            ),
            default => null,
        };
    }
}
