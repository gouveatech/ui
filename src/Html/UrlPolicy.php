<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Html;

use GouveaTech\Ui\Exception\UnsafeUrlException;

/**
 * URLs accepted in href/action attributes: relative references, fragments, and absolute http, https,
 * mailto and tel URLs. The rules for relative and HTTP(S) URLs match gouveatech/mvc's HtmlEscaper:
 * no control characters, whitespace or backslashes, no malformed or control percent-escapes, no
 * protocol-relative "//host" and no credentials. Every other scheme (javascript:, data:, vbscript:,
 * file:, blob: ...) is refused, including obfuscated spellings, because the scheme is read before any
 * decoding, and a colon or "&" in the first path segment of a relative URL is refused as ambiguous.
 */
final class UrlPolicy
{
    public const MAX_LENGTH = 2048;

    private function __construct()
    {
    }

    public static function isAllowed(string $url): bool
    {
        try {
            self::assertAllowed($url);
        } catch (UnsafeUrlException) {
            return false;
        }

        return true;
    }

    public static function assertAllowed(string $url): void
    {
        if ($url === ''
            || strlen($url) > self::MAX_LENGTH
            || preg_match('//u', $url) !== 1
            || preg_match('/[\x00-\x20\x7f\\\\]|\xc2[\x80-\xa0]|\xe2\x80[\x8b-\x8f\xa8-\xae]|\xef\xbb\xbf/', $url) === 1
            || preg_match('/%(?![a-f0-9]{2})|%(?:0[0-9a-f]|1[0-9a-f]|7f)/i', $url) === 1
            || str_starts_with($url, '//')
        ) {
            throw new UnsafeUrlException('The URL is not allowed in an HTML URL attribute.');
        }

        if (preg_match('/^([A-Za-z][A-Za-z0-9+.-]*):/', $url, $match) === 1) {
            $scheme = strtolower($match[1]);
            if ($scheme === 'mailto' || $scheme === 'tel') {
                if (strlen($url) === strlen($scheme) + 1) {
                    throw new UnsafeUrlException('The ' . $scheme . ' URL is empty.');
                }
                return;
            }
            $parts = parse_url($url);
            if (!in_array($scheme, ['http', 'https'], true)
                || !is_array($parts)
                || !isset($parts['host'])
                || $parts['host'] === ''
                || isset($parts['user'])
                || isset($parts['pass'])
            ) {
                throw new UnsafeUrlException('Only http, https, mailto and tel absolute URLs are allowed.');
            }
            return;
        }

        $path = explode('?', explode('#', $url, 2)[0], 2)[0];
        $firstSegment = explode('/', $path, 2)[0];
        if (str_contains($firstSegment, ':')) {
            throw new UnsafeUrlException('The URL contains an ambiguous scheme.');
        }
        // Output is always escaped, so "javascript&colon;x" stays an inert relative path; it is still
        // refused so that the policy holds even where a caller forgets to escape.
        if (str_contains($firstSegment, '&')) {
            throw new UnsafeUrlException('The first path segment of a relative URL cannot contain character references.');
        }
    }
}
