<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Extensions;

use Trysac\MarkdownSafeHtml\BlockExtension;
use Trysac\MarkdownSafeHtml\Node\ListBlock;
use Trysac\MarkdownSafeHtml\Node\Node;
use Trysac\MarkdownSafeHtml\Node\TaskListItem;
use Trysac\MarkdownSafeHtml\Text;

/**
 * Block extension that parses task list items.
 *
 * When it is enabled, the main parser reads the checkbox with `checkbox()`, so
 * task items can hold inline Markdown, nest and mix with plain items.
 */
final class TaskListExtension implements BlockExtension
{
    /**
     * Read the checkbox at the start of a list item.
     *
     * @param string $content first line of the item, without its marker
     *
     * @return array{checked:bool, content:string}|null
     */
    public function checkbox(string $content): ?array
    {
        if (1 !== preg_match('/^\[([ xX])\][ \t]+(.*)$/', $content, $matches)) {
            return null;
        }

        return ['checked' => ' ' !== $matches[1], 'content' => $matches[2]];
    }

    /**
     * Parse one task list item starting at the given line, if present.
     *
     * Called directly, it keeps the text of the item as it is written.
     *
     * @param list<string> $lines document lines
     * @param int $index current line index
     *
     * @return array{consumedLines:int, node:Node}|null
     */
    public function parseBlock(array $lines, int $index): ?array
    {
        if ($index < 0 || !isset($lines[$index])) {
            return null;
        }

        $line = $lines[$index];
        if (1 !== preg_match('/^(\s*)[-+*]\s+\[([ xX])\]\s+(.*)$/', $line, $matches)) {
            return null;
        }

        $indent = strlen($matches[1]);
        $checked = 'x' === strtolower($matches[2]);
        $content = $matches[3];

        $itemLines = [$content];
        $currentIndex = $index + 1;
        while ($currentIndex < count($lines)) {
            $nextLine = $lines[$currentIndex];
            if ('' === trim($nextLine)) {
                break;
            }
            // Continuation lines must be indented more than the marker indent
            if (strlen($nextLine) - strlen(ltrim($nextLine)) <= $indent) {
                break;
            }
            $itemLines[] = ltrim($nextLine);
            $currentIndex++;
        }

        /** @var list<Node> $children */
        $children = [];
        $textContent = implode(' ', $itemLines);
        if ('' !== trim($textContent)) {
            $children[] = new Text(trim($textContent));
        }

        $item = new TaskListItem($children, $checked);
        $list = new ListBlock(false, [$item]);

        $consumed = $currentIndex - $index;

        return ['consumedLines' => $consumed, 'node' => $list];
    }
}
