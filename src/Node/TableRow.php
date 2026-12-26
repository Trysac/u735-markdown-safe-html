<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Node;

/**
 * Represents a row in a table.
 */
final class TableRow extends Node
{
    /**
     * Create a table row node.
     *
     * @param list<TableCell> $cells cells in this row
     */
    public function __construct(
        public readonly array $cells
    ) {}

    /**
     * Table rows are rendered by the parent table node.
     */
    public function toHtml(): string
    {
        return ''; // handled by Table::toHtml
    }
}
