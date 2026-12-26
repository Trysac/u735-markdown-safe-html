<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Node;

/**
 * Represents emphasis (`*text*` or `_text_`).
 */
final class Emphasis extends Node
{
    /**
     * Create an emphasis node.
     *
     * @param list<Node> $children child nodes
     */
    public function __construct(
        private readonly array $children
    ) {}

    /**
     * Render the emphasis to HTML.
     */
    public function toHtml(): string
    {
        return '<em>' . $this->renderChildren($this->children) . '</em>';
    }
}
