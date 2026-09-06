<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\Condition\UnitExists;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **« *If an opponent controls a stunned unit…* »** — l'existence d'un objet du Board qui satisfait
 * une contrainte de la 355.9.
 *
 * Chaque test isole **un mot** de cette phrase, la discipline d'{@see UnitIsAloneTest} : « *an
 * opponent* » (740.1.a), « *a stunned* » (423.1.a), « *unit* » (355.9.a). Un prédicat qui en
 * oublierait un rendrait la bonne réponse la plupart du temps.
 */
final class UnitExistsTest extends TestCase
{
    private const UNIT = 'a-unit';

    private const GEAR = 'an-equipment';

    /** « *a stunned unit* » — un plateau où personne n'est Stunned rend `false`. */
    public function test_no_stunned_unit_anywhere_is_false(): void
    {
        $game = $this->board();
        $game->player(1)->base->add($this->unit('p1:a', 1));

        self::assertFalse($this->predicate()->isSatisfiedBy($game, 0, null));
    }

    /** Une seule unité ennemie Stunned suffit — une EXISTENCE ne compte pas (355.13). */
    public function test_one_stunned_enemy_unit_is_enough(): void
    {
        $game = $this->board();
        $game->player(1)->base->add($this->stunned('p1:a', 1));

        self::assertTrue($this->predicate()->isSatisfiedBy($game, 0, null));
    }

    /**
     * **« *an opponent* » (740.1.a)** — la contrainte est relative au **contrôleur de l'item**, et
     * le `seatIndex` reçu EST ce contrôleur.
     *
     * Le même plateau répond donc `true` au siège 0 et `false` au siège 1, sans qu'aucune signature
     * ne change — la lecture que `PlayerXpAtLeast` a déjà posée pour la 824.1.b.
     */
    public function test_the_controller_restriction_is_read_from_the_asking_seat(): void
    {
        $game = $this->board();
        $game->player(1)->base->add($this->stunned('p1:a', 1));

        self::assertTrue($this->predicate()->isSatisfiedBy($game, 0, null));
        self::assertFalse($this->predicate()->isSatisfiedBy($game, 1, null));
    }

    /** Sans restriction de contrôleur, les deux camps comptent (`TargetController` `#absence`). */
    public function test_without_a_controller_restriction_a_friendly_stunned_unit_answers(): void
    {
        $game = $this->board();
        $game->player(0)->base->add($this->stunned('p0:a', 0));

        self::assertFalse($this->predicate()->isSatisfiedBy($game, 0, null));
        self::assertTrue($this->predicate(controller: null)->isSatisfiedBy($game, 0, null));
    }

    /**
     * **« *unit* » (355.9.a)** — un Gear Stunned au même endroit ne répond pas.
     *
     * Le cas est monté à la main parce qu'aucune règle ne rend un Gear Stunned : ce que le test
     * tient est que la classification est lue **avant** l'état, et non que la situation arrive.
     */
    public function test_a_stunned_object_of_another_type_does_not_answer(): void
    {
        $game = $this->board();
        $game->player(1)->base->add($this->stunned('p1:gear', 1, self::GEAR));

        self::assertFalse($this->predicate()->isSatisfiedBy($game, 0, null));
    }

    /** Les Battlefields sont balayés comme les Bases — la 355.9.a.1 ne dit rien du lieu. */
    public function test_a_stunned_unit_at_a_battlefield_answers(): void
    {
        $game = $this->boardWithABattlefield();
        $game->battlefieldAt(0)->units->add($this->stunned('p1:a', 1, zone: ZoneId::Battlefield));

        self::assertTrue($this->predicate()->isSatisfiedBy($game, 0, null));
    }

    /**
     * **355.10.b** — « *at a battlefield* » écarte les Bases, et c'est le seul champ de Location que
     * ce prédicat lise ({@see UnitExists} `#ce-quil-ne-lit-pas`).
     */
    public function test_at_a_battlefield_ignores_the_bases(): void
    {
        $game = $this->boardWithABattlefield();
        $game->player(1)->base->add($this->stunned('p1:a', 1));

        self::assertTrue($this->predicate()->isSatisfiedBy($game, 0, null));
        self::assertFalse($this->predicate(atBattlefield: true)->isSatisfiedBy($game, 0, null));
    }

    /** **414.1** — l'autre état, sur le même prédicat et par la même contrainte. */
    public function test_the_exhausted_state_is_read_by_the_same_predicate(): void
    {
        $game = $this->board();
        $exhausted = $this->unit('p1:a', 1);
        $exhausted->setExhausted(true);
        $game->player(1)->base->add($exhausted);

        self::assertFalse($this->predicate()->isSatisfiedBy($game, 0, null));
        self::assertTrue($this->predicate(state: TargetState::Exhausted)->isSatisfiedBy($game, 0, null));
    }

    /**
     * **Le sujet n'est jamais lu**, et c'est ce qui sépare ce prédicat d'`UnitIsAlone` : une
     * existence porte sur une population, donc un `null` n'y est pas l'aveu de la 359.3.e.14.a.
     */
    public function test_the_subject_changes_nothing(): void
    {
        $game = $this->board();
        $game->player(1)->base->add($this->stunned('p1:a', 1));

        self::assertTrue($this->predicate()->isSatisfiedBy($game, 0, null));
        self::assertTrue($this->predicate()->isSatisfiedBy($game, 0, 'p0:unknown'));
    }

    /** Le libellé et la règle sont ce que la couverture et le journal impriment. */
    public function test_it_names_itself_by_the_rule_of_the_state_it_seeks(): void
    {
        self::assertSame('exists:is_stunned', $this->predicate()->label());
        self::assertSame('423.1.a', $this->predicate()->rule());

        self::assertSame('414.1', $this->predicate(state: TargetState::Exhausted)->rule());
        self::assertSame('355.9', $this->predicate(state: null)->rule());
    }

    private function predicate(
        ?TargetState $state = TargetState::Stunned,
        ?TargetController $controller = TargetController::Enemy,
        bool $atBattlefield = false,
    ): UnitExists {
        return new UnitExists(
            new TargetRequirement(['unit'], $controller, $atBattlefield, state: $state),
            // Seule `self::UNIT` est déclarée `unit` : un objet que le scénario ne nomme pas n'est
            // d'aucun type, ce dont la contrainte tire une non-correspondance.
            new DeclaredCharacteristics(typesByCardId: [self::UNIT => ['unit'], self::GEAR => ['gear']]),
        );
    }

    private function unit(
        string $instanceId,
        int $controller,
        string $cardId = self::UNIT,
        ZoneId $zone = ZoneId::Base,
    ): CardInstance {
        return new CardInstance($instanceId, $cardId, $controller, $controller, $zone);
    }

    private function stunned(
        string $instanceId,
        int $controller,
        string $cardId = self::UNIT,
        ZoneId $zone = ZoneId::Base,
    ): CardInstance {
        $card = $this->unit($instanceId, $controller, $cardId, $zone);
        $card->stun();

        return $card;
    }

    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-exists', 'Alice', 'Bo', rngSeed: 7, firstPlayerIndex: 0);
    }

    private function boardWithABattlefield(): Boardgame
    {
        $game = $this->board();
        $game->setBattlefields([new Battlefield(
            new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield),
        )]);

        return $game;
    }
}
