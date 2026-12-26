<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Tests;

use PHPUnit\Framework\TestCase;
use Trysac\MarkdownSafeHtml\Options;

final class OptionsTest extends TestCase
{
    public function testDefaults(): void
    {
        $options = new Options();
        self::assertFalse($options->tables);
        self::assertFalse($options->taskLists);
        self::assertSame(100, $options->maxNesting);
        self::assertSame(1_000_000, $options->maxInputLength);
        self::assertSame([], $options->blockExtensions());
        self::assertSame([], $options->inlineExtensions());
    }

    public function testInvalidMaxNesting(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Options(maxNesting: 0);
    }

    public function testInvalidMaxInputLength(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Options(maxInputLength: -1);
    }
}
