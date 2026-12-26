<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Node;

/**
 * Represents strong emphasis (`**text**` or `__text__`).
 */
final class Strong extends Node
{
    /**
     * Create a strong emphasis node.
     *
     * @param list<Node> $children child nodes
     */
    public function __construct(
        private readonly array $children
    ) {}

    /**
     * Render the strong emphasis to HTML.
     */
    public function toHtml(): string
    {
        return '<strong>' . $this->renderChildren($this->children) . '</strong>';
    }
}
