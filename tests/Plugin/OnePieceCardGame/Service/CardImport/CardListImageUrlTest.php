<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Service\CardImport\CardListImageUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * An image reference of the list resolved against the page URL as a browser would (one-piece E1/2.1.1).
 */
final class CardListImageUrlTest extends TestCase
{
    private const PAGE = 'https://fr.onepiece-cardgame.com/cardlist/';

    #[DataProvider('references')]
    public function test_a_reference_is_resolved(string $reference, string $expected): void
    {
        self::assertSame($expected, CardListImageUrl::absolute($reference, self::PAGE));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function references(): iterable
    {
        $host = 'https://fr.onepiece-cardgame.com';

        yield 'the form the source writes, its version kept' => [
            '../images/cardlist/card/OP16-001.webp?261016',
            "{$host}/images/cardlist/card/OP16-001.webp?261016",
        ];
        yield 'relative to the page' => ['card/a.webp', "{$host}/cardlist/card/a.webp"];
        yield 'a dot segment' => ['./a/../b.webp', "{$host}/cardlist/b.webp"];
        yield 'above the root stays at the root' => ['../../../x.webp', "{$host}/x.webp"];
        yield 'absolute path' => ['/images/x.webp#f', "{$host}/images/x.webp#f"];
        yield 'scheme-relative' => ['//cdn.test/x.webp', 'https://cdn.test/x.webp'];
        yield 'already absolute' => ['https://cdn.test/x.webp?1', 'https://cdn.test/x.webp?1'];
    }
}
