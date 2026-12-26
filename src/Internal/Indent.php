<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Internal;

/**
 * Measures and removes indentation, with tab stops every four columns.
 *
 * @internal
 */
final class Indent
{
    private const TAB = 4;

    /**
     * Count the columns of blank space at the start of a text.
     *
     * @param string $text text to measure
     * @param int $column column where the text starts
     */
    public static function width(string $text, int $column = 0): int
    {
        $start = $column;
        $length = strspn($text, " \t");
        for ($i = 0; $i < $length; ++$i) {
            $column += "\t" === $text[$i] ? self::TAB - $column % self::TAB : 1;
        }

        return $column - $start;
    }

    /**
     * Remove a number of columns of blank space from the start of a line.
     */
    public static function remove(string $line, int $columns): string
    {
        $column = 0;
        $length = strspn($line, " \t");
        $i = 0;
        while ($i < $length && $column < $columns) {
            $column += "\t" === $line[$i] ? self::TAB - $column % self::TAB : 1;
            ++$i;
        }

        return str_repeat(' ', max(0, $column - $columns)) . substr($line, $i);
    }
}
