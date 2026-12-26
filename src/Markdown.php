<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml;

use Trysac\MarkdownSafeHtml\Internal\Parser;

/**
 * Main entry point for converting Markdown to safe HTML.
 */
final class Markdown
{
    /**
     * Convert Markdown text to a safe HTML fragment.
     *
     * The returned string always ends with one newline character.
     *
     * @param string $markdown the Markdown source
     * @param Options|null $options parser options (defaults to new Options())
     *
     * @return string safe HTML
     *
     * @throws InputTooLongException when input exceeds maxInputLength
     */
    public static function toHtml(string $markdown, ?Options $options = null): string
    {
        $options ??= new Options();

        if (strlen($markdown) > $options->maxInputLength) {
            throw new InputTooLongException(
                'Markdown input exceeds maximum length of ' . $options->maxInputLength . ' bytes'
            );
        }

        $parser = new Parser($options);
        $nodes = $parser->parseBlocks($markdown);

        $html = '';
        foreach ($nodes as $node) {
            $html .= $node->toHtml() . "\n";
        }

        return $html;
    }
}
