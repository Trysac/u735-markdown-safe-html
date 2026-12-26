<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml;

use Trysac\MarkdownSafeHtml\Node\Node;

/**
 * Represents a plain text node in the Markdown AST.
 *
 * This is the safest node: its content is always escaped when rendered.
 */
final class Text extends Node
{
    /**
     * Create a text node.
     *
     * @param string $content raw text content
     */
    public function __construct(
        private readonly string $content
    ) {}

    /**
     * Render the escaped text to HTML.
     */
    public function toHtml(): string
    {
        return $this->escape($this->content);
    }

    /**
     * Get the raw text content (for inspection).
     */
    public function getContent(): string
    {
        return $this->content;
    }
}
