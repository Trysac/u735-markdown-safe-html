<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Tests;

use PHPUnit\Framework\TestCase;
use Trysac\MarkdownSafeHtml\Text;

final class TextTest extends TestCase
{
    public function testTextEscapesHtml(): void
    {
        $text = new Text('<script>alert("x")</script>');
        self::assertSame('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', $text->toHtml());
    }

    public function testTextKeepsContent(): void
    {
        $text = new Text('hello');
        self::assertSame('hello', $text->getContent());
    }
}
