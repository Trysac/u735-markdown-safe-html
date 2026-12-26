<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Internal;

use Trysac\MarkdownSafeHtml\InlineExtension;
use Trysac\MarkdownSafeHtml\Node\Emphasis;
use Trysac\MarkdownSafeHtml\Node\Image;
use Trysac\MarkdownSafeHtml\Node\InlineCode;
use Trysac\MarkdownSafeHtml\Node\Link;
use Trysac\MarkdownSafeHtml\Node\Node;
use Trysac\MarkdownSafeHtml\Node\Strong;
use Trysac\MarkdownSafeHtml\Text;

/**
 * Parser for emphasis, code spans, links, images and autolinks.
 *
 * It follows the delimiter algorithm of CommonMark: the text is read once and
 * every delimiter waits on a stack for its partner, so no input makes the
 * parser search the same text again and again.
 *
 * @internal
 */
final class InlineParser
{
    private const SPECIAL = '\\`![]*_<';

    private const PUNCTUATION = '!"#$%&\'()*+,-./:;<=>?@[\\]^_`{|}~';

    private const MAX_PARENTHESES = 32;

    /**
     * Create an inline parser.
     *
     * @param list<InlineExtension> $extensions custom inline syntax, tried in order
     */
    public function __construct(
        private readonly array $extensions
    ) {}

    /**
     * Parse inline Markdown into a list of nodes.
     *
     * @param string $text inline markup
     * @param int $levels how many levels of nodes may be nested
     *
     * @return list<Node>
     */
    public function parse(string $text, int $levels): array
    {
        if ($levels <= 0) {
            return '' === $text ? [] : [new Text($text)];
        }

        return $this->toNodes($this->matchEmphasis($this->tokenize($text, $levels), $levels));
    }

    /**
     * Split the text into tokens, with code, links and images already built.
     *
     * @return list<InlineToken>
     */
    private function tokenize(string $text, int $levels): array
    {
        $tokens = [];
        $length = strlen($text);
        $lastLink = strrpos($text, '](');
        /** @var list<array{index:int, image:bool, id:int}> $brackets */
        $brackets = [];
        // Links cannot hold links: brackets opened before this position are text.
        $firstLinkId = 0;
        $codeRuns = null;
        $plain = '';
        $i = 0;

        while ($i < $length) {
            if ([] === $this->extensions) {
                $skip = strcspn($text, self::SPECIAL, $i);
                if ($skip > 0) {
                    $plain .= substr($text, $i, $skip);
                    $i += $skip;
                    continue;
                }
            }

            $char = $text[$i];
            $next = $text[$i + 1] ?? '';

            if ('\\' === $char && '' !== $next && str_contains(self::PUNCTUATION, $next)) {
                $plain .= $next;
                $i += 2;
                continue;
            }

            $token = null;
            $end = $i;
            if ('`' === $char) {
                $codeRuns ??= new CodeRuns($text);
                $run = strspn($text, '`', $i);
                $closing = $codeRuns->next($run, $i + $run);
                if (null === $closing) {
                    $plain .= str_repeat('`', $run);
                    $i += $run;
                    continue;
                }
                $code = substr($text, $i + $run, $closing - $i - $run);
                $token = new InlineToken($code, new InlineCode($this->codeText($code)));
                $token->height = 1;
                $end = $closing + $run;
            } else {
                foreach ($this->extensions as $extension) {
                    $result = $extension->parseInline($text, $i);
                    if (null !== $result && $result['consumed'] > 0) {
                        $end = $i + $result['consumed'];
                        $token = new InlineToken(substr($text, $i, $result['consumed']), $result['node']);
                        $token->height = 1;
                        break;
                    }
                }
            }

            if (null === $token && '<' === $char) {
                $url = $this->autolink($text, $i);
                if (null !== $url) {
                    $token = new InlineToken($url, new Link([new Text($url)], $url, ''));
                    $token->height = 1;
                    $end = $i + strlen($url) + 2;
                    $firstLinkId = $end;
                }
            }

            if (null === $token && ('*' === $char || '_' === $char)) {
                $token = $this->delimiterRun($text, $i);
                $end = $i + $token->length;
            }

            $image = '!' === $char && '[' === $next;
            if (null === $token && ($image || '[' === $char) && false !== $lastLink && $i < $lastLink) {
                $token = new InlineToken($image ? '![' : '[');
                $end = $i + strlen($token->text);
                $brackets[] = [
                    'index' => count($tokens) + ('' === $plain ? 0 : 1),
                    'image' => $image,
                    'id' => $i,
                ];
            }

            if (null === $token && ']' === $char && [] !== $brackets) {
                $opener = array_pop($brackets);
                $target = $opener['image'] || $opener['id'] >= $firstLinkId
                    ? $this->linkTarget($text, $i + 1)
                    : null;
                if (null !== $target) {
                    if ('' !== $plain) {
                        $tokens[] = new InlineToken($plain);
                        $plain = '';
                    }
                    $inner = $this->popFrom($tokens, $opener['index'] + 1);
                    $inner = $this->matchEmphasis($inner, $levels);
                    $height = $this->height($inner) + 1;
                    if ($height > $levels) {
                        // Too deep: the brackets stay as text, and so do the ones around them.
                        foreach ($inner as $child) {
                            $tokens[] = $child;
                        }
                        $brackets = [];
                    } else {
                        array_pop($tokens);
                        $token = $this->linkToken($inner, $target, $opener['image'], $height);
                        $end = $target['end'];
                        if (!$opener['image']) {
                            $firstLinkId = $i;
                        }
                    }
                }
            }

            if (null === $token) {
                $plain .= $char;
                $i++;
                continue;
            }
            if ('' !== $plain) {
                $tokens[] = new InlineToken($plain);
                $plain = '';
            }
            $tokens[] = $token;
            $i = $end;
        }

        if ('' !== $plain) {
            $tokens[] = new InlineToken($plain);
        }

        return $tokens;
    }

    /**
     * Replace matching delimiter runs with emphasis and strong nodes.
     *
     * @param list<InlineToken> $tokens
     *
     * @return list<InlineToken>
     */
    private function matchEmphasis(array $tokens, int $levels): array
    {
        $out = [];
        /** @var list<int> $openers positions in $out of the runs that can still open */
        $openers = [];
        /** @var array<string, int> $searched per kind of closer, the id below which nothing matches */
        $searched = [];

        foreach ($tokens as $token) {
            while ($token->canClose && $token->count > 0) {
                $kind = $token->text . ($token->canOpen ? '1' : '0') . $token->length % 3;
                $found = null;
                for ($k = count($openers) - 1; $k >= 0; $k--) {
                    $candidate = $out[$openers[$k] ?? -1] ?? null;
                    if (null === $candidate || $candidate->id < ($searched[$kind] ?? 0)) {
                        break;
                    }
                    if ($this->matches($candidate, $token)) {
                        $found = $k;
                        break;
                    }
                }
                if (null === $found) {
                    $searched[$kind] = $token->id;
                    break;
                }

                $position = $openers[$found] ?? -1;
                $opener = $out[$position] ?? null;
                if (null === $opener) {
                    break;
                }
                while (count($openers) > $found + 1) {
                    array_pop($openers);
                }
                $children = $this->popFrom($out, $position + 1);
                $height = $this->height($children) + 1;
                if ($height > $levels) {
                    foreach ($children as $child) {
                        $out[] = $child;
                    }
                    $openers = [];
                    break;
                }

                $used = $this->delimitersToUse($opener->count, $token->count);
                $nodes = $this->toNodes($children);
                $node = 2 === $used ? new Strong($nodes) : new Emphasis($nodes);
                $opener->count -= $used;
                $token->count -= $used;
                if (0 === $opener->count) {
                    array_pop($out);
                    array_pop($openers);
                }
                $matched = new InlineToken('', $node, $children);
                $matched->height = $height;
                $out[] = $matched;
            }

            if ($token->length > 0 && 0 === $token->count) {
                continue;
            }
            if ($token->canOpen) {
                $openers[] = count($out);
            }
            $out[] = $token;
        }

        // What did not match is text from here on, also for the text around a link.
        foreach ($openers as $position) {
            $opener = $out[$position] ?? null;
            if (null !== $opener) {
                $opener->canOpen = false;
            }
        }

        return $out;
    }

    /**
     * Whether two runs can enclose emphasis, with the "multiple of 3" rule of CommonMark.
     */
    private function matches(InlineToken $opener, InlineToken $closer): bool
    {
        if ($opener->text !== $closer->text) {
            return false;
        }
        if (!$opener->canClose && !$closer->canOpen) {
            return true;
        }

        return 0 !== ($opener->length + $closer->length) % 3
            || (0 === $opener->length % 3 && 0 === $closer->length % 3);
    }

    /**
     * Two delimiters make strong text, one makes emphasis; `***x***` is emphasis inside strong.
     */
    private function delimitersToUse(int $opening, int $closing): int
    {
        return $opening >= 2 && $closing >= 2 && !(3 === $opening && 3 === $closing) ? 2 : 1;
    }

    /**
     * Read the run of `*` or `_` at a position and decide whether it can open or close.
     */
    private function delimiterRun(string $text, int $position): InlineToken
    {
        $char = $text[$position];
        $length = strspn($text, $char, $position);
        $before = $this->classify($this->characterBefore($text, $position));
        $after = $this->classify($this->characterAt($text, $position + $length));

        $left = 'space' !== $after && ('punctuation' !== $after || 'other' !== $before);
        $right = 'space' !== $before && ('punctuation' !== $before || 'other' !== $after);

        $token = new InlineToken($char);
        $token->id = $position;
        $token->length = $length;
        $token->count = $length;
        $token->canOpen = $left && ('*' === $char || !$right || 'punctuation' === $before);
        $token->canClose = $right && ('*' === $char || !$left || 'punctuation' === $after);

        return $token;
    }

    /**
     * @return 'space'|'punctuation'|'other'
     */
    private function classify(string $character): string
    {
        if ('' === $character || 1 === preg_match('/^[\s\p{Zs}]$/u', $character)) {
            return 'space';
        }

        return 1 === preg_match('/^[\p{P}\p{S}]$/u', $character) ? 'punctuation' : 'other';
    }

    private function characterBefore(string $text, int $position): string
    {
        $start = $position - 1;
        while ($start > 0 && $position - $start < 4 && 0x80 === (ord($text[$start]) & 0xC0)) {
            $start--;
        }

        return $start < 0 ? '' : substr($text, $start, $position - $start);
    }

    private function characterAt(string $text, int $position): string
    {
        if ($position >= strlen($text)) {
            return '';
        }
        $lead = ord($text[$position]);
        $size = match (true) {
            $lead >= 0xF0 => 4,
            $lead >= 0xE0 => 3,
            $lead >= 0xC0 => 2,
            default => 1,
        };

        return substr($text, $position, $size);
    }

    /**
     * Read `(destination "title")` at a position.
     *
     * @return array{url:string, title:string, end:int}|null
     */
    private function linkTarget(string $text, int $position): ?array
    {
        if ('(' !== ($text[$position] ?? '')) {
            return null;
        }
        $i = $position + 1;
        $i += strspn($text, " \t\n", $i);

        if (1 === preg_match('/\G<((?:[^<>\n\\\\]++|\\\\.)*+)>/', $text, $match, 0, $i)) {
            $url = $match[1];
            $i += strlen($match[0]);
        } else {
            $start = $i;
            $end = $this->destinationEnd($text, $i);
            if (null === $end) {
                return null;
            }
            $url = substr($text, $start, $end - $start);
            $i = $end;
        }

        $title = '';
        $space = strspn($text, " \t\n", $i);
        $i += $space;
        $pattern = '/\G(?:"((?:[^"\\\\]++|\\\\.)*+)"|\'((?:[^\'\\\\]++|\\\\.)*+)\'|\(((?:[^()\\\\]++|\\\\.)*+)\))/s';
        if ($space > 0 && 1 === preg_match($pattern, $text, $match, 0, $i)) {
            $title = substr($match[0], 1, -1);
            $i += strlen($match[0]);
            $i += strspn($text, " \t\n", $i);
        }

        if (')' !== ($text[$i] ?? '')) {
            return null;
        }

        return ['url' => $this->unescape($url), 'title' => $this->unescape($title), 'end' => $i + 1];
    }

    /**
     * Find where a destination without angle brackets ends.
     */
    private function destinationEnd(string $text, int $position): ?int
    {
        $length = strlen($text);
        $open = 0;
        $i = $position + strcspn($text, "\\() \t\n", $position);
        while ($i < $length) {
            $char = $text[$i];
            if ('\\' === $char) {
                $i++;
            } elseif ('(' === $char) {
                $open++;
                if ($open > self::MAX_PARENTHESES) {
                    return null;
                }
            } elseif (')' !== $char) {
                return 0 === $open ? $i : null;
            } elseif (0 === $open) {
                return $i;
            } else {
                $open--;
            }
            $i++;
            if ($i < $length) {
                $i += strcspn($text, "\\() \t\n", $i);
            }
        }

        return null;
    }

    /**
     * Build the token of a link or an image.
     *
     * An unsafe or missing address leaves the label of a link as text and
     * nothing of an image.
     *
     * @param list<InlineToken> $inner tokens of the label
     * @param array{url:string, title:string, end:int} $target
     */
    private function linkToken(array $inner, array $target, bool $image, int $height): InlineToken
    {
        $safe = '' !== trim($target['url']) && SafeUrl::isSafe($target['url']);
        if ($image) {
            $label = $safe ? InlineToken::plainTextOf($inner) : '';
            $token = new InlineToken($label, $safe ? new Image($label, $target['url'], $target['title']) : null);
        } elseif ($safe) {
            $token = new InlineToken('', new Link($this->toNodes($inner), $target['url'], $target['title']), $inner);
        } else {
            return new InlineToken(InlineToken::plainTextOf($inner));
        }
        $token->height = $height;

        return $token;
    }

    /**
     * Address of the autolink (`<https://…>`) at a position.
     */
    private function autolink(string $text, int $position): ?string
    {
        if (1 !== preg_match('/\G<([A-Za-z][A-Za-z0-9+.-]{1,31}:[^\s<>]*+)>/', $text, $match, 0, $position)) {
            return null;
        }

        return SafeUrl::isSafe($match[1]) ? $match[1] : null;
    }

    /**
     * Content of a code span: line ends are spaces, and one space of padding goes away.
     */
    private function codeText(string $code): string
    {
        $code = str_replace("\n", ' ', $code);
        if (strlen($code) > 2 && ' ' === $code[0] && ' ' === $code[-1] && '' !== trim($code, ' ')) {
            return substr($code, 1, -1);
        }

        return $code;
    }

    private function unescape(string $text): string
    {
        return preg_replace('/\\\\([!-\/:-@\[-`{-~])/', '$1', $text) ?? $text;
    }

    /**
     * Remove and return the tokens from a position to the end.
     *
     * @param list<InlineToken> $tokens
     *
     * @param-out list<InlineToken> $tokens
     *
     * @return list<InlineToken>
     */
    private function popFrom(array &$tokens, int $position): array
    {
        $removed = [];
        while (count($tokens) > $position) {
            $token = array_pop($tokens);
            if (null === $token) {
                break;
            }
            $removed[] = $token;
        }

        return array_reverse($removed);
    }

    /**
     * @param list<InlineToken> $tokens
     */
    private function height(array $tokens): int
    {
        $height = 0;
        foreach ($tokens as $token) {
            $height = max($height, $token->height);
        }

        return $height;
    }

    /**
     * Turn tokens into nodes, with neighbouring text in one node.
     *
     * @param list<InlineToken> $tokens
     *
     * @return list<Node>
     */
    private function toNodes(array $tokens): array
    {
        $nodes = [];
        $plain = '';
        foreach ($tokens as $token) {
            if (null === $token->node) {
                $plain .= $token->sourceText();
                continue;
            }
            if ('' !== $plain) {
                $nodes[] = new Text($plain);
                $plain = '';
            }
            $nodes[] = $token->node;
        }
        if ('' !== $plain) {
            $nodes[] = new Text($plain);
        }

        return $nodes;
    }
}
