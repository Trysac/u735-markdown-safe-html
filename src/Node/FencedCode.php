<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Node;

/**
 * Represents a fenced code block (``` or ~~~).
 */
final class FencedCode extends Node
{
    /**
     * Create a fenced code block node.
     *
     * @param string $language info string language (may be empty)
     * @param string $code raw code lines joined by newline
     */
    public function __construct(
        private readonly string $language,
        private readonly string $code
    ) {}

    /**
     * Render the fenced code block to HTML.
     */
    public function toHtml(): string
    {
        $class = '';
        if ('' !== $this->language) {
            $class = ' class="language-' . $this->escape($this->language) . '"';
        }

        return '<pre><code' . $class . '>' . $this->escape($this->code) . '</code></pre>';
    }
}
