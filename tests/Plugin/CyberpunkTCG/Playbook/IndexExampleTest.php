<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Playbook\PlayIndex;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The example of the index of the plays, at `1.0`** (cyberpunk E18/1.5, `document/playbook/README.md#index-des-plays`):
 * `index-example.json` is held to its schema, then to the tracked library, of which it keeps the plays made of three
 * cards and of no other. A library derived again changes it, and the first assertion of that test says so.
 */
final class IndexExampleTest extends TestCase
{
    private const string PLUGIN = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/';

    private const string MANDIBULAR = 'mandibular-upgrade';

    private const string RIVER = 'river-ward-detective-on-the-hunt';

    private const string ZETATECH = 'zetatech-faceplate';

    public function testTheSchemaTakesTheExample(): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(self::schema('PlayIndex')));
        self::assertSame([], self::refusedPaths(self::example()));
    }

    /** @param callable(array<string, mixed>): array<string, mixed> $break */
    #[DataProvider('broken')]
    public function testTheSchemaRefusesAnotherForm(callable $break, string $path): void
    {
        self::assertSame([$path], self::refusedPaths($break(self::example())));
    }

    /** @return iterable<string, array{callable(array<string, mixed>): array<string, mixed>, string}> */
    public static function broken(): iterable
    {
        yield 'a card twice in a pool' => [static function (array $index): array {
            $index['pools'][0]['cards'][] = self::MANDIBULAR;

            return $index;
        }, '$.pools[0].cards'];
        yield 'a pool without a play' => [static function (array $index): array {
            $index['pools'][0]['plays'] = [];

            return $index;
        }, '$.pools[0].plays'];
        yield 'a card without a pool' => [static function (array $index): array {
            $index['cards'][0]['pools'] = [];

            return $index;
        }, '$.cards[0].pools'];
        yield 'a play without its links' => [static function (array $index): array {
            unset($index['pools'][0]['plays'][0]['links']);

            return $index;
        }, '$.pools[0].plays[0].links'];
        yield 'a play that does not write its intention' => [static function (array $index): array {
            unset($index['pools'][0]['plays'][0]['intention']);

            return $index;
        }, '$.pools[0].plays[0].intention'];
        yield 'a third category' => [static function (array $index): array {
            $index['pools'][0]['plays'][0]['intention']['categories'] = ['control'];

            return $index;
        }, '$.pools[0].plays[0].intention'];
        yield 'a weight' => [static function (array $index): array {
            $index['pools'][0]['plays'][0]['games'] = 3;

            return $index;
        }, '$.pools[0].plays[0].games'];
    }

    public function testAPlayTheLibrarySaysNothingOfHasANullIntention(): void
    {
        $index = self::example();
        $index['pools'][0]['plays'][0]['intention'] = null;

        self::assertSame([], self::refusedPaths($index));
    }

    /** The validator follows no reference to another file: what the index copies of the schema of a play stays the same. */
    public function testItsCopiesAreThoseOfTheSchemaOfAPlay(): void
    {
        $play = self::schema('Play');
        $index = self::schema('PlayIndex');

        self::assertSame($play['$defs']['Card'], $index['$defs']['Card']);
        self::assertSame($play['$defs']['Link'], $index['$defs']['Link']);
        foreach (['categories', 'counters'] as $key) {
            self::assertSame(
                array_diff_key($play['properties'][$key], ['description' => 0]),
                array_diff_key($index['$defs']['Intention']['properties'][$key], ['description' => 0]),
            );
        }
    }

    public function testItIsTheTrackedLibraryKeptToItsThreeCards(): void
    {
        $library = self::json('Resources/Plays/library.json');
        $index = self::example();

        self::assertSame($library['fingerprint'], $index['library'], 'La bibliothèque a été redérivée : index-example.json '
            .'et les comptes de `document/playbook/README.md#index-des-plays` sont à refaire depuis elle.');
        self::assertSame([self::MANDIBULAR, self::RIVER, self::ZETATECH], array_column($index['cards'], 'card'));
        $plays = array_filter($library['plays'], static fn (array $play): bool => 'discarded' !== $play['lifecycle']['state']
            && [] === array_diff($play['cards'], array_column($index['cards'], 'card')));
        self::assertSame(self::pools($plays), $index['pools']);
        foreach ($index['cards'] as ['card' => $card, 'pools' => $pools]) {
            self::assertSame(array_values(array_filter(
                array_column($index['pools'], 'cards'),
                static fn (array $pool): bool => \in_array($card, $pool, true),
            )), $pools);
        }
    }

    /** The derivation of E18/2.4 gives it, to the byte: the example shows the format of the file too. */
    public function testItIsWhatTheDerivationWritesOfTheseThreeCards(): void
    {
        $library = self::json('Resources/Plays/library.json');
        $three = [self::MANDIBULAR, self::RIVER, self::ZETATECH];
        $library['plays'] = array_filter(
            $library['plays'],
            static fn (array $play): bool => [] === array_diff($play['cards'], $three),
        );

        self::assertStringEqualsFile(
            self::PLUGIN.'document/playbook/index-example.json',
            PlayIndex::text(PlayIndex::of($library)),
        );
    }

    /** What the document says of the example. */
    public function testTheSeventeenPlaysOfRiverWardAndZetatech(): void
    {
        $counts = $orders = $intentions = [];
        foreach (self::example()['pools'] as $pool) {
            $name = implode(' ', $pool['cards']);
            $counts[$name] = \count($pool['plays']);
            $orders[$name] = \count(array_unique(array_column($pool['plays'], 'cards'), \SORT_REGULAR));
            $intentions[$name] = \count(array_unique(array_column($pool['plays'], 'intention'), \SORT_REGULAR));
        }
        $seventeen = self::RIVER.' '.self::ZETATECH;

        self::assertSame([1, 3, 13, 17], array_values($counts));
        self::assertSame([17, 12, 1], [$counts[$seventeen], $orders[$seventeen], $intentions[$seventeen]]);
        self::assertSame(2, $intentions[self::MANDIBULAR.' '.self::RIVER]);
    }

    /**
     * @param array<array<string, mixed>> $plays in the order of the library
     *
     * @return list<array{cards: list<string>, plays: list<array<string, mixed>>}>
     */
    private static function pools(array $plays): array
    {
        $pools = [];
        foreach ($plays as $play) {
            $cards = array_values(array_unique($play['cards']));
            sort($cards, \SORT_STRING);
            $name = implode(' ', $cards);
            $pools[$name]['cards'] = $cards;
            $pools[$name]['plays'][] = [
                'cards' => $play['cards'],
                'links' => $play['links'],
                'intention' => array_intersect_key($play, ['categories' => 0, 'counters' => 0]),
            ];
        }
        ksort($pools, \SORT_STRING);

        return array_values($pools);
    }

    /**
     * @param array<string, mixed> $index
     *
     * @return list<string>
     */
    private static function refusedPaths(array $index): array
    {
        return array_column((new CyberpunkJsonSchemaValidator())->validate($index, self::schema('PlayIndex')), 'path');
    }

    /** @return array<string, mixed> */
    private static function schema(string $name): array
    {
        return self::json('Resources/Schema/'.$name.'.schema.json');
    }

    /** @return array<string, mixed> */
    private static function example(): array
    {
        return self::json('document/playbook/index-example.json');
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents(self::PLUGIN.$file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
