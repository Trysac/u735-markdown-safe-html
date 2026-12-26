<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Node;

/**
 * Represents a table (produced by the Table extension).
 */
final class Table extends Node
{
    /**
     * Create a table node.
     *
     * @param list<TableRow> $rows table rows; first row is used as header
     */
    public function __construct(
        private readonly array $rows
    ) {}

    /**
     * Render the table to HTML.
     */
    public function toHtml(): string
    {
        $headerRow = $this->rows[0] ?? null;
        if (null === $headerRow) {
            return '';
        }

        $bodyRows = array_slice($this->rows, 1);

        $html = '<table><thead><tr>';
        foreach ($headerRow->cells as $cell) {
            $html .= $cell->toThHtml();
        }
        $html .= '</tr></thead><tbody>';
        foreach ($bodyRows as $row) {
            $html .= '<tr>';
            foreach ($row->cells as $cell) {
                $html .= $cell->toTdHtml();
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';

        return $html;
    }
}
