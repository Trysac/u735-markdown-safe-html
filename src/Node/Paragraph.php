<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Node;

/**
 * Represents a paragraph of inline content.
 */
final class Paragraph extends Node
{
    /**
     * Create a paragraph node.
     *
     * @param list<Node> $children child nodes
     */
    public function __construct(
        private readonly array $children
    ) {}

    /**
     * Render the paragraph to HTML.
     */
    public function toHtml(): string
    {
        return '<p>' . $this->renderChildren($this->children) . '</p>';
    }
}
