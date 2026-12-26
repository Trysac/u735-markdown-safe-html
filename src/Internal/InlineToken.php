<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Internal;

use Trysac\MarkdownSafeHtml\Node\Node;

/**
 * Piece of an inline text while its delimiters are still being matched.
 *
 * A token is plain text, a finished node, a run of `*` or `_`, or the opening
 * bracket of a link or an image. Runs and brackets that find no partner end up
 * as the text they were written with.
 *
 * @internal
 */
final class InlineToken
{
    /**
     * Characters of a delimiter run that are still unused.
     */
    public int $count = 0;

    /**
     * Length of the delimiter run in the source.
     */
    public int $length = 0;

    /** Whether this delimiter run may open emphasis. */
    public bool $canOpen = false;

    /** Whether this delimiter run may close emphasis. */
    public bool $canClose = false;

    /**
     * Position in the source, which orders the tokens.
     */
    public int $id = 0;

    /**
     * Levels of nodes below and including this token.
     */
    public int $height = 0;

    /**
     * Create a token.
     *
     * @param string $text source text, or the delimiter character of a run
     * @param Node|null $node finished node, if the token is one
     * @param list<InlineToken> $children tokens inside the finished node
     */
    public function __construct(
        public readonly string $text,
        public readonly ?Node $node = null,
        public readonly array $children = []
    ) {}

    /**
     * Text of the token without any markup.
     */
    public function plainText(): string
    {
        if ([] === $this->children) {
            return $this->sourceText();
        }

        return self::plainTextOf($this->children);
    }

    /**
     * Text of several tokens without any markup.
     *
     * @param list<InlineToken> $tokens
     */
    public static function plainTextOf(array $tokens): string
    {
        $text = '';
        foreach ($tokens as $token) {
            $text .= $token->plainText();
        }

        return $text;
    }

    /**
     * Text a token without children stands for.
     */
    public function sourceText(): string
    {
        return $this->length > 0 ? str_repeat($this->text, $this->count) : $this->text;
    }
}
