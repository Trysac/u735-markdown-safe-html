<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Internal;

/**
 * Check for the addresses a link or an image may point to.
 *
 * @internal
 */
final class SafeUrl
{
    private const SCHEMES = ['http', 'https', 'mailto'];

    /**
     * Whether a URL is relative or uses http, https or mailto.
     *
     * The check ignores case, whitespace, control characters and HTML entities,
     * as browsers do when they read the address.
     */
    public static function isSafe(string $url): bool
    {
        $url = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $url = strtolower(preg_replace('/[\x00-\x20\x7F]+/', '', $url) ?? '');

        // A colon after the first `/`, `?` or `#` belongs to the path, not to a scheme.
        $prefix = substr($url, 0, strcspn($url, '/?#'));
        $colon = strpos($prefix, ':');

        return false === $colon || in_array(substr($prefix, 0, $colon), self::SCHEMES, true);
    }
}
