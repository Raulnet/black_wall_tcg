<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\KnowledgeAbilities;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Engine\Settled;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\Attack;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\RequestInvariants;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The replacements — cyberpunk E8/2.21, 10.24 to 10.30, on the CardAst of the corpus: Deadman Transmitter (mandatory,
 * a Gear's line its holder inherits), Jackie Welles, Mama's Favorite (optional, « pay 1 €$ … instead ») and Alt
 * Cunningham (« the Gig isn't stolen », ADR 0528). The units around them print no ability (`rockn-rockerboy` 8,
 * `emergency-atlus` 4).
 */
final class ReplacementsTest extends TestCase
{
    private const string BIG = 'rockn-rockerboy';

    private const string SMALL = 'emergency-atlus';

    /** 10.24, FAQ A73: the Deadman Transmitter is defeated instead of its holder, which still lost the fight. */
    public function test_a_deadman_transmitter_is_defeated_instead_of_the_unit_that_lost_the_fight(): void
    {
        $state = self::fighting([self::gear('s1-g', 'deadman-transmitter', 's1-x')]);
        $settled = self::referee($state)->settle($state);
        $fight = self::first($settled, 'fight');

        self::assertSame(['s1-x'], $fight['losers'], 'FAQ A73: it lost the fight');
        self::assertSame([], $fight['defeated'], 'its defeat waits for the replacement');
        self::assertSame('s1-g', $fight['replacement']['card'], 'the replacement opened by the fight (10.25)');
        self::assertTrue(self::finished($settled)['replacement']['applied']);
        self::assertContains('s1-x', self::ids($settled->state, 1, ZoneKind::Field), 'not defeated (10.25)');
        self::assertContains('s1-g', self::ids($settled->state, 1, ZoneKind::Trash), 'defeated instead');
        self::assertNull($settled->state->attack, 'the attack ended');
        self::assertSame([], $settled->state->effects->replaced, 'the marks cleared once the action is settled');
        self::assertNull($settled->state->effects->suspended);
    }

    /**
     * 10.25 from an effect: Adam Smasher's « Defeat all other Units » meets the Deadman Transmitter — its effect waits,
     * suspended, the replacement resolves, then the same instruction is done again: the other Units defeated, not the
     * one replaced.
     */
    public function test_a_defeat_by_an_effect_waits_for_its_replacement_then_resumes(): void
    {
        $state = self::state([], [
            self::unit('s1-x', self::SMALL),
            self::gear('s1-g', 'deadman-transmitter', 's1-x'),
            self::unit('s1-y', self::BIG),
        ]);
        $zero = $state->seat(0)
            ->withCards(ZoneKind::Hand, [new CardInstance('s0-h', 'adam-smasher-metal-over-meat', 0)])
            ->withCards(ZoneKind::Eddies, array_map(
                static fn (int $i): CardInstance => self::eddie('s0-e' . $i, 0),
                range(1, 9),
            ));
        $state = $state->withSeat($zero)->withRequest(new PendingRequest(0, RequestKind::MainPhase));
        $referee = self::referee($state);
        $after = $referee->settle($referee->answer($state, 0, 'play_unit:s0-h')->state);
        $steps = array_map(static fn ($step): array => [$step->step->value, $step->revealed], $after->steps);

        $opened = array_values(array_filter($steps, static fn (array $s): bool => 'open_replacement' === $s[0]));
        self::assertCount(1, $opened, json_encode($steps, JSON_THROW_ON_ERROR));
        self::assertTrue($opened[0][1]['suspended'], 'Adam Smasher\'s effect waits');
        self::assertSame(['s1-x'], self::ids($after->state, 1, ZoneKind::Field), 'replaced, the other defeated');
        self::assertSame(['s1-y', 's1-g'], self::ids($after->state, 1, ZoneKind::Trash), 'the Deadman first, on top');
        self::assertNull($after->state->effects->suspended);
        self::assertNull($after->state->effects->resolving);
        self::assertSame([], $after->state->effects->replaced);
    }

    /**
     * FAQ A72, 10.28.1 (E8/2.23.4): two Deadman Transmitters on one Unit — two mandatory replacements of one defeat:
     * the affected player, seat 1, chooses which applies, `order_replacements` served in the order of the area; the
     * one chosen is defeated, the other is not offered (10.25: the defeat no longer comes), never twice (10.29.1).
     */
    #[DataProvider('deadmanOrders')]
    public function test_two_deadman_transmitters_ask_the_affected_player_which_one_is_defeated(
        string $answer,
        string $defeated,
        string $kept,
    ): void {
        $state = self::fighting([
            self::gear('s1-g', 'deadman-transmitter', 's1-x'),
            self::gear('s1-h', 'deadman-transmitter', 's1-x'),
        ]);
        $referee = self::referee($state);
        $settled = $referee->settle($state);
        self::assertSame('order_replacements', $settled->state->request?->kind->value, '10.28.1: asked');
        self::assertSame(1, $settled->state->request->seat, 'of the affected player');
        $asked = self::first($settled, 'fight')['replacement'];
        self::assertSame('order_replacements', $asked['request'], 'the fight asks, in its own step');
        self::assertSame(['s1-g', 's1-h'], array_column($asked['replacements'], 'card'));
        self::assertSame([], RequestInvariants::violations($settled->state), 'asked while two are undecided');
        $none = $settled->state->withEffects($settled->state->effects->withReplaced([]));
        self::assertStringContainsString('(10.28.1)', implode("\n", RequestInvariants::violations($none)));
        $offer = $referee->offer($settled->state);
        self::assertNotNull($offer);
        self::assertSame(
            ['apply_replacement:r0', 'apply_replacement:r1'],
            array_map(static fn ($action): string => $action->id, $offer->actions),
            'in the order of the area',
        );

        $after = $referee->settle($referee->answer($settled->state, 1, $answer)->state);
        $finished = array_filter(
            $after->steps,
            static fn ($step): bool => 'finish_effect' === $step->step->value && isset($step->revealed['replacement']),
        );
        self::assertCount(1, $finished, 'the other Deadman is not offered: the defeat no longer comes (10.25)');
        self::assertContains('s1-x', self::ids($after->state, 1, ZoneKind::Field));
        self::assertSame([$defeated], self::ids($after->state, 1, ZoneKind::Trash), 'the one chosen defeated');
        self::assertContains($kept, self::ids($after->state, 1, ZoneKind::Field), 'the other still equipped');
        self::assertSame([], $after->state->effects->replaced);
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function deadmanOrders(): iterable
    {
        yield 'the first met' => ['apply_replacement:r0', 's1-g', 's1-h'];
        yield 'the second met' => ['apply_replacement:r1', 's1-h', 's1-g'];
    }

    /** 10.26: Jackie's « you may pay 1 €$ » is asked of her controller; accepted, she is defeated instead. */
    public function test_jackie_welles_accepted_pays_and_is_defeated_instead(): void
    {
        $state = self::jackie(1);
        $referee = self::referee($state);
        $settled = $referee->settle($state);
        self::assertSame('optional_effect', $settled->state->request?->kind->value, '10.26: asked');
        self::assertSame(1, $settled->state->request->seat, 'of the player affected');

        $answered = $referee->answer($settled->state, 1, self::accept($referee, $settled->state));
        $after = $referee->settle($answered->state);
        self::assertContains('s1-x', self::ids($after->state, 1, ZoneKind::Field), 'not defeated');
        self::assertNotContains('s1-j', self::ids($after->state, 1, ZoneKind::Legends), 'Jackie defeated instead');
        self::assertSame(0, self::ready($after->state, 1), 'the €$ paid');
        self::assertTrue(self::finished($after)['replacement']['applied']);
    }

    /** Declined, the Unit is defeated as it would have been — and Jackie is not offered again (10.29.1). */
    public function test_jackie_welles_declined_lets_the_defeat_happen(): void
    {
        $state = self::jackie(1);
        $referee = self::referee($state);
        $settled = $referee->settle($state);
        self::assertSame('optional_effect', $settled->state->request?->kind->value);

        $after = $referee->settle($referee->answer($settled->state, 1, 'decline_effect')->state);
        self::assertNotContains('s1-x', self::ids($after->state, 1, ZoneKind::Field), 'defeated');
        self::assertContains('s1-j', self::ids($after->state, 1, ZoneKind::Legends));
        self::assertSame(1, self::ready($after->state, 1));
        self::assertFalse(self::finished($after)['replacement']['applied']);
    }

    /** 10.27: no €$ to pay, the replacement is impossible — nobody is asked, the Unit is defeated. */
    public function test_jackie_welles_without_eddies_cannot_replace(): void
    {
        $state = self::jackie(0);
        $settled = self::referee($state)->settle($state);

        self::assertNotSame('optional_effect', $settled->state->request?->kind->value);
        self::assertNotContains('s1-x', self::ids($settled->state, 1, ZoneKind::Field), 'defeated');
        self::assertContains('s1-j', self::ids($settled->state, 1, ZoneKind::Legends));
    }

    /**
     * 10.27 (E8/2.23.13): « Defeat all other Units » meets Jackie once per friendly Unit; defeated instead of the
     * first, she is in no area any more — the others are defeated, nobody asked, and none of her marks remains.
     */
    #[DataProvider('jackieAreas')]
    public function test_jackie_welles_gone_replaces_none_of_the_other_defeats(ZoneKind $area): void
    {
        [$referee, $settled] = self::smashed($area);
        self::assertSame('optional_effect', $settled->state->request?->kind->value);

        $after = $referee->settle($referee->answer($settled->state, 1, 'apply_effect')->state);
        self::assertSame('main_phase', $after->state->request?->kind->value, 'nothing more asked');
        self::assertSame(['s1-x'], self::ids($after->state, 1, ZoneKind::Field), 'the first replaced, the others not');
        self::assertSame([], self::ids($after->state, 1, ZoneKind::Legends));
        self::assertSame(['s1-j'], self::ids($after->state, 1, ZoneKind::Removed));
        self::assertEqualsCanonicalizing(['s1-y', 's1-z'], self::ids($after->state, 1, ZoneKind::Trash));
        self::assertSame(2, self::ready($after->state, 1), 'one €$ paid, once');
        self::assertSame([], $after->state->effects->replaced);
        self::assertNull($after->state->effects->suspended);
    }

    /** Declined for one Unit, she is still offered for the next (10.29.1: that same action only). */
    #[DataProvider('jackieAreas')]
    public function test_jackie_welles_declined_is_offered_for_the_next_defeat(ZoneKind $area): void
    {
        [$referee, $settled] = self::smashed($area);
        $next = $referee->settle($referee->answer($settled->state, 1, 'decline_effect')->state);
        self::assertSame('optional_effect', $next->state->request?->kind->value, 'offered again');

        $after = $referee->settle($referee->answer($next->state, 1, 'apply_effect')->state);
        $saved = ZoneKind::Field === $area ? [] : ['s1-y'];
        self::assertSame($saved, self::ids($after->state, 1, ZoneKind::Field), 'on the field, her own defeat is next');
        self::assertSame(['s1-j'], self::ids($after->state, 1, ZoneKind::Removed));
        self::assertSame([], $after->state->effects->replaced);
    }

    /** @return iterable<string, array{ZoneKind}> */
    public static function jackieAreas(): iterable
    {
        yield 'on the field' => [ZoneKind::Field];
        yield 'in the Legends area' => [ZoneKind::Legends];
    }

    /** 11.5.1.5, ADR 0528: Alt Cunningham discards a card of that Gig's value — the die does not move. */
    public function test_alt_cunningham_prevents_the_steal_and_the_die_stays(): void
    {
        $alt = self::unit('s1-a', 'alt-cunningham-mother-of-daemons');
        $state = self::state([self::unit('s0-a', self::BIG)], [$alt]);
        $one = $state->seat(1)
            ->withDice(ZoneKind::Gig, [new GigDie(1, DieShape::D6, 4), new GigDie(1, DieShape::D8, 5)])
            ->withCards(ZoneKind::Hand, [new CardInstance('s1-h', self::SMALL, 1)]); // cost 3
        $chosen = [new DieIdentity(1, DieShape::D6), new DieIdentity(1, DieShape::D8)];
        $state = $state->withSeat($one)->withAttack(new Attack('s0-a', null, AttackStep::Steal, $chosen));
        $state = self::withValue($state, DieShape::D8, 3);
        $referee = self::referee($state);
        $settled = $referee->settle($state);

        self::assertSame('optional_effect', $settled->state->request?->kind->value, 'asked of Alt\'s controller');
        $chose = $referee->settle($referee->answer($settled->state, 1, self::accept($referee, $settled->state))->state);
        self::assertSame('choose_targets', $chose->state->request?->kind->value, 'the card to discard');
        $offer = $referee->offer($chose->state);
        self::assertNotNull($offer);
        self::assertSame(['choose_targets:s1-h', 'choose_no_target'], array_map(
            static fn ($a): string => $a->id,
            $offer->actions,
        ), 'the card of cost 3, the value of the d8 — or none, a hand being hidden');
        $after = $referee->settle($referee->answer($chose->state, 1, $offer->actions[0]->id)->state);
        $steal = self::first($after, 'steal');
        self::assertCount(1, $steal['stolen'], 'the d6 stolen');
        self::assertSame([['owner' => 1, 'shape' => 'd8']], $steal['prevented'], 'the d8 not stolen');
        self::assertSame(['d8'], array_map(
            static fn (GigDie $die): string => $die->shape->value,
            $after->state->seat(1)->dice(ZoneKind::Gig),
        ));
        self::assertContains('s1-h', self::ids($after->state, 1, ZoneKind::Trash), 'discarded');
    }

    /** The state while a replacement is open re-reads to the byte under 1.9. */
    public function test_a_replacement_open_re_reads_identical(): void
    {
        $state = self::jackie(1);
        $settled = self::referee($state)->settle($state);
        self::assertNotSame([], $settled->state->effects->replaced);
        $json = json_encode($settled->state->toArray(), JSON_THROW_ON_ERROR);
        $stored = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($stored);

        self::assertEquals($settled->state, GameStateVersion::read(GameStateVersion::CURRENT, $stored));
    }

    /**
     * Adam Smasher, Metal Over Meat, played by seat 0 against `s1-x`, Jackie in `$area`, `s1-y`, `s1-z`, three Eddies.
     *
     * @return array{Referee, Settled}
     */
    private static function smashed(ZoneKind $area): array
    {
        $jackie = new CardInstance(
            's1-j',
            'jackie-welles-mama-s-favorite',
            1,
            true,
            ZoneKind::Field === $area ? Readiness::Ready : null,
        );
        $units = [self::unit('s1-x', self::SMALL), self::unit('s1-y', self::BIG), self::unit('s1-z', self::SMALL)];
        if (ZoneKind::Field === $area) {
            array_splice($units, 1, 0, [$jackie]);
        }
        $state = self::state([], $units);
        $eddies = static fn (int $seat, int $count): array => array_map(
            static fn (int $i): CardInstance => self::eddie(sprintf('s%d-e%d', $seat, $i), $seat),
            range(1, $count),
        );
        $zero = $state->seat(0)
            ->withCards(ZoneKind::Hand, [new CardInstance('s0-h', 'adam-smasher-metal-over-meat', 0)])
            ->withCards(ZoneKind::Eddies, $eddies(0, 9));
        $one = $state->seat(1)
            ->withCards(ZoneKind::Legends, ZoneKind::Legends === $area ? [$jackie] : [])
            ->withCards(ZoneKind::Eddies, $eddies(1, 3));
        $state = $state->withSeat($zero)->withSeat($one)
            ->withRequest(new PendingRequest(0, RequestKind::MainPhase));
        $referee = self::referee($state);

        return [$referee, $referee->settle($referee->answer($state, 0, 'play_unit:s0-h')->state)];
    }

    /** `s1-x` fights and loses, Jackie Welles face up in seat 1's Legends area, `$eddies` ready Eddies there. */
    private static function jackie(int $eddies): GameState
    {
        $state = self::fighting([]);
        $one = $state->seat(1)
            ->withCards(ZoneKind::Legends, [new CardInstance('s1-j', 'jackie-welles-mama-s-favorite', 1, true, null)])
            ->withCards(ZoneKind::Eddies, array_map(
                static fn (int $i): CardInstance => self::eddie('s1-e' . $i, 1),
                0 === $eddies ? [] : range(1, $eddies),
            ));

        return $state->withSeat($one);
    }

    /**
     * `s0-a` (power 8) fights `s1-x` (power 4) with `$extra` on seat 1's field.
     *
     * @param list<CardInstance> $extra
     */
    private static function fighting(array $extra): GameState
    {
        $state = self::state([self::unit('s0-a', self::BIG)], [self::unit('s1-x', self::SMALL), ...$extra]);

        return $state->withAttack(new Attack('s0-a', 's1-x', AttackStep::Fight));
    }

    private static function withValue(GameState $state, DieShape $shape, int $value): GameState
    {
        $dice = array_map(
            static fn (GigDie $die): GigDie => $die->shape === $shape ? new GigDie($die->owner, $shape, $value) : $die,
            $state->seat(1)->dice(ZoneKind::Gig),
        );

        return $state->withSeat($state->seat(1)->withDice(ZoneKind::Gig, $dice));
    }

    private static function accept(Referee $referee, GameState $state): string
    {
        $offer = $referee->offer($state);
        self::assertNotNull($offer);
        foreach ($offer->actions as $action) {
            if ('apply_effect' === $action->id) {
                return $action->id;
            }
        }
        self::fail(implode(', ', array_map(static fn ($a): string => $a->id, $offer->actions)));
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

    private static function eddie(string $id, int $seat): CardInstance
    {
        return new CardInstance($id, self::SMALL, $seat, false, Readiness::Ready);
    }

    private static function gear(string $id, string $card, string $holder): CardInstance
    {
        return (new CardInstance($id, $card, (int) str_starts_with($id, 's1'), true, null))->withEquippedTo($holder);
    }

    /**
     * @param list<CardInstance> $zero
     * @param list<CardInstance> $one
     */
    private static function state(array $zero, array $one): GameState
    {
        $deck = static fn (int $seat): array => array_map(
            static fn (int $i): CardInstance => new CardInstance(sprintf('s%d-d%d', $seat, $i), self::SMALL, $seat),
            range(1, 5),
        );
        $seats = [
            (new SeatState(0))->withCards(ZoneKind::Field, $zero)->withCards(ZoneKind::Deck, $deck(0)),
            (new SeatState(1))->withCards(ZoneKind::Field, $one)->withCards(ZoneKind::Deck, $deck(1)),
        ];

        return (new GameState(7, $seats))->withFirstPlayer(0)->withTurn(3, 0, Phase::Main);
    }

    /** @return list<string> */
    private static function steps(Settled $settled): array
    {
        return array_map(static fn ($step): string => $step->step->value, $settled->steps);
    }

    /** @return array<string, mixed> */
    private static function first(Settled $settled, string $name): array
    {
        foreach ($settled->steps as $step) {
            if ($name === $step->step->value) {
                return $step->revealed;
            }
        }
        self::fail($name . ' not taken: ' . implode(', ', self::steps($settled)));
    }

    /** @return array<string, mixed> the `finish_effect` of the replacement */
    private static function finished(Settled $settled): array
    {
        foreach ($settled->steps as $step) {
            if ('finish_effect' === $step->step->value && isset($step->revealed['replacement'])) {
                return $step->revealed;
            }
        }
        self::fail('no replacement finished: ' . implode(', ', self::steps($settled)));
    }

    /** @return list<string> */
    private static function ids(GameState $state, int $seat, ZoneKind $zone): array
    {
        return array_map(static fn (CardInstance $card): string => $card->id, $state->seat($seat)->cards($zone));
    }

    private static function ready(GameState $state, int $seat): int
    {
        return \count(array_filter(
            $state->seat($seat)->cards(ZoneKind::Eddies),
            static fn (CardInstance $card): bool => Readiness::Ready === $card->readiness,
        ));
    }
}
