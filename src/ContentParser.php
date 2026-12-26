<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml;

use Trysac\MarkdownSafeHtml\Node\Node;

/**
 * Parser that a block extension can use for the text inside its block.
 */
interface ContentParser
{
    /**
     * Parse inline Markdown (emphasis, code, links, images) into nodes.
     *
     * @return list<Node>
     */
    public function parseInline(string $markdown): array;
}
