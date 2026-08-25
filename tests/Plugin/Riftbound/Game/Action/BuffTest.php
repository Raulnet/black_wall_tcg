<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Action\Buff;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **426 — Buff**, la Game Action de la tranche 3 de la task-23 : un compteur est posé sur une Unit.
 *
 * Trois choses seulement, et chacune est une phrase du règlement :
 *
 * | Ce qui est vérifié | La règle |
 * |---|---|
 * | le compteur est posé, et le fait est crié | 426.1.b, 702.2.a |
 * | une unité déjà buffée n'en reçoit pas un second | 426.1.b.1, 702.3.a |
 * | et surtout : **rien n'est crié** dans ce cas | 426.1.c |
 *
 * <a id="la-troisieme-est-la-seule-qui-compte"></a>
 * La troisième est la seule qui ne se devine pas, et c'est celle que la règle prend la peine
 * d'illustrer : « *A unit reads "When you buff me, ready me." If that unit is chosen for a game
 * effect that would buff it and it is already buffed, its ability **will not trigger**.* » Un
 * émetteur inconditionnel produirait un plateau strictement conforme (le compteur est bien unique)
 * et une partie fausse — le genre de défaut qu'aucun compte de zone ne montre.
 */
final class BuffTest extends TestCase
{
    /**
     * **426.1.b / 702.2.a** — « *place a Buff Counter on it if it does not have one already* ».
     */
    public function test_the_counter_is_placed_on_a_unit_that_has_none(): void
    {
        $game = $this->board();
        $unit = $this->unit();

        self::assertTrue((new Buff())->place($game, 0, $unit));
        self::assertTrue($unit->isBuffed());
    }

    /**
     * **426 — le fait est crié, et il porte l'unité buffée.**
     *
     * L'objet est dans l'événement pour la raison de tous les autres : un déclenchement qui dit
     * « *when you buff **me*** » (`Simian Ancestor`, sfd-047-221) a besoin de savoir laquelle
     * (383.4.a, `EmittedEvent` `#a-quoi`). Le siège est celui qui **exécute** (426.2.a), et non le
     * contrôleur de la cible — d'où le `1` passé sur une unité du siège 0.
     */
    public function test_the_event_is_emitted_and_carries_the_buffed_unit(): void
    {
        $game = $this->board();
        $unit = $this->unit();

        (new Buff())->place($game, 1, $unit);
        $events = $game->drainEvents();

        self::assertCount(1, $events);
        self::assertSame(GameEvent::UnitBuffed, $events[0]->event);
        self::assertSame(1, $events[0]->seatIndex, 'rule 426.2.a : le siège qui exécute');
        self::assertSame($unit->instanceId, $events[0]->sourceInstanceId);
    }

    /**
     * **426.1.b.1 / 702.3.a** — « *it does not get another one* », et « *it is not placed instead* ».
     */
    public function test_a_unit_that_already_has_a_counter_does_not_get_a_second(): void
    {
        $game = $this->board();
        $unit = $this->unit();

        (new Buff())->place($game, 0, $unit);

        self::assertFalse((new Buff())->place($game, 0, $unit));
        self::assertTrue($unit->isBuffed(), 'le premier compteur est toujours là');
    }

    /**
     * **426.1.c — et RIEN n'est crié** (`#la-troisieme-est-la-seule-qui-compte`).
     *
     * Le test vide la file après la première pose, précisément pour que la seconde ne puisse pas
     * être lue comme un reliquat de la première.
     */
    public function test_nothing_is_emitted_when_the_unit_was_already_buffed(): void
    {
        $game = $this->board();
        $unit = $this->unit();

        (new Buff())->place($game, 0, $unit);
        $game->drainEvents();

        (new Buff())->place($game, 0, $unit);

        self::assertSame([], $game->drainEvents(), 'rule 426.1.c : sa capacité ne se déclenche pas');
    }

    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-buff', 'Alice', 'Bo', rngSeed: 7, firstPlayerIndex: 0);
    }

    private function unit(): CardInstance
    {
        return new CardInstance('p0:unit:0', 'ogn-000-000', 0, 0, ZoneId::Battlefield);
    }
}
