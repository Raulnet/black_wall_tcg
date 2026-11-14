<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * Resolves an image reference of the list against the page URL, as a browser would (RFC 3986 §5.2) — one-piece
 * E1/2.1.1.
 *
 * The source writes `../images/cardlist/card/OP16-001.webp?261016` in `data-src`; against
 * `https://fr.onepiece-cardgame.com/cardlist/` that is `https://fr.onepiece-cardgame.com/images/cardlist/card/
 * OP16-001.webp?261016`. The query is KEPT: it is the version the site gives the image (it changes when the file
 * does), and the schema of the normalized corpus keeps it (1.2). An absolute reference is returned unchanged.
 */
final class CardListImageUrl
{
    public static function absolute(string $reference, string $base): string
    {
        if (preg_match('~^[a-z][a-z0-9+.-]*:~i', $reference) === 1) {
            return $reference;
        }
        $parts = parse_url($base);
        $scheme = $parts['scheme'] ?? 'https';
        if (str_starts_with($reference, '//')) {
            return $scheme . ':' . $reference;
        }
        $origin = $scheme . '://' . ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '');
        $cut = strcspn($reference, '?#');
        [$path, $suffix] = [substr($reference, 0, $cut), substr($reference, $cut)];
        if (!str_starts_with($path, '/')) {
            $basePath = $parts['path'] ?? '/';
            $path = substr($basePath, 0, (int) strrpos($basePath, '/') + 1) . $path;
        }

        return $origin . self::withoutDotSegments($path) . $suffix;
    }

    private static function withoutDotSegments(string $path): string
    {
        $kept = [];
        $segments = explode('/', $path);
        foreach ($segments as $segment) {
            if ($segment === '..' && count($kept) > 1) {
                array_pop($kept);
            } elseif ($segment !== '.' && $segment !== '..') {
                $kept[] = $segment;
            }
        }
        $last = end($segments);
        if ($last === '.' || $last === '..') {
            $kept[] = '';
        }

        return implode('/', $kept);
    }
}
