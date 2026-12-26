<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Tests;

use PHPUnit\Framework\TestCase;
use Trysac\MarkdownSafeHtml\BlockExtension;
use Trysac\MarkdownSafeHtml\InlineExtension;
use Trysac\MarkdownSafeHtml\Markdown;
use Trysac\MarkdownSafeHtml\Node\Node;
use Trysac\MarkdownSafeHtml\Options;
use Trysac\MarkdownSafeHtml\Text;

final class ExtensionsTest extends TestCase
{
    public function testTableExtensionDisabledByDefault(): void
    {
        $markdown = "| A | B |\n| :- | -: |\n| 1 | 2 |";
        $html = Markdown::toHtml($markdown);
        self::assertStringNotContainsString('<table>', $html);
    }

    public function testTableExtensionEnabled(): void
    {
        $options = new Options(tables: true);
        $markdown = "| A | B |\n| :- | -: |\n| 1 | 2 |";
        $html = Markdown::toHtml($markdown, $options);
        self::assertStringContainsString('<table>', $html);
        self::assertStringContainsString('class="align-left"', $html);
        self::assertStringContainsString('class="align-right"', $html);
    }

    public function testTableCenterAlignment(): void
    {
        $options = new Options(tables: true);
        $markdown = "| A |\n| :---: |\n| x |";
        $html = Markdown::toHtml($markdown, $options);
        self::assertStringContainsString('class="align-center"', $html);
    }

    public function testTaskListDisabledByDefault(): void
    {
        $markdown = "- [x] done\n- [ ] todo";
        $html = Markdown::toHtml($markdown);
        self::assertStringNotContainsString('type="checkbox"', $html);
    }

    public function testTaskListEnabled(): void
    {
        $options = new Options(taskLists: true);
        $markdown = "- [x] done\n- [ ] todo";
        $html = Markdown::toHtml($markdown, $options);
        self::assertStringContainsString('<input type="checkbox" disabled checked', $html);
        self::assertStringContainsString('<input type="checkbox" disabled', $html);
        self::assertStringContainsString('done', $html);
        self::assertStringContainsString('todo', $html);
    }

    public function testExtensionClassesDirectly(): void
    {
        $options = new Options();
        $options->blockExtensions = [new \Trysac\MarkdownSafeHtml\Extensions\TableExtension()];
        $markdown = "| A | B |\n| - | - |\n| 1 | 2 |";
        $html = Markdown::toHtml($markdown, $options);
        self::assertStringContainsString('<table>', $html);
    }

    public function testInlineExtensionReturnsNodesNotHtml(): void
    {
        // An InlineExtension returns node objects, so even text that looks like
        // markup is escaped by the node renderer.
        $extension = new class implements InlineExtension {
            /**
             * @return array{consumed:int, node:Node}|null
             */
            public function parseInline(string $markdown, int $position): ?array
            {
                if (!str_starts_with(substr($markdown, $position), '!!')) {
                    return null;
                }

                return ['consumed' => 2, 'node' => new Text('<script>alert(1)</script>')];
            }
        };

        $options = new Options();
        $options->inlineExtensions = [$extension];

        $html = Markdown::toHtml('a !! b', $options);
        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringNotContainsString('<script>', $html);
        self::assertStringNotContainsString('!!', $html);
    }

    public function testBlockExtensionReturnsNodesNotHtml(): void
    {
        // A BlockExtension returns node objects, never HTML strings.
        $extension = new class implements BlockExtension {
            /**
             * @param list<string> $lines
             *
             * @return array{consumedLines:int, node:Node}|null
             */
            public function parseBlock(array $lines, int $index): ?array
            {
                if (($lines[$index] ?? null) !== 'CUSTOM-BLOCK') {
                    return null;
                }

                return ['consumedLines' => 1, 'node' => new Text('<b>raw</b>')];
            }
        };

        $options = new Options();
        $options->blockExtensions = [$extension];

        $html = Markdown::toHtml('CUSTOM-BLOCK', $options);
        self::assertStringContainsString('&lt;b&gt;raw&lt;/b&gt;', $html);
        self::assertStringNotContainsString('<b>', $html);
    }
}
