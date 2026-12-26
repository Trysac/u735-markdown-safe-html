<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Internal;

/**
 * The bullet or number that starts a list item.
 *
 * @internal
 */
final class ListMarker
{
    private function __construct(
        public readonly string $type,
        public readonly ?int $number,
        public readonly int $contentIndent,
        public readonly string $content
    ) {}

    /**
     * Read the marker at the start of a line, if there is one.
     */
    public static function read(string $line): ?self
    {
        if (1 !== preg_match('/^( {0,3})([*+-]|(\d{1,9})[.)])(?=[ \t]|$)/', $line, $matches)) {
            return null;
        }
        $end = strlen($matches[0]);
        $rest = substr($line, $end);
        $content = ltrim($rest, " \t");
        $blank = Indent::width($rest, $end);
        if ('' === $content) {
            $blank = 1;
        } elseif ($blank > 4) {
            $content = str_repeat(' ', $blank - 1) . $content;
            $blank = 1;
        }

        return new self(
            substr($matches[2], -1),
            isset($matches[3]) ? (int) $matches[3] : null,
            $end + $blank,
            $content
        );
    }
}
