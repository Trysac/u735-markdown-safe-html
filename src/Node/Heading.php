<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Node;

/**
 * Represents an ATX heading (`#` to `######`).
 */
final class Heading extends Node
{
    /**
     * Create a heading node.
     *
     * @param int $level heading level 1-6
     * @param list<Node> $children child nodes
     */
    public function __construct(
        private readonly int $level,
        private readonly array $children
    ) {}

    /**
     * Render the heading to HTML.
     */
    public function toHtml(): string
    {
        $level = $this->level;

        return '<h' . $level . '>' . $this->renderChildren($this->children) . '</h' . $level . '>';
    }
}
