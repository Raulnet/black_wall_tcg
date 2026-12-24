<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\DeckHarvest;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkListDomains;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkPrintedCards;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every tracked list, reference and community, carries in its file name AND in its title the domain code computed from
 * its three Legends (cyberpunk E12/5.0, ADR 0903), and no two of them hold the same cards.
 */
final class CyberpunkListDomainsTest extends TestCase
{
    private const string ROOT = __DIR__.'/../../../../..';

    private const array FOLDERS = [
        self::ROOT.'/src/Plugin/CyberpunkTCG/Resources/Decks',
        self::ROOT.'/src/Plugin/CyberpunkTCG/Resources/Decks/community',
    ];

    #[DataProvider('lists')]
    public function testTheNameOfATrackedListCarriesItsCode(string $path): void
    {
        $list = (new CyberpunkDeckListParser())->parse((string) file_get_contents($path));
        $code = self::domains()->of($list);
        $file = basename($path, '.txt');

        self::assertTrue($code->isIn($file), \sprintf('%s.txt : son code est « %s »', $file, $code));
        self::assertTrue($code->isIn((string) $list->title), \sprintf('« %s » : « %s »', $list->title, $code));
    }

    /** @return iterable<string, array{string}> */
    public static function lists(): iterable
    {
        foreach (self::FOLDERS as $folder) {
            foreach (glob($folder.'/*.txt') ?: [] as $path) {
                yield basename($path) => [$path];
            }
        }
    }

    public function testNoTwoTrackedListsHoldTheSameCards(): void
    {
        $seen = [];
        foreach (self::lists() as $file => [$path]) {
            $lines = (new CyberpunkDeckListParser())->parse((string) file_get_contents($path))->lines;
            $cards = array_map(
                static fn ($line): string => $line->section->value.' '.$line->quantity.' '.$line->displayName(),
                $lines,
            );
            sort($cards);
            $key = implode("\n", $cards);
            self::assertArrayNotHasKey($key, $seen, \sprintf('%s double %s', $file, $seen[$key] ?? ''));
            $seen[$key] = $file;
        }
        self::assertNotSame([], $seen);
    }

    public function testAnUnknownLegendHasNoReadableColor(): void
    {
        $this->expectExceptionMessage('couleur illisible : « No Such Legend »');

        self::domains()->ofLegends(['No Such Legend', 'No Such Legend', 'No Such Legend']);
    }

    private static function domains(): CyberpunkListDomains
    {
        return new CyberpunkListDomains(new CyberpunkPrintedCards(self::ROOT));
    }
}
