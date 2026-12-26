<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Tests;

use PHPUnit\Framework\TestCase;

final class ReadmeTest extends TestCase
{
    public function testNotSupportedSectionListsOmittedFeatures(): void
    {
        $readme = $this->readme();

        self::assertStringContainsString('## Not supported', $readme);
        self::assertStringContainsString('Full CommonMark conformance', $readme);
        self::assertStringContainsString('Raw HTML pass-through', $readme);
    }

    public function testReadmeDoesNotClaimCommonMarkConformance(): void
    {
        $readme = $this->readme();

        self::assertStringNotContainsString('CommonMark compliant', $readme);
        self::assertStringNotContainsString('conforms to CommonMark', $readme);
    }

    private function readme(): string
    {
        $readme = file_get_contents(__DIR__ . '/../README.md');
        self::assertIsString($readme);

        return $readme;
    }
}
