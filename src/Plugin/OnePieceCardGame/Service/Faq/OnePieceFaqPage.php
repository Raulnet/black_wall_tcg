<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Faq;

/**
 * **The FAQ PDFs the official English page links** (one-piece E4/5.4, `https://en.onepiece-cardgame.com/rules/faq/`):
 * each tile is an `<a href="/pdf/{name}.pdf?{AAAAMMJJ}">` holding a `<time datetime="AAAA-MM-JJ">` and an `<h4>`
 * title. The `datetime` is the revision; the suffix repeats it, and a tile where the two disagree is refused — the
 * revision is what decides a download, it is not guessed. A PDF linked twice is listed once, in the page's order.
 */
final class OnePieceFaqPage
{
    public const URL = 'https://en.onepiece-cardgame.com/rules/faq/';
    public const HOST = 'en.onepiece-cardgame.com';

    private const TILE = '#<a\s+href="(/pdf/([A-Za-z0-9._-]+)\.pdf\?([0-9]{8}))"[^>]*>(.*?)</a>#s';
    private const TIME = '#<time\s+datetime="([0-9]{4}-[0-9]{2}-[0-9]{2})"#';
    private const TITLE = '#<h4>(.*?)</h4>#s';

    /**
     * @return list<FaqDocument>
     */
    public static function documents(string $html): array
    {
        preg_match_all(self::TILE, $html, $tiles, \PREG_SET_ORDER);
        $documents = [];
        foreach ($tiles as [, $path, $name, $suffix, $inner]) {
            if (isset($documents[$name])) {
                continue;
            }
            $revision = preg_match(self::TIME, $inner, $time) === 1 ? $time[1] : null;
            if ($revision === null || str_replace('-', '', $revision) !== $suffix) {
                throw new \UnexpectedValueException(\sprintf(
                    'La tuile de %s.pdf ne dit pas sa révision : suffixe %s, datetime %s.',
                    $name,
                    $suffix,
                    $revision ?? 'absent',
                ));
            }
            $title = preg_match(self::TITLE, $inner, $h4) === 1 ? self::clean($h4[1]) : '';
            $documents[$name] = new FaqDocument($name, 'https://' . self::HOST . $path, $revision, $title);
        }

        return array_values($documents);
    }

    private static function clean(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), \ENT_QUOTES | \ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
