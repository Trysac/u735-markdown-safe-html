<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Internal;

/**
 * Positions of the backtick runs of a text, by length.
 *
 * @internal
 */
final class CodeRuns
{
    /**
     * @var array<int, list<int>>
     */
    private array $positions = [];

    /**
     * @var array<int, int>
     */
    private array $used = [];

    /**
     * Index the backtick runs of a text.
     */
    public function __construct(string $text)
    {
        $length = strlen($text);
        $i = strcspn($text, '`');
        while ($i < $length) {
            $run = strspn($text, '`', $i);
            $this->positions[$run][] = $i;
            $i += $run;
            $i += strcspn($text, '`', $i);
        }
    }

    /**
     * Position of the first run of exactly this length at or after an offset.
     *
     * Offsets must not go down between calls.
     */
    public function next(int $length, int $offset): ?int
    {
        $positions = $this->positions[$length] ?? [];
        $k = $this->used[$length] ?? 0;
        while (isset($positions[$k]) && $positions[$k] < $offset) {
            $k++;
        }
        $this->used[$length] = $k;

        return $positions[$k] ?? null;
    }
}
