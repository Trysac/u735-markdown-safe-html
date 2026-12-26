<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml;

use Trysac\MarkdownSafeHtml\Node\Node;

/**
 * Interface for custom block extensions.
 *
 * An extension parses a block starting at the given line and returns nodes,
 * never HTML.
 */
interface BlockExtension
{
    /**
     * Attempt to parse a block starting at line $index.
     *
     * @param list<string> $lines all lines of the document
     * @param int $index index of the current line
     *
     * @return array{consumedLines:int, node:Node}|null number of lines consumed and the node, or null
     */
    public function parseBlock(array $lines, int $index): ?array;
}
