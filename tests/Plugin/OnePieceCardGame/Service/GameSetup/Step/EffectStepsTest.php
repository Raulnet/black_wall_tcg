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
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalText;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceHiddenCards;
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
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;

/**
 * One-piece E5/4.19 — the effect that opens and resolves (`EffectSteps`): its card, its window, its outcome, as a pure
 * function of two states and the fact, on the RANKS of real games as a session writes them (`DraftRanks`).
 *
 * - every window the seventy games of `make onepiece-draft-measure` open, read on the first rank that serves it: the
 *   `effect` move as the state wrote its outcome, its line in English and in French; an effect of a card hidden from
 *   the other seat, not served to it;
 * - the three windows the seventy games never open, on arranged boards of the Draft: `[On Block]` (`OP05-036`),
 *   `[End of Your Turn]` (`OP14-023`, `OP02-029`, with a bonus of this turn that falls after them), « at the end of a
 *   battle » (`ST08-013`); an effect the engine skips (`OP12-081` with its category taken out, `UncategorisedTexts`).
 */
final class EffectStepsTest extends TestCase
{
    private const array NAMES = ['Player 1', 'Player 2'];
    private const string POOL = __DIR__
        . '/../../../../../../src/Plugin/OnePieceCardGame/Resources/translations/onepiece_journal+intl-icu.%s.yaml';

    /** The windows the seventy games open, and each label in English then French. */
    private const array SEEN = [
        'activate_main' => ['[Activate: Main]', '[Activation : Principale]'],
        'at_end_of_turn' => ['At the end of this turn', 'À la fin de ce tour'],
        'counter' => ['[Counter]', '[Contre]'],
        'main' => ['[Main]', '[Principale]'],
        'on_ko' => ['[On K.O.]', '[En cas de KO]'],
        'on_opponents_attack' => ["[On Your Opponent's Attack]", '[Attaque adverse]'],
        'on_play' => ['[On Play]', '[Jouée]'],
        'played_by_effect' => ['Played by an effect', 'Jouée par un effet'],
        'replacement' => ['Instead', 'À la place'],
        'trigger' => ['[Trigger]', '[Déclenchement]'],
        'when' => ['When…', 'Quand…'],
        'when_attacking' => ['[When Attacking]', '[En attaquant]'],
    ];

    /** @var array{firsts: array<string, list<mixed>>, hidden: list<list<mixed>>}|null the census, read once */
    private static ?array $census = null;

    private static ?CurrentPower $power = null;

    public function test_every_window_the_seventy_games_open_serves_its_effect_its_outcome_and_its_line(): void
    {
        $firsts = self::census()['firsts'];
        ksort($firsts);
        self::assertSame(array_keys(self::SEEN), array_keys($firsts));
        foreach ($firsts as $window => [$before, $after, $fact, $moves]) {
            $effect = self::effectOf($moves, $window);
            self::assertSame(self::expected($before, $after, $fact, $effect), $effect, $window);
            $lines = self::effectLines(RankLines::of(40, $before, $moves, $fact, self::NAMES, $after), $window);
            if (EffectOutcome::EXECUTED !== $effect['outcome']) {
                self::assertSame([], $lines, $window . ': not resolved, no line');
                continue;
            }
            $executed = array_filter($moves->served(new StepNames(null)), static fn (array $move): bool => 'effect'
                === $move['kind'] && $window === $move['window'] && EffectOutcome::EXECUTED === $move['outcome']);
            self::assertCount(count($executed), $lines, $window . ': one line per effect executed');
            self::assertSame((int) $effect['seat'], $lines[0]->seat);
            [$english, $french] = self::SEEN[$window];
            self::assertSame(['X: ' . $english, 'X : ' . $french], self::texts($lines[0]), $window);
        }
    }

    /** A `[Jouée]` whose card a seat no longer sees at the end of its rank: not served to it, served to the others. */
    public function test_an_effect_of_a_card_hidden_from_the_other_seat_is_not_served_to_it(): void
    {
        $hidden = self::census()['hidden'];
        self::assertNotSame([], $hidden, 'the demonstration lists, seeds 2, 3 and 7');
        foreach ($hidden as [, $after, , $moves]) {
            $effects = array_filter($moves->moves, static fn (StepMove $move): bool => self::hidden($after, $move));
            self::assertNotSame([], $effects);
            foreach ($effects as $effect) {
                [$seat, $card] = [(int) $effect->fields['seat'], (string) $effect->fields['card']];
                $for = static fn (?int $viewer): array => array_values(array_filter(
                    $moves->served(new StepNames($viewer)),
                    static fn (array $move): bool => 'effect' === $move['kind'] && $card === $move['card'],
                ));
                self::assertNotSame([], $for(null));
                self::assertSame($for(null), $for($seat), 'its owner sees it');
                self::assertSame([], $for(1 - $seat), 'the masking of `resolution`: not named, not served');
            }
        }
    }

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
        $effect = self::effectOf($moves, 'on_block');
        self::assertSame(['kind' => 'effect', 'seat' => 1, 'card' => $blocker, 'effect' => $effect['effect'],
            'window' => 'on_block', 'outcome' => $effect['outcome']], $effect);
        self::assertSame(self::expected($before, $after, $fact, $effect), $effect);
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

        $served = [];
        $lines = [];
        foreach (DraftRanks::of($game->log) as [$before, $after, $fact]) {
            $moves = StepMoves::of($before, $after, $fact, self::power());
            foreach ($moves->served(new StepNames(null)) as $move) {
                if ('effect' === $move['kind'] && 'end_of_your_turn' === $move['window'] && null !== $move['outcome']
                    || 'expire' === $move['kind'] && 0 === $move['seat']) {
                    $served[] = $move['kind'] . ':' . ($move['card'] ?? implode(',', $move['cards']));
                }
            }
            $lines = [...$lines, ...self::effectLines(
                RankLines::of(1, $before, $moves, $fact, self::NAMES, $after),
                'end_of_your_turn',
            )];
        }
        self::assertSame(['effect:' . $first, 'effect:' . $second, 'expire:' . $second], $served);
        self::assertSame(['OP02-049', 'EB01-022'], array_map(
            static fn (JournalEntry $line): string => (string) $line->params['number'],
            $lines,
        ));
        self::assertSame(['X: [End of Your Turn]', 'X : [Fin de votre tour]'], self::texts($lines[0]));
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
        $effect = self::effectOf($moves, 'at_end_of_battle');
        self::assertSame([$attacker, $bentham], [$effect['seat'], $effect['card']]);
        self::assertSame(self::expected($before, $after, $fact, $effect), $effect);
    }

    /** An effect the engine skips is served with its outcome, its cause and what it misses, and its line says so. */
    public function test_an_effect_the_engine_skips_is_served_with_its_cause_and_its_line(): void
    {
        $uncategorised = DraftRules::referee(SetupGames::corpus(), new UncategorisedTexts('OP12-081', 't1'));
        $board = ResolveGames::atTurnFive(ResolveGames::KOALA, ResolveGames::ROBIN);
        [$game, $sanji] = ResolveGames::inHand($board, 0, 'OP17-082');
        $done = ResolveGames::play($game, $sanji, $uncategorised);

        $found = null;
        foreach (DraftRanks::of($done->log, $uncategorised) as [$before, $after, $fact]) {
            $moves = StepMoves::of($before, $after, $fact, self::power());
            foreach ($moves->served(new StepNames(null)) as $move) {
                if ('effect' === $move['kind'] && 'skipped' === $move['outcome']) {
                    $found ??= [$before, $after, $fact, $moves, $move];
                }
            }
        }
        self::assertNotNull($found, 'a skipped effect');
        [$before, $after, $fact, $moves, $move] = $found;
        self::assertSame(['ast', 'effet en jeu dont la catégorie n\'est pas lue'], [$move['cause'], $move['missing']]);
        $lines = self::effectLines(RankLines::of(1, $before, $moves, $fact, self::NAMES, $after), $move['window']);
        self::assertSame('effect.skipped', $lines[0]->key);
        $label = self::SEEN[$move['window']];
        self::assertSame([
            'X: ' . $label[0] . ' — effect not executed by the engine',
            'X : ' . $label[1] . ' — effet non exécuté par le moteur',
        ], self::texts($lines[0]));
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

    /** Read twice, the same bytes for every reader, on every rank of the census that serves an effect. */
    public function test_the_effect_moves_are_pure(): void
    {
        foreach (self::census()['firsts'] as [$before, $after, $fact]) {
            foreach ([null, 0, 1] as $viewer) {
                $again = [GameState::fromArray($before->toArray()), GameState::fromArray($after->toArray()), $fact];
                self::assertSame(
                    json_encode(StepMoves::of($before, $after, $fact, self::power())->served(new StepNames($viewer))),
                    json_encode(StepMoves::of(...[...$again, self::power()])->served(new StepNames($viewer))),
                );
            }
        }
    }

    /**
     * What the state says of `$effect`: the outcome NEW to the rank (`EffectSteps#neuves`), or null for the effect
     * `current` that waits for its cost.
     *
     * @param array<string, mixed> $effect
     *
     * @return array<string, mixed>
     */
    private static function expected(GameState $before, GameState $after, ?StepFact $fact, array $effect): array
    {
        $outcomes = $after->resolution->outcomes;
        $new = null === $fact ? array_slice($outcomes, count($before->resolution->outcomes)) : $outcomes;
        foreach ($new as $outcome) {
            if ($outcome->card === $effect['card'] && $outcome->effect === $effect['effect']) {
                return ['kind' => 'effect', 'seat' => $outcome->seat, 'card' => $outcome->card,
                    'effect' => $outcome->effect, 'window' => $outcome->window, 'outcome' => $outcome->status,
                    ...EffectOutcome::SKIPPED === $outcome->status
                        ? ['cause' => $outcome->cause, 'missing' => $outcome->missing] : []];
            }
        }
        $current = $after->resolution->current?->effect;
        self::assertNotNull($current, 'an effect with no new outcome is the one resolving');

        return ['kind' => 'effect', 'seat' => $current->seat, 'card' => $current->card, 'effect' => $current->effect,
            'window' => $current->window, 'outcome' => null];
    }

    /** @return array<string, mixed> the first `effect` move of `$window` the rank serves without a seat */
    private static function effectOf(StepMoves $moves, string $window): array
    {
        foreach ($moves->served(new StepNames(null)) as $move) {
            if ('effect' === $move['kind'] && $window === $move['window']) {
                return $move;
            }
        }
        self::fail('no effect ' . $window);
    }

    /**
     * @param list<JournalEntry> $lines
     *
     * @return list<JournalEntry> the effect lines of `$window`
     */
    private static function effectLines(array $lines, string $window): array
    {
        return array_values(array_filter($lines, static fn (JournalEntry $line): bool => str_starts_with(
            $line->key,
            'effect.',
        ) && $window === $line->params['window']));
    }

    /** @return list<string> the line in English then in French, its card named `X` */
    private static function texts(JournalEntry $line): array
    {
        $named = new JournalEntry($line->sequence, $line->turn, $line->seat, $line->key, [...$line->params,
            'cardname' => 'X']);

        return array_map(static function (string $locale) use ($named): string {
            $translator = new Translator($locale);
            $translator->addLoader('yaml', new YamlFileLoader());
            foreach (['en', 'fr'] as $one) {
                $translator->addResource('yaml', sprintf(self::POOL, $one), $one, JournalText::DOMAIN . '+intl-icu');
            }

            return (string) (new JournalText($translator))->text($named);
        }, ['en', 'fr']);
    }

    /** @return array{GameState, GameState, StepFact|null, StepMoves} the first rank of `$log` serving `$window` */
    private static function first(FactLog $log, string $window, ?Referee $referee = null): array
    {
        foreach (DraftRanks::of($log, $referee) as [$before, $after, $fact]) {
            $moves = StepMoves::of($before, $after, $fact, self::power());
            foreach ($moves->moves as $move) {
                if ('effect' === $move->kind->value && $window === $move->fields['window']) {
                    return [$before, $after, $fact, $moves];
                }
            }
        }
        self::fail('no rank serves ' . $window);
    }

    /**
     * One pass over the ranks of the seventy games: for each window, the first rank serving an `executed` effect of
     * it (any outcome when it has none), and the ranks serving an effect of a card hidden from the other seat.
     *
     * @return array{firsts: array<string, list<mixed>>, hidden: list<list<mixed>>} a rank: before, after, fact, moves
     */
    private static function census(): array
    {
        if (null !== self::$census) {
            return self::$census;
        }
        [$firsts, $executed, $hidden] = [[], [], []];
        foreach (DraftRanks::all() as [, , $before, $after, $fact]) {
            $moves = StepMoves::of($before, $after, $fact, self::power());
            foreach ($moves->moves as $move) {
                if ('effect' !== $move->kind->value) {
                    continue;
                }
                $window = (string) $move->fields['window'];
                $isExecuted = EffectOutcome::EXECUTED === $move->fields['outcome'];
                if (!isset($firsts[$window]) || ($isExecuted && !isset($executed[$window]))) {
                    $firsts[$window] = [$before, $after, $fact, $moves];
                    $executed[$window] = $isExecuted ? true : null;
                }
                if (self::hidden($after, $move)) {
                    $hidden[] = [$before, $after, $fact, $moves];
                }
            }
        }

        return self::$census = ['firsts' => $firsts, 'hidden' => $hidden];
    }

    /** Whether `$move` is an `effect` of a card the other seat does not see in `$after`. */
    private static function hidden(GameState $after, StepMove $move): bool
    {
        return StepMoveKind::Effect === $move->kind
            && OnePieceHiddenCards::for($after, 1 - (int) $move->fields['seat'])->hides((string) $move->fields['card']);
    }

    /** The engine's reader of a power, which the Damage step's `clash` reads (`StepMoves#puissance`). */
    private static function power(): CurrentPower
    {
        return self::$power ??= Readers::of(new TrackedCorpus(), new ArtefactFiles())->power;
    }
}
