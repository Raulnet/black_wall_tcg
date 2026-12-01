<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Effect\CountedValues;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffects;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\EffectResolution;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalEntry;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.21 — the values and the states an effect poses (`EffectValues`, `OncePerTurnMarks`, `EffectValueLines`)
 * and every duration that falls (`expire`), the engine's artefacts read. What the seventy games of
 * `make onepiece-draft-measure` pose is `EffectValuesSurvey`'s, played game by game by `SeventyGamesTest` (task-240,
 * ADR 0468); here, on the state of a real rank changed as the engine writes it:
 *
 * - what no game plays — a base set, a Count, `can`, a cost in a hand, a duration that falls at the Refresh;
 * - the `[Once Per Turn]` used, hidden with its card;
 * - the routes of a DON!! no game plays (one-piece E5/4.22) — returned, rested, the opponent's.
 */
final class EffectValuesTest extends TestCase
{
    private const array NAMES = ['Player 1', 'Player 2'];
    /** What no game plays: a base set, a Count of power, `can`, a cost in a hand — on a real rank arranged. */
    public function test_the_forms_no_game_plays_on_a_real_rank_arranged(): void
    {
        [$before, $after, $card, $seat] = self::base();
        $set = self::posing($before, $after, new ActiveEffect($seat, new Modification(
            ModifiedValue::BasePower,
            $card,
            't9',
            0,
        ), [$card], EffectDuration::ThisTurn));
        [$move] = self::said($before, $set, 'power');
        $expected = ['kind' => 'power', 'seat' => $seat, 'card' => $card, 'set' => 0, 'until' => 'this_turn'];
        self::assertSame($expected, $move);
        $line = self::line($before, $set, 'effect.power_set');
        $until = ' until the end of the turn';
        $jusqua = ' jusqu\'à la fin du tour';
        self::assertSame(['X: power becomes 0' . $until, 'X : la puissance devient 0' . $jusqua], $line);

        $cost = self::posing($before, $after, new ActiveEffect($seat, new Modification(
            ModifiedValue::BaseCost,
            $card,
            't9',
            5,
        ), [$card], EffectDuration::ThisTurn));
        $cost = self::line($before, $cost, 'effect.cost_set');
        self::assertSame(['X: cost becomes 5' . $until, 'X : le coût devient 5' . $jusqua], $cost);

        $can = self::posing($before, $after, new ActiveEffect($seat, new Modification(
            ModifiedValue::Can,
            $card,
            't9',
            keyword: 'attack',
        ), [$card], EffectDuration::ThisTurn));
        [$mark] = self::said($before, $can, 'mark');
        self::assertSame(['kind' => 'mark', 'seat' => $seat, 'cards' => [['card' => $card]], 'modifies' => 'can',
            'name' => 'attack', 'until' => 'this_turn'], $mark);

        $counted = self::posing($before, $after, new ActiveEffect($seat, new Modification(
            ModifiedValue::Power,
            $card,
            't9',
            count: 't9.i0.count',
        ), [$card], EffectDuration::ThisTurn));
        $counts = new class () implements CountedValues {
            public function of(GameState $state, Modification $modification): int
            {
                return 3000;
            }
        };
        $moves = StepMoves::of($before, $counted, null, new CurrentPower(self::corpus(), counts: $counts), null);
        self::assertTrue($moves->partial, 'without the artefacts, the rank of an effect is partial (E5/4.20)');
        $moves = StepMoves::of(
            $before,
            $counted,
            null,
            new CurrentPower(self::corpus(), counts: $counts),
            new ArtefactFiles(),
        );
        $power = array_values(array_filter($moves->served(new StepNames(null)), static fn (array $move): bool
            => 'power' === $move['kind']));
        self::assertSame(3000, $power[count($power) - 1]['amount'], 'a Count of power, by its value now (1.3.6)');

        $hand = $after->seat($seat)->zone(ZoneKind::Hand)->ids()[0];
        $inHand = self::posing($before, $after, new ActiveEffect($seat, new Modification(
            ModifiedValue::Cost,
            $card,
            't9',
            -1,
        ), [$hand], EffectDuration::ThisTurn));
        $moves = StepMoves::of($before, $inHand, null, self::power(), new ArtefactFiles());
        self::assertFalse($moves->partial);
        $theirs = EffectValuesSurvey::posed($moves, 1 - $seat);
        self::assertTrue($theirs[count($theirs) - 1]['hidden'] ?? false, 'a cost in a hand, by its place');
        self::assertMatchesRegularExpression('/-hand-\d\d$/', (string) $theirs[count($theirs) - 1]['card']);
        $keys = array_map(static fn (JournalEntry $line): string => $line->key, RankLines::of(
            1,
            $before,
            $moves,
            null,
            self::NAMES,
            $inHand,
        ));
        self::assertNotContains('effect.cost', $keys, 'a card hidden to a seat is named in no line');
    }

    /**
     * E5/4.21.1 — the two durations no game writes a line of, their label naming its seat: the effect's for « your
     * next turn » (6.2.1), the owner of the card for its next Refresh Phase (6.2.4) — on a real rank arranged.
     */
    public function test_the_durations_no_game_writes_name_their_seat_on_a_real_rank_arranged(): void
    {
        [$before, $after, $card, $seat] = self::base();
        $named = self::NAMES[$seat];
        $next = self::posing($before, $after, new ActiveEffect($seat, new Modification(
            ModifiedValue::Power,
            $card,
            't9',
            1000,
        ), [$card], EffectDuration::UntilStartOfYourNextTurn));
        self::assertSame([
            sprintf('X: +1000 power until the start of %s\'s next turn', $named),
            sprintf('X : +1000 de puissance jusqu\'au début du prochain tour de %s', $named),
        ], self::line($before, $next, 'effect.power'));

        $theirs = sprintf('s%d-c00', 1 - $seat);
        $refresh = self::posing($before, $after, new ActiveEffect($seat, new Modification(
            ModifiedValue::Cannot,
            $card,
            't9',
            keyword: 'set_active',
        ), [$theirs], EffectDuration::NextRefreshPhase));
        $owner = self::NAMES[1 - $seat];
        self::assertSame([
            sprintf('X cannot become active during %s\'s next Refresh Phase', $owner),
            sprintf('X ne peut pas être redressé lors de la prochaine phase de Recharge de %s', $owner),
        ], self::line($before, $refresh, 'effect.cannot'));
    }

    /**
     * E5/4.21.2 (ADR 0488 point 2, ADR 0300 reading A) — « … your opponent's next turn » and « … next End Phase »
     * posed during the turn of the seat they name end at the end of THIS turn, and the line says so; posed during the
     * turn of the effect's seat, they end at the end of the next one, the label the printed duration's — on a real
     * rank arranged, its active seat's Leader.
     */
    public function test_a_duration_of_the_opponents_next_turn_writes_when_it_ends(): void
    {
        [$before, $after, $card, $active] = self::base();
        $posed = static fn (int $seat, EffectDuration $until): GameState => self::posing(
            $before,
            $after,
            new ActiveEffect($seat, new Modification(ModifiedValue::Power, $card, 't9', 1000), [$card], $until),
        );
        self::assertSame(
            ['X: +1000 power until the end of the turn', 'X : +1000 de puissance jusqu\'à la fin du tour'],
            self::line($before, $posed(1 - $active, EffectDuration::UntilEndOfOpponentsNextTurn), 'effect.power'),
        );
        self::assertSame([
            'X: +1000 power until the end of the End Phase',
            'X : +1000 de puissance jusqu\'à la fin de la phase de Fin',
        ], self::line($before, $posed(1 - $active, EffectDuration::UntilEndOfOpponentsNextEndPhase), 'effect.power'));
        $named = self::NAMES[1 - $active];
        self::assertSame([
            sprintf('X: +1000 power until the end of %s\'s next turn', $named),
            sprintf('X : +1000 de puissance jusqu\'à la fin du prochain tour de %s', $named),
        ], self::line($before, $posed($active, EffectDuration::UntilEndOfOpponentsNextTurn), 'effect.power'));
        self::assertSame([
            sprintf('X: +1000 power until the end of %s\'s next End Phase', $named),
            sprintf('X : +1000 de puissance jusqu\'à la fin de la prochaine phase de Fin de %s', $named),
        ], self::line($before, $posed($active, EffectDuration::UntilEndOfOpponentsNextEndPhase), 'effect.power'));
        $moves = StepMoves::of(
            $before,
            $posed(1 - $active, EffectDuration::UntilEndOfOpponentsNextTurn),
            null,
            self::power(),
            new ArtefactFiles(),
        );
        $served = array_values(array_filter($moves->served(new StepNames(null)), static fn (array $move): bool
            => 'power' === $move['kind'] && $card === $move['card']));
        self::assertNotSame([], $served);
        self::assertSame('until_end_of_opponents_next_turn', $served[count($served) - 1]['until'], 'the move keeps it');
    }

    /** 6.2.1 and 6.2.4: the durations that fall at the Refresh, on a real start of a turn arranged. */
    public function test_the_durations_of_the_refresh_phase_serve_their_expire_in_the_order_of_the_rule(): void
    {
        [$before, $after] = self::turn();
        $active = (int) $after->activeSeat;
        $leader = sprintf('s%d-c00', $active);
        $until = new ActiveEffect(
            $active,
            new Modification(ModifiedValue::Power, $leader, 't9', 1000),
            [$leader],
            EffectDuration::UntilStartOfYourNextTurn,
        );
        $rest = new Modification(ModifiedValue::Cannot, $leader, 't8', keyword: 'rest');
        $refresh = new ActiveEffect(1 - $active, $rest, [$leader], EffectDuration::NextRefreshPhase);
        $was = StateEffects::replaced($before, new ActiveEffects([...$before->effects->effects, $until, $refresh]));
        $moves = StepMoves::of($was, $after, null, self::power(), new ArtefactFiles());

        self::assertFalse($moves->partial);
        $served = $moves->served(new StepNames(null));
        $kinds = array_column($served, 'kind');
        $expires = array_values(array_filter($served, static fn (array $move): bool => 'expire' === $move['kind']));
        self::assertSame([
            ['kind' => 'expire', 'seat' => $active, 'cards' => [$leader], 'modifies' => 'power'],
            ['kind' => 'expire', 'seat' => 1 - $active, 'cards' => [$leader], 'modifies' => 'cannot'],
        ], array_slice($expires, -2));
        $refreshAt = array_search('turn_start', $kinds, true);
        self::assertLessThan(array_search($expires[count($expires) - 2], $served, true), $refreshAt);
    }

    /**
     * 10.2.13 — an `[Once Per Turn]` used, hidden with its card. Served beside its effect in every rank of the seventy
     * games: `EffectValuesSurvey`'s.
     */
    public function test_an_once_per_turn_used_is_hidden_with_its_card(): void
    {
        [$before, $after] = self::turn();
        $hand = $after->seat(1)->zone(ZoneKind::Hand)->ids()[0];
        $used = StateResolution::replaced($after, new EffectResolution(
            $after->resolution->queue,
            $after->resolution->current,
            $after->resolution->outcomes,
            $after->resolution->outside,
            [...$after->resolution->activated, ['card' => $hand, 'effect' => 't0']],
        ));
        $mark = static fn (?int $viewer): array => array_values(array_filter(
            StepMoves::of($before, $used, null, self::power(), new ArtefactFiles())->served(new StepNames($viewer)),
            static fn (array $move): bool => 'mark' === $move['kind'],
        ));
        self::assertCount(1, $mark(1));
        self::assertSame([], $mark(0), 'the other seat does not see the card');
    }

    /** E5/4.22 — what no game plays, on the opponent's DON!! of a real rank arranged: returned, rested, given, readied. */
    public function test_the_routes_of_a_don_no_game_plays_on_a_real_rank_arranged(): void
    {
        [$before, $after] = self::firstDons();
        $other = 1 - (int) ($before->resolution->current?->effect->seat ?? $after->resolution->current?->effect->seat);
        $leader = sprintf('s%d-c00', $other);
        $was = self::donning($before, $other, [DonState::Active, DonState::Rested, DonState::Given], $leader);
        $returned = self::donning($after, $other, [DonState::Deck, DonState::Deck, DonState::Deck], $leader);
        self::assertSame([
            ['kind' => 'don', 'seat' => $other, 'count' => 1, 'from' => 'active', 'to' => 'don_deck', 'card' => null],
            ['kind' => 'don', 'seat' => $other, 'count' => 1, 'from' => 'rested', 'to' => 'don_deck', 'card' => null],
            ['kind' => 'don', 'seat' => $other, 'count' => 1, 'from' => 'given', 'to' => 'don_deck', 'card' => $leader],
        ], self::theirs($was, $returned, $other));
        $name = self::NAMES[$other];
        $return = [$name . ' return 1 DON!! to the DON!! deck', $name . ' renvoie 1 DON!! au deck DON!!'];
        self::assertSame($return, self::donLine($was, $returned, 'effect.don_return'));

        $was = self::donning($before, $other, [DonState::Active, DonState::Rested, DonState::Rested], $leader);
        $turned = self::donning($after, $other, [DonState::Rested, DonState::Given, DonState::Active], $leader);
        self::assertSame([
            ['kind' => 'don', 'seat' => $other, 'count' => 1, 'from' => 'active', 'to' => 'rested', 'card' => null],
            ['kind' => 'don', 'seat' => $other, 'count' => 1, 'from' => 'rested', 'to' => 'given', 'card' => $leader],
            ['kind' => 'don', 'seat' => $other, 'count' => 1, 'from' => 'rested', 'to' => 'active', 'card' => null],
        ], self::theirs($was, $turned, $other));
        $rest = [$name . ' rest 1 DON!!', $name . ' épuise 1 DON!!'];
        self::assertSame($rest, self::donLine($was, $turned, 'effect.don_rest'));

        $was = self::donning($before, $other, [DonState::Given], $leader);
        $moved = self::donning($after, $other, [DonState::Given], sprintf('s%d-c00', 1 - $other));
        $moves = StepMoves::of($was, $moved, null, self::power(), new ArtefactFiles());
        self::assertTrue($moves->partial, 'a DON!! that changes its holder is no route served');
    }

    /**
     * A real imposed rank said in full where an effect is at work, its Leader on the field: the base of the arranged
     * ranks — the state before, after, the card, its seat —, the first of the seventy games, played until it comes.
     *
     * @return array{GameState, GameState, string, int}
     */
    private static function base(): array
    {
        [$power, $texts] = [self::power(), new ArtefactFiles()];
        foreach (DraftRanks::all() as [, , $before, $after, $fact]) {
            $moves = StepMoves::of($before, $after, $fact, $power, $texts);
            if ($moves->partial || !EffectValuesSurvey::poses($moves)) {
                continue;
            }
            $seat = (int) $after->activeSeat;
            if (null === $fact && null === $after->battle && [] !== $after->seat($seat)->zone(ZoneKind::Hand)->ids()) {
                return [$before, $after, sprintf('s%d-c00', $seat), $seat];
            }
        }
        self::fail('No base rank.');
    }

    /**
     * The first real rank of the seventy games said in full where an effect moves a DON!!, played until it comes.
     *
     * @return array{GameState, GameState}
     */
    private static function firstDons(): array
    {
        [$power, $texts] = [self::power(), new ArtefactFiles()];
        foreach (DraftRanks::all() as [, , $before, $after, $fact]) {
            $moves = StepMoves::of($before, $after, $fact, $power, $texts);
            if (!$moves->partial && [] !== EffectValuesSurvey::dons($moves, null)) {
                return [$before, $after];
            }
        }
        self::fail('No rank moves a DON!!.');
    }

    /** `$after` with `$effect` posed at the end of its effects in progress. */
    private static function posing(GameState $before, GameState $after, ActiveEffect $effect): GameState
    {
        return StateEffects::replaced($after, $after->effects->with($effect));
    }

    /** @return list<array<string, mixed>> the moves of `$kind` the rank serves without a seat, the last one first */
    private static function said(GameState $before, GameState $after, string $kind): array
    {
        $moves = StepMoves::of($before, $after, null, self::power(), new ArtefactFiles());
        self::assertFalse($moves->partial, $kind);
        $served = array_values(array_filter(
            $moves->served(new StepNames(null)),
            static fn (array $move): bool => $kind === $move['kind'],
        ));

        return array_reverse($served);
    }

    /** @return list<string> the line `$key` of the rank, its card `X`, English then French */
    private static function line(GameState $before, GameState $after, string $key): array
    {
        $moves = StepMoves::of($before, $after, null, self::power(), new ArtefactFiles());
        foreach (RankLines::of(1, $before, $moves, null, self::NAMES, $after) as $line) {
            if ($key === $line->key) {
                return EffectValuesSurvey::texts(EffectValuesSurvey::first($line, false));
            }
        }
        self::fail('No line ' . $key);
    }

    /**
     * A real rank that ends a turn and starts the next, said in full, the next active seat's Leader on its field.
     *
     * @return array{GameState, GameState}
     */
    private static function turn(): array
    {
        foreach (DraftRanks::all() as [, , $before, $after, $fact]) {
            if (null === $fact && Phase::End === $before->phase && $after->turn === $before->turn + 1
                && Phase::Main === $after->phase && [] !== $after->seat(1)->zone(ZoneKind::Hand)->ids()
                && !StepMoves::of($before, $after, null, self::power(), new ArtefactFiles())->partial) {
                return [$before, $after];
            }
        }
        self::fail('No turn.');
    }

    /**
     * `$state`, the first DON!! of `$seat` set to `$states` — a given one to `$holder` —, the others as they are.
     *
     * @param list<DonState> $states
     */
    private static function donning(GameState $state, int $seat, array $states, string $holder): GameState
    {
        $dons = $state->seat($seat)->dons;
        foreach ($states as $index => $one) {
            $id = $dons[$index]->id;
            $dons[$index] = DonState::Given === $one ? new DonCard($id, $one, $holder) : new DonCard($id, $one);
        }

        return $state->withSeat($state->seat($seat)->withDons(array_values($dons)));
    }

    /** @return list<array<string, mixed>> the `don` moves of `$seat` the arranged rank serves, said in full */
    private static function theirs(GameState $before, GameState $after, int $seat): array
    {
        $moves = StepMoves::of($before, $after, null, self::power(), new ArtefactFiles());
        self::assertFalse($moves->partial);

        return array_values(array_filter(EffectValuesSurvey::dons($moves, null), static fn (array $move): bool
            => $seat === $move['seat']));
    }

    /** @return list<string> the first line `$key` of the arranged rank, English then French */
    private static function donLine(GameState $before, GameState $after, string $key): array
    {
        $moves = StepMoves::of($before, $after, null, self::power(), new ArtefactFiles());
        foreach (RankLines::of(1, $before, $moves, null, self::NAMES, $after) as $line) {
            if ($key === $line->key) {
                return EffectValuesSurvey::texts($line);
            }
        }
        self::fail('No line ' . $key);
    }

    /** The engine's reader of a power, built afresh. */
    private static function power(): CurrentPower
    {
        return Readers::of(self::corpus(), new ArtefactFiles())->power;
    }

    private static function corpus(): TrackedCorpus
    {
        return SetupGames::corpus(); // the one corpus of the suite: a second copy weighs on its memory
    }
}
