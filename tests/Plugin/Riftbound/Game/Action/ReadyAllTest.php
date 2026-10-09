<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Action\Ready;
use App\Plugin\Riftbound\Game\Action\ReadyAll;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **416.3.a — « *A player Readies all non-spell Game Objects they Control* »**, et le mot qui
 * compte est **all**.
 *
 * Ce fichier est né d'un défaut plutôt que d'une tranche : jusqu'au 2026-08-25, les unités **à** un
 * Battlefield ne se redressaient pas, donc une unité qui y marchait restait épuisée pour le reste
 * de la partie (`ReadyAll` `#les-unites-manquaient`). Les tests qui touchaient déjà cette classe le
 * faisaient par le tour entier (`RiftboundTurnEngineTest`, `CleanupTimingTest`) et sur des plateaux
 * dont aucune unité n'avait bougé — donc aucun ne pouvait le voir.
 *
 * Ce qui suit vérifie l'énumération elle-même, zone par zone, ce qu'un tour ne montre pas.
 */
final class ReadyAllTest extends TestCase
{
    /**
     * **Le défaut, dans les deux sens** : l'unité au Battlefield se redresse, et le compte rendu la
     * nomme.
     *
     * La liste rendue est ce qu'un snapshot raconte (`#idempotent`), donc une unité redressée en
     * silence aurait été aussi fausse qu'une unité laissée épuisée — le tour aurait affiché « rien
     * n'a bougé » sur un plateau qui venait de changer.
     */
    public function test_a_unit_at_a_battlefield_is_readied(): void
    {
        $game = $this->board();
        $unit = new CardInstance('p0:bf-unit', 'a-unit', 0, 0, ZoneId::Battlefield);
        $unit->setExhausted(true);
        $game->battlefieldAt(0)->units->add($unit);

        self::assertSame(['p0:bf-unit'], (new ReadyAll(new Ready(new PermissionRestrictions(new DeclaredCharacteristics()))))->controlledBy($game, 0));
        self::assertFalse($unit->isExhausted(), '415.3.a');
    }

    /**
     * **C'est le CONTRÔLE qui décide et jamais le lieu** (416.3.a, 188/190) — une unité se redresse
     * sur un Battlefield que l'adversaire tient.
     *
     * Le cas est la règle et non l'exception : un attaquant repoussé reste sur place jusqu'au
     * Cleanup, et le brancher sur `controllerIndex()` du **Battlefield** l'aurait laissé épuisé
     * exactement là où il a le plus besoin de bouger.
     */
    public function test_control_decides_and_not_the_battlefield_controller(): void
    {
        $game = $this->board();
        $game->battlefieldAt(0)->setController(1);

        $mine = new CardInstance('p0:bf-unit', 'a-unit', 0, 0, ZoneId::Battlefield);
        $mine->setExhausted(true);
        $theirs = new CardInstance('p1:bf-unit', 'a-unit', 1, 1, ZoneId::Battlefield);
        $theirs->setExhausted(true);
        $game->battlefieldAt(0)->units->add($mine);
        $game->battlefieldAt(0)->units->add($theirs);

        self::assertSame(['p0:bf-unit'], (new ReadyAll(new Ready(new PermissionRestrictions(new DeclaredCharacteristics()))))->controlledBy($game, 0));
        self::assertTrue($theirs->isExhausted(), '415.3.a — chacun redresse les siennes');
    }

    /**
     * <a id="idempotent"></a>
     * **416.1.c — une unité déjà prête n'est pas rendue**, donc la liste dit ce qui a *changé*.
     *
     * « *If a Unit is instructed to be Readied while it is already Ready, nothing additional
     * happens.* » Le filtre est donc la règle et non une optimisation, et c'est ce qui empêche le
     * tour d'annoncer un plateau entier à chaque Awakening.
     */
    public function test_an_already_ready_unit_is_not_reported(): void
    {
        $game = $this->board();
        $game->battlefieldAt(0)->units->add(new CardInstance('p0:bf-unit', 'a-unit', 0, 0, ZoneId::Battlefield));

        self::assertSame([], (new ReadyAll(new Ready(new PermissionRestrictions(new DeclaredCharacteristics()))))->controlledBy($game, 0));
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-ready', 'Alice', 'Bo', rngSeed: 3);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
        ]);

        return $game;
    }
}
