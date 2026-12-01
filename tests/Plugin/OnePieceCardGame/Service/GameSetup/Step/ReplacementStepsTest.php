<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.27 — the replacements and the protection that plays (`ReplacementSteps`, `ProtectionSteps`,
 * `ReplacementLines`), one test per step: a K.O. replaced, a damage replaced, a replacement declined — the first real
 * rank of the protocol that plays each —, and a protection that plays, which no game of the protocol plays: a real
 * rank whose K.O. happened, replayed by the engine with an effect in progress that forbids it.
 */
final class ReplacementStepsTest extends TestCase
{
    /**
     * 8.1.3.4 — a K.O. replaced at once: `replace` (`instead: ko`), then the moves of its action. The first K.O. of the
     * protocol whose replacement is asked, answered « apply » by the engine when the CPU declined it — since
     * one-piece E5/4.24.1 no game of the protocol applies one (the CPU's draws moved, `decline_cost`).
     */
    public function test_a_ko_replaced(): void
    {
        [$asked, , $answer] = self::first(static fn (GameState $before, GameState $after, ?StepFact $fact): bool
            => null !== $before->resolution->knockOut && null === $before->resolution->knockOut->applying
            && null === $after->resolution->knockOut && null !== $fact && 'respond_to_effect' === $fact->kind);
        [$before, $after, $fact] = self::applied($asked, $answer->seat);
        $moves = self::moves($before, $after, $fact);
        self::assertFalse($moves->partial);
        $served = self::without($moves->served(new StepNames(null)), ['effect', 'mark']);
        self::assertSame(['kind' => 'replace', 'seat' => $fact->seat, 'card' => $fact->cards[0],
            'effect' => $fact->option, 'instead' => 'ko'], $served[0]);
        self::assertGreaterThan(1, count($served), 'the moves of its action follow');
        self::assertSame(['X: instead', 'X : à la place'], self::texts($before, $after, $moves, $fact));
    }

    /** 8.1.3.4, 4.6 — a damage replaced: `replace` (`instead: damage`), then the Character trashed. */
    public function test_a_damage_replaced(): void
    {
        [$before, $after, $fact] = self::first(static fn (GameState $before, GameState $after, ?StepFact $fact): bool
            => 'asked' === $before->battle?->replacement && null !== $fact && 't0' === $fact->option);
        $moves = self::moves($before, $after, $fact);
        self::assertFalse($moves->partial);
        $served = self::without($moves->served(new StepNames(null)), ['effect', 'mark', 'don']);
        self::assertSame([
            ['kind' => 'replace', 'seat' => $fact->seat, 'card' => $fact->cards[0], 'effect' => 't0',
                'instead' => 'damage'],
            ['kind' => 'move', 'card' => $fact->cards[0], 'from' => ['seat' => $fact->seat, 'zone' => 'character'],
                'to' => ['seat' => $fact->seat, 'zone' => 'trash'], 'faceDown' => false],
        ], $served);
        self::assertSame(['X: instead', 'X : à la place'], self::texts($before, $after, $moves, $fact));
    }

    /** 8.1.3.4.1 — a replacement declined: its `effect` not activated, then the K.O. that happens. */
    public function test_a_replacement_declined(): void
    {
        [$before, $after, $fact] = self::first(static fn (GameState $before, GameState $after, ?StepFact $fact): bool
            => null !== $before->resolution->knockOut && null === $after->resolution->knockOut
            && null !== $fact && 'decline' === $fact->option);
        $moves = self::moves($before, $after, $fact);
        self::assertFalse($moves->partial);
        $served = $moves->served(new StepNames(null));
        self::assertSame(['effect', 'replacement', 'not_activated'], [$served[0]['kind'], $served[0]['window'],
            $served[0]['outcome']]);
        $card = $before->resolution->knockOut?->card;
        self::assertSame(['kind' => 'ko', 'card' => $card], self::without($served, ['effect', 'don'])[0]);
        self::assertNotContains('replace', array_column($served, 'kind'));
        self::assertSame(
            ['Player 1 decline the effect of X', 'Player 1 refuse l\'effet de X'],
            self::texts($before, $after, $moves, $fact),
        );
    }

    /**
     * 1.3.3 — a protection that plays: the first Character the protocol K.O.s in battle, replayed with « cannot be
     * K.O.'d in battle » on it — `clash`, then `prevent` instead of its `ko`, and the line `effect.prevent`.
     */
    public function test_a_protection_that_plays(): void
    {
        [$before, $after] = self::first(static fn (GameState $before, GameState $after, ?StepFact $fact): bool
            => null === $fact && null !== $before->battle && in_array('ko', array_column(
                StepMoves::of($before, $after, null, self::power())->served(new StepNames(null)),
                'kind',
            ), true));
        $target = (string) $before->battle?->target;
        $seat = str_starts_with($target, 's1-') ? 1 : 0;
        $protected = StateEffects::replaced($before, $before->effects->with(new ActiveEffect(
            $seat,
            new Modification(ModifiedValue::Cannot, $target, 't0', null, null, 'ko_in_battle'),
            [$target],
            EffectDuration::ThisTurn,
        )));
        $replayed = DraftRanks::imposed(SetupGames::referee()->stepwise(), $protected);
        self::assertNotNull($replayed);
        $moves = StepMoves::of($protected, $replayed, null, self::power(), new ArtefactFiles());
        self::assertFalse($moves->partial);
        $kinds = array_column($moves->served(new StepNames(null)), 'kind');
        self::assertSame(['clash', 'prevent'], array_slice($kinds, 0, 2));
        self::assertNotContains('ko', $kinds);
        self::assertContains(
            ['kind' => 'prevent', 'seat' => $seat, 'card' => $target, 'by' => 'ko_in_battle'],
            $moves->served(new StepNames(1 - $seat)),
        );
        $line = EffectCardsSurvey::line($protected, $replayed, $moves, 'effect.prevent');
        self::assertSame(
            ['X is protected', 'X est protégé'],
            EffectCardsSurvey::texts(EffectCardsSurvey::first($line)),
        );
        self::assertTrue(StepMoves::of($before, $replayed, null, self::power())->partial, 'without the mark: no K.O.');
    }

    /**
     * 1.3.3 — the same protection against an EFFECT: the first Character an effect of the protocol K.O.s, the card its
     * instruction `ko` designated, replayed with « cannot be K.O.'d by your opponent's effects » on it.
     */
    public function test_a_protection_that_plays_against_an_effect(): void
    {
        $texts = new ArtefactFiles();
        [$before] = self::first(static fn (GameState $before, GameState $after, ?StepFact $fact): bool
            => null === $fact && null === $before->battle && null !== $before->resolution->current
            && [] !== $before->resolution->current->designated && in_array('ko', array_column(
                StepMoves::of($before, $after, null, self::power(), $texts)->served(new StepNames(null)),
                'kind',
            ), true));
        $current = $before->resolution->current;
        self::assertNotNull($current);
        $effect = $current->effect;
        $target = array_values(array_filter(
            array_merge(...array_values($current->designated)),
            static fn (string $id): bool => in_array(
                $id,
                $before->seat(1 - $effect->seat)->zone(ZoneKind::Character)->ids(),
                true,
            ),
        ))[0];
        $protected = StateEffects::replaced($before, $before->effects->with(new ActiveEffect(
            1 - $effect->seat,
            new Modification(ModifiedValue::Cannot, $target, 't0', null, null, 'ko_by_opponents'),
            [$target],
            EffectDuration::ThisTurn,
        )));
        $replayed = DraftRanks::imposed(SetupGames::referee()->stepwise(), $protected);
        self::assertNotNull($replayed);
        $moves = StepMoves::of($protected, $replayed, null, self::power(), $texts);
        $served = $moves->served(new StepNames(null));
        self::assertContains(['kind' => 'prevent', 'seat' => 1 - $effect->seat, 'card' => $target,
            'by' => 'ko_by_opponents'], $served, json_encode($served) ?: '');
        self::assertFalse($moves->partial);
        $line = EffectCardsSurvey::line($protected, $replayed, $moves, 'effect.prevent');
        self::assertSame(
            ['X is protected', 'X est protégé'],
            EffectCardsSurvey::texts(EffectCardsSurvey::first($line)),
        );
    }

    /**
     * The first rank of the protocol `$wanted` keeps.
     *
     * @param callable(GameState, GameState, ?StepFact): bool $wanted
     *
     * @return array{GameState, GameState, StepFact}
     */
    private static function first(callable $wanted): array
    {
        foreach (DraftRanks::all() as [, , $before, $after, $fact]) {
            if ($wanted($before, $after, $fact)) {
                return [$before, $after, $fact ?? new StepFact('imposed', 0)];
            }
        }
        self::fail('No such rank in the protocol.');
    }

    /**
     * The rank of `$before` answered by its first replacement applied (`apply_replacement`), by the stepwise referee.
     *
     * @return array{GameState, GameState, StepFact}
     */
    private static function applied(GameState $before, int $seat): array
    {
        $referee = SetupGames::referee()->stepwise();
        $game = new LiveGame($before);
        $apply = array_values(array_filter(
            $referee->offer($game)->actions ?? [],
            static fn (LegalAction $action): bool => ActionKind::ApplyReplacement === $action->kind,
        ))[0] ?? self::fail('The replacement asked offers no application.');
        $answered = $referee->answer($game, $seat, $apply->id)->game;
        $fact = $answered->log->facts[0] ?? self::fail('The application recorded no fact.');

        return [$before, $answered->state, new StepFact($fact->kind->value, $fact->seat, $fact->option, $fact->cards)];
    }

    private static function moves(GameState $before, GameState $after, StepFact $fact): StepMoves
    {
        return StepMoves::of($before, $after, $fact, self::power(), new ArtefactFiles());
    }

    /**
     * @param list<array<string, mixed>> $served
     * @param list<string>               $kinds
     *
     * @return list<array<string, mixed>>
     */
    private static function without(array $served, array $kinds): array
    {
        return array_values(array_filter($served, static fn (array $move): bool
            => !in_array($move['kind'], $kinds, true)));
    }

    /** @return list<string> the line of the fact, its subject `Player 1`, its card `X` — English then French */
    private static function texts(GameState $before, GameState $after, StepMoves $moves, StepFact $fact): array
    {
        $line = RankLines::of(1, $before, $moves, $fact, AnswerSurvey::NAMES, $after)[0];

        return EffectCardsSurvey::texts(EffectCardsSurvey::first($line));
    }

    private static function power(): CurrentPower
    {
        return Readers::of(new TrackedCorpus(), new ArtefactFiles())->power;
    }
}
