<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml;

/**
 * Thrown when the Markdown input exceeds the configured maximum length.
 */
final class InputTooLongException extends \InvalidArgumentException {}
