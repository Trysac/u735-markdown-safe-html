<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Trysac\MarkdownSafeHtml\Markdown;

final class InlineTest extends TestCase
{
    #[DataProvider('spans')]
    public function testSpan(string $markdown, string $expected): void
    {
        self::assertSame('<p>' . $expected . "</p>\n", Markdown::toHtml($markdown));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function spans(): iterable
    {
        yield 'strong inside emphasis' => ['*a **b** c*', '<em>a <strong>b</strong> c</em>'];
        yield 'underscores inside a word' => ['snake_case_name', 'snake_case_name'];
        yield 'asterisks between spaces' => ['2 * 3 * 4', '2 * 3 * 4'];
        yield 'unclosed emphasis' => ['*a', '*a'];
        yield 'code with a backtick' => ['``a`b``', '<code>a`b</code>'];
        yield 'no markup inside code' => ['`*a*`', '<code>*a*</code>'];
        yield 'escaped asterisks' => ['\*a\*', '*a*'];
        yield 'backslash before a letter' => ['a\b', 'a\b'];
        yield 'relative link with a colon in the query' => ['[a](/x?t=1:2)', '<a href="/x?t=1:2">a</a>'];
        yield 'brackets in a link label' => ['[a [b]](u)', '<a href="u">a [b]</a>'];
        yield 'markup in a link label' => ['[*a*](u)', '<a href="u"><em>a</em></a>'];
    }

    public function testEveryPunctuationCharacterCanBeEscaped(): void
    {
        foreach (str_split('!"#$%&\'()*+,-./:;<=>?@[\]^_`{|}~') as $character) {
            $html = Markdown::toHtml('a\\' . $character . 'b');

            self::assertSame('<p>a' . $character . "b</p>\n", html_entity_decode($html, ENT_QUOTES | ENT_HTML5));
        }
    }

    public function testEntityEncodedSchemeIsNotALink(): void
    {
        self::assertStringNotContainsString('href', Markdown::toHtml('[a](&#106;avascript:alert(1))'));
    }
}
