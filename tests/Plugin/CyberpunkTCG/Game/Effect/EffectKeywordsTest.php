<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Effect\Handler\Moves;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\Attack;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\UnreadableState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStepView;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\TurnStates;
use PHPUnit\Framework\TestCase;

/**
 * The effect keywords — cyberpunk E8/2.22, 11.26 to 11.30, on the states of {@see TurnStates}: {Blocker} redirects an
 * attack in the React Step (9.9, B7), {Adrenaline} lifts Lag (11.27.2), {Go Solo} plays a Legend as a ready Unit that
 * can attack (11.29.1, B13) and is removed from the game when it leaves the field (4.4.1), {Quick} plays a Program as
 * a reaction (9.10.1). The lines are written as the CardAst of the corpus prints them.
 */
final class EffectKeywordsTest extends TestCase
{
    /** 9.9, 11.28: the defending player spends a ready Unit with {Blocker}, and it becomes the target (9.9.1). */
    public function test_a_ready_unit_with_blocker_redirects_the_attack_and_stays_in_the_react_step(): void
    {
        $origin = self::renamed(TurnStates::react(), 1, ['s1-m1' => 'unit-3-blk', 's1-m2' => 'unit-3-blk']);
        $referee = self::referee($origin, ['unit-3-blk' => [self::keyword(0, 'blocker')]]);

        self::assertContains('block:s1-m2', self::offered($referee, $origin));
        self::assertSame('9.9', $referee->offer($origin)?->judge(1, 'block:s1-m1')->rule, 'spent: no {Blocker}');
        $answer = $referee->answer($origin, 1, 'block:s1-m2');
        $state = $answer->state;
        $fact = $answer->fact ?? self::fail('block refused');
        $view = CyberpunkStepView::answer($fact, null, $origin, $state, $answer->paid, $answer->skipped);

        self::assertSame(['unit' => 's1-m2', 'attacker' => 's0-m5', 'from' => 's1-gig'], $view['blocked'] ?? null);
        self::assertSame('s1-m2', $state->attack?->target, '9.9.1: it replaces the Gig area');
        self::assertSame(Readiness::Spent, $state->seat(1)->cards(ZoneKind::Field)[1]->readiness, '11.28.1');
        self::assertSame(RequestKind::React, $state->request?->kind, '9.7: nothing pending, the React Step goes on');
        self::assertNotContains('block:s1-m2', self::offered($referee, $state), '11.28.3.1: already the target');
    }

    /** « When this Unit uses {Blocker}, draw 1 »: heard by the block, resolved, then the React Step opens again. */
    public function test_using_blocker_is_heard_and_the_react_step_resumes(): void
    {
        $origin = self::renamed(TurnStates::react(), 1, ['s1-m2' => 'unit-3-blk']);
        $deck = [new CardInstance('s1-m9', 'unit-1', 1)];
        $origin = $origin->withSeat($origin->seat(1)->withCards(ZoneKind::Deck, $deck));
        $referee = self::referee($origin, ['unit-3-blk' => [self::keyword(0, 'blocker'), self::whenBlocking(1)]]);

        $state = $referee->answer($origin, 1, 'block:s1-m2')->state;
        self::assertNull($state->request, '10.11.1: an effect is pending');
        self::assertCount(1, $state->effects->pending);
        $settled = $referee->settle($state);

        self::assertSame('resume_react_step', self::last($settled->steps));
        self::assertSame([RequestKind::React, 1], [$settled->state->request?->kind, $settled->state->request?->seat]);
        self::assertSame(['s1-m9'], array_map(
            static fn (CardInstance $card): string => $card->id,
            $settled->state->seat(1)->cards(ZoneKind::Hand),
        ));
    }

    /** 11.27.2: a lagging Unit with {Adrenaline} attacks, against a Unit or the Gig area; without it, it does not. */
    public function test_adrenaline_lifts_lag_from_an_attack(): void
    {
        $origin = TurnStates::main();
        $plain = self::referee($origin, []);
        self::assertNotContains('attack:s0-m6,s1-gig', self::offered($plain, $origin), '9.3.1.1: Lag');

        $state = self::renamed($origin, 0, ['s0-m6' => 'unit-3-adr']);
        $referee = self::referee($state, ['unit-3-adr' => [self::keyword(0, 'adrenaline')]]);
        self::assertContains('attack:s0-m6,s1-gig', self::offered($referee, $state));
        self::assertContains('attack:s0-m6,s1-m1', self::offered($referee, $state));
    }

    /**
     * 11.29.1: a face-up Legend with {Go Solo} is paid — itself among the payers when it pays (FAQ A10) — and enters
     * the field ready, with Lag, and can attack this turn: a lasting effect at its keyword line (contract 1.10).
     */
    public function test_go_solo_plays_a_legend_as_a_ready_unit_that_attacks_this_turn(): void
    {
        $origin = self::renamed(TurnStates::main(), 0, ['s0-l3' => 'legend-2-solo']);
        $referee = self::referee($origin, ['legend-2-solo' => [self::keyword(0, 'go_solo')]]);

        self::assertContains('go_solo:s0-l3', self::offered($referee, $origin));
        self::assertSame('11.29', $referee->offer($origin)?->judge(0, 'go_solo:s0-l2')->rule, 'no {Go Solo}');
        $answer = $referee->answer($origin, 0, 'go_solo:s0-l3');
        $state = $referee->settle($answer->state)->state;
        $legend = self::field($state, 's0-l3');

        self::assertSame(['s0-m8', 's0-l1'], $answer->paid, '4.5.2 does not apply: its cost, 2 €$');
        self::assertSame([Readiness::Ready, true], [$legend->readiness, $legend->lag]);
        self::assertSame('keywords.0', $state->effects->lasting[0]->at ?? null);
        self::assertContains('attack:s0-l3,s1-gig', self::offered($referee, $state), '« It can attack this turn »');
        self::assertEquals($state, GameStateVersion::read(GameStateVersion::CURRENT, $state->toArray()));
        $this->expectException(UnreadableState::class);
        GameStateVersion::read(GameStateVersion::REPLACEMENTS, $state->toArray());
    }

    /** « Rivals must pay +2 €$ to use {Go Solo} » (Riot Shield): 2 + 2 is more than seat 0's three payers. */
    public function test_a_rival_line_makes_go_solo_dearer(): void
    {
        $origin = self::renamed(TurnStates::main(), 0, ['s0-l3' => 'legend-2-solo']);
        $origin = self::renamed($origin, 1, ['s1-m2' => 'unit-3-rs']);
        $referee = self::referee($origin, [
            'legend-2-solo' => [self::keyword(0, 'go_solo')],
            'unit-3-rs' => [self::dearer(0)],
        ]);

        self::assertSame('11.1.2', $referee->offer($origin)?->judge(0, 'go_solo:s0-l3')->rule);
    }

    /** 4.4.1, 5.13.2.1: a Legend sent to a hand is removed from the game, face up; a Unit goes to the hand. */
    public function test_a_legend_that_leaves_the_field_is_removed_from_the_game(): void
    {
        $state = TurnStates::main();
        $state = $state->withSeat($state->seat(0)->withCards(ZoneKind::Field, [
            ...$state->seat(0)->cards(ZoneKind::Field),
            new CardInstance('s0-l9', 'legend-2', 0, true, Readiness::Ready),
        ]));
        [$moved, $what] = Moves::move($state, ['s0-l9', 's0-m7'], 'hand', null, new SlugCharacteristics());

        self::assertSame(['removed', 'hand'], array_column($what, 'to'));
        self::assertSame(['s0-l9'], array_map(
            static fn (CardInstance $card): string => $card->id,
            $moved->seat(0)->cards(ZoneKind::Removed),
        ));
        self::assertTrue($moved->seat(0)->cards(ZoneKind::Removed)[0]->faceUp);
    }

    /** 9.10.1, 11.30.1.1: a {Quick} Program of the hand is played as a reaction, then the React Step opens again. */
    public function test_a_quick_program_is_played_as_a_reaction(): void
    {
        $origin = TurnStates::react();
        $hand = [new CardInstance('s1-m8', 'program-1-q', 1), new CardInstance('s1-m7', 'program-1-slow', 1)];
        $deck = [new CardInstance('s1-m9', 'unit-1', 1)];
        $one = $origin->seat(1)->withCards(ZoneKind::Hand, $hand)->withCards(ZoneKind::Deck, $deck);
        $origin = $origin->withSeat($one);
        $referee = self::referee($origin, [
            'program-1-q' => [self::program(0, true)],
            'program-1-slow' => [self::program(0, false)],
        ]);

        self::assertContains('react_play_program:s1-m8', self::offered($referee, $origin));
        self::assertSame('11.30.1', $referee->offer($origin)?->judge(1, 'react_play_program:s1-m7')->rule);
        $state = $referee->answer($origin, 1, 'react_play_program:s1-m8')->state;
        $settled = $referee->settle($state);

        self::assertSame('resume_react_step', self::last($settled->steps));
        self::assertSame(['s1-m8'], array_map(
            static fn (CardInstance $card): string => $card->id,
            $settled->state->seat(1)->cards(ZoneKind::Trash),
        ));
        self::assertSame(AttackStep::React, $settled->state->attack?->step);
    }

    /**
     * 11.30.1.2, ADR 0801 (E8/2.23.10): a {Quick} activated line is activated as a reaction from the field, and from
     * the Legends area by a face-up Legend; never by a face-down one.
     */
    public function test_a_quick_line_activates_as_a_reaction_from_the_field_or_a_legend_of_the_legends_area(): void
    {
        $origin = self::renamed(TurnStates::react(), 1, ['s1-m2' => 'unit-3-qa']);
        $origin = $origin->withAttack(new Attack('s0-m5', null, AttackStep::React));
        $one = $origin->seat(1);
        $legends = [...\array_slice($one->cards(ZoneKind::Legends), 0, 1),
            new CardInstance('s1-l2', 'legend-x-qa', 1, false, Readiness::Ready),
            new CardInstance('s1-l3', 'legend-x-qa', 1, true, Readiness::Ready)];
        $origin = $origin->withSeat($one->withCards(ZoneKind::Legends, $legends)
            ->withCards(ZoneKind::Deck, [new CardInstance('s1-m9', 'unit-1', 1)]));
        $quick = [self::quickActivated(0)];
        $referee = self::referee($origin, ['unit-3-qa' => $quick, 'legend-x-qa' => $quick]);

        self::assertContains('react_activate:s1-m2,l0', self::offered($referee, $origin));
        self::assertContains('react_activate:s1-l3,l0', self::offered($referee, $origin), 'ADR 0801');
        self::assertSame('8.14', $referee->offer($origin)?->judge(1, 'react_activate:s1-l2,l0')->rule, 'face down');
    }

    /**
     * « Give another friendly Unit {Adrenaline} this turn » (Valentino): a lasting effect with no amount, the keyword
     * read from its node — so the lagging Unit given it attacks.
     */
    public function test_a_keyword_given_this_turn_is_had_and_lifts_lag(): void
    {
        $give = ['kind' => 'instruction', 'verb' => 'give', 'keyword' => 'adrenaline', 'duration' => 'this_turn',
            'target' => ['quantifier' => 'another', 'allegiance' => 'friendly', 'types' => ['unit'],
                'text' => 'another friendly Unit'], 'text' => 'Give another friendly Unit {Adrenaline} this turn'];
        $origin = EffectGames::state();
        $referee = EffectGames::referee($origin, [LineAbilities::play(0, [$give])]);
        $state = EffectGames::play($referee, $origin)->state;
        for ($guard = 0; $guard < 10 && RequestKind::MainPhase !== $state->request?->kind; ++$guard) {
            $state = $referee->settle($state)->state;
            $offer = $referee->offer($state);
            if (null !== $offer && RequestKind::ChooseTargets === $offer->request->kind) {
                $state = $referee->answer($state, 0, 'choose_targets:s0-m6')->state;
            }
        }

        self::assertSame([null, ['s0-m6']], [$state->effects->lasting[0]->amount, $state->effects->lasting[0]->cards]);
        self::assertContains('attack:s0-m6,s1-gig', self::offered($referee, $state));
    }

    /** @param list<StepTaken> $steps */
    private static function last(array $steps): string
    {
        $last = end($steps);

        return false === $last ? '' : $last->step->value;
    }

    /** @param array<string, list<array<string, mixed>>> $lines */
    private static function referee(GameState $state, array $lines): Referee
    {
        return Referee::for($state, null, new SlugCharacteristics(), new LineAbilities($lines));
    }

    /**
     * The cards of `$seat` renamed, wherever they lie.
     *
     * @param array<string, string> $names
     */
    private static function renamed(GameState $state, int $seat, array $names): GameState
    {
        $owner = $state->seat($seat);
        foreach ([ZoneKind::Field, ZoneKind::Legends, ZoneKind::Hand] as $zone) {
            $owner = $owner->withCards($zone, array_map(
                static fn (CardInstance $one): CardInstance => isset($names[$one->id])
                    ? new CardInstance(
                        $one->id,
                        $names[$one->id],
                        $one->owner,
                        $one->faceUp,
                        $one->readiness,
                        $one->lag,
                    )
                    : $one,
                $owner->cards($zone),
            ));
        }

        return $state->withSeat($owner);
    }

    /** @return array<string, mixed> a keyword line, `{Blocker}`, as the CardAst writes it (11.26) */
    private static function keyword(int $index, string $keyword): array
    {
        return ['index' => $index, 'text' => sprintf('{%s} (…)', $keyword), 'genre' => 'keyword', 'rule' => '11.26',
            'status' => 'read', 'keywords' => [$keyword]];
    }

    /** @return array<string, mixed> « When this Unit uses {Blocker}, draw 1. » (Augmented Negotiators' form) */
    private static function whenBlocking(int $index): array
    {
        return ['index' => $index, 'text' => 'When this Unit uses {Blocker}, draw 1.', 'genre' => 'triggered',
            'rule' => '10.16', 'status' => 'read', 'ability' => ['triggers' => [[
                'kind' => 'text', 'timing' => 'when', 'text' => 'When this Unit uses {Blocker}',
                'event' => ['kind' => 'event', 'verbs' => ['use'], 'actor' => [
                    'ref' => 'this', 'types' => ['unit'], 'text' => 'this Unit',
                ], 'keyword' => 'blocker', 'text' => 'this Unit uses {Blocker}'],
            ]], 'quick' => false, 'cost' => null, 'condition' => null, 'effects' => [LineAbilities::draw(1)]]];
    }

    /** @return array<string, mixed> « Rivals must pay +2 €$ to use {Go Solo}. » (Riot Shield's form, unborne) */
    private static function dearer(int $index): array
    {
        return ['index' => $index, 'text' => 'Rivals must pay +2 €$ to use {Go Solo}.', 'genre' => 'persistent',
            'rule' => '10.22', 'status' => 'read', 'ability' => ['triggers' => [], 'quick' => false, 'cost' => null,
                'condition' => null, 'effects' => [['kind' => 'instruction', 'verb' => 'use',
                    'actor' => ['players' => ['rival'], 'text' => 'Rivals'], 'costChange' => ['value' => 2],
                    'keyword' => 'go_solo', 'text' => 'Rivals must pay +2 €$ to use {Go Solo}']]]];
    }

    /** @return array<string, mixed> a Program's text « {Quick} Draw 1. », or « Draw 1. » */
    private static function program(int $index, bool $quick): array
    {
        return ['index' => $index, 'text' => ($quick ? '{Quick} ' : '') . 'Draw 1.', 'genre' => 'program_effect',
            'rule' => '4.14', 'status' => 'read', 'ability' => ['triggers' => [], 'quick' => $quick, 'cost' => null,
                'condition' => null, 'effects' => [LineAbilities::draw(1)]]];
    }

    /** @return array<string, mixed> « {Quick} {Spend} Draw 1. » */
    private static function quickActivated(int $index): array
    {
        return ['index' => $index, 'text' => '{Quick} {Spend} Draw 1.', 'genre' => 'activated', 'rule' => '10.18',
            'status' => 'read', 'ability' => ['triggers' => [], 'quick' => true,
                'cost' => ['eddies' => null, 'spend' => true, 'text' => '{Spend}'],
                'condition' => null, 'effects' => [LineAbilities::draw(1)]]];
    }

    /** @return list<string> */
    private static function offered(Referee $referee, GameState $state): array
    {
        return array_map(
            static fn (LegalAction $action): string => $action->id,
            $referee->offer($state)->actions ?? [],
        );
    }

    private static function field(GameState $state, string $id): CardInstance
    {
        foreach ($state->seat(0)->cards(ZoneKind::Field) as $card) {
            if ($id === $card->id) {
                return $card;
            }
        }

        self::fail(sprintf('%s is not on the field.', $id));
    }
}
