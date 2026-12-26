<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Internal;

use Trysac\MarkdownSafeHtml\ContentParser;

/**
 * Inline parser handed to block extensions, bound to the depth of their block.
 *
 * @internal
 */
final class InlineContent implements ContentParser
{
    /**
     * Create a content parser for one block level.
     */
    public function __construct(
        private readonly InlineParser $parser,
        private readonly int $levels
    ) {}

    /**
     * Parse inline Markdown into nodes.
     */
    public function parseInline(string $markdown): array
    {
        return $this->parser->parse($markdown, $this->levels);
    }
}
