<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Playbook\BookFiles;
use App\Plugin\CyberpunkTCG\Playbook\PlayIndex;
use App\Plugin\CyberpunkTCG\Playbook\PlayPools;
use App\Plugin\CyberpunkTCG\Playbook\Tables\IndexTable;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;
use PHPUnit\Framework\TestCase;

/**
 * The index of the plays (cyberpunk E18/2.4): derived from plays declared here, small enough to file by hand, then from
 * the tracked library; and what {@see PlayPools} answers from it. No database is read.
 *
 * @phpstan-import-type Index from PlayIndex
 */
final class PlayIndexTest extends TestCase
{
    private const string ROOT = __DIR__.'/../../../../';

    private const array DISCARDED = ['state' => 'discarded', 'reason' => 'Pour le test.'];

    public function testAPlayIsUnderThePoolOfItsCardsEachOnce(): void
    {
        $index = self::index(
            self::play(['a', 'b', 'a']),
            self::play(['b']),
            self::play(['b', 'a']),
            self::play(['b', 'a', 'c']),
        );

        self::assertSame([['a', 'b'], ['a', 'b', 'c'], ['b']], array_column($index['pools'], 'cards'));
        self::assertSame(
            [[['a', 'b', 'a'], ['b', 'a']], [['b', 'a', 'c']], [['b']]],
            array_map(static fn (array $pool): array => array_column($pool['plays'], 'cards'), $index['pools']),
        );
        self::assertSame([
            ['card' => 'a', 'pools' => [['a', 'b'], ['a', 'b', 'c']]],
            ['card' => 'b', 'pools' => [['a', 'b'], ['a', 'b', 'c'], ['b']]],
            ['card' => 'c', 'pools' => [['a', 'b', 'c']]],
        ], $index['cards']);
    }

    /** A card is a whole word of the order: `a b`, then `a-b`, although `-` is a longer name of `a`. */
    public function testThePoolsAreInTheOrderOfTheirCardsNotOfTheirLetters(): void
    {
        $index = self::index(self::play(['a-b']), self::play(['a', 'z']), self::play(['a']));

        self::assertSame([['a'], ['a', 'z'], ['a-b']], array_column($index['pools'], 'cards'));
    }

    /** Its pool goes with its last play, and its card with its last pool. */
    public function testAPlaySetAsideForEveryDeckIsNotInIt(): void
    {
        $index = self::index(
            self::play(['a', 'b']),
            ['lifecycle' => self::DISCARDED] + self::play(['b', 'a']),
            ['lifecycle' => self::DISCARDED] + self::play(['a', 'c']),
        );

        self::assertSame([['a', 'b']], array_column($index['pools'], 'cards'));
        self::assertSame([['a', 'b']], array_column($index['pools'][0]['plays'], 'cards'));
        self::assertSame(['a', 'b'], array_column($index['cards'], 'card'));
    }

    public function testTheIntentionIsWhatTheLibraryNotedAndNullWhenItNotedNothing(): void
    {
        $counters = [['form' => 'defend', 'targets' => ['gigs']]];
        $index = self::index(
            ['categories' => ['counter'], 'counters' => $counters] + self::play(['a']),
            array_diff_key(self::play(['b']), ['categories' => 0]),
            self::play(['c']),
        );

        self::assertSame(
            [['categories' => ['counter'], 'counters' => $counters], null, ['categories' => ['chain']]],
            array_map(static fn (array $pool): ?array => $pool['plays'][0]['intention'], $index['pools']),
        );
    }

    /** The guard of the tracked file, without a campaign: `make cyberpunk-playbook-derive ARGS=--index` rewrites it. */
    public function testTheTrackedIndexIsTheOneOfTheTrackedLibraryToTheByte(): void
    {
        $library = self::json(BookFiles::LIBRARY);

        // Never `assertSame()`: it would print both files.
        self::assertTrue(
            PlayIndex::text(PlayIndex::of($library)) === file_get_contents(self::ROOT.BookFiles::INDEX),
            BookFiles::INDEX.' n\'est pas celui de la bibliothèque suivie : '
                .'`make cyberpunk-playbook-derive ARGS=--index`.',
        );
        self::assertSame([], (new CyberpunkJsonSchemaValidator())->validate(
            self::json(BookFiles::INDEX),
            self::json('src/Plugin/CyberpunkTCG/Resources/Schema/PlayIndex.schema.json'),
        ));
    }

    public function testEveryPlayOfTheTrackedLibraryIsUnderOnePoolAndOnlyOne(): void
    {
        $kept = array_filter(
            self::json(BookFiles::LIBRARY)['plays'],
            static fn (array $play): bool => 'discarded' !== $play['lifecycle']['state'],
        );
        $names = array_map(ComboLinks::name(...), array_values($kept));
        $indexed = [];
        foreach (self::json(BookFiles::INDEX)['pools'] as $pool) {
            foreach ($pool['plays'] as $play) {
                self::assertSame($pool['cards'], PlayIndex::pool($play['cards']));
                $indexed[] = ComboLinks::name($play);
            }
        }
        sort($names);
        sort($indexed);

        self::assertSame($names, $indexed);
    }

    public function testSomeCardsCompleteTheirPoolsAndApproachTheOthers(): void
    {
        $pools = self::pools();

        $answer = $pools->of(['b', 'a', 'b']);
        self::assertSame([['a', 'b'], ['b']], array_column($answer['complete'], 'cards'));
        self::assertSame([['a', 'b', 'c'], ['b', 'd']], array_column($answer['approached'], 'cards'));
        self::assertSame([['c'], ['d']], array_column($answer['approached'], 'missing'));
        self::assertSame([['b', 'a', 'c']], array_column($answer['approached'][0]['plays'], 'cards'));
        self::assertSame([['a', 'b'], ['b', 'a']], array_column($answer['complete'][0]['plays'], 'cards'));
    }

    /** A pool with none of the cards is not approached: `b d` and `e` are not there. */
    public function testOneCardApproachesOnlyThePoolsItIsIn(): void
    {
        $answer = self::pools()->of(['a']);

        self::assertSame([], $answer['complete']);
        self::assertSame([['b'], ['b', 'c']], array_column($answer['approached'], 'missing'));
    }

    public function testNoCardAndACardOfNoPlayOpenNothing(): void
    {
        $nothing = ['complete' => [], 'approached' => []];

        self::assertSame($nothing, self::pools()->of([]));
        self::assertSame($nothing, self::pools()->of(['unknown']));
    }

    /** What the contract says of the published book. */
    public function testZetatechAloneApproachesEveryPoolItIsIn(): void
    {
        /** @var Index $index */
        $index = self::json(BookFiles::INDEX);
        $card = 'zetatech-faceplate';
        $answer = (new PlayPools($index))->of([$card]);

        self::assertSame(
            array_column($index['cards'], 'pools', 'card')[$card],
            array_column([...$answer['complete'], ...$answer['approached']], 'cards'),
        );
        self::assertNotContains([], array_column($answer['approached'], 'missing'));
    }

    public function testTheTableCountsTheIndex(): void
    {
        $index = self::index(
            self::play(['a', 'b']),
            self::play(['b', 'a']),
            self::play(['b']),
            self::play(['c', 'b', 'd']),
        );
        $table = IndexTable::of($index);

        foreach ([
            'Cartes | 4', 'Pools | 3', '— d\'une carte | 1', '— de quatre cartes | 0', 'Plays | 4',
            'Pools d\'un seul play | 2',
            'Pools de plusieurs plays | 1', '— leurs plays | 2', 'Plays du plus grand pool | 2',
            'Pools de la carte qui en a le plus | 3',
            'Taille du fichier, en octets | '.\strlen(PlayIndex::text($index)),
        ] as $row) {
            self::assertStringContainsString('| '.$row.' |', $table);
        }
        self::assertStringContainsString(
            'Le plus grand pool : `a`, `b`. La carte qui a le plus de pools : `b`.',
            $table,
        );
    }

    private static function pools(): PlayPools
    {
        return new PlayPools(self::index(
            self::play(['a', 'b']),
            self::play(['b', 'a']),
            self::play(['b', 'a', 'c']),
            self::play(['b']),
            self::play(['d', 'b']),
            self::play(['e']),
        ));
    }

    /**
     * @param array<string, mixed> ...$plays
     *
     * @return Index
     */
    private static function index(array ...$plays): array
    {
        return PlayIndex::of(['fingerprint' => str_repeat('0', 64), 'plays' => $plays]);
    }

    /**
     * @param list<string> $cards
     *
     * @return array<string, mixed>
     */
    private static function play(array $cards): array
    {
        return [
            'cards' => $cards,
            'links' => [],
            'categories' => ['chain'],
            'lifecycle' => ['state' => 'discovered'],
        ];
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents(self::ROOT.$file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
