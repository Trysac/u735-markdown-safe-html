<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Node;

/**
 * Represents a single list item.
 */
class ListItem extends Node
{
    /**
     * Create a list item node.
     *
     * @param list<Node> $children child block nodes
     */
    public function __construct(
        protected readonly array $children
    ) {}

    /**
     * Render the list item to HTML.
     */
    public function toHtml(): string
    {
        return '<li>' . $this->renderChildren($this->children) . '</li>';
    }
}
