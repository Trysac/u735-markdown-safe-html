<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Node;

/**
 * Represents a thematic break (`---`, `***`, or `___`).
 */
final class ThematicBreak extends Node
{
    /**
     * Render the thematic break to HTML.
     */
    public function toHtml(): string
    {
        return '<hr />';
    }
}
