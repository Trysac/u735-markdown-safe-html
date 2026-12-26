<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Node;

/**
 * Represents an inline code span (`` `code` ``).
 */
final class InlineCode extends Node
{
    /**
     * Create an inline code node.
     *
     * @param string $code code content
     */
    public function __construct(
        private readonly string $code
    ) {}

    /**
     * Render the inline code to HTML.
     */
    public function toHtml(): string
    {
        return '<code>' . $this->escape($this->code) . '</code>';
    }
}
