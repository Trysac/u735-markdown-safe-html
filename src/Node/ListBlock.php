<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Node;

/**
 * Represents an ordered or unordered list.
 */
final class ListBlock extends Node
{
    /**
     * Create a list node.
     *
     * @param bool $ordered true for `<ol>`, false for `<ul>`
     * @param list<ListItem> $items list items
     * @param int $start number of the first item of an ordered list
     */
    public function __construct(
        private readonly bool $ordered,
        private readonly array $items,
        private readonly int $start = 1
    ) {}

    /**
     * Render the list to HTML.
     */
    public function toHtml(): string
    {
        $tag = $this->ordered ? 'ol' : 'ul';
        $start = $this->ordered && 1 !== $this->start ? ' start="' . $this->start . '"' : '';
        $html = '<' . $tag . $start . '>';
        foreach ($this->items as $item) {
            $html .= $item->toHtml();
        }
        $html .= '</' . $tag . '>';

        return $html;
    }
}
