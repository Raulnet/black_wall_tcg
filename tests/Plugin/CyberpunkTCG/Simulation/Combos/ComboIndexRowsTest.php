<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation\Combos;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboConditions;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboCut;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboDefinition;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboKey;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisCombos;
use PHPUnit\Framework\TestCase;

/** What a line of the index is made of, without a database (cyberpunk E17/2.6, `document/engine/combos.md#index`). */
final class ComboIndexRowsTest extends TestCase
{
    private const array SEARCH = ['search' => ['campaignPlayouts' => 200, 'exploration' => 1.5, 'playouts' => 1000]];

    /** Compared byte by byte, the keys keep the order of the rows, and a start is right before its derivatives. */
    public function testTheKeysAreInTheOrderOfTheRowsOfASynthesis(): void
    {
        $combos = CombosVector::former()['synthesis']['opponents'][0]['first']['combos'];
        foreach (SynthesisCombos::SEATS as $seat) {
            $cards = array_column($combos[$seat]['graph']['suites'], 'cards');
            $keys = array_map(ComboKey::of(...), $cards);
            $sorted = $keys;
            sort($sorted, \SORT_STRING);

            self::assertSame($keys, $sorted);
            self::assertSame($cards, array_map(ComboKey::cards(...), $keys));
        }
        // A slug that begins another: the shorter card first, whatever follows it.
        self::assertLessThan(0, strcmp(ComboKey::of(['ab', 'z']), ComboKey::of(['ab-c', 'a'])));
    }

    public function testTheCutChangesNothingInASynthesisTheEngineCut(): void
    {
        foreach ([CombosVector::load(), CombosVector::former()] as $vector) {
            $combos = $vector['synthesis']['opponents'][0]['first']['combos'];
            foreach (SynthesisCombos::SEATS as $seat) {
                $suites = $combos[$seat][ComboDefinition::of($combos[$seat])->key()]['suites'];
                self::assertSame($suites, ComboCut::of($suites, $combos['limit']));
            }
        }
    }

    /** Format 1.3: `limit` rows of each length, worthless ones included. */
    public function testTheCutTakesTheGreatestValuesOfEveryLengthTogetherAndTheirStarts(): void
    {
        $rows = array_map(static fn (string $cards, int $value): array => [
            'cards' => explode(' ', $cards),
            'value' => ['total' => $value, 'inWins' => 0],
        ], ['a b', 'a b c', 'a b c d', 'a c', 'a d', 'b c', 'b d'], [-4, 0, 30, 20, 20, 5, -1]);
        $kept = static fn (int $limit): array => array_map(
            static fn (array $row): string => implode(' ', $row['cards']),
            ComboCut::of($rows, $limit),
        );

        self::assertSame(['a b', 'a b c', 'a b c d'], $kept(1), 'the starts of a kept one, worthless or not');
        self::assertSame(['a b', 'a b c', 'a b c d', 'a c'], $kept(2), 'two equal values: the first row');
        self::assertSame(['a b', 'a b c', 'a b c d', 'a c', 'a d', 'b c'], $kept(100), 'no place for a worthless one');
    }

    /** The start of a chain has its cards AND the links between them: the same cards linked otherwise are not its start. */
    public function testTheCutKeepsTheStartLinkedAsTheChainIs(): void
    {
        $link = static fn (int $from, int $to, string $form): array => ['from' => $from, 'to' => $to, 'form' => $form];
        $rows = [
            ['cards' => ['a', 'b'], 'links' => [$link(1, 0, 'equipped')], 'value' => ['total' => 0, 'inWins' => 0]],
            ['cards' => ['a', 'b'], 'links' => [$link(0, 1, 'played')], 'value' => ['total' => 0, 'inWins' => 0]],
            [
                'cards' => ['a', 'b', 'c'],
                'links' => [$link(0, 1, 'played'), $link(2, 0, 'targeted'), $link(2, 1, 'targeted')],
                'value' => ['total' => 4, 'inWins' => 0],
            ],
        ];

        self::assertSame([$rows[1], $rows[2]], ComboCut::of($rows, 10));
        self::assertSame('a b c | 0>1:played 2>0:targeted 2>1:targeted', ComboLinks::name($rows[2]));
        self::assertSame('a b', ComboLinks::name(['cards' => ['a', 'b']]), 'a combo of a former format has no link');
    }

    /** Studied by one campaign and faced in another, a deck that was given the same is in the same conditions. */
    public function testTheConditionsAreToldFromTheSeatThatPlays(): void
    {
        $studied = [
            'behaviours' => ['deck' => 'mcts', 'opponent' => 'baseline'],
            'variants' => [
                ['deckHand' => 'keep', 'opponentHand' => null, 'first' => 'deck'],
                ['deckHand' => 'mulligan', 'opponentHand' => null, 'first' => 'opponent'],
            ],
        ];
        $faced = [
            'behaviours' => ['deck' => 'baseline', 'opponent' => 'mcts'],
            'variants' => [
                ['deckHand' => null, 'opponentHand' => 'mulligan', 'first' => 'deck'],
                ['deckHand' => null, 'opponentHand' => 'keep', 'first' => 'opponent'],
            ],
        ];
        $conditions = ComboConditions::of($studied, self::SEARCH, 'deck');

        self::assertSame(['own' => 'mcts', 'rival' => 'baseline'], $conditions['behaviours']);
        self::assertSame(['playouts' => 200, 'exploration' => 1.5], $conditions['search']);
        self::assertSame($conditions, ComboConditions::of($faced, self::SEARCH, 'opponent'));
        self::assertNotSame($conditions, ComboConditions::of($studied, self::SEARCH, 'opponent'));
    }

    public function testAnythingThatMustBeTheSameChangesTheirIdentifier(): void
    {
        $points = ['eddies' => 5, 'cards' => 5, 'power' => 1, 'gigs' => 5];
        $configuration = CombosVector::load()['configuration'];
        $id = static fn (array $change = [], array $settings = self::SEARCH, array $scale = []): string => ComboConditions::id(
            ComboConditions::of([...$configuration, ...$change], $settings, 'deck'),
            [...$points, ...$scale],
        );
        $searched = ['behaviours' => ['deck' => 'mcts', 'opponent' => 'mcts']];
        $more = ['search' => ['campaignPlayouts' => 201] + self::SEARCH['search']];

        self::assertSame($id(), $id(['seeds' => 500, 'threads' => 8]), 'more games of the same');
        self::assertSame($id(), $id([], $more), 'a budget nobody searches with');
        self::assertCount(5, array_unique([
            $id(),
            $id($searched),
            $id($searched, $more),
            $id(['variants' => [['deckHand' => 'keep', 'opponentHand' => null, 'first' => 'deck']]]),
            $id([], self::SEARCH, ['power' => 2]),
        ]));
        self::assertSame($id(), ComboConditions::id(
            ComboConditions::of($configuration, null, 'deck'),
            array_reverse($points, true),
        ));
    }
}
