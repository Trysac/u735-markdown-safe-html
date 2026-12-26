<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Tests;

use PHPUnit\Framework\TestCase;
use Trysac\MarkdownSafeHtml\Markdown;

final class MarkdownTest extends TestCase
{
    public function testHeadingWithEmphasis(): void
    {
        $html = Markdown::toHtml('# Hi *there*');
        self::assertSame("<h1>Hi <em>there</em></h1>\n", $html);
    }

    public function testRawHtmlIsEscaped(): void
    {
        $html = Markdown::toHtml('<script>alert(1)</script>');
        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringNotContainsString('<script>', $html);
    }

    public function testHeadingsLevels(): void
    {
        self::assertSame("<h1>One</h1>\n", Markdown::toHtml('# One'));
        self::assertSame("<h2>Two</h2>\n", Markdown::toHtml('## Two'));
        self::assertSame("<h6>Six</h6>\n", Markdown::toHtml('###### Six'));
    }

    public function testParagraph(): void
    {
        $html = Markdown::toHtml('This is a paragraph.');
        self::assertSame("<p>This is a paragraph.</p>\n", $html);
    }

    public function testStrongAndEmphasis(): void
    {
        self::assertSame("<p><strong>bold</strong></p>\n", Markdown::toHtml('**bold**'));
        self::assertSame("<p><em>italic</em></p>\n", Markdown::toHtml('*italic*'));
        self::assertSame("<p><strong><em>both</em></strong></p>\n", Markdown::toHtml('***both***'));
    }

    public function testInlineCode(): void
    {
        self::assertSame("<p><code>code</code></p>\n", Markdown::toHtml('`code`'));
    }

    public function testFencedCodeWithLanguage(): void
    {
        $markdown = "```php\necho 'hello';\n```";
        $html = Markdown::toHtml($markdown);
        self::assertSame("<pre><code class=\"language-php\">echo 'hello';</code></pre>\n", $html);
    }

    public function testFencedCodeWithoutLanguage(): void
    {
        $markdown = "```\nplain\n```";
        self::assertSame("<pre><code>plain</code></pre>\n", Markdown::toHtml($markdown));
    }

    public function testBlockQuote(): void
    {
        $markdown = "> quote\n> more";
        $html = Markdown::toHtml($markdown);
        self::assertSame("<blockquote><p>quote\nmore</p></blockquote>\n", $html);
    }

    public function testUnorderedList(): void
    {
        $markdown = "- one\n- two";
        $html = Markdown::toHtml($markdown);
        self::assertSame("<ul><li><p>one</p></li><li><p>two</p></li></ul>\n", $html);
    }

    public function testOrderedList(): void
    {
        $markdown = "1. one\n2. two";
        $html = Markdown::toHtml($markdown);
        self::assertSame("<ol><li><p>one</p></li><li><p>two</p></li></ol>\n", $html);
    }

    public function testLink(): void
    {
        self::assertSame(
            '<p><a href="https://example.com">Example</a></p>' . "\n",
            Markdown::toHtml('[Example](https://example.com)')
        );
    }

    public function testImage(): void
    {
        self::assertSame(
            '<p><img src="./image.png" alt="alt text" /></p>' . "\n",
            Markdown::toHtml('![alt text](./image.png)')
        );
    }

    public function testThematicBreak(): void
    {
        self::assertSame("<hr />\n", Markdown::toHtml('---'));
    }

    public function testNestedList(): void
    {
        $markdown = "- a\n  - b\n- c";
        $html = Markdown::toHtml($markdown);
        self::assertStringContainsString('<ul>', $html);
        self::assertStringContainsString('<li>', $html);
        self::assertStringContainsString('</li>', $html);
    }
}
