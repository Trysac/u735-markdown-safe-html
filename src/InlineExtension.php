<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml;

use Trysac\MarkdownSafeHtml\Node\Node;

/**
 * Interface for custom inline extensions.
 *
 * An extension parses a portion of inline text and returns nodes, never HTML.
 */
interface InlineExtension
{
    /**
     * Attempt to parse an inline construct at the given position.
     *
     * @param string $markdown the full inline text
     * @param int $position current parsing offset
     *
     * @return array{consumed:int, node:Node}|null array with number of characters consumed and the node, or null if no match
     */
    public function parseInline(string $markdown, int $position): ?array;
}
