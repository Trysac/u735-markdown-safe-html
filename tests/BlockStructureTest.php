<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Trysac\MarkdownSafeHtml\InputTooLongException;
use Trysac\MarkdownSafeHtml\Markdown;
use Trysac\MarkdownSafeHtml\Options;

final class BlockStructureTest extends TestCase
{
    #[DataProvider('documents')]
    public function testDocument(string $markdown, string $expected): void
    {
        self::assertSame($expected, str_replace("\n", '', Markdown::toHtml($markdown)));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function documents(): iterable
    {
        yield 'nested list' => [
            "- a\n  - b\n- c",
            '<ul><li><p>a</p><ul><li><p>b</p></li></ul></li><li><p>c</p></li></ul>',
        ];
        yield 'nested list indented with a tab' => [
            "- a\n\t- b",
            '<ul><li><p>a</p><ul><li><p>b</p></li></ul></li></ul>',
        ];
        yield 'ordered list inside a bullet' => [
            "- a\n  1. b\n  2. c",
            '<ul><li><p>a</p><ol><li><p>b</p></li><li><p>c</p></li></ol></li></ul>',
        ];
        yield 'blank line between items keeps one list' => [
            "- a\n\n- b",
            '<ul><li><p>a</p></li><li><p>b</p></li></ul>',
        ];
        yield 'two paragraphs in one item' => [
            "- a\n\n  b",
            '<ul><li><p>a</p><p>b</p></li></ul>',
        ];
        yield 'item with an empty first line' => [
            "-\n  a",
            '<ul><li><p>a</p></li></ul>',
        ];
        yield 'ordered list keeps its first number' => [
            "3. a\n4. b",
            '<ol start="3"><li><p>a</p></li><li><p>b</p></li></ol>',
        ];
        yield 'nested quotes' => [
            "> a\n>\n> > b",
            '<blockquote><p>a</p><blockquote><p>b</p></blockquote></blockquote>',
        ];
        yield 'list inside a quote' => [
            "> - a\n> - b",
            '<blockquote><ul><li><p>a</p></li><li><p>b</p></li></ul></blockquote>',
        ];
        yield 'a longer fence closes the block' => [
            "```\na\n`````\nb",
            '<pre><code>a</code></pre><p>b</p>',
        ];
        yield 'a shorter fence is content' => [
            "````\n```\n````",
            '<pre><code>```</code></pre>',
        ];
        yield 'windows line endings' => [
            "# a\r\n\r\nb\r\n",
            '<h1>a</h1><p>b</p>',
        ];
        yield 'seven number signs are text' => ['####### a', '<p>####### a</p>'];
    }

    public function testNestingStopsAtTheConfiguredDepth(): void
    {
        $html = Markdown::toHtml(str_repeat('> ', 20) . 'deep', new Options(maxNesting: 5));

        self::assertLessThanOrEqual(6, substr_count($html, '<blockquote>'));
        self::assertSame(substr_count($html, '<blockquote>'), substr_count($html, '</blockquote>'));
        self::assertStringContainsString('deep', $html);
    }

    public function testInputOverTheLimitIsRejected(): void
    {
        $options = new Options(maxInputLength: 3);
        self::assertSame("<p>abc</p>\n", Markdown::toHtml('abc', $options));

        $this->expectException(InputTooLongException::class);
        Markdown::toHtml('abcd', $options);
    }

    #[DataProvider('tables')]
    public function testTable(string $row, string $cells): void
    {
        $html = Markdown::toHtml("| A | B |\n| - | - |\n" . $row, new Options(tables: true));

        self::assertStringContainsString($cells, str_replace("\n", '', $html));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function tables(): iterable
    {
        yield 'inline markup' => ['| **x** | `y` |', '<td><strong>x</strong></td><td><code>y</code></td>'];
        yield 'escaped pipe' => ['| a \| b | c |', '<td>a | b</td><td>c</td>'];
        yield 'short row is padded' => ['| a |', '<td>a</td><td></td>'];
        yield 'long row is cut' => ['| a | b | c |', '<td>a</td><td>b</td></tr>'];
        yield 'markup in a cell is escaped' => ['| <b> | c |', '<td>&lt;b&gt;</td>'];
    }

    public function testPlainAndTaskItemsShareAList(): void
    {
        $html = Markdown::toHtml("- [ ] *open*\n- plain\n- [x] done", new Options(taskLists: true));

        self::assertSame(1, substr_count($html, '<ul'));
        self::assertSame(3, substr_count($html, '<li'));
        self::assertSame(2, substr_count($html, 'type="checkbox"'));
        self::assertSame(1, substr_count($html, ' checked'));
        self::assertStringContainsString('<em>open</em>', $html);
    }

    public function testNestedTaskItems(): void
    {
        $html = Markdown::toHtml("- [ ] a\n  - [x] b", new Options(taskLists: true));

        self::assertSame(2, substr_count($html, '<ul'));
        self::assertSame(2, substr_count($html, 'type="checkbox"'));
    }
}
