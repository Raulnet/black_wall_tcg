<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\KnowledgeAbilities;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Card\CurrentPower;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\AttackPermits;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Persistents;
use App\Plugin\CyberpunkTCG\Game\Effect\ProgramCost;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\LegalActions;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\AttackRules;
use App\Plugin\CyberpunkTCG\Game\State\Attack;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use PHPUnit\Framework\TestCase;

/**
 * The persistent effects — cyberpunk E8/2.20, 10.22, 10.23: read from their source at each reading, never stored, on
 * the CardAst of the corpus (a Gear's inherited line written by hand: the corpus executes none).
 */
final class PersistentEffectsTest extends TestCase
{
    private const string UNIT = '6th-street-recruits';

    /** 10.23: « Other friendly Units have +2 power while attacking » — while attacking, other, while it is there. */
    public function test_saul_bright_gives_other_friendly_units_two_power_while_attacking(): void
    {
        $power = new CurrentPower(self::cards());
        $printed = (int) Corpus::tracked()->printed(self::UNIT)->power;
        $state = self::state([self::unit('s0-a', 'saul-bright-stormrider'), self::unit('s0-b', self::UNIT)], []);

        self::assertSame($printed, $power->of($state, 's0-b'), 'not attacking');
        $attacking = $state->withAttack(new Attack('s0-b', 's1-x', AttackStep::Fight));
        self::assertSame($printed + 2, $power->of($attacking, 's0-b'), 'attacking, in the fight (FAQ A236)');
        $saul = $state->withAttack(new Attack('s0-a', 's1-x', AttackStep::Fight));
        self::assertSame((int) Corpus::tracked()->printed('saul-bright-stormrider')->power, $power->of($saul, 's0-a'));
        $gone = self::state([self::unit('s0-b', self::UNIT)], [])
            ->withAttack(new Attack('s0-b', 's1-x', AttackStep::Fight));
        self::assertSame($printed, $power->of($gone, 's0-b'), 'its source gone, it no longer applies (10.22)');
    }

    /**
     * Review E11/3.14, tranché par Raulnet : « Friendly ARASAKA Units have +1 power while attacking » couvre une Unit
     * classée « Arasaka » — la comparaison des tags est insensible à la casse, comme `EventMatch` (la coquille
     * `array_diff` sensible à la casse ne couvrait personne : « ARASAKA » contre « Arasaka »).
     */
    public function test_saburo_arasaka_gives_arasaka_tagged_units_one_power_while_attacking(): void
    {
        $power = new CurrentPower(self::cards());
        $saburo = self::unit('s0-l', 'saburo-arasaka-stubborn-patriarch');
        $adam = self::unit('s0-a', 'adam-smasher-ender-of-legends'); // classifications : Arasaka, Merc
        $wrecker = self::unit('s0-w', 'animals-wrecker'); // classifications : Animal, Ganger
        $state = self::state([$adam, $wrecker], []);
        $state = $state->withSeat($state->seat(0)->withCards(ZoneKind::Legends, [$saburo]));
        $attacking = $state->withAttack(new Attack('s0-a', 's1-x', AttackStep::Fight));

        $printed = (int) Corpus::tracked()->printed('adam-smasher-ender-of-legends')->power;
        self::assertSame($printed, $power->of($state, 's0-a'), 'not attacking');
        self::assertSame($printed + 1, $power->of($attacking, 's0-a'), 'Arasaka tagged, attacking: +1');
        $wreckerAttacking = $state->withAttack(new Attack('s0-w', 's1-x', AttackStep::Fight));
        self::assertSame(
            (int) Corpus::tracked()->printed('animals-wrecker')->power,
            $power->of($wreckerAttacking, 's0-w'),
            'not Arasaka tagged: no +1',
        );
    }

    /** 9.3.1.1, 2.6: Nadia's permission opens the Gig area to a Unit with Lag; MaxTac's « can't » beats it. */
    public function test_a_permission_changes_the_attack_offer_and_a_prohibition_beats_it(): void
    {
        $rules = new AttackRules(new AttackPermits(new Persistents(self::abilities(), self::cards())));
        $nadia = self::unit('s0-n', 'nadia-fighting-through-grief')->withLag(true);
        $attack = new LegalAction(ActionKind::Attack, ['s0-n', 's1-gig']);
        $even = self::state([$nadia], [self::unit('s1-x', self::UNIT)]);
        $behind = self::gigs($even, 1, 2);

        self::assertSame('9.3.1.1', $rules->refusal($even, 0, $attack)?->rule, 'a Rival controls no more Gigs');
        self::assertNull($rules->refusal($behind, 0, $attack)?->rule, 'a Rival controls more Gigs: it may');
        $target = new LegalAction(ActionKind::Attack, ['s0-n', 's1-x']);
        self::assertSame('9.3.1.1', $rules->refusal($behind, 0, $target)?->rule, 'their Gig area, not a Unit');
        $maxtac = $behind->withSeat($behind->seat(1)->withCards(ZoneKind::Field, [
            ...$behind->seat(1)->cards(ZoneKind::Field),
            self::unit('s1-m', 'maxtac-suppression-team'),
        ]));
        self::assertSame('2.6', $rules->refusal($maxtac, 0, $attack)?->rule, "can't supersedes can");
    }

    /** MaxTac Heavy: -1 €$ for each of a Rival's Units, to a minimum of 1 €$ — the offer and the payment alike. */
    public function test_a_for_each_reduced_cost_is_read_alike_by_the_offer(): void
    {
        $cards = self::cards();
        $costs = new ProgramCost(self::abilities(), null, $cards);
        $printed = (int) Corpus::tracked()->printed('maxtac-heavy')->cost;
        $rivals = [self::unit('s1-x', self::UNIT), self::unit('s1-y', self::UNIT)];
        $state = self::state([], $rivals);
        $hand = new CardInstance('s0-h', 'maxtac-heavy', 0, false, null);
        $state = $state->withSeat($state->seat(0)->withCards(ZoneKind::Hand, [$hand]));

        self::assertSame(max(1, $printed - 2), $costs->of($state, 0, 'maxtac-heavy', $printed));
        $empty = $state->withSeat($state->seat(1)->withCards(ZoneKind::Field, []));
        self::assertSame($printed, $costs->of($empty, 0, 'maxtac-heavy', $printed));

        $eddies = array_map(
            static fn (int $i): CardInstance => new CardInstance('s0-e' . $i, self::UNIT, 0, false, Readiness::Ready),
            range(1, max(1, $printed - 2)),
        );
        $main = $state->withSeat($state->seat(0)->withCards(ZoneKind::Eddies, $eddies))
            ->withRequest(new PendingRequest(0, RequestKind::MainPhase));
        $offer = LegalActions::offer($main, $cards, self::abilities());
        self::assertNotNull($offer);
        self::assertContains('play_unit:s0-h', self::ids($offer->actions));
        $alone = $main->withSeat($main->seat(1)->withCards(ZoneKind::Field, []));
        $offer = LegalActions::offer($alone, $cards, self::abilities());
        self::assertNotNull($offer);
        self::assertNotContains('play_unit:s0-h', self::ids($offer->actions), 'no Rival Unit: the printed cost');
    }

    /** 11.9.4, 11.9.6: a Gear's bottom text is its holder's while equipped, then the next holder's, then nobody's. */
    public function test_a_gear_s_inherited_text_follows_its_holder_then_leaves_it(): void
    {
        $line = [
            'index' => 0, 'text' => 'This Unit has +3 power.', 'genre' => 'persistent', 'rule' => '10.22',
            'status' => 'read', 'bearer' => ['by' => 'equipped_card', 'rule' => '4.11.3', 'because' => 'this_unit'],
            'ability' => ['triggers' => [], 'quick' => false, 'cost' => null, 'condition' => null, 'effects' => [[
                'kind' => 'instruction', 'verb' => 'have', 'power' => ['value' => 3],
                'text' => 'this Unit has +3 power',
                'actor' => ['ref' => 'this', 'types' => ['unit'], 'designates' => 'equipped_card',
                    'text' => 'this Unit'],
            ]]],
        ];
        $abilities = new LineAbilities(['mandibular-upgrade' => [$line]], self::abilities());
        $with = new CurrentPower(new AbilityCharacteristics(Corpus::tracked(), $abilities));
        $without = new CurrentPower(self::cards());
        $gear = new CardInstance('s0-g', 'mandibular-upgrade', 0, true, null);
        $state = self::state(
            [self::unit('s0-a', self::UNIT), self::unit('s0-b', self::UNIT), $gear->withEquippedTo('s0-a')],
            [],
        );

        self::assertSame($without->of($state, 's0-a') + 3, $with->of($state, 's0-a'), 'its holder inherits it');
        self::assertSame($without->of($state, 's0-b'), $with->of($state, 's0-b'));
        $moved = self::state(
            [self::unit('s0-a', self::UNIT), self::unit('s0-b', self::UNIT), $gear->withEquippedTo('s0-b')],
            [],
        );
        self::assertSame($without->of($moved, 's0-a'), $with->of($moved, 's0-a'), 'it left its former holder');
        self::assertSame($without->of($moved, 's0-b') + 3, $with->of($moved, 's0-b'), 'it follows the next one');
        $trashed = self::state([self::unit('s0-a', self::UNIT)], []);
        $trashed = $trashed->withSeat($trashed->seat(0)->withCards(ZoneKind::Trash, [$gear]));
        self::assertSame($without->of($trashed, 's0-a'), $with->of($trashed, 's0-a'), 'unequipped, nobody has it');
    }

    private static function abilities(): Abilities
    {
        return KnowledgeAbilities::inPlugin(Corpus::ROOT . '/src/Plugin/CyberpunkTCG');
    }

    private static function cards(): AbilityCharacteristics
    {
        return new AbilityCharacteristics(Corpus::tracked(), self::abilities());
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
        $seats = [
            (new SeatState(0))->withCards(ZoneKind::Field, $zero),
            (new SeatState(1))->withCards(ZoneKind::Field, $one),
        ];

        return (new GameState(7, $seats))->withFirstPlayer(0)->withTurn(3, 0, Phase::Main);
    }

    /**
     * @param list<LegalAction> $actions
     *
     * @return list<string>
     */
    private static function ids(array $actions): array
    {
        return array_map(static fn (LegalAction $action): string => $action->id, $actions);
    }

    private static function gigs(GameState $state, int $seat, int $count): GameState
    {
        $dice = array_map(
            static fn (DieShape $shape): GigDie => new GigDie($seat, $shape, 2),
            \array_slice(DieShape::cases(), 0, $count),
        );

        return $state->withSeat($state->seat($seat)->withDice(ZoneKind::Gig, $dice));
    }
}
