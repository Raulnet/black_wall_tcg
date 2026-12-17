<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\KnowledgeAbilities;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Engine\Settled;
use App\Plugin\CyberpunkTCG\Game\State\Attack;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\TurnInvariants;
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
