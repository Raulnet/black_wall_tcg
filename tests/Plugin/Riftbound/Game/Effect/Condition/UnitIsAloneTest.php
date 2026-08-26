<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\Condition\UnitIsAlone;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **740.2.a — « *A unit is alone when there are no other friendly units at the same location.* »**
 *
 * Chaque test isole **un mot** de cette phrase, parce que c'est ainsi qu'elle se lit :
 * « *other* », « *friendly* », « *units* », « *the same location* ». Un prédicat qui en oublierait
 * un rendrait la bonne réponse la plupart du temps — c'est le genre de faute qu'un seul test
 * « seule / accompagnée » ne verrait jamais.
 *
 * Le couple de bout en bout est ailleurs : `ReplayableScenarioTest` `#les-deux-branches` fait
 * résoudre les deux branches dans une vraie partie.
 */
final class UnitIsAloneTest extends TestCase
{
    private const UNIT = 'a-unit';

    private const GEAR = 'an-equipment';

    /** « *no other* » — l'unité visée ne se compte jamais elle-même. */
    public function test_a_unit_by_itself_at_its_base_is_alone(): void
    {
        $game = $this->board();
        $game->player(0)->base->add($this->unit('p0:a', 0));

        self::assertTrue($this->predicate()->isSatisfiedBy($game, 0, 'p0:a'));
    }

    /** « *other friendly units* » — une seule suffit à défaire la condition. */
    public function test_a_second_friendly_unit_at_the_same_base_breaks_it(): void
    {
        $game = $this->board();
        $game->player(0)->base->add($this->unit('p0:a', 0));
        $game->player(0)->base->add($this->unit('p0:b', 0));

        self::assertFalse($this->predicate()->isSatisfiedBy($game, 0, 'p0:a'));
    }

    /**
     * **« *the same location* »** — 141.1.a.1 fait de la Base **de son contrôleur** une Location,
     * donc deux unités amies à deux Bases n'en partagent aucune.
     *
     * Le cas n'est pas théorique : la 718.5.e autorise un contrôleur différent de l'occupant, et un
     * gain de contrôle (189) déplacerait la question sans déplacer la carte.
     */
    public function test_a_friendly_unit_at_another_base_does_not_break_it(): void
    {
        $game = $this->board();
        $game->player(0)->base->add($this->unit('p0:a', 0));
        // Contrôlée par le siège 0 mais posée à la Base du siège 1 : même contrôleur, autre Location.
        $game->player(1)->base->add($this->unit('p1:borrowed', 0));

        self::assertTrue($this->predicate()->isSatisfiedBy($game, 0, 'p0:a'));
    }

    /** « *friendly* » (740.1.a) — une unité adverse au même Battlefield ne compte pas. */
    public function test_an_enemy_unit_at_the_same_battlefield_does_not_break_it(): void
    {
        $game = $this->boardWithABattlefield();
        $game->battlefieldAt(0)->units->add($this->unit('p0:a', 0, ZoneId::Battlefield));
        $game->battlefieldAt(0)->units->add($this->unit('p1:enemy', 1, ZoneId::Battlefield));

        self::assertTrue($this->predicate()->isSatisfiedBy($game, 0, 'p0:a'));
    }

    /** La même Location, cette fois partagée : deux unités amies au même Battlefield. */
    public function test_two_friendly_units_at_the_same_battlefield_break_it(): void
    {
        $game = $this->boardWithABattlefield();
        $game->battlefieldAt(0)->units->add($this->unit('p0:a', 0, ZoneId::Battlefield));
        $game->battlefieldAt(0)->units->add($this->unit('p0:b', 0, ZoneId::Battlefield));

        self::assertFalse($this->predicate()->isSatisfiedBy($game, 0, 'p0:a'));
    }

    /**
     * **« *units* »** — un Gear ATTACHÉ occupe la Location de son porteur (719.3) et n'est pas une
     * unité (718.5.c). Il ne défait donc rien.
     *
     * C'est le seul cas où la réponse dépend de DEUX contrôles à la fois : le gear n'a pas de Might
     * (150.4, donc `UnitMight` rend `null`) **et** il porte un `attachedToInstanceId`. Les deux sont
     * écrits, parce qu'un plateau monté à la main peut mentir sur le premier
     * (`UnitIsAlone` `#un-aveu-qui-fait-agir`).
     */
    public function test_attached_gear_at_the_same_location_does_not_break_it(): void
    {
        $game = $this->boardWithABattlefield();
        $game->battlefieldAt(0)->units->add($this->unit('p0:a', 0, ZoneId::Battlefield));

        $gear = new CardInstance('p0:gear', self::GEAR, 0, 0, ZoneId::Battlefield);
        $gear->attachTo('p0:a');
        $game->battlefieldAt(0)->units->add($gear);

        self::assertTrue($this->predicate()->isSatisfiedBy($game, 0, 'p0:a'));
    }

    /**
     * **359.3.e.14.a** — « *If the earlier linked instruction is ignored for any reason, the later
     * linked instruction will also be ignored.* »
     *
     * Un sujet absent — ou parti au Trash entre le choix et la résolution (359.3.e.2) — rend
     * **`false`**. Jamais `true` : la branche s'exécuterait sur une liaison morte.
     */
    public function test_a_missing_or_departed_subject_is_never_alone(): void
    {
        $game = $this->board();
        $game->player(0)->trash->add($this->unit('p0:dead', 0, ZoneId::Trash));

        self::assertFalse($this->predicate()->isSatisfiedBy($game, 0, null));
        self::assertFalse($this->predicate()->isSatisfiedBy($game, 0, 'p0:unknown'));
        self::assertFalse($this->predicate()->isSatisfiedBy($game, 0, 'p0:dead'));
    }

    /** Le libellé et la règle sont ce que la couverture et le journal impriment. */
    public function test_it_names_itself_by_the_rule_that_defines_the_term(): void
    {
        self::assertSame('alone', $this->predicate()->label());
        self::assertSame('740.2.a', $this->predicate()->rule());
    }

    private function predicate(): UnitIsAlone
    {
        // Les deux cartes du montage sont DÉCLARÉES : sans Might, une unité n'en est pas une pour ce
        // moteur, et la compagne du second test cesserait de compter (`#un-aveu-qui-fait-agir`).
        return new UnitIsAlone(new LayersResolver(new DeclaredCharacteristics([self::UNIT => 3])));
    }

    private function unit(string $instanceId, int $controller, ZoneId $zone = ZoneId::Base): CardInstance
    {
        return new CardInstance($instanceId, self::UNIT, $controller, $controller, $zone);
    }

    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-alone', 'Alice', 'Bo', rngSeed: 7, firstPlayerIndex: 0);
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
