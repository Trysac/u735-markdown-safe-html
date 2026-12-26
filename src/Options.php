<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml;

use Trysac\MarkdownSafeHtml\Extensions\TableExtension;
use Trysac\MarkdownSafeHtml\Extensions\TaskListExtension;

/**
 * Configuration for the Markdown parser.
 */
final class Options
{
    /**
     * Custom block extensions to run before the built-in ones.
     *
     * @var list<BlockExtension>
     */
    public array $blockExtensions = [];

    /**
     * Custom inline extensions to run during inline parsing.
     *
     * @var list<InlineExtension>
     */
    public array $inlineExtensions = [];

    /**
     * Create parser options.
     *
     * @param bool $tables enable the Table extension (default false)
     * @param bool $taskLists enable the TaskList extension (default false)
     * @param int $maxNesting maximum nesting depth for inline/block constructs
     * @param int $maxInputLength maximum input size in bytes
     */
    public function __construct(
        public bool $tables = false,
        public bool $taskLists = false,
        public int $maxNesting = 100,
        public int $maxInputLength = 1_000_000
    ) {
        if ($this->maxNesting < 1) {
            throw new \InvalidArgumentException('maxNesting must be at least 1');
        }
        if ($this->maxInputLength < 1) {
            throw new \InvalidArgumentException('maxInputLength must be at least 1');
        }
    }

    /**
     * Get the list of block extensions to run.
     *
     * @return list<BlockExtension>
     */
    public function blockExtensions(): array
    {
        $extensions = $this->blockExtensions;
        if ($this->tables) {
            $extensions[] = new TableExtension();
        }
        if ($this->taskLists) {
            $extensions[] = new TaskListExtension();
        }

        return $extensions;
    }

    /**
     * Get the list of inline extensions to run.
     *
     * @return list<InlineExtension>
     */
    public function inlineExtensions(): array
    {
        return $this->inlineExtensions;
    }
}
