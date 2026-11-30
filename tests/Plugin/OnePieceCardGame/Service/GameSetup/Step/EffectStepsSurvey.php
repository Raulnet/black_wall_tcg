<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalEntry;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalText;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceHiddenCards;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMove;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoveKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use PHPUnit\Framework\Assert;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;

/**
 * One-piece E5/4.19 — the effect that opens and resolves (`EffectSteps`), on the ranks of a game of the protocol
 * (`EffectStepsTest` keeps the windows no game opens):
 *
 * - every window the game opens, read on the first rank of the game that serves it (an `executed` effect of it, any
 *   outcome when it has none): the `effect` move as the state wrote its outcome, its line in English and in French, the
 *   moves read twice the same bytes for every reader;
 * - an effect of a card hidden from the other seat, not served to it.
 *
 * Over the seventy games: the twelve windows of `SEEN`, no other, and at least one effect of a hidden card.
 */
final class EffectStepsSurvey implements DraftSurvey
{
    public const array NAMES = ['Player 1', 'Player 2'];

    /** The windows the seventy games open, and each label in English then French. */
    public const array SEEN = [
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

    private const string POOL = __DIR__
        . '/../../../../../../src/Plugin/OnePieceCardGame/Resources/translations/onepiece_journal+intl-icu.%s.yaml';

    /** @var array<string, DraftRank> the first rank of the game serving each window */
    private array $firsts = [];

    /** @var array<string, true> the windows whose first rank serves an `executed` effect */
    private array $executed = [];

    private int $hidden = 0;

    public function rank(DraftRank $rank): void
    {
        $moves = $rank->plain();
        foreach ($moves->moves as $move) {
            if ('effect' !== $move->kind->value) {
                continue;
            }
            $window = (string) $move->fields['window'];
            $isExecuted = EffectOutcome::EXECUTED === $move->fields['outcome'];
            if (!isset($this->firsts[$window]) || ($isExecuted && !isset($this->executed[$window]))) {
                $this->firsts[$window] = $rank;
                if ($isExecuted) {
                    $this->executed[$window] = true;
                }
            }
            if (self::hidden($rank->after, $move)) {
                ++$this->hidden;
                self::notServedToTheOther($rank, $moves);
            }
        }
    }

    /**
     * The first rank of each window in the game, read once the game is played: pure on the spot, and what the window
     * check reads of it as scalars — the check itself is the comparison's, on the FIRST rank of the seventy games (the
     * first of a game may be an `executed` effect that did nothing, whose line says so).
     */
    public function record(): array
    {
        ksort($this->firsts);
        $windows = [];
        foreach ($this->firsts as $window => $rank) {
            self::pure($rank);
            $windows[$window] = ['at' => $rank->at, 'executed' => isset($this->executed[$window]),
                ...self::window($rank, $window)];
        }

        return ['windows' => $windows, 'hidden' => $this->hidden];
    }

    public static function compare(array $records): void
    {
        $firsts = [];
        foreach ($records as $record) {
            foreach ($record['windows'] as $window => $first) {
                if (!isset($firsts[$window]) || ($first['executed'] && !$firsts[$window]['executed'])) {
                    $firsts[$window] = $first;
                }
            }
        }
        ksort($firsts);
        Assert::assertSame(array_keys(self::SEEN), array_keys($firsts));
        foreach ($firsts as $window => $first) {
            self::assertWindow($window, $first);
        }
        Assert::assertGreaterThan(0, array_sum(array_column($records, 'hidden')), 'the demonstration lists, seeds 2, '
            . '3 and 7');
    }

    /**
     * What the state says of `$effect`: the outcome NEW to the rank (`EffectSteps#neuves`), or null for the effect
     * `current` that waits for its cost.
     *
     * @param array<string, mixed> $effect
     *
     * @return array<string, mixed>
     */
    public static function expected(GameState $before, GameState $after, ?StepFact $fact, array $effect): array
    {
        $expected = self::stated($before, $after, $fact, $effect);
        Assert::assertNotNull($expected, 'an effect with no new outcome is the one resolving');

        return $expected;
    }

    /** @return array<string, mixed> the first `effect` move of `$window` the rank serves without a seat */
    public static function effectOf(StepMoves $moves, string $window): array
    {
        foreach ($moves->served(new StepNames(null)) as $move) {
            if ('effect' === $move['kind'] && $window === $move['window']) {
                return $move;
            }
        }
        Assert::fail('no effect ' . $window);
    }

    /**
     * @param list<JournalEntry> $lines
     *
     * @return list<JournalEntry> the effect lines of `$window`
     */
    public static function effectLines(array $lines, string $window): array
    {
        return array_values(array_filter($lines, static fn (JournalEntry $line): bool => str_starts_with(
            $line->key,
            'effect.',
        ) && $window === $line->params['window']));
    }

    /** @return list<string> the line in English then in French, its card named `X` */
    public static function texts(JournalEntry $line): array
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

    /**
     * What the window's first rank of the game serves, as scalars: its `effect` move, what the state says of it, its
     * lines (how many, the seat of the first and its texts) and how many of its effects of the window are `executed`.
     *
     * @return array<string, mixed>
     */
    private static function window(DraftRank $rank, string $window): array
    {
        [$before, $after, $fact, $moves] = [$rank->before, $rank->after, $rank->fact, $rank->plain()];
        $effect = self::effectOf($moves, $window);
        $lines = self::effectLines(RankLines::of(40, $before, $moves, $fact, self::NAMES, $after), $window);
        $executed = array_filter($moves->served(new StepNames(null)), static fn (array $move): bool => 'effect'
            === $move['kind'] && $window === $move['window'] && EffectOutcome::EXECUTED === $move['outcome']);

        return ['effect' => $effect, 'stated' => self::stated($before, $after, $fact, $effect),
            'lines' => count($lines), 'executedEffects' => count($executed), 'seat' => ($lines[0] ?? null)?->seat,
            'texts' => [] === $lines ? null : self::texts($lines[0])];
    }

    /**
     * The window's first rank of the seventy games serves its effect, its outcome and its line.
     *
     * @param array<string, mixed> $first what `window()` read of it
     */
    private static function assertWindow(string $window, array $first): void
    {
        $at = $first['at'] . ', ' . $window;
        $effect = $first['effect'];
        Assert::assertNotNull($first['stated'], $at . ': an effect with no new outcome is the one resolving');
        Assert::assertSame($first['stated'], $effect, $at);
        if (EffectOutcome::EXECUTED !== $effect['outcome']) {
            Assert::assertSame(0, $first['lines'], $at . ': not resolved, no line');

            return;
        }
        Assert::assertSame($first['executedEffects'], $first['lines'], $at . ': one line per effect executed');
        Assert::assertSame((int) $effect['seat'], $first['seat'], $at);
        [$english, $french] = self::SEEN[$window];
        Assert::assertSame(['X: ' . $english, 'X : ' . $french], $first['texts'], $at);
    }

    /**
     * What the state says of `$effect` (`expected()`), null when the rank has no new outcome of it and no effect
     * resolving.
     *
     * @param array<string, mixed> $effect
     *
     * @return array<string, mixed>|null
     */
    private static function stated(GameState $before, GameState $after, ?StepFact $fact, array $effect): ?array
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

        return null === $current ? null : ['kind' => 'effect', 'seat' => $current->seat, 'card' => $current->card,
            'effect' => $current->effect, 'window' => $current->window, 'outcome' => null];
    }

    /** Read twice, the same bytes for every reader. */
    private static function pure(DraftRank $rank): void
    {
        [$before, $after, $fact] = [$rank->before, $rank->after, $rank->fact];
        $power = $rank->power;
        foreach ([null, 0, 1] as $viewer) {
            $again = [GameState::fromArray($before->toArray()), GameState::fromArray($after->toArray()), $fact];
            Assert::assertSame(
                json_encode(StepMoves::of($before, $after, $fact, $power)->served(new StepNames($viewer))),
                json_encode(StepMoves::of(...[...$again, $power])->served(new StepNames($viewer))),
                $rank->at,
            );
        }
    }

    /** A `[Jouée]` whose card a seat no longer sees at the end of its rank: not served to it, served to the others. */
    private static function notServedToTheOther(DraftRank $rank, StepMoves $moves): void
    {
        $effects = array_filter($moves->moves, static fn (StepMove $move): bool => self::hidden($rank->after, $move));
        Assert::assertNotSame([], $effects);
        foreach ($effects as $effect) {
            [$seat, $card] = [(int) $effect->fields['seat'], (string) $effect->fields['card']];
            $for = static fn (?int $viewer): array => array_values(array_filter(
                $moves->served(new StepNames($viewer)),
                static fn (array $move): bool => 'effect' === $move['kind'] && $card === $move['card'],
            ));
            Assert::assertNotSame([], $for(null), $rank->at);
            Assert::assertSame($for(null), $for($seat), $rank->at . ': its owner sees it');
            Assert::assertSame([], $for(1 - $seat), $rank->at . ': the masking of `resolution`: not named, not served');
        }
    }

    /** Whether `$move` is an `effect` of a card the other seat does not see in `$after`. */
    private static function hidden(GameState $after, StepMove $move): bool
    {
        return StepMoveKind::Effect === $move->kind
            && OnePieceHiddenCards::for($after, 1 - (int) $move->fields['seat'])->hides((string) $move->fields['card']);
    }
}
