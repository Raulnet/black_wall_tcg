<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Coverage;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\CardState;
use App\Plugin\OnePieceCardGame\Game\Coverage\EffectReading;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectActivation;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectCheck;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 4.2 — the engine's ledger read without a game, on the artefacts: a window the engine never opens, a keyword
 * carried alone, a replacement, two effects of one card opening together, a text the compiler did not read — each
 * by the executor's own readers, each with its cause.
 */
final class StaticCoverageTest extends TestCase
{
    public function test_a_card_whose_effects_are_all_read_is_whole(): void
    {
        $card = self::coverage()->card('EB04-058'); // [Blocker] carried alone, and an [On Play]

        self::assertSame(CardState::Whole, $card->state());
        self::assertSame([], $card->remainders);
    }

    public function test_a_window_the_engine_never_opens_is_an_engine_gap(): void
    {
        $card = self::coverage()->card('OP11-040'); // its one effect opens « at the start of your turn » (6.2.2)

        self::assertSame(CardState::NotExecuted, $card->state());
        self::assertSame('t0', $card->remainders[0]->effect);
        self::assertSame(EffectOutcome::CAUSE_ENGINE, $card->remainders[0]->cause);
        self::assertSame('fenêtre `at_start_of_turn` que le moteur n\'ouvre pas', $card->remainders[0]->missing);
    }

    public function test_a_text_not_read_is_the_compilers_gap_with_its_text(): void
    {
        // OP01-062 rather than OP15-031 (read since E4/5.1.28), EB05-033 (E4/5.1.5) or OP16-060 (E4/5.1.24).
        $card = self::coverage()->card('OP01-062');
        $unread = array_values(array_filter(
            $card->remainders,
            static fn ($remainder): bool => EffectOutcome::CAUSE_AST === $remainder->cause,
        ));

        self::assertSame(CardState::NotExecuted, $card->state(), 'its only effect is not read');
        self::assertSame(['t0'], array_map(static fn ($remainder): string => $remainder->effect, $card->remainders));
        self::assertNotSame([], $unread);
        self::assertNotNull($unread[0]->text);
    }

    /**
     * Fiche 3.6.5 — a replacement of a K.O. is executable when `KoGuards` reads it and `KoReplacements` applies its
     * action: OP17-015's « … you may K.O. this Character instead » is; OP17-095's « … place 3 cards from your trash at
     * the bottom of your deck in any order instead » is too since fiche 3.6.10 (successive requests).
     */
    public function test_a_replacement_of_a_ko_is_executable_when_its_action_is_applied(): void
    {
        foreach (['OP17-015' => 't0', 'OP17-095' => 't1'] as $number => $effect) {
            $left = array_map(
                static fn ($remainder): string => $remainder->effect,
                self::coverage()->card($number)->remainders,
            );
            self::assertNotContains($effect, $left, $number);
        }
    }

    /**
     * Fiche 3.6.17, ADR 0296 — two effects of one card opening together are ordered by their player (the `order`
     * request), no longer a gap; a window the engine does not open for that category still is.
     */
    public function test_two_effects_of_one_card_opening_together_are_no_gap(): void
    {
        $texts = new ArtefactFiles();
        $effect = $texts->effects('EB04-018')[0];
        $check = new EffectCheck(Readers::of(new TrackedCorpus(), $texts)->conditions, new EffectActivation($texts));
        $reading = new EffectReading($check);

        self::assertNull($reading->gap($effect, OnePieceCardCategory::Character));
        self::assertSame(
            'fenêtre `on_play` d\'une carte `leader` que le moteur n\'ouvre pas',
            $reading->gap($effect, OnePieceCardCategory::Leader)?->missing,
        );
    }

    public function test_the_state_vocabulary_is_closed(): void
    {
        self::assertSame(CardState::NoEffect, CardState::of(0, 0));
        self::assertSame(CardState::Whole, CardState::of(2, 2));
        self::assertSame(CardState::Partial, CardState::of(2, 1));
        self::assertSame(CardState::NotExecuted, CardState::of(2, 0));
    }

    /**
     * One-piece E4/5.1.24 — the engine accepts the schema 1.9 (`ArtefactFiles::KNOWN_VERSIONS`) and reads none of its
     * fields: an effect that carries one is the engine's gap, named, never executed in part. None of these cards is
     * in a deck list; each carries one field of the 1.9 on its read effect.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function schemaOneNine(): iterable
    {
        // `CardEffect.keyword` (OP08-111 t0) is read since fiche 3.6.21 (`BlockProhibitions`).
        // `Selector.any` (EB03-012 t0) is read since fiche 3.6.24 (`FieldTargets#plusieurs-descriptions`).
        yield 'Selector.distinct' => ['OP16-060', 't0'];
        // `Instruction.chosen` (OP11-081 t0) is read since fiche 3.6.21: « Choose a cost » (`ChosenValues`, ADR 0327).
        // `Instruction.each`, one DON!! each (OP08-001 t0), is read since fiche 3.6.25 (`GiveDonByEffect#chacun`).
        yield 'Instruction.each, more than one DON!! each' => ['ST30-014', 't0'];
        yield 'Instruction.swapped' => ['OP14-001', 't0'];
        // `SetValue.value` a CardValue (EB04-052 t0) is read since fiche 3.6.24 (`CopiedPower`, ADR 0305).
        // `Count.plus` (OP04-112 t0) is read since fiche 3.6.22: a counted filter (`CardFilters#la-valeur-comptee`).
        yield 'Count.sum' => ['OP15-119', 't1'];
        // `ZoneRef.orderBy` (OP17-041 t1) is read since fiche 3.6.29 (`OwnersOrder#rangees-par-leur-proprietaire`).
        yield 'filter given_don' => ['OP15-027', 't0'];
        // `no_base_effect` (EB03-009 t0) is read since fiche 3.6.23 (`CardFilters#sans-effet-de-base`).
        // `name_including` (OP16-015 t0) sits in the condition of a permanent of the hand, which this ledger does not
        // judge: the engine leaves it unapplied (`FieldPermanents`, the gap « condition `includes` ») — see the fiche.
        // One-piece E4/5.1.25 — the events and the conditions of the 1.9, none in a deck list.
        // `ConditionLeaf.recipient`, a damage (OP03-043 t0), is read since fiche 3.6.29 (`DamageEvents`).
        yield 'ConditionLeaf.recipient, a DON!! given' => ['OP02-002', 't0'];
        yield 'ConditionLeaf.count, an event' => ['OP05-098', 't0'];
        yield 'ConditionLeaf.count, a sum' => ['OP10-022', 't0'];
        yield 'ConditionLeaf.past' => ['OP16-100', 't0'];
        yield 'ConditionLeaf.outside' => ['OP05-053', 't0'];
        yield 'ConditionLeaf.turnNumber' => ['OP15-058', 't1'];
        yield 'PhaseRef.plus' => ['OP05-040', 't0'];
        yield 'EventValue.phase' => ['OP13-003', 't0'];
        // « During the turn in which … » opens a permanent of the hand whose `give_modifier` the ledger names first.
        yield 'ConditionLeaf.past, a permanent of the hand' => ['ST33-004', 't0'];
        // One-piece E4/5.1.26 — the instructions and the replacements of the 1.9, none in a deck list.
        yield 'Instruction.insteadOf, a target' => ['OP04-094', 't0'];
        yield 'Instruction.insteadOf, an instruction' => ['OP04-040', 't0'];
        yield 'Instruction.insteadOf, the target before' => ['OP12-096', 't0'];
        yield 'Modifier play_cost_decrease' => ['OP05-097', 't0'];
        // `Instruction.limit` (OP10-118 t0) and `Cause player` (OP15-098 t0) are read since fiche 3.6.20 (`KoGuards`).
        yield 'Effect.replaces, an alternative of events' => ['OP08-045', 't0'];
        yield 'Instruction.attribute' => ['OP15-093', 't0'];
        yield 'Instruction.amount' => ['OP14-115', 't0'];
        // `Instruction.actorOptional` (OP12-075 t0) is read since fiche 3.6.19: the opponent's « may » (`ActorTest`).
        yield 'Instruction.optionalScope' => ['OP11-024', 't0'];
        // One-piece E4/5.1.26.1 — the last families of the 1.9, none in a deck list.
        yield 'Instruction.unlessCost' => ['OP08-043', 't0'];
        yield 'Selector.refersToAll, refersTo null' => ['OP07-059', 't0'];
        yield 'Selector.refersToAll, a swap' => ['OP14-009', 't1'];
        yield 'Instruction.granted' => ['EB02-030', 't0'];
        yield 'Effect.replaces, the defeat of an empty deck' => ['OP03-040', 't0'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('schemaOneNine')]
    public function test_a_field_of_the_schema_one_nine_is_an_engine_gap(string $number, string $effect): void
    {
        $remainders = array_values(array_filter(
            self::coverage()->card($number)->remainders,
            static fn ($remainder): bool => $effect === $remainder->effect,
        ));

        self::assertCount(1, $remainders, $number);
        self::assertSame(EffectOutcome::CAUSE_ENGINE, $remainders[0]->cause, $number);
        self::assertNotSame('', $remainders[0]->missing, $number);
    }

    private static function coverage(): StaticCoverage
    {
        return StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
    }
}
