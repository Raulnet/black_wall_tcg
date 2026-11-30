<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\Fact\FactLog;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalEntry;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\EffectSteps;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMove;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoveKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\UncategorisedTexts;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.19 — the effect that opens and resolves (`EffectSteps`): its card, its window, its outcome, as a pure
 * function of two states and the fact, on the RANKS of real games as a session writes them (`DraftRanks`).
 *
 * - what the seventy games of `make onepiece-draft-measure` open is `EffectStepsSurvey`'s, played game by game by
 *   `SeventyGamesTest` (task-240, ADR 0468);
 * - the three windows the seventy games never open, on arranged boards of the Draft: `[On Block]` (`OP05-036`),
 *   `[End of Your Turn]` (`OP14-023`, `OP02-029`, with a bonus of this turn that falls after them), « at the end of a
 *   battle » (`ST08-013`); an effect the engine skips (`OP12-081` with its category taken out, `UncategorisedTexts`).
 */
final class EffectStepsTest extends TestCase
{
    public function test_an_on_block_effect_is_served_at_the_rank_it_opens(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $blocker] = FieldGames::place($game, 1, 'OP05-036');
        [$game] = FieldGames::place($game, 0, 'OP17-074');
        $game = PlayGames::answer($game, 'declare_attack:s0-c00');
        $game = PlayGames::answer($game, 'attack_target:s1-c00');
        for ($steps = 0; RequestKind::Block !== PlayGames::kind($game); ++$steps) {
            self::assertLessThan(10, $steps, 'the block is asked');
            $game = PlayGames::answer($game, 'decline_effect');
        }
        $game = PlayGames::effectAnswers(PlayGames::answer($game, 'block:' . $blocker));

        [$before, $after, $fact, $moves] = self::first($game->log, 'on_block');
        $effect = EffectStepsSurvey::effectOf($moves, 'on_block');
        self::assertSame(['kind' => 'effect', 'seat' => 1, 'card' => $blocker, 'effect' => $effect['effect'],
            'window' => 'on_block', 'outcome' => $effect['outcome']], $effect);
        self::assertSame(EffectStepsSurvey::expected($before, $after, $fact, $effect), $effect);
    }

    /**
     * The End phase (6.6.1): the two `[End of Your Turn]` of the active seat, in the order its player gave them, then
     * the bonus « this turn » that falls — served in that order across the ranks of the phase, each effect with its
     * line, the `expire` after the last of them.
     */
    public function test_the_end_phase_serves_its_end_of_your_turn_effects_then_the_duration_that_falls(): void
    {
        $board = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $first] = FieldGames::place($board, 0, 'OP02-049');
        [$game, $second] = FieldGames::place($game, 0, 'EB01-022');
        $bonus = new ActiveEffect(
            0,
            new Modification(ModifiedValue::Power, $second, 't0', 1000),
            [$second],
            EffectDuration::ThisTurn,
        );
        $game = new LiveGame(StateEffects::replaced($game->state, $game->state->effects->with($bonus)));
        $game = PlayGames::answer($game, 'end_main_phase');
        for ($answers = 0; 0 === $game->state->activeSeat; ++$answers) {
            self::assertLessThan(20, $answers);
            $ids = PlayGames::ids($game);
            $order = 'resolve_first:' . $first . '=0';
            $game = PlayGames::answer($game, in_array($order, $ids, true) ? $order : $ids[0]);
        }

        $power = self::power();
        $served = [];
        $lines = [];
        foreach (DraftRanks::of($game->log) as [$before, $after, $fact]) {
            $moves = StepMoves::of($before, $after, $fact, $power);
            foreach ($moves->served(new StepNames(null)) as $move) {
                if ('effect' === $move['kind'] && 'end_of_your_turn' === $move['window'] && null !== $move['outcome']
                    || 'expire' === $move['kind'] && 0 === $move['seat']) {
                    $served[] = $move['kind'] . ':' . ($move['card'] ?? implode(',', $move['cards']));
                }
            }
            $lines = [...$lines, ...EffectStepsSurvey::effectLines(
                RankLines::of(1, $before, $moves, $fact, EffectStepsSurvey::NAMES, $after),
                'end_of_your_turn',
            )];
        }
        self::assertSame(['effect:' . $first, 'effect:' . $second, 'expire:' . $second], $served);
        self::assertSame(['OP02-049', 'EB01-022'], array_map(
            static fn (JournalEntry $line): string => (string) $line->params['number'],
            $lines,
        ));
        self::assertSame(['X: [End of Your Turn]', 'X : [Fin de votre tour]'], EffectStepsSurvey::texts($lines[0]));
    }

    /** « At the end of a battle in which this Character battles … » (`ST08-013`), its window served. */
    public function test_an_effect_at_the_end_of_a_battle_is_served(): void
    {
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);
        $game = BattleGames::withoutCounters($game, 1 - $attacker);
        [$game, $bentham] = FieldGames::place($game, $attacker, 'ST08-013');
        $game = BattleGames::donGivenTo($game, $attacker, $bentham, 1);
        $big = $game->state->seat(1 - $attacker)->zone(ZoneKind::Deck)->cards[0]->id;
        $game = PlayGames::arranged($game, 1 - $attacker, static function (array $data): array {
            $card = array_shift($data['zones']['deck']);
            $data['zones']['character'][] = ['id' => $card['id'], 'card' => 'OP01-092', 'arrived' => 0,
                'state' => Orientation::Rested->value];

            return $data;
        });
        $ended = BattleGames::attack($game, $bentham, $big);
        $done = PlayGames::effectAnswers(PlayGames::answer($ended, 'apply_effect'));

        [$before, $after, $fact, $moves] = self::first($done->log, 'at_end_of_battle');
        $effect = EffectStepsSurvey::effectOf($moves, 'at_end_of_battle');
        self::assertSame([$attacker, $bentham], [$effect['seat'], $effect['card']]);
        self::assertSame(EffectStepsSurvey::expected($before, $after, $fact, $effect), $effect);
    }

    /** An effect the engine skips is served with its outcome, its cause and what it misses, and its line says so. */
    public function test_an_effect_the_engine_skips_is_served_with_its_cause_and_its_line(): void
    {
        $uncategorised = DraftRules::referee(SetupGames::corpus(), new UncategorisedTexts('OP12-081', 't1'));
        $board = ResolveGames::atTurnFive(ResolveGames::KOALA, ResolveGames::ROBIN);
        [$game, $sanji] = ResolveGames::inHand($board, 0, 'OP17-082');
        $done = ResolveGames::play($game, $sanji, $uncategorised);

        [$found, $power] = [null, self::power()];
        foreach (DraftRanks::of($done->log, $uncategorised) as [$before, $after, $fact]) {
            $moves = StepMoves::of($before, $after, $fact, $power);
            foreach ($moves->served(new StepNames(null)) as $move) {
                if ('effect' === $move['kind'] && 'skipped' === $move['outcome']) {
                    $found ??= [$before, $after, $fact, $moves, $move];
                }
            }
        }
        self::assertNotNull($found, 'a skipped effect');
        [$before, $after, $fact, $moves, $move] = $found;
        self::assertSame(['ast', 'effet en jeu dont la catégorie n\'est pas lue'], [$move['cause'], $move['missing']]);
        $lines = EffectStepsSurvey::effectLines(RankLines::of(1, $before, $moves, $fact, EffectStepsSurvey::NAMES, $after), $move['window']);
        self::assertSame('effect.skipped', $lines[0]->key);
        $label = EffectStepsSurvey::SEEN[$move['window']];
        self::assertSame([
            'X: ' . $label[0] . ' — effect not executed by the engine',
            'X : ' . $label[1] . ' — effet non exécuté par le moteur',
        ], EffectStepsSurvey::texts($lines[0]));
    }

    /**
     * The order in a rank (`EffectSteps#ordre`): an effect of a card that ARRIVES follows its arrival (« [Jouée] after
     * its arrival »), every other one comes first — after a `phase` End, before the `expire` and a departure.
     */
    public function test_an_effect_follows_its_card_s_arrival_and_precedes_everything_else(): void
    {
        $state = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO)->state;
        $effect = static fn (string $card, string $window): StepMove => StepMove::effect(['seat' => 0, 'card' => $card,
            'effect' => 't0', 'window' => $window, 'outcome' => EffectOutcome::EXECUTED], $state);
        $move = static fn (string $card, string $from, string $to): StepMove => StepMove::card(
            $card,
            ['seat' => 0, 'zone' => $from],
            ['seat' => 0, 'zone' => $to],
            false,
            $state,
            $state,
        );
        $moves = [
            StepMove::plain(StepMoveKind::Phase, ['phase' => 'end']),
            $move('s0-c07', 'character', 'trash'),
            $move('s0-c05', 'hand', 'character'),
            StepMove::plain(StepMoveKind::Expire, ['seat' => 0, 'cards' => ['s0-c06']]),
        ];
        $placed = EffectSteps::placed($moves, [$effect('s0-c05', 'on_play'), $effect('s0-c07', 'on_ko')]);

        self::assertSame(
            ['phase', 'effect:s0-c07', 'move:s0-c07', 'move:s0-c05', 'effect:s0-c05', 'expire'],
            array_map(static fn (StepMove $one): string => $one->kind->value . match ($one->kind) {
                StepMoveKind::Effect => ':' . $one->fields['card'],
                StepMoveKind::Move => ':' . $one->card,
                default => '',
            }, $placed),
        );
    }

    /** @return array{GameState, GameState, StepFact|null, StepMoves} the first rank of `$log` serving `$window` */
    private static function first(FactLog $log, string $window, ?Referee $referee = null): array
    {
        $power = self::power();
        foreach (DraftRanks::of($log, $referee) as [$before, $after, $fact]) {
            $moves = StepMoves::of($before, $after, $fact, $power);
            foreach ($moves->moves as $move) {
                if ('effect' === $move->kind->value && $window === $move->fields['window']) {
                    return [$before, $after, $fact, $moves];
                }
            }
        }
        self::fail('no rank serves ' . $window);
    }

    /** The engine's reader of a power, which the Damage step's `clash` reads (`StepMoves#puissance`), built afresh. */
    private static function power(): CurrentPower
    {
        return Readers::of(new TrackedCorpus(), new ArtefactFiles())->power;
    }
}
