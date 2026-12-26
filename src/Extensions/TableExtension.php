<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Extensions;

use Trysac\MarkdownSafeHtml\ContentBlockExtension;
use Trysac\MarkdownSafeHtml\ContentParser;
use Trysac\MarkdownSafeHtml\Node\Node;
use Trysac\MarkdownSafeHtml\Node\Table;
use Trysac\MarkdownSafeHtml\Node\TableCell;
use Trysac\MarkdownSafeHtml\Node\TableRow;
use Trysac\MarkdownSafeHtml\Text;

/**
 * Block extension that parses GitHub-flavoured pipe tables.
 */
final class TableExtension implements ContentBlockExtension
{
    private const OTHER_BLOCK = '/^ {0,3}(?:>|#{1,6}[ \t]|[*+-][ \t]|\d{1,9}[.)][ \t]|```|~~~)/';

    /**
     * Parse a pipe table starting at the given line, if present.
     *
     * The cells keep their text as it is written; the main parser calls
     * parseBlockWith(), which also reads the inline Markdown.
     *
     * @param list<string> $lines document lines
     * @param int $index current line index
     *
     * @return array{consumedLines:int, node:Node}|null
     */
    public function parseBlock(array $lines, int $index): ?array
    {
        return $this->parseTable($lines, $index, null);
    }

    /**
     * Parse a pipe table with inline Markdown in its cells, if present.
     *
     * @param list<string> $lines document lines
     * @param int $index current line index
     * @param ContentParser $parser parser for the text of the cells
     *
     * @return array{consumedLines:int, node:Node}|null
     */
    public function parseBlockWith(array $lines, int $index, ContentParser $parser): ?array
    {
        return $this->parseTable($lines, $index, $parser);
    }

    /**
     * @param list<string> $lines
     *
     * @return array{consumedLines:int, node:Node}|null
     */
    private function parseTable(array $lines, int $index, ?ContentParser $parser): ?array
    {
        if (!isset($lines[$index], $lines[$index + 1])
            || !$this->isRow($lines[$index])
            || !str_contains($lines[$index + 1], '|')
            || !$this->isDelimiterRow($lines[$index + 1])
        ) {
            return null;
        }
        $header = $this->splitRow($lines[$index]);
        $alignments = array_map($this->parseAlignment(...), $this->splitRow($lines[$index + 1]));
        if (count($header) !== count($alignments)) {
            return null;
        }

        $rows = [$this->row($header, $alignments, $parser)];
        $current = $index + 2;
        while (isset($lines[$current]) && $this->isRow($lines[$current])) {
            $rows[] = $this->row($this->splitRow($lines[$current]), $alignments, $parser);
            ++$current;
        }

        return ['consumedLines' => $current - $index, 'node' => new Table($rows)];
    }

    private function isRow(string $line): bool
    {
        return str_contains($line, '|') && 1 !== preg_match(self::OTHER_BLOCK, $line);
    }

    /**
     * Build a row with one cell per column: missing cells are empty, extra ones are dropped.
     *
     * @param list<string> $cells
     * @param list<string|null> $alignments
     */
    private function row(array $cells, array $alignments, ?ContentParser $parser): TableRow
    {
        $nodes = [];
        foreach ($alignments as $column => $alignment) {
            $text = $cells[$column] ?? '';
            $nodes[] = new TableCell($parser?->parseInline($text) ?? [new Text($text)], $alignment);
        }

        return new TableRow($nodes);
    }

    /**
     * Split a row at the pipes that are not escaped.
     *
     * @return list<string>
     */
    private function splitRow(string $line): array
    {
        $line = trim($line);
        if (str_starts_with($line, '|')) {
            $line = substr($line, 1);
        }
        $cells = explode('|', str_replace('\|', "\0", $line));
        if (count($cells) > 1 && '' === trim($cells[count($cells) - 1], " \t")) {
            array_pop($cells);
        }

        return array_map(static fn(string $cell): string => trim(str_replace("\0", '|', $cell), " \t"), $cells);
    }

    private function isDelimiterRow(string $line): bool
    {
        $cells = $this->splitRow($line);
        foreach ($cells as $cell) {
            if (1 !== preg_match('/^:?-+:?$/', $cell)) {
                return false;
            }
        }

        return true;
    }

    private function parseAlignment(string $cell): ?string
    {
        $startsWithColon = str_starts_with($cell, ':');
        $endsWithColon = str_ends_with($cell, ':');

        if ($startsWithColon && $endsWithColon) {
            return 'center';
        }
        if ($startsWithColon) {
            return 'left';
        }
        if ($endsWithColon) {
            return 'right';
        }

        return null;
    }
}
