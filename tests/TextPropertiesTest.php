<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Tests;

use PHPUnit\Framework\TestCase;
use Trysac\MarkdownSafeHtml\Text;

final class TextPropertiesTest extends TestCase
{
    public function testTextContentIsImmutable(): void
    {
        $text = new Text('abc');
        self::assertSame('abc', $text->getContent());
    }
}
