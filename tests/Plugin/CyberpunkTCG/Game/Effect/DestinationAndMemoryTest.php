<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\KnowledgeAbilities;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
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
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use PHPUnit\Framework\TestCase;

/**
 * The destination of a Program and the memory of a Gear — cyberpunk E8/2.23.5, on the CardAst of the corpus: a
 * Program played that goes under its owner's deck once resolved (Lizzy Wizzy, Alt Cunningham, 11.15.3, FAQ A160),
 * the holder a Gear remembers when its {Defeated} meets (The Relic, FAQ A265), the card chosen before « instead »
 * (The Heist, FAQ A263, A264), `equip` that narrows the holder (Viktor Vektor, FAQ A284), `sell` by an effect
 * (Bootleg Black Sapphire Show, FAQ A50 to A53), and the two CardAst forms retouched (Padre, Wraith Marauders).
 * One test per line executed; the cards around them print no ability (`emergency-atlus` 4, `rockn-rockerboy` 8).
 */
final class DestinationAndMemoryTest extends TestCase
{
    private const string SMALL = 'emergency-atlus';

    private const string BIG = 'rockn-rockerboy';

    /** A Program of cost 3 with no target: « The next time a friendly Unit wins a fight by 3+ power … ». */
    private const string PROGRAM = 'appetite-for-destruction';

    /** 11.15.3, FAQ A160: the Program played from the hand resolves, then goes under the deck, never to the trash. */
    public function test_lizzy_wizzy_plays_a_program_from_the_hand_and_bottom_decks_it(): void
    {
        $state = self::main(self::state([], []), 5);
        $zero = $state->seat(0)->withCards(ZoneKind::Hand, [
            new CardInstance('s0-l', 'lizzy-wizzy-delicate-weapon', 0),
            new CardInstance('s0-p', self::PROGRAM, 0),
        ]);
        $answers = ['apply_effect', 'choose_targets:s0-p'];
        [$after, $asked] = self::play($state->withSeat($zero), 'play_unit:s0-l', $answers);

        self::assertContains('choose_targets:s0-p', self::offered($asked), 'cost 3 or less, from the hand');
        self::assertSame('s0-p', self::last($after, ZoneKind::Deck), 'under its owner\'s deck');
        self::assertNotContains('s0-p', self::ids($after, 0, ZoneKind::Trash), 'A160: never in the trash');
        self::assertFalse(self::find($after, 's0-p')?->faceUp, 'face down');
        self::assertSame([], $after->effects->lasting, 'the effect that remembered it is spent');
        self::assertNotSame([], $after->effects->delayed, 'its own effect resolved first');
    }

    /** The same from the trash, and declined: the Program stays where it is. */
    public function test_lizzy_wizzy_plays_a_program_from_the_trash_or_declines(): void
    {
        $origin = self::main(self::state([], []), 5);
        $zero = $origin->seat(0)
            ->withCards(ZoneKind::Hand, [new CardInstance('s0-l', 'lizzy-wizzy-delicate-weapon', 0)])
            ->withCards(ZoneKind::Trash, [new CardInstance('s0-p', self::PROGRAM, 0, true)]);
        $state = $origin->withSeat($zero);
        [$played] = self::play($state, 'play_unit:s0-l', ['apply_effect', 'choose_targets:s0-p']);
        [$declined] = self::play($state, 'play_unit:s0-l', ['decline_effect']);

        self::assertSame('s0-p', self::last($played, ZoneKind::Deck));
        self::assertSame(['s0-p'], self::ids($declined, 0, ZoneKind::Trash), 'not played, nothing happens');
    }

    /**
     * 11.11.2, 11.15.3, FAQ A39 to A41: « 1 €$, {Spend} Play a Program from your trash. Bottom-deck it after you play
     * it. (You still pay its cost.) » — its cost paid, then under the deck.
     */
    public function test_alt_cunningham_plays_a_program_from_the_trash_paying_its_cost(): void
    {
        [$after] = self::play(self::alt(4), 'activate:s0-a,l1', ['choose_targets:s0-p']);

        self::assertSame(0, self::ready($after, 0), '1 €$ for the line, 3 €$ for the Program');
        self::assertSame('s0-p', self::last($after, ZoneKind::Deck));
        self::assertNotSame([], $after->effects->delayed, 'it was played');
    }

    /**
     * E8/2.23.6, ADR 0707, 11.7.1.1, 11.7.1.2: only the Programs the seat can pay for are offered, at the cost it
     * would pay — 4 €$ left once the line is paid: `appetite-for-destruction` (3) is, `carnage-at-the-colosseum` (6)
     * is not, unless two friendly Gigs of 8+ bring it to 4 (its own « -1 €$ for each … »).
     */
    public function test_alt_cunningham_offers_only_the_programs_it_can_pay_for(): void
    {
        $carnage = new CardInstance('s0-c', 'carnage-at-the-colosseum', 0, true);
        $state = self::alt(5);
        $state = $state->withSeat($state->seat(0)->withCards(ZoneKind::Trash, [
            $carnage,
            ...$state->seat(0)->cards(ZoneKind::Trash),
        ]));
        [, $asked] = self::play($state, 'activate:s0-a,l1', ['choose_targets:s0-p']);
        $gigs = $state->seat(0)->withDice(ZoneKind::Gig, [
            new GigDie(0, DieShape::D10, 8),
            new GigDie(0, DieShape::D12, 9),
        ]);
        [$cheaper, $both] = self::play($state->withSeat($gigs), 'activate:s0-a,l1', ['choose_targets:s0-c']);

        self::assertSame(['choose_targets:s0-p'], $asked[0], 'cost 6 for 4 €$: not offered');
        self::assertSame(['choose_targets:s0-c', 'choose_targets:s0-p'], $both[0], 'cost 6 - 2 = 4: offered');
        self::assertSame('s0-c', self::last($cheaper, ZoneKind::Deck), 'played for 4 €$, then bottom-decked');
        self::assertSame(0, self::ready($cheaper, 0));
    }

    /**
     * E8/2.23.6, 10.7: no Program payable once the line is paid — nothing is offered and the effect plays nothing;
     * none payable at all, the line has nothing to choose and is not activated (10.20.1) — judged before its costs
     * are paid, Alt herself (ready, a Sell Tag) still among the payers: 1 Eddy and Alt are 2 €$ for a cost of 3.
     */
    public function test_alt_cunningham_offers_nothing_when_no_program_can_be_paid_for(): void
    {
        [$after, $asked] = self::play(self::alt(3), 'activate:s0-a,l1', ['choose_targets:s0-p']);
        $refused = self::referee(self::alt(1))->answer(self::alt(1), 0, 'activate:s0-a,l1')->verdict;

        self::assertSame([], $asked, '2 €$ left for a cost of 3: no choice asked');
        self::assertSame(['s0-p'], self::ids($after, 0, ZoneKind::Trash), 'not played');
        self::assertSame(2, self::ready($after, 0), 'the line paid, nothing more');
        self::assertSame([], $after->effects->delayed, 'nothing played to bottom-deck');
        self::assertSame('10.20.1', $refused->rule, 'no Program it could pay for: not activated');
    }

    /**
     * ADR 0798, FAQ A265, ADR 0551, E8/2.23.7: The Relic's holder defeated in a fight — its {Defeated}, read on the
     * holder (4.11.3), plays another Unit from the trash, never that holder, then bottom-decks the holder; the Relic,
     * gone to the trash with it, stays there (A265).
     */
    public function test_the_relic_triggers_when_its_holder_is_defeated_in_a_fight(): void
    {
        $relic = (new CardInstance('s0-r', 'the-relic-experimental-biochip', 0, true, null))->withEquippedTo('s0-h');
        $state = self::state([self::unit('s0-h', self::SMALL), $relic], [self::unit('s1-b', self::BIG)]);
        $state = $state->withSeat($state->seat(0)->withCards(ZoneKind::Trash, [
            new CardInstance('s0-t', self::BIG, 0, true),
        ]))->withAttack(new Attack('s0-h', 's1-b', AttackStep::Fight));
        [$after, $asked] = self::play($state, null, ['choose_targets:s0-t']);

        self::assertNotContains('choose_targets:s0-h', self::offered($asked), 'another Unit: not its holder');
        self::assertContains('s0-t', self::ids($after, 0, ZoneKind::Field), 'played for free');
        self::assertSame('s0-h', self::last($after, ZoneKind::Deck), 'the holder bottom-decked');
        self::assertSame(['s0-r'], self::ids($after, 0, ZoneKind::Trash), 'A265: the Relic stays in the trash');
    }

    /**
     * ADR 0798: the holder defeated by an effect (Don't Fear the Reaper: « Spend all rival Units. Then, defeat a spent
     * Unit. ») — the Relic's {Defeated} triggers for its controller just the same; the Relic stays in the trash (A265).
     */
    public function test_the_relic_triggers_when_its_holder_is_defeated_by_an_effect(): void
    {
        $relic = (new CardInstance('s1-r', 'the-relic-experimental-biochip', 1, true, null))->withEquippedTo('s1-h');
        $state = self::main(self::state([], [self::unit('s1-h', self::SMALL), $relic]), 7);
        $state = $state->withSeat($state->seat(0)->withCards(ZoneKind::Hand, [
            new CardInstance('s0-p', 'don-t-fear-the-reaper', 0),
        ]))->withSeat($state->seat(1)->withCards(ZoneKind::Trash, [new CardInstance('s1-t', self::BIG, 1, true)]));
        [$after, $asked] = self::play($state, 'play_program:s0-p', ['choose_targets:s1-h', 'choose_targets:s1-t']);

        self::assertContains('choose_targets:s1-t', self::offered($asked), 'its {Defeated} offers seat 1\'s trash');
        self::assertSame(['s1-t'], self::ids($after, 1, ZoneKind::Field), 'played for free');
        $deck = $after->seat(1)->cards(ZoneKind::Deck);
        self::assertSame('s1-h', $deck[\count($deck) - 1]->id, 'the holder bottom-decked');
        self::assertSame(['s1-r'], self::ids($after, 1, ZoneKind::Trash), 'A265: the Relic stays in the trash');
    }

    /**
     * ADR 0798, 4.11.3.1: The Relic defeated alone by an effect (Dum-Dum's {Call}: « You may defeat a friendly Gear »)
     * — its bottom textbox applies to its holder, not to itself: nothing triggers, its holder stays on the field.
     */
    public function test_the_relic_does_not_trigger_when_an_effect_defeats_it_alone(): void
    {
        $relic = (new CardInstance('s0-r', 'the-relic-experimental-biochip', 0, true, null))->withEquippedTo('s0-h');
        $state = self::main(self::state([self::unit('s0-h', self::SMALL), $relic], []), 5);
        $state = $state->withSeat($state->seat(0)
            ->withCards(ZoneKind::Legends, [
                new CardInstance('s0-x', 'dum-dum-maelstrom-triggerman', 0, false, Readiness::Ready),
            ])
            ->withCards(ZoneKind::Trash, [new CardInstance('s0-t', self::BIG, 0, true)]));
        [$after, $asked] = self::play($state, 'call_legend:s0-x', ['apply_effect', 'choose_targets:s0-r']);

        self::assertSame(ZoneKind::Trash, $after->seat(0)->zoneOf('s0-r'), 'the Relic defeated');
        self::assertNotContains('choose_targets:s0-t', self::offered($asked), 'no {Defeated}: nothing offered');
        self::assertSame(ZoneKind::Trash, $after->seat(0)->zoneOf('s0-t'), 'no Unit played from the trash');
        self::assertSame(ZoneKind::Field, $after->seat(0)->zoneOf('s0-h'), 'its holder stays on the field');
    }

    /**
     * FAQ A263, A264: « Add a Gear from among them to your hand. If that Gear's cost equals the value of a friendly
     * Gig, you may play it for free instead. » — the Gear chosen first, then played or added.
     */
    public function test_the_heist_adds_the_gear_or_plays_it_instead(): void
    {
        $state = self::heist(1);
        [$played] = self::play($state, 'play_program:s0-p', ['choose_targets:s0-d2', 'apply_effect',
            'choose_targets:s0-u']);
        [$added] = self::play($state, 'play_program:s0-p', ['choose_targets:s0-d2', 'decline_effect']);
        [$other, $asked] = self::play(self::heist(4), 'play_program:s0-p', ['choose_targets:s0-d2']);

        self::assertSame('s0-u', self::find($played, 's0-d2')?->equippedTo, 'played for free, equipped');
        self::assertContains('s0-d2', self::ids($added, 0, ZoneKind::Hand), 'A263: added');
        self::assertContains('s0-d2', self::ids($other, 0, ZoneKind::Hand), 'cost 1, a Gig of 4: added');
        self::assertNotContains('apply_effect', self::offered($asked), 'no « instead » offered');
    }

    /** FAQ A284: Viktor plays the CYBERWARE Gear and equips it only to another friendly Unit — never himself. */
    public function test_viktor_vektor_equips_the_gear_to_another_friendly_unit(): void
    {
        $state = self::main(self::state([self::unit('s0-u', self::SMALL)], []), 3);
        $zero = $state->seat(0)
            ->withCards(ZoneKind::Hand, [new CardInstance('s0-v', 'viktor-vektor-you-might-feel-a-little-pinch', 0)])
            ->withCards(ZoneKind::Trash, [new CardInstance('s0-g', 'mantis-blades', 0, true)])
            ->withCards(ZoneKind::Legends, [new CardInstance('s0-x', 'panam-palmer-strength-through-family', 0, true)]);
        [$after, $asked] = self::play($state->withSeat($zero), 'play_unit:s0-v', ['choose_targets:s0-g',
            'choose_targets:s0-u']);

        $holders = array_values(array_filter(
            self::offered($asked),
            static fn (string $id): bool => \in_array($id, ['choose_targets:s0-v', 'choose_targets:s0-x'], true),
        ));
        self::assertSame([], $holders, 'neither Viktor nor a Legend');
        self::assertSame('s0-u', self::find($after, 's0-g')?->equippedTo);
        self::assertSame(ZoneKind::Field, $after->seat(0)->zoneOf('s0-g'));
    }

    /** FAQ A50 to A53, 11.12.2.1: the top card is sold face down and ready, not revealed, no Sell for Turn spent. */
    public function test_bootleg_black_sapphire_show_sells_the_top_card(): void
    {
        $state = self::main(self::state([], []), 5);
        $state = $state->withSeat($state->seat(0)->withCards(ZoneKind::Hand, [
            new CardInstance('s0-p', 'bootleg-black-sapphire-show', 0),
        ]));
        [$after] = self::play($state, 'play_program:s0-p', []);

        $sold = self::find($after, 's0-d1');
        self::assertSame(ZoneKind::Eddies, $after->seat(0)->zoneOf('s0-d1'));
        self::assertSame([false, Readiness::Ready], [$sold?->faceUp, $sold?->readiness]);
        self::assertSame(1, self::ready($after, 0), 'the five spent, the one sold ready');
        self::assertNull($after->seat(0)->soldThisTurn, '11.12.2.2: not the Sell for Turn action');
    }

    /** FAQ A206: « Set a player's Gig to the same value as another player's Gig » — any player's, then the other's. */
    public function test_padre_sets_a_players_gig_to_another_players_gig(): void
    {
        $state = self::main(self::state([], []), 0);
        $zero = $state->seat(0)
            ->withCards(ZoneKind::Legends, [
                new CardInstance('s0-a', 'padre-man-of-the-cross', 0, true, Readiness::Ready),
            ])
            ->withDice(ZoneKind::Gig, [new GigDie(0, DieShape::D8, 2)]);
        $one = $state->seat(1)->withDice(ZoneKind::Gig, [new GigDie(1, DieShape::D6, 5)]);
        [$after, $asked] = self::play($state->withSeat($zero)->withSeat($one), 'activate:s0-a,l2', [
            'choose_targets:s0-d8', 'choose_targets:s1-d6',
        ]);

        self::assertSame([['choose_targets:s0-d8', 'choose_targets:s1-d6'], ['choose_targets:s1-d6']], $asked);
        self::assertSame(5, $after->seat(0)->dice(ZoneKind::Gig)[0]->value, 'set to the Rival\'s 5');
    }

    /** FAQ A298: « ready another friendly Unit with power equal to the Gig's value » — the Gig stolen. */
    public function test_wraith_marauders_readies_a_unit_with_the_power_of_the_gig_stolen(): void
    {
        $spent = static fn (string $id, string $card): CardInstance => new CardInstance(
            $id,
            $card,
            0,
            true,
            Readiness::Spent,
        );
        $state = self::state([$spent('s0-w', 'wraith-marauders'), $spent('s0-4', self::SMALL),
            $spent('s0-8', self::BIG)], []);
        $one = $state->seat(1)->withDice(ZoneKind::Gig, [new GigDie(1, DieShape::D6, 4)]);
        $state = $state->withSeat($one)->withAttack(new Attack('s0-w', null, AttackStep::Steal, [
            new DieIdentity(1, DieShape::D6),
        ]));
        [$after] = self::play($state, null, ['choose_targets:s0-4']);

        self::assertSame(Readiness::Ready, self::find($after, 's0-4')?->readiness, 'power 4, the Gig\'s 4');
        self::assertSame(Readiness::Spent, self::find($after, 's0-8')?->readiness);
    }

    /** Contract 1.14: the Program held while its effects resolve is named by an effect lasting this turn. */
    public function test_the_program_remembered_reads_back_under_1_14(): void
    {
        $state = self::main(self::state([], []), 5);
        $state = $state->withSeat($state->seat(0)->withCards(ZoneKind::Hand, [
            new CardInstance('s0-l', 'lizzy-wizzy-delicate-weapon', 0),
            new CardInstance('s0-p', 'industrial-assembly', 0),
        ])->withDice(ZoneKind::Gig, [new GigDie(0, DieShape::D6, 1)]));
        $referee = self::referee($state);
        $state = $referee->answer($state, 0, 'play_unit:s0-l')->state;
        for ($guard = 0; $guard < 10 && [] === $state->effects->lasting; ++$guard) {
            $state = $referee->settle($state)->state;
            $offer = $referee->offer($state);
            self::assertNotNull($offer);
            $ids = array_map(static fn (LegalAction $a): string => $a->id, $offer->actions);
            $answer = array_values(array_intersect(['apply_effect', 'choose_targets:s0-p'], $ids))[0] ?? $ids[0];
            $state = $referee->answer($state, (int) $state->request?->seat, $answer)->state;
        }
        self::assertSame(['s0-p'], $state->effects->lasting[0]->cards ?? null, 'the Program held, asking its Gig');
        $stored = json_decode((string) json_encode($state->toArray()), true);
        self::assertIsArray($stored);

        self::assertEquals($state, GameStateVersion::read(GameStateVersion::CURRENT, $stored));
    }

    /** Alt Cunningham face up and ready in seat 0's Legends, `appetite-for-destruction` in its trash, a Unit. */
    private static function alt(int $eddies): GameState
    {
        $state = self::main(self::state([self::unit('s0-u', self::SMALL)], []), $eddies);
        $zero = $state->seat(0)
            ->withCards(ZoneKind::Legends, [
                new CardInstance('s0-a', 'alt-cunningham-soulkiller-architect', 0, true, Readiness::Ready),
            ])
            ->withCards(ZoneKind::Trash, [new CardInstance('s0-p', self::PROGRAM, 0, true)]);

        return $state->withSeat($zero);
    }

    /** The Heist in hand, a friendly Gig of `$gig`, `s0-u` on the field, `mantis-blades` (cost 1) second of 4. */
    private static function heist(int $gig): GameState
    {
        $state = self::main(self::state([self::unit('s0-u', self::SMALL)], []), 2);
        $deck = [new CardInstance('s0-d1', self::SMALL, 0), new CardInstance('s0-d2', 'mantis-blades', 0),
            new CardInstance('s0-d3', self::SMALL, 0), new CardInstance('s0-d4', self::BIG, 0),
            new CardInstance('s0-d5', self::SMALL, 0)];
        $zero = $state->seat(0)
            ->withCards(ZoneKind::Hand, [new CardInstance('s0-p', 'the-heist', 0)])
            ->withCards(ZoneKind::Deck, $deck)
            ->withDice(ZoneKind::Gig, [new GigDie(0, DieShape::D6, $gig)]);

        return $state->withSeat($zero);
    }

    /**
     * Plays `$first` (or nothing, for a state already in a step), then every step until the Main Phase is open again,
     * each request answered by the first of `$answers` the offer holds — else by `baseline`.
     *
     * @param list<string> $answers
     *
     * @return array{GameState, list<list<string>>} the state at rest, and the actions each request offered
     */
    private static function play(GameState $state, ?string $first, array $answers): array
    {
        $referee = self::referee($state);
        if (null !== $first) {
            $state = $referee->answer($state, 0, $first)->state;
        }
        $asked = [];
        for ($guard = 0; $guard < 40; ++$guard) {
            $settled = $referee->settle($state);
            $state = $settled->state;
            if (null !== $state->result || null === $state->request
                || RequestKind::MainPhase === $state->request->kind) {
                break;
            }
            $offer = $referee->offer($state);
            if (null === $offer) {
                break;
            }
            $ids = array_map(static fn (LegalAction $action): string => $action->id, $offer->actions);
            $chosen = array_values(array_intersect($answers, $ids))[0]
                ?? CpuBehaviour::Baseline->profile()->answer($offer)->actionId;
            $asked[] = $ids;
            $state = $referee->answer($state, $state->request->seat, $chosen)->state;
        }

        return [$state, $asked];
    }

    /**
     * @param list<list<string>> $asked
     *
     * @return list<string>
     */
    private static function offered(array $asked): array
    {
        return array_merge([], ...$asked);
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

    /** Seat 0's Main Phase open, `$eddies` ready Eddies in its Eddies area. */
    private static function main(GameState $state, int $eddies): GameState
    {
        $zero = $state->seat(0)->withCards(ZoneKind::Eddies, array_map(
            static fn (int $i): CardInstance => new CardInstance('s0-e' . $i, self::SMALL, 0, false, Readiness::Ready),
            0 === $eddies ? [] : range(1, $eddies),
        ));

        return $state->withSeat($zero)->withRequest(new PendingRequest(0, RequestKind::MainPhase));
    }

    private static function unit(string $id, string $card): CardInstance
    {
        return new CardInstance($id, $card, (int) str_starts_with($id, 's1'), true, Readiness::Ready);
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

    private static function find(GameState $state, string $id): ?CardInstance
    {
        foreach ($state->seats as $seat) {
            foreach ($seat->allCards() as $card) {
                if ($card->id === $id) {
                    return $card;
                }
            }
        }

        return null;
    }

    private static function last(GameState $state, ZoneKind $zone): ?string
    {
        $cards = $state->seat(0)->cards($zone);

        return [] === $cards ? null : $cards[\count($cards) - 1]->id;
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
