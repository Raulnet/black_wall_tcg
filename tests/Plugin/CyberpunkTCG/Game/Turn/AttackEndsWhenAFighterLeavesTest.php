<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\KnowledgeAbilities;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Card\CurrentPower;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Engine\Settled;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\Attack;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectDuration;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectSource;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectWhile;
use App\Plugin\CyberpunkTCG\Game\State\Effect\LastingEffect;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\TurnInvariants;
use App\Plugin\CyberpunkTCG\Game\State\UnreadableState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use PHPUnit\Framework\TestCase;

/**
 * Cyberpunk E11/2.2.2, ADR 0879, 9.13: « If at any point the attacker or the defending Unit is no longer in the field
 * area, the attack ends » — at the very state the piece leaves, whatever the step, and what is left of the fight is
 * resolved without the attack: a loser waiting for its replacement is still defeated by the opposing Unit
 * (11.4.2.3.1, FAQ A164), 9.22.2. One test per fighter that leaves (the attacker, the defending Unit) and per moment
 * (while an effect of the fight resolves, while a request is open). The measured games 22 and 49 are the origin.
 *
 * Jackie Welles, Mama's Favorite (« If a friendly Unit would be defeated, you may pay 1 €$ to defeat this Legend
 * instead ») keeps a loser waiting; Maelstrom Zealots (power 0, « When this Unit loses a fight, defeat the opposing
 * rival Unit ») defeats the other fighter while the fight is not over.
 */
final class AttackEndsWhenAFighterLeavesTest extends TestCase
{
    private const string SMALL = 'emergency-atlus';

    private const string ZEALOTS = 'maelstrom-zealots';

    private const string SIX = 'psycho-squad';

    /** Game 22: the attacker defeated by the Zealots' effect while the Zealots' defeat waits; then it is defeated. */
    public function test_the_attacker_defeated_by_an_effect_of_the_fight_ends_the_attack(): void
    {
        $state = self::fight(self::unit('s0-a', self::SMALL), self::unit('s1-z', self::ZEALOTS), 1);
        [$referee, $asked] = self::askedJackie($state, 1);

        $after = $referee->settle($referee->answer($asked->state, 1, 'decline_effect')->state);
        self::assertHolds($after);
        self::assertNotContains('s0-a', self::ids($after->state, 0, ZoneKind::Field), 'defeated by the Zealots');
        self::assertGoneAndEnded($after, 's0-a', 0);
        self::assertNotContains('s1-z', self::ids($after->state, 1, ZoneKind::Field), 'FAQ A164: still defeated');
        self::assertContains('s1-z', self::ids($after->state, 1, ZoneKind::Trash));
        self::assertSame([], $after->state->effects->replaced, 'the marks cleared');
        self::assertSame('main_phase', $after->state->request?->kind->value);
    }

    /** Game 22 mirrored: the defending Unit defeated by the attacking Zealots' effect; the Zealots then defeated. */
    public function test_the_defender_defeated_by_an_effect_of_the_fight_ends_the_attack(): void
    {
        $state = self::fight(self::unit('s0-z', self::ZEALOTS), self::unit('s1-x', self::SMALL), 0);
        [$referee, $asked] = self::askedJackie($state, 0);

        $after = $referee->settle($referee->answer($asked->state, 0, 'decline_effect')->state);
        self::assertHolds($after);
        self::assertNotContains('s1-x', self::ids($after->state, 1, ZoneKind::Field), 'defeated by the Zealots');
        self::assertGoneAndEnded($after, 's1-x', 1);
        self::assertContains('s0-z', self::ids($after->state, 0, ZoneKind::Trash), 'FAQ A164: still defeated');
        self::assertSame([], $after->state->effects->replaced);
        self::assertSame('main_phase', $after->state->request?->kind->value);
    }

    /** Game 49: both lose, the defending Unit is defeated at once, the attacker's defeat waits — asked, no attack. */
    public function test_the_defender_defeated_while_a_request_is_open_ends_the_attack(): void
    {
        $state = self::fight(self::unit('s0-a', self::SMALL), self::unit('s1-x', self::SMALL), 0);
        [$referee, $asked] = self::askedJackie($state, 0);
        self::assertNotContains('s1-x', self::ids($asked->state, 1, ZoneKind::Field));
        self::assertNull($asked->state->attack, '9.13: no attack while its defending Unit is in the trash');

        $after = $referee->settle($referee->answer($asked->state, 0, self::accept($referee, $asked))->state);
        self::assertHolds($after);
        self::assertContains('s0-a', self::ids($after->state, 0, ZoneKind::Field), 'replaced: Jackie instead');
        self::assertNotContains('s0-j', self::ids($after->state, 0, ZoneKind::Legends));
        self::assertSame([], $after->state->effects->replaced);
        self::assertSame('main_phase', $after->state->request?->kind->value);
    }

    /** The attacker defeated at once, the defending Unit's defeat waits — asked, no attack; declined, defeated. */
    public function test_the_attacker_defeated_while_a_request_is_open_ends_the_attack(): void
    {
        $state = self::fight(self::unit('s0-a', self::SMALL), self::unit('s1-x', self::SMALL), 1);
        [$referee, $asked] = self::askedJackie($state, 1);
        self::assertNotContains('s0-a', self::ids($asked->state, 0, ZoneKind::Field));
        self::assertNull($asked->state->attack, '9.13: no attack while its attacker is in the trash');

        $after = $referee->settle($referee->answer($asked->state, 1, 'decline_effect')->state);
        self::assertHolds($after);
        self::assertNotContains('s1-x', self::ids($after->state, 1, ZoneKind::Field), '11.4.2.3.1: still defeated');
        self::assertContains('s1-x', self::ids($after->state, 1, ZoneKind::Trash));
        self::assertSame([], $after->state->effects->replaced);
        self::assertSame('main_phase', $after->state->request?->kind->value);
    }

    /**
     * ADR 0880, « while attacking »: Saul Bright: Stormrider (« Other friendly Units have +2 power while attacking »)
     * makes the attacker 6 against 6 — both lose. The defending Unit is defeated at once, the attack ends (9.13), and
     * the attacker, waiting for Jackie, keeps its +2 until its defeat (11.4.2.3.1, 11.23.3).
     */
    public function test_a_loser_waiting_keeps_its_while_attacking_bonus_after_the_attack_ended(): void
    {
        $state = self::fight(self::unit('s0-a', self::SMALL), self::unit('s1-x', self::SIX), 0);
        $state = $state->withSeat($state->seat(0)->withCards(ZoneKind::Field, [
            ...$state->seat(0)->cards(ZoneKind::Field),
            self::unit('s0-s', 'saul-bright-stormrider'),
        ]));
        [$referee, $asked] = self::askedJackie($state, 0);
        self::assertNull($asked->state->attack);
        self::assertSame(6, self::power($asked->state, 's0-a'), 'ADR 0880: 4 + 2 while attacking, until its defeat');

        $after = $referee->settle($referee->answer($asked->state, 0, 'decline_effect')->state);
        self::assertHolds($after);
        self::assertContains('s0-a', self::ids($after->state, 0, ZoneKind::Trash));
        self::assertSame([], $after->state->effects->replaced, 'the fight retained goes with its mark');
    }

    /**
     * ADR 0880, « while fighting »: Synapse Burnout (« A friendly Unit has +1 power for each friendly face-up Legend
     * while fighting rival Units this turn », two face-up Legends: +2) makes the defending Unit 6 against 6. The
     * attacker is defeated at once, the attack ends, and the defending Unit, waiting for Jackie, keeps its +2.
     */
    public function test_a_loser_waiting_keeps_its_while_fighting_bonus_after_the_attack_ended(): void
    {
        $state = self::fight(self::unit('s0-a', self::SIX), self::unit('s1-x', self::SMALL), 1);
        $one = $state->seat(1);
        $one = $one->withCards(ZoneKind::Legends, [
            ...$one->cards(ZoneKind::Legends),
            new CardInstance('s1-r', 'rebecca-having-a-moment', 1, true, null),
        ])->withCards(ZoneKind::Trash, [new CardInstance('s1-p', 'synapse-burnout', 1, true, null)]);
        $source = new EffectSource('s1-p', 'synapse-burnout', 1, null, null, true);
        $burnout = new LastingEffect(
            $source,
            1,
            0,
            'effects.0',
            ['s1-x'],
            2,
            EffectDuration::ThisTurn,
            EffectWhile::WhileFighting,
            3,
        );
        $state = $state->withSeat($one)->withEffects($state->effects->withLasting([$burnout]));
        [$referee, $asked] = self::askedJackie($state, 1);
        self::assertNull($asked->state->attack);
        self::assertSame(6, self::power($asked->state, 's1-x'), 'ADR 0880: 4 + 2 while fighting, until its defeat');

        $after = $referee->settle($referee->answer($asked->state, 1, 'decline_effect')->state);
        self::assertHolds($after);
        self::assertContains('s1-x', self::ids($after->state, 1, ZoneKind::Trash));
        self::assertSame(4, self::power($after->state, 's1-x'), 'in the trash, no fight any more');
    }

    /**
     * 9.13 in the React Step: the defending player reacts with Overwatch (Panam's Gift) — « {Quick} 1 €$, {Spend}
     * Discard 1. Defeat a spent rival Unit with cost equal to or less than the discarded card's cost » — on the
     * attacker. The attack ends at the step the attacker leaves; the Main Phase resumes, no React Step reopened.
     */
    public function test_a_reaction_that_defeats_the_attacker_ends_the_attack_at_that_step(): void
    {
        $attacker = new CardInstance('s0-a', self::SMALL, 0, true, Readiness::Spent);
        $state = self::fight($attacker, self::unit('s1-x', self::SMALL), 1);
        $one = $state->seat(1)
            ->withCards(ZoneKind::Field, [
                self::unit('s1-x', self::SMALL),
                (new CardInstance('s1-o', 'overwatch-panam-s-gift', 1, true, Readiness::Ready))->withEquippedTo('s1-x'),
            ])
            ->withCards(ZoneKind::Hand, [new CardInstance('s1-h', 'rockn-rockerboy', 1)]);
        $state = $state->withSeat($one)
            ->withAttack(new Attack('s0-a', 's1-x', AttackStep::React))
            ->withRequest(new PendingRequest(1, RequestKind::React));
        $referee = self::referee($state);
        $offered = array_map(static fn ($action): string => $action->id, $referee->offer($state)->actions ?? []);
        $activate = array_values(array_filter($offered, static fn (string $id): bool => str_starts_with(
            $id,
            'react_activate:s1-o',
        )));
        self::assertNotSame([], $activate, implode(', ', $offered));

        $steps = [];
        $answer = $referee->answer($state, 1, $activate[0]);
        $current = $answer->state;
        for ($i = 0; $i < 20; ++$i) {
            $settled = $referee->settle($current);
            array_push($steps, ...$settled->steps);
            $current = $settled->state;
            if (null === $current->request || !$current->request->kind->isEffect()) {
                break;
            }
            $first = $referee->offer($current)?->actions[0]->id ?? self::fail('nothing offered');
            $current = $referee->answer($current, (int) $current->request->seat, $first)->state;
            self::assertSame([], TurnInvariants::violations($current), 'after an answer');
        }
        $settled = $referee->settle($current);
        array_push($steps, ...$settled->steps);
        foreach ($steps as $step) {
            self::assertSame([], TurnInvariants::violations($step->state), $step->step->value);
        }
        self::assertContains('s0-a', self::ids($settled->state, 0, ZoneKind::Trash), 'defeated by the reaction');
        self::assertNull($settled->state->attack, '9.13');
        self::assertSame('main_phase', $settled->state->request?->kind->value, '9.24: no React Step reopened');
        self::assertNotContains('resume_react_step', array_map(static fn ($s): string => $s->step->value, $steps));
    }

    /** Contract 1.15: the fight a loser keeps reads back; a payload before 1.15 that carries one throws. */
    public function test_the_fight_retained_is_a_place_of_the_contract_1_15(): void
    {
        $state = self::fight(self::unit('s0-a', self::SMALL), self::unit('s1-x', self::SMALL), 0);
        [, $asked] = self::askedJackie($state, 0);
        $payload = $asked->state->toArray();
        self::assertSame(['attacker' => 's0-a', 'target' => 's1-x'], $payload['effects']['replaced'][0]['fight']);
        self::assertEquals($asked->state, GameStateVersion::read(GameStateVersion::CURRENT, $payload));

        $this->expectException(UnreadableState::class);
        GameStateVersion::read(GameStateVersion::HOLDER_KEPT, $payload);
    }

    /** @return array{0: Referee, 1: Settled} the referee, and the fight settled up to Jackie's « may » of `$seat` */
    private static function askedJackie(GameState $state, int $seat): array
    {
        $referee = self::referee($state);
        $asked = $referee->settle($state);
        self::assertHolds($asked);
        self::assertSame('optional_effect', $asked->state->request?->kind->value, '10.26: Jackie asked');
        self::assertSame($seat, $asked->state->request->seat);

        return [$referee, $asked];
    }

    /** No state of the steps names an attack whose attacker or defending Unit has left the field (9.13). */
    private static function assertHolds(Settled $settled): void
    {
        foreach ([...$settled->steps, $settled] as $at) {
            self::assertSame([], TurnInvariants::violations($at->state), $at instanceof Settled ? 'at rest' : sprintf(
                'after `%s`',
                $at->step->value,
            ));
        }
    }

    /** The step that moved `$id` out of the field leaves no attack behind. */
    private static function assertGoneAndEnded(Settled $settled, string $id, int $seat): void
    {
        foreach ($settled->steps as $step) {
            if (ZoneKind::Field !== $step->state->seat($seat)->zoneOf($id)) {
                self::assertNull($step->state->attack, sprintf('9.13: ended at `%s`', $step->step->value));

                return;
            }
        }
        self::fail($id . ' never left the field');
    }

    private static function accept(Referee $referee, Settled $settled): string
    {
        foreach ($referee->offer($settled->state)->actions ?? [] as $action) {
            if ('apply_effect' === $action->id) {
                return $action->id;
            }
        }
        self::fail('apply_effect not offered');
    }

    /** `$attacker` of seat 0 fights `$defender` of seat 1; Jackie Welles face up with one ready €$ for `$jackie`. */
    private static function fight(CardInstance $attacker, CardInstance $defender, int $jackie): GameState
    {
        $deck = static fn (int $seat): array => array_map(
            static fn (int $i): CardInstance => new CardInstance(sprintf('s%d-d%d', $seat, $i), self::SMALL, $seat),
            range(1, 5),
        );
        $seats = [
            (new SeatState(0))->withCards(ZoneKind::Field, [$attacker])->withCards(ZoneKind::Deck, $deck(0)),
            (new SeatState(1))->withCards(ZoneKind::Field, [$defender])->withCards(ZoneKind::Deck, $deck(1)),
        ];
        $state = (new GameState(7, $seats))->withFirstPlayer(0)->withTurn(3, 0, Phase::Main);
        $state = $state->withSeat($state->seat($jackie)
            ->withCards(ZoneKind::Legends, [new CardInstance(
                sprintf('s%d-j', $jackie),
                'jackie-welles-mama-s-favorite',
                $jackie,
                true,
                null,
            )])
            ->withCards(ZoneKind::Eddies, [
                new CardInstance(sprintf('s%d-e', $jackie), self::SMALL, $jackie, false, Readiness::Ready),
            ]));

        return $state->withAttack(new Attack($attacker->id, $defender->id, AttackStep::Fight));
    }

    private static function power(GameState $state, string $id): int
    {
        return (new CurrentPower(new AbilityCharacteristics(Corpus::tracked(), self::abilities())))->of($state, $id);
    }

    private static function referee(GameState $state): Referee
    {
        $abilities = self::abilities();

        return Referee::for($state, null, new AbilityCharacteristics(Corpus::tracked(), $abilities), $abilities);
    }

    private static function abilities(): Abilities
    {
        return KnowledgeAbilities::inPlugin(Corpus::ROOT . '/src/Plugin/CyberpunkTCG');
    }

    private static function unit(string $id, string $card): CardInstance
    {
        return new CardInstance($id, $card, (int) str_starts_with($id, 's1'), true, Readiness::Ready);
    }

    /** @return list<string> */
    private static function ids(GameState $state, int $seat, ZoneKind $zone): array
    {
        return array_map(static fn (CardInstance $card): string => $card->id, $state->seat($seat)->cards($zone));
    }
}
