<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\TriggerApplier;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalEntry;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceHiddenCards;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/5.2.6 — the rank where the effect of an activated `[Déclenchement]` applies
 * (`BattleEffectSteps#declenchement`, `EffectCardRest#joue`), on a real rank of each sub-case the survey of the fiche
 * named, taken in the seventy games as a session writes them (`DraftRanks`): served without `partial`; the same moves
 * to both seats and to a reader without a seat, but the names of the cards each may not see; the lines by their templates.
 *
 * - D1 — the effect current before (after an answer) is done, its card placed from no zone on the trash, then the End:
 *   nothing else moved (a), the rest of a « look at 3 » milled (b), two cards of the hand discarded (c), a Character
 *   K.O.'d (d), a Character played from the hand (e) — and, in a battle whose replacement is settled, a and c;
 * - D2 — the effect queued before, taken and done in the rank, then the card to the trash and the End;
 * - D3 — « [Trigger] Play this card »: the card played from no zone, an effect it opens asking — the battle kept at
 *   its Damage step.
 */
final class TriggerEffectRanksTest extends TestCase
{
    private const string TEACH = 'black_teach_sabotee_yp_11_08_2026';

    private const string KAIDO = 'purple_kaido_shimomon_11_12_2026';

    private const string ROBIN = 'robin_dalen_11_12_2026';

    private const string KOALA = 'koala_hand_cream_11_10_2026';

    /**
     * @return array<string, array{string, string, int, int, string, list<string>, list<array{string, int}>}> game,
     *                                                    rank, the genre, the kinds served, the lines and their seats
     */
    public static function cases(): array
    {
        $end = 'imposed:battle_end';
        $damage = 'imposed:damage';
        $play = [['effect.play', 1], ['effect.resolve', 1]];

        return [
            'D1a. nothing else moves' => [self::TEACH, self::ROBIN, 3, 269, $end, ['move'], []],
            'D1a. the rest set back, the replacement settled' => [self::TEACH, self::ROBIN, 4, 124, $end,
                ['move', 'move', 'move', 'move', 'move'], [['effect.to_deck_count', 1]]],
            'D1a. a DON!! added' => [self::KAIDO, self::ROBIN, 5, 183, $end, ['don', 'move', 'expire'],
                [['effect.don_add', 0]]],
            'D1b. the rest milled' => [self::TEACH, self::KOALA, 1, 146, $end, ['move', 'move', 'move', 'move'],
                [['effect.mill', 0]]],
            'D1c. two cards discarded' => [self::TEACH, self::ROBIN, 7, 70, $end, ['move', 'move', 'move'],
                [['effect.discard', 1]]],
            'D1c. two cards discarded, the replacement settled' => [self::TEACH, self::ROBIN, 7, 519, $end,
                ['move', 'move', 'move', 'expire'], [['effect.discard', 1]]],
            'D1d. a Character K.O.\'d' => [self::TEACH, self::ROBIN, 1, 398, $end, ['ko', 'move', 'move', 'expire'],
                [['effect.ko', 0]]],
            'D1e. a Character played from the hand' => [self::KAIDO, self::ROBIN, 6, 68, $end, ['move', 'move'],
                [['effect.play', 1]]],
            'D2. the effect queued, done in the rank' => [self::KAIDO, self::ROBIN, 2, 186, $end, ['effect', 'move'],
                [['effect.resolve', 0]]],
            'D2. two effects, the replacement settled' => [self::TEACH, self::ROBIN, 4, 169, $end,
                ['effect', 'effect', 'move', 'expire'], [['effect.resolve', 1], ['effect.resolve', 1]]],
            'D3. played, its [On Play] asks' => [self::TEACH, self::ROBIN, 2, 30, $damage, ['move', 'effect', 'effect'],
                $play],
            'D3. played, the attacker\'s « when » asks' => [self::KOALA, self::ROBIN, 2, 24, $damage,
                ['effect', 'move', 'effect'], $play],
            'D3. played, the replacement settled' => [self::KOALA, self::ROBIN, 1, 251, $damage,
                ['effect', 'move', 'effect'], $play],
        ];
    }

    /**
     * @param list<string>              $kinds
     * @param list<array{string, int}> $lines
     */
    #[DataProvider('cases')]
    public function test_the_rank_of_a_trigger_effect_is_said_in_full(
        string $first,
        string $second,
        int $seed,
        int $index,
        string $genre,
        array $kinds,
        array $lines,
    ): void {
        $rank = self::ranks($first, $second, $seed, $index)[$index];
        self::assertSame($genre, StepGenre::of($rank->before, $rank->after, $rank->fact), $rank->at);
        self::assertSame('trigger', PartialCause::of($rank)[0], $rank->at . ': a rank of the family');
        self::assertCount(1, $rank->before->resolution->outside, $rank->at);
        self::assertSame([], $rank->after->resolution->outside, $rank->at);
        $moves = $rank->read();
        self::assertFalse($moves->partial, $rank->at);
        self::assertTrue($rank->plain()->partial, $rank->at . ': its effect is read in the artefacts');
        $kind = static fn (array $move): string => $move['kind'];
        foreach ([null, 0, 1] as $viewer) {
            self::assertSame($kinds, array_map($kind, $moves->served(new StepNames($viewer))), $rank->at);
        }
        $written = RankLines::of(1, $rank->before, $moves, $rank->fact, ['Player 1', 'Player 2'], $rank->after);
        self::assertSame($lines, array_map(
            static fn (JournalEntry $line): array => [$line->key, $line->seat],
            $written,
        ), $rank->at);
        foreach ($written as $line) {
            self::assertNotNull($line->template(), $rank->at . ': ' . $line->key);
        }
    }

    /** D1 and D2: the effect's moves come first, then the card from no zone to its owner's trash, then the End. */
    public function test_the_card_reaches_the_trash_after_its_effect(): void
    {
        $rank = self::ranks(self::TEACH, self::ROBIN, 1, 398)[398];
        $card = $rank->before->resolution->outside[0]->id;
        $served = $rank->read()->served(new StepNames(null));
        self::assertSame(['ko', 'move', 'move', 'expire'], array_column($served, 'kind'));
        self::assertSame($card, $served[2]['card']);
        self::assertSame(['seat' => 1, 'zone' => 'outside'], $served[2]['from']);
        self::assertSame(['seat' => 1, 'zone' => 'trash'], $served[2]['to']);
        self::assertNull($rank->after->battle);
    }

    /**
     * THE MASKING — a Life card is known to the other seat only once its `[Déclenchement]` reveals it: on a real
     * chain (OP09-106 of black_teach / robin #7), what each reader gets of its identity, rank by rank. Asked: no move,
     * the other seat does not see it in either state. Activated: its owner and a reader without a seat get it by
     * identity, the other seat by identity at arrival in no zone, with the name of its place in the Life where it was.
     * Its effect applied: every reader gets it by identity, from no zone to the trash; and the two cards its effect
     * discards are revealed to the other seat, which never saw them in the hand.
     */
    public function test_the_life_card_is_known_to_the_other_seat_once_revealed(): void
    {
        $ranks = self::ranks(self::TEACH, self::ROBIN, 7, 70);
        $applied = $ranks[70];
        $card = $applied->before->resolution->outside[0]->id;
        [$asked, $activated] = self::chain($ranks, $card);
        $owner = 1;
        $other = 1 - $owner;

        self::assertSame([$card], $asked->after->pending?->about);
        foreach ([null, $owner, $other] as $viewer) {
            self::assertNotContains($card, self::named($asked->read()->served(new StepNames($viewer))));
        }
        self::assertTrue(OnePieceHiddenCards::for($asked->after, $other)->hides($card), 'the asked card stays secret');
        self::assertFalse(OnePieceHiddenCards::for($asked->after, $owner)->hides($card));

        $own = $activated->read()->served(new StepNames($owner))[0];
        $seen = $activated->read()->served(new StepNames($other))[0];
        $none = $activated->read()->served(new StepNames(null))[0];
        self::assertSame([$card, 'life', 'outside'], [$own['card'], $own['from']['zone'], $own['to']['zone']]);
        self::assertArrayNotHasKey('revealed', $own);
        self::assertSame($card, $none['card']);
        self::assertArrayNotHasKey('revealed', $none);
        self::assertSame($card, $seen['card'], 'revealed at its arrival in no zone');
        self::assertArrayNotHasKey('hidden', $seen);
        self::assertMatchesRegularExpression('/^s1-life-\d{2}$/', (string) $seen['revealed']);
        self::assertFalse(OnePieceHiddenCards::for($activated->after, $other)->hides($card));

        foreach ([null, $owner, $other] as $viewer) {
            $moves = $applied->read()->served(new StepNames($viewer));
            $last = $moves[count($moves) - 1];
            self::assertSame([$card, 'outside', 'trash'], [$last['card'], $last['from']['zone'], $last['to']['zone']]);
            self::assertArrayNotHasKey('hidden', $last);
            foreach (array_slice($moves, 0, -1) as $discarded) {
                self::assertSame('hand', $discarded['from']['zone']);
                self::assertArrayNotHasKey('hidden', $discarded);
                self::assertSame($other === $viewer, isset($discarded['revealed']), 'revealed to the other seat only');
            }
        }
    }

    /** D3: the card played from no zone is public before and after — every reader gets it by identity. */
    public function test_the_card_played_from_no_zone_is_public(): void
    {
        $rank = self::ranks(self::TEACH, self::ROBIN, 2, 30)[30];
        $card = $rank->before->resolution->outside[0]->id;
        foreach ([null, 0, 1] as $viewer) {
            $move = $rank->read()->served(new StepNames($viewer))[0];
            self::assertSame([$card, 'outside', 'character'], [$move['card'], $move['from']['zone'],
                $move['to']['zone']]);
            self::assertArrayNotHasKey('hidden', $move);
            self::assertArrayNotHasKey('revealed', $move);
        }
        self::assertNotNull($rank->after->battle);
        self::assertSame('choice', $rank->after->pending?->kind->value);
    }

    /** A rank read twice gives the same bytes to every reader. */
    public function test_a_reading_is_pure(): void
    {
        $rank = self::ranks(self::KOALA, self::ROBIN, 2, 24)[24];
        $again = self::ranks(self::KOALA, self::ROBIN, 2, 24)[24];
        foreach ([null, 0, 1] as $viewer) {
            self::assertSame(
                json_encode($rank->read()->served(new StepNames($viewer))),
                json_encode($again->read()->served(new StepNames($viewer))),
            );
        }
    }

    /**
     * The rank that asks the `[Déclenchement]` of `$card`, and the fact that activates it.
     *
     * @param array<int, DraftRank> $ranks
     *
     * @return array{DraftRank, DraftRank}
     */
    private static function chain(array $ranks, string $card): array
    {
        [$asked, $activated] = [null, null];
        foreach ($ranks as $rank) {
            if ([$card] === $rank->after->pending?->about && 'trigger' === $rank->after->pending->kind->value) {
                $asked = $rank;
            }
            if ('respond_to_trigger' === $rank->fact?->kind && TriggerApplier::ACTIVATE === $rank->fact->option
                && in_array(
                    $card,
                    array_map(static fn ($one): string => $one->id, $rank->after->resolution->outside),
                    true,
                )) {
                $activated = $rank;
            }
        }
        self::assertNotNull($asked);
        self::assertNotNull($activated);

        return [$asked, $activated];
    }

    /**
     * @param list<array<string, mixed>> $moves
     *
     * @return list<string> every card a list of moves names
     */
    private static function named(array $moves): array
    {
        $names = [];
        foreach ($moves as $move) {
            foreach (['card', 'revealed'] as $key) {
                if (isset($move[$key]) && is_string($move[$key])) {
                    $names[] = $move[$key];
                }
            }
        }

        return $names;
    }

    /** @return array<int, DraftRank> the ranks of the game up to `$index`, by their index */
    private static function ranks(string $first, string $second, int $seed, int $index): array
    {
        $texts = new ArtefactFiles();
        $power = Readers::of(new TrackedCorpus(), $texts)->power;
        $ranks = [];
        foreach (DraftRanks::game($first, $second, $seed) as $at => [$before, $after, $fact]) {
            $ranks[$at + 1] = new DraftRank(
                sprintf('%s / %s #%d, rank %d', $first, $second, $seed, $at + 1),
                $before,
                $after,
                $fact,
                $power,
                $texts,
            );
            if ($index === $at + 1) {
                return $ranks;
            }
        }
        self::fail(sprintf('%s / %s #%d has no rank %d', $first, $second, $seed, $index));
    }
}
