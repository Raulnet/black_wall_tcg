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
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalEntry;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalKey;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\ReplacementLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\ReplacementSteps;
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
        self::assertSame(
            ['X: instead of the K.O.', 'X : à la place du K.O.'],
            self::texts($before, $after, $moves, $fact),
        );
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
        self::assertSame(
            ['X: instead of the damage', 'X : à la place des dégâts'],
            self::texts($before, $after, $moves, $fact),
        );
    }

    /**
     * 8.1.3.4, ADR 0486 point 1 — a departure replaced names it: the K.O. replaced above, its `to` set (a card returned
     * from the field) — no game of the protocol plays one; the line « X: instead of leaving the field ».
     */
    public function test_a_departure_replaced_names_it(): void
    {
        [$asked, , $answer] = self::first(static fn (GameState $before, GameState $after, ?StepFact $fact): bool
            => null !== $before->resolution->knockOut && null === $before->resolution->knockOut->applying
            && null === $after->resolution->knockOut && null !== $fact && 'respond_to_effect' === $fact->kind);
        $data = $asked->toArray();
        $data['resolution']['knockOut']['to'] = 'hand';
        $leaving = GameState::fromArray($data);
        self::assertSame('leave', ReplacementSteps::instead($leaving));
        self::assertSame('ko', ReplacementSteps::instead($asked));
        [, , $fact] = self::applied($asked, $answer->seat);
        $line = ReplacementLines::answered($leaving, $fact, $asked);
        self::assertNotNull($line);
        self::assertSame([JournalKey::EffectReplace, 'leave'], [$line[0], $line[1]['instead']]);
        $entry = JournalEntry::of(1, $asked->turn, $fact->seat, $line[0], $line[1]);
        self::assertSame(
            ['X: instead of leaving the field', 'X : à la place de quitter le terrain'],
            EffectCardsSurvey::texts(EffectCardsSurvey::first($entry)),
        );
    }

    /**
     * 8.1.3.4.1, ADR 0486 point 4 — a replacement declined: its `effect` not activated, then the K.O. that happens;
     * two lines, `effect.decline` then `battle.ko` (the first real rank: EB04-030, in battle).
     */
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
        self::assertNull($before->resolution->knockOut?->byEffectOf, 'in battle');
        self::assertSame([
            ['effect.decline', ['Player 1 decline the effect of X', 'Player 1 refuse l\'effet de X']],
            ['battle.ko', ['X is K.O.\'d', 'X est mis K.O.']],
        ], self::lines($before, $after, $moves, $fact));
        $lines = RankLines::of(1, $before, $moves, $fact, AnswerSurvey::NAMES, $after);
        self::assertSame([$fact->seat, $before->resolution->knockOut?->seat], [$lines[0]->seat, $lines[1]->seat]);
    }

    /**
     * 8.1.3.4.1, ADR 0486 point 4 — a K.O. by an EFFECT whose replacement is declined: `effect.decline` then
     * `effect.ko`. No game of the protocol plays one: the first Character an effect of the protocol K.O.s, replayed by
     * the engine with that Character printed ST20-002 (« If this Character would be K.O.'d by an effect, you may trash
     * 1 card from the top of your Life cards instead »), its replacement declined.
     */
    public function test_a_ko_by_an_effect_declined(): void
    {
        $texts = new ArtefactFiles();
        [$before] = self::first(static fn (GameState $before, GameState $after, ?StepFact $fact): bool
            => null === $fact && null === $before->battle && null !== $before->resolution->current
            && [] !== $before->resolution->current->designated && in_array('ko', array_column(
                StepMoves::of($before, $after, null, self::power(), $texts)->served(new StepNames(null)),
                'kind',
            ), true));
        $target = self::designatedOpponent($before);
        $referee = SetupGames::referee()->stepwise();
        $asked = DraftRanks::imposed($referee, GameState::fromArray(self::reprint($before->toArray(), $target)));
        self::assertNotNull($asked);
        $ko = $asked->resolution->knockOut;
        self::assertSame($target, $ko?->card, 'the K.O. waits for its replacement');
        self::assertNotNull($ko->byEffectOf, 'by an effect');
        $game = new LiveGame($asked);
        $decline = array_values(array_filter(
            $referee->offer($game)->actions ?? [],
            static fn (LegalAction $action): bool => ActionKind::DeclineReplacement === $action->kind,
        ))[0] ?? self::fail('The replacement asked offers no refusal.');
        $answered = $referee->answer($game, $ko->seat, $decline->id)->game;
        $logged = $answered->log->facts[0] ?? self::fail('The refusal recorded no fact.');
        $fact = new StepFact($logged->kind->value, $logged->seat, $logged->option, $logged->cards);
        $moves = StepMoves::of($asked, $answered->state, $fact, self::power(), $texts);
        self::assertFalse($moves->partial);
        self::assertContains(['kind' => 'ko', 'card' => $target], $moves->served(new StepNames(null)));
        self::assertSame([
            ['effect.decline', ['Player 1 decline the effect of X', 'Player 1 refuse l\'effet de X']],
            ['effect.ko', ['X is K.O.\'d', 'X est mis K.O.']],
        ], self::lines($asked, $answered->state, $moves, $fact));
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
            ['kind' => 'prevent', 'seat' => $seat, 'card' => $target, 'by' => 'ko_in_battle', 'source' => $target],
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
        $target = self::designatedOpponent($before);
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
            'by' => 'ko_by_opponents', 'source' => $target], $served, json_encode($served) ?: '');
        self::assertFalse($moves->partial);
        $line = EffectCardsSurvey::line($protected, $replayed, $moves, 'effect.prevent');
        self::assertSame(
            ['X is protected', 'X est protégé'],
            EffectCardsSurvey::texts(EffectCardsSurvey::first($line)),
        );
    }

    /**
     * 1.3.3, ADR 0486 point 3 — `prevent` names the card the protection comes from (`source`): a card on the field, seen
     * by both seats and the spectator; a card in its owner's hand, served to its owner and to the spectator only — the
     * key absent for the opponent, never a place. The protection that plays in battle above, its source moved.
     */
    public function test_the_source_of_a_protection_is_silent_for_who_does_not_see_it(): void
    {
        [$before] = self::first(static fn (GameState $before, GameState $after, ?StepFact $fact): bool
            => null === $fact && null !== $before->battle && in_array('ko', array_column(
                StepMoves::of($before, $after, null, self::power())->served(new StepNames(null)),
                'kind',
            ), true));
        $target = (string) $before->battle?->target;
        $seat = str_starts_with($target, 's1-') ? 1 : 0;
        $field = $before->seat(1 - $seat)->zone(ZoneKind::Leader)->ids()[0];
        $hand = $before->seat($seat)->zone(ZoneKind::Hand)->ids()[0] ?? self::fail('The protected seat has no hand.');
        foreach ([[$field, [$field, $field, $field]], [$hand, [$hand, null, $hand]]] as [$source, $seen]) {
            $protected = StateEffects::replaced($before, $before->effects->with(new ActiveEffect(
                $seat,
                new Modification(ModifiedValue::Cannot, $source, 't0', null, null, 'ko_in_battle'),
                [$target],
                EffectDuration::ThisTurn,
            )));
            $replayed = DraftRanks::imposed(SetupGames::referee()->stepwise(), $protected);
            self::assertNotNull($replayed);
            $moves = StepMoves::of($protected, $replayed, null, self::power(), new ArtefactFiles());
            self::assertFalse($moves->partial);
            $served = self::prevents($moves);
            foreach ([$seat, 1 - $seat, null] as $at => $reader) {
                $expected = ['kind' => 'prevent', 'seat' => $seat, 'card' => $target, 'by' => 'ko_in_battle',
                    ...null === $seen[$at] ? [] : ['source' => $seen[$at]]];
                self::assertSame($expected, $served[$at], sprintf('source %s, reader %s', $source, $reader ?? '-'));
            }
            self::assertSame($served, self::prevents($moves), 'pure');
        }
    }

    /**
     * @return list<array<string, mixed>> the `prevent` served to the protected seat, to its opponent and to the
     *                                    spectator, in that order
     */
    private static function prevents(StepMoves $moves): array
    {
        $prevent = static fn (?int $reader): array => array_values(array_filter(
            $moves->served(new StepNames($reader)),
            static fn (array $move): bool => 'prevent' === $move['kind'],
        ))[0] ?? self::fail('No prevent served.');
        $seat = (int) $prevent(null)['seat'];

        return [$prevent($seat), $prevent(1 - $seat), $prevent(null)];
    }

    /** The first Character of the other seat an instruction `ko` of `$before`'s effect in progress designated. */
    private static function designatedOpponent(GameState $before): string
    {
        $current = $before->resolution->current ?? self::fail('No effect in progress.');

        return array_values(array_filter(
            array_merge(...array_values($current->designated)),
            static fn (string $id): bool => in_array(
                $id,
                $before->seat(1 - $current->effect->seat)->zone(ZoneKind::Character)->ids(),
                true,
            ),
        ))[0] ?? self::fail('No Character of the other seat designated.');
    }

    /**
     * The state `$data` with the card `$id` printed ST20-002 — the same identity, place and orientation.
     *
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    private static function reprint(array $data, string $id): array
    {
        if ($id === ($data['id'] ?? null) && isset($data['card']) && is_string($data['card'])) {
            $data['card'] = 'ST20-002';
        }
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = self::reprint($value, $id);
            }
        }

        return $data;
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

    /**
     * @return list<array{string, list<string>}> each line of the rank, its key and its texts — English then French, its
     *                                           subject `Player 1`, its card `X`
     */
    private static function lines(GameState $before, GameState $after, StepMoves $moves, StepFact $fact): array
    {
        return array_map(static fn (JournalEntry $line): array => [
            $line->key,
            EffectCardsSurvey::texts(EffectCardsSurvey::first($line)),
        ], RankLines::of(1, $before, $moves, $fact, AnswerSurvey::NAMES, $after));
    }

    private static function power(): CurrentPower
    {
        return Readers::of(new TrackedCorpus(), new ArtefactFiles())->power;
    }
}
