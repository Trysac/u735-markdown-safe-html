<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Node;

/**
 * Represents a cell in a table.
 */
final class TableCell extends Node
{
    /**
     * Create a table cell node.
     *
     * @param list<Node> $children inline content
     * @param string|null $align alignment: 'left', 'center', 'right', or null
     */
    public function __construct(
        private readonly array $children,
        public readonly ?string $align = null
    ) {}

    /**
     * Render the cell as a `<td>` element.
     */
    public function toHtml(): string
    {
        return $this->toTdHtml();
    }

    /**
     * Render as a `<th>` cell.
     */
    public function toThHtml(): string
    {
        return $this->renderCell('th');
    }

    /**
     * Render as a `<td>` cell.
     */
    public function toTdHtml(): string
    {
        return $this->renderCell('td');
    }

    private function renderCell(string $tag): string
    {
        $class = '';
        if (null !== $this->align) {
            $class = ' class="align-' . $this->escape($this->align) . '"';
        }

        return '<' . $tag . $class . '>' . $this->renderChildren($this->children) . '</' . $tag . '>';
    }
}
