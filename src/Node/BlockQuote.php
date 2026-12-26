<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Node;

/**
 * Represents a block quote (`> ...`).
 */
final class BlockQuote extends Node
{
    /**
     * Create a block quote node.
     *
     * @param list<Node> $children child block nodes
     */
    public function __construct(
        private readonly array $children
    ) {}

    /**
     * Render the block quote to HTML.
     */
    public function toHtml(): string
    {
        return '<blockquote>' . $this->renderChildren($this->children) . '</blockquote>';
    }
}
