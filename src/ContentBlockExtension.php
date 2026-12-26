<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml;

use Trysac\MarkdownSafeHtml\Node\Node;

/**
 * Block extension whose content can hold inline Markdown.
 *
 * The parser calls `parseBlockWith()` instead of `parseBlock()` on extensions
 * that implement this interface.
 */
interface ContentBlockExtension extends BlockExtension
{
    /**
     * Attempt to parse a block starting at line $index.
     *
     * @param list<string> $lines all lines of the document
     * @param int $index index of the current line
     * @param ContentParser $parser parser for the text inside the block
     *
     * @return array{consumedLines:int, node:Node}|null number of lines consumed and the node, or null
     */
    public function parseBlockWith(array $lines, int $index, ContentParser $parser): ?array;
}
