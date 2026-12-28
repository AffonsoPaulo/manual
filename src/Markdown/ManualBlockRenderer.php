<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Markdown;

use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;

/**
 * Marks where the block is. The view is rendered by MarkdownRenderer, which knows the other pages.
 */
final class ManualBlockRenderer implements NodeRendererInterface {
    /**
     * @param  ManualBlock|StrayBlockEnd  $node
     */
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): HtmlElement {
        if ($node instanceof StrayBlockEnd) {
            return new HtmlElement('p', [], '[/' . strtoupper($node->name) . ']');
        }

        return new HtmlElement('div', [
            'data-manual-block' => $node->name,
            'data-options' => (string) json_encode((object) $node->options, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
        ], "\n" . $childRenderer->renderNodes($node->children()) . "\n");
    }
}
