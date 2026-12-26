<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Node;

/**
 * Represents an inline link `[text](url "title")`.
 *
 * The URL must have passed the scheme validation of the parser. If the scheme
 * is dangerous, the parser will not create this node.
 */
final class Link extends Node
{
    /**
     * Create a link node.
     *
     * @param list<Node> $children link text nodes
     * @param string $destination link URL (already validated)
     * @param string $title optional title attribute
     */
    public function __construct(
        private readonly array $children,
        private readonly string $destination,
        private readonly string $title = ''
    ) {}

    /**
     * Render the link to HTML.
     */
    public function toHtml(): string
    {
        $titleAttr = '';
        if ('' !== $this->title) {
            $titleAttr = ' title="' . $this->escape($this->title) . '"';
        }

        return '<a href="' . $this->escape($this->destination) . '"' . $titleAttr . '>'
            . $this->renderChildren($this->children)
            . '</a>';
    }
}
