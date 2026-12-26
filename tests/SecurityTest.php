<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Tests;

use PHPUnit\Framework\TestCase;
use Trysac\MarkdownSafeHtml\Markdown;

final class SecurityTest extends TestCase
{
    public function testJavascriptLinkRejected(): void
    {
        $html = Markdown::toHtml('[x](javascript:alert(1))');
        self::assertSame("<p>x</p>\n", $html);
    }

    public function testSafeSchemesAllowed(): void
    {
        self::assertStringContainsString('href="http://example.com"', Markdown::toHtml('[a](http://example.com)'));
        self::assertStringContainsString('href="https://example.com"', Markdown::toHtml('[a](https://example.com)'));
        self::assertStringContainsString('href="mailto:test@example.com"', Markdown::toHtml('[a](mailto:test@example.com)'));
        self::assertStringContainsString('href="./relative"', Markdown::toHtml('[a](./relative)'));
    }

    public function testSchemeCheckIgnoresCaseAndWhitespace(): void
    {
        self::assertSame("<p>x</p>\n", Markdown::toHtml('[x](  JaVaScRiPt:alert(1))'));
        self::assertSame("<p>x</p>\n", Markdown::toHtml('[x](jav\u{0000}ascript:alert(1))'));
    }

    public function testHtmlEntitiesInUrl(): void
    {
        // javascript: encoded as HTML entities
        $html = Markdown::toHtml('[x](&#106;&#97;&#118;&#97;&#115;&#99;&#114;&#105;&#112;&#116;:alert(1))');
        self::assertSame("<p>x</p>\n", $html);
    }

    public function testXssPayloads(): void
    {
        $payloads = [
            '<script>alert(1)</script>',
            '![](javascript:alert(1))',
            '[link](javascript:alert(1))',
            '<img src=x onerror=alert(1)>',
            '<svg/onload=alert(1)>',
            '``<script>``',
            '```\n<script>alert(1)</script>\n```',
            '| <script>alert(1)</script> | x |',
            '| x | ![x](javascript:alert(1)) |',
            '> <script>alert(1)</script>',
            '- <script>alert(1)</script>',
            '**<script>**',
            '_<script>_',
            '`<script>`',
            '<a href="javascript:alert(1)">x</a>',
            '<iframe src="javascript:alert(1)"></iframe>',
            '<body onload=alert(1)>',
            '<div style="background:url(javascript:alert(1))">',
            '[click](javascript:alert(1))',
            '[click](JaVaScRiPt:alert(1))',
            '[click](\tjavascript:alert(1))',
            '[click](&#x6a;avascript:alert(1))',
            '[click]( &#106;avascript:alert(1))',
            '![img](javascript:alert(1))',
            '![img](vbscript:msgbox(1))',
            '![img](data:text/html,<script>alert(1)</script>)',
            '<script>',
            '</script>',
            '<script/src=//x>',
            '<img/src=x onerror=alert(1)>',
            '<svg><script>alert(1)</script></svg>',
            '<math><mi//xlink:href="data:x,<script>alert(1)</script>">',
            '<table><td background="javascript:alert(1)">',
            '<video><source onerror="alert(1)">',
            '<input autofocus onfocus=alert(1)>',
            '<details open ontoggle=alert(1)>',
            '<marquee onstart=alert(1)>',
            '<object data="javascript:alert(1)">',
            '<embed src="javascript:alert(1)">',
            '<!--<script>alert(1)</script>-->',
        ];

        foreach ($payloads as $payload) {
            $html = Markdown::toHtml($payload);
            $document = \Dom\HTMLDocument::createFromString(
                '<!DOCTYPE html><html><body>' . $html . '</body></html>',
                \LIBXML_NOERROR
            );
            foreach ($document->getElementsByTagName('*') as $element) {
                self::assertNotSame('script', strtolower($element->tagName), "Payload produced a script element: $payload");
                foreach ($element->attributes as $attribute) {
                    $name = strtolower($attribute->name);
                    self::assertStringStartsNotWith('on', $name, "Payload produced an on* event handler attribute: $payload");
                    if (!in_array($name, ['href', 'src', 'action', 'formaction', 'xlink:href', 'data', 'poster', 'background'], true)) {
                        continue;
                    }
                    $value = strtolower(html_entity_decode($attribute->value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    $value = preg_replace('/[\x00-\x20\x7F]+/', '', $value) ?? $value;
                    self::assertStringNotContainsString('javascript:', $value, "Payload produced a javascript URL: $payload");
                }
            }
        }
    }
}
