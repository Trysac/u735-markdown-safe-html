<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Internal;

use Trysac\MarkdownSafeHtml\BlockExtension;
use Trysac\MarkdownSafeHtml\ContentBlockExtension;
use Trysac\MarkdownSafeHtml\Extensions\TaskListExtension;
use Trysac\MarkdownSafeHtml\Node\BlockQuote;
use Trysac\MarkdownSafeHtml\Node\FencedCode;
use Trysac\MarkdownSafeHtml\Node\Heading;
use Trysac\MarkdownSafeHtml\Node\ListBlock;
use Trysac\MarkdownSafeHtml\Node\ListItem;
use Trysac\MarkdownSafeHtml\Node\Node;
use Trysac\MarkdownSafeHtml\Node\Paragraph;
use Trysac\MarkdownSafeHtml\Node\TaskListItem;
use Trysac\MarkdownSafeHtml\Node\ThematicBreak;
use Trysac\MarkdownSafeHtml\Options;
use Trysac\MarkdownSafeHtml\Text;

/**
 * Internal parser that transforms Markdown into a tree of Node objects.
 *
 * It splits the document into blocks; InlineParser reads the text inside them.
 *
 * @internal
 */
final class Parser
{
    /**
     * @var list<BlockExtension>
     */
    private readonly array $blockExtensions;

    private readonly ?TaskListExtension $taskLists;

    private readonly InlineParser $inlineParser;

    private readonly int $maxNesting;

    /**
     * Create a parser configured by the given options.
     */
    public function __construct(Options $options)
    {
        $extensions = [];
        $taskLists = null;
        foreach ($options->blockExtensions() as $extension) {
            if ($extension instanceof TaskListExtension) {
                // Task items belong to a list, so the list parser handles them.
                $taskLists = $extension;
            } else {
                $extensions[] = $extension;
            }
        }
        $this->blockExtensions = $extensions;
        $this->taskLists = $taskLists;
        $this->inlineParser = new InlineParser($options->inlineExtensions());
        $this->maxNesting = $options->maxNesting;
    }

    /**
     * Parse Markdown into block nodes.
     *
     * @param string $markdown the Markdown text
     * @param int $depth how many blocks already contain this text
     *
     * @return list<Node>
     */
    public function parseBlocks(string $markdown, int $depth = 0): array
    {
        return $this->parseLines(explode("\n", str_replace(["\r\n", "\r"], "\n", $markdown)), $depth);
    }

    /**
     * @param list<string> $lines
     *
     * @return list<Node>
     */
    private function parseLines(array $lines, int $depth): array
    {
        if ($depth >= $this->maxNesting) {
            $text = trim(implode("\n", $lines));

            return '' === $text ? [] : [new Paragraph([new Text($text)])];
        }

        $content = new InlineContent($this->inlineParser, $this->maxNesting - $depth);
        $nodes = [];
        $index = 0;
        $count = count($lines);
        while ($index < $count) {
            if ('' === trim($lines[$index] ?? '')) {
                ++$index;

                continue;
            }
            $block = $this->parseExtension($lines, $index, $content)
                ?? $this->parseFence($lines, $index)
                ?? $this->parseHeading($lines[$index], $content)
                ?? $this->parseThematicBreak($lines[$index])
                ?? $this->parseQuote($lines, $index, $depth)
                ?? $this->parseList($lines, $index, $depth, $content);
            if (null === $block) {
                [$text, $consumed] = $this->paragraphText($lines, $index);
                $block = ['consumedLines' => $consumed, 'node' => new Paragraph($content->parseInline($text))];
            }
            $nodes[] = $block['node'];
            $index += max(1, $block['consumedLines']);
        }

        return $nodes;
    }

    /**
     * @param list<string> $lines
     *
     * @return array{consumedLines:int, node:Node}|null
     */
    private function parseExtension(array $lines, int $index, InlineContent $content): ?array
    {
        foreach ($this->blockExtensions as $extension) {
            $block = $extension instanceof ContentBlockExtension
                ? $extension->parseBlockWith($lines, $index, $content)
                : $extension->parseBlock($lines, $index);
            if (null !== $block) {
                return $block;
            }
        }

        return null;
    }

    /**
     * @param list<string> $lines
     *
     * @return array{consumedLines:int, node:Node}|null
     */
    private function parseFence(array $lines, int $index): ?array
    {
        $fence = $this->openingFence($lines[$index] ?? '');
        if (null === $fence) {
            return null;
        }
        [$indent, $marker, $info] = $fence;
        $code = [];
        $current = $index + 1;
        $count = count($lines);
        while ($current < $count) {
            $line = $lines[$current++] ?? '';
            if ($this->closesFence($line, $marker)) {
                break;
            }
            $code[] = substr($line, min($indent, strspn($line, ' ')));
        }
        $language = substr($info, 0, strcspn($info, " \t"));

        return [
            'consumedLines' => $current - $index,
            'node' => new FencedCode($language, implode("\n", $code)),
        ];
    }

    /**
     * @return array{int, string, string}|null indent, marker and info string
     */
    private function openingFence(string $line): ?array
    {
        if (1 !== preg_match('/^( {0,3})(`{3,}|~{3,})(.*)$/', $line, $matches)) {
            return null;
        }
        if ('`' === $matches[2][0] && str_contains($matches[3], '`')) {
            return null;
        }

        return [strlen($matches[1]), $matches[2], trim($matches[3])];
    }

    private function closesFence(string $line, string $marker): bool
    {
        $indent = strspn($line, ' ');
        $length = strspn($line, $marker[0], $indent);

        return $indent <= 3
            && $length >= strlen($marker)
            && '' === trim(substr($line, $indent + $length));
    }

    /**
     * @return array{consumedLines:int, node:Node}|null
     */
    private function parseHeading(string $line, InlineContent $content): ?array
    {
        if (1 !== preg_match('/^ {0,3}(#{1,6})(?:[ \t](.*))?$/', $line, $matches)) {
            return null;
        }
        $text = trim($matches[2] ?? '');
        $withoutClosing = rtrim($text, '#');
        if ('' === $withoutClosing || rtrim($withoutClosing, " \t") !== $withoutClosing) {
            $text = rtrim($withoutClosing, " \t");
        }

        return [
            'consumedLines' => 1,
            'node' => new Heading(strlen($matches[1]), $content->parseInline($text)),
        ];
    }

    /**
     * @return array{consumedLines:int, node:Node}|null
     */
    private function parseThematicBreak(string $line): ?array
    {
        return $this->isThematicBreak($line) ? ['consumedLines' => 1, 'node' => new ThematicBreak()] : null;
    }

    private function isThematicBreak(string $line): bool
    {
        if (strspn($line, ' ') > 3) {
            return false;
        }
        $marks = str_replace([' ', "\t"], '', $line);

        return strlen($marks) >= 3
            && in_array($marks[0], ['*', '-', '_'], true)
            && strspn($marks, $marks[0]) === strlen($marks);
    }

    /**
     * @param list<string> $lines
     *
     * @return array{consumedLines:int, node:Node}|null
     */
    private function parseQuote(array $lines, int $index, int $depth): ?array
    {
        $inner = [];
        $current = $index;
        while (isset($lines[$current]) && 1 === preg_match('/^ {0,3}>[ \t]?(.*)$/', $lines[$current], $matches)) {
            $inner[] = $matches[1];
            ++$current;
        }
        if ([] === $inner) {
            return null;
        }

        return [
            'consumedLines' => $current - $index,
            'node' => new BlockQuote($this->parseLines($inner, $depth + 1)),
        ];
    }

    /**
     * @param list<string> $lines
     *
     * @return array{consumedLines:int, node:Node}|null
     */
    private function parseList(array $lines, int $index, int $depth, InlineContent $content): ?array
    {
        $first = ListMarker::read($lines[$index] ?? '');
        if (null === $first) {
            return null;
        }
        $items = [];
        $current = $index;
        $marker = $first;
        while (null !== $marker && $marker->type === $first->type) {
            [$itemLines, $current] = $this->itemLines($lines, $current, $marker);
            $items[] = $this->listItem($itemLines, null === $first->number, $depth, $content);
            $marker = isset($lines[$current]) && !$this->isThematicBreak($lines[$current])
                ? ListMarker::read($lines[$current])
                : null;
        }

        return [
            'consumedLines' => $current - $index,
            'node' => new ListBlock(null !== $first->number, $items, $first->number ?? 1),
        ];
    }

    /**
     * Collect the lines of one list item, without their indentation.
     *
     * @param list<string> $lines
     *
     * @return array{list<string>, int} the lines and the index after the item
     */
    private function itemLines(array $lines, int $index, ListMarker $marker): array
    {
        $item = [$marker->content];
        $current = $index + 1;
        $count = count($lines);
        while ($current < $count) {
            $line = $lines[$current] ?? '';
            if ('' === trim($line)) {
                if ('' === $marker->content && 1 === count($item)) {
                    // An item may start with at most one blank line.
                    ++$current;

                    break;
                }
                $item[] = '';
            } elseif (Indent::width($line) >= $marker->contentIndent) {
                $item[] = Indent::remove($line, $marker->contentIndent);
            } else {
                break;
            }
            ++$current;
        }

        return [$item, $current];
    }

    /**
     * @param list<string> $lines
     */
    private function listItem(array $lines, bool $bullet, int $depth, InlineContent $content): ListItem
    {
        $task = $bullet && null !== $this->taskLists ? $this->taskLists->checkbox($lines[0] ?? '') : null;
        if (null === $task) {
            return new ListItem($this->parseLines($lines, $depth + 1));
        }
        $lines[0] = $task['content'];
        [$text, $consumed] = $this->paragraphText($lines, 0);

        return new TaskListItem(
            [
                ...$content->parseInline($text),
                ...$this->parseLines(array_slice($lines, $consumed), $depth + 1),
            ],
            $task['checked']
        );
    }

    /**
     * Collect the text of a paragraph, up to a blank line or another block.
     *
     * @param list<string> $lines
     *
     * @return array{string, int} the text and the number of lines
     */
    private function paragraphText(array $lines, int $index): array
    {
        $text = [trim($lines[$index] ?? '')];
        $current = $index + 1;
        while (
            isset($lines[$current])
            && '' !== trim($lines[$current])
            && !$this->interruptsParagraph($lines[$current])
        ) {
            $text[] = trim($lines[$current]);
            ++$current;
        }

        return [implode("\n", $text), $current - $index];
    }

    private function interruptsParagraph(string $line): bool
    {
        if (1 === preg_match('/^ {0,3}(?:>|#{1,6}(?:[ \t]|$))/', $line)
            || null !== $this->openingFence($line)
            || $this->isThematicBreak($line)
        ) {
            return true;
        }
        $marker = ListMarker::read($line);

        return null !== $marker && '' !== $marker->content && 1 === ($marker->number ?? 1);
    }
}
