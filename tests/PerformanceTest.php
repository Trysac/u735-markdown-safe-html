<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Trysac\MarkdownSafeHtml\Markdown;

final class PerformanceTest extends TestCase
{
    public function testManyOpeningBrackets(): void
    {
        $input = str_repeat('[', 100000);
        $start = microtime(true);
        $html = Markdown::toHtml($input);
        $elapsed = microtime(true) - $start;
        self::assertLessThan(2.0, $elapsed, 'Took too long');
        self::assertIsString($html);
    }

    public function testManyNestedBlockQuotes(): void
    {
        $input = str_repeat('> ', 10000) . 'text';
        $start = microtime(true);
        $html = Markdown::toHtml($input);
        $elapsed = microtime(true) - $start;
        self::assertLessThan(2.0, $elapsed, 'Took too long');
        self::assertStringContainsString('text', $html);
    }

    #[DataProvider('hostileShapes')]
    public function testHostileInputStaysFast(string $unit): void
    {
        $start = microtime(true);
        Markdown::toHtml(str_repeat($unit, 25000));

        self::assertLessThan(2.0, microtime(true) - $start);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function hostileShapes(): iterable
    {
        foreach (['[a](', '![', '*a_b', '*a ', '`a``', '<a', '**a*', "- a\n", "\\["] as $unit) {
            yield $unit => [$unit];
        }
    }
}
