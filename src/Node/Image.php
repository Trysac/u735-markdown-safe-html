<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Node;

/**
 * Represents an inline image `![alt](url "title")`.
 *
 * As with links, the URL scheme is validated by the parser. If invalid, the
 * parser does not create this node; it may instead create a plain Text node
 * with the alternate text.
 */
final class Image extends Node
{
    /**
     * Create an image node.
     *
     * @param string $alt alternate text
     * @param string $destination image URL (already validated)
     * @param string $title optional title attribute
     */
    public function __construct(
        private readonly string $alt,
        private readonly string $destination,
        private readonly string $title = ''
    ) {}

    /**
     * Render the image to HTML.
     */
    public function toHtml(): string
    {
        $titleAttr = '';
        if ('' !== $this->title) {
            $titleAttr = ' title="' . $this->escape($this->title) . '"';
        }

        return '<img src="' . $this->escape($this->destination) . '" alt="' . $this->escape($this->alt) . '"' . $titleAttr . ' />';
    }
}
