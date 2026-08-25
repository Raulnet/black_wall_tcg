<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\Buff;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\RefusalCode;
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

    /**
     * **702.2.b** — « *Spending a Buff removes a single Buff counter from a Unit.* »
     *
     * Le miroir de la première assertion de ce fichier, et il n'y en a qu'un des deux qui laisse
     * l'unité dans l'état de départ : poser puis dépenser rend une unité **nue**, ce que la 703
     * fait redescendre d'un point de Might sans qu'une ligne du résolveur ne bouge.
     */
    public function test_the_counter_is_removed_from_a_unit_that_has_one(): void
    {
        $game = $this->board();
        $unit = $this->unit();

        (new Buff())->place($game, 0, $unit);

        self::assertTrue((new Buff())->spend($game, 0, $unit));
        self::assertFalse($unit->isBuffed());
    }

    /**
     * **702.2.b — le fait est crié, et il porte l'unité dépossédée.**
     *
     * Le siège est celui qui **exécute**, comme pour la pose (426.2.a) — mais ici la 702.2.b.2 en
     * fait aussi le **contrôleur**, donc les deux réponses coïncident par la règle et non par
     * hasard. C'est pourquoi ce test passe `0` là où son jumeau du Buff passe `1`.
     */
    public function test_the_spend_event_is_emitted_and_carries_the_unit(): void
    {
        $game = $this->board();
        $unit = $this->unit();

        (new Buff())->place($game, 0, $unit);
        $game->drainEvents();

        (new Buff())->spend($game, 0, $unit);
        $events = $game->drainEvents();

        self::assertCount(1, $events);
        self::assertSame(GameEvent::BuffSpent, $events[0]->event);
        self::assertSame(0, $events[0]->seatIndex, 'rule 702.2.b.2 : le siège qui contrôle');
        self::assertSame($unit->instanceId, $events[0]->sourceInstanceId);
    }

    /**
     * **702.2.b.1** — « *A buff cannot be spent from a Unit that does not have a buff.* »
     *
     * Ce n'est **pas** un refus : la règle écrit « *cannot* » là où la 702.2.b.2 écrit « *can
     * only* », et une instruction qu'on ne peut pas suivre est ignorée (359.3.e.6). Le test le
     * vérifie par ce qui ne se produit pas — aucune exception, et le booléen dit pourquoi.
     */
    public function test_nothing_happens_when_the_unit_has_no_counter(): void
    {
        $game = $this->board();
        $unit = $this->unit();

        self::assertFalse((new Buff())->spend($game, 0, $unit));
        self::assertFalse($unit->isBuffed());
    }

    /**
     * **702.2.b.1 — et RIEN n'est crié**, le pendant exact de la 426.1.c pour la pose.
     *
     * Le test vide la file après la dépense réussie, précisément pour que la seconde ne puisse pas
     * être lue comme un reliquat de la première (`Buff` `#le-miroir-de-place`).
     */
    public function test_nothing_is_emitted_when_the_counter_was_already_spent(): void
    {
        $game = $this->board();
        $unit = $this->unit();

        (new Buff())->place($game, 0, $unit);
        (new Buff())->spend($game, 0, $unit);
        $game->drainEvents();

        (new Buff())->spend($game, 0, $unit);

        self::assertSame([], $game->drainEvents(), 'rule 702.2.b.1 : rien n’a été retiré');
    }

    /**
     * **702.2.b.2** — « *A player can only spend buffs on units they control.* »
     *
     * Le seul refus des deux gestes, et c'est l'asymétrie que `Buff` `#un-refus-et-pas-une-issue`
     * explique : la 426.2.a laisse un Game Effect buffer une unité adverse, la 702.2.b.2 interdit
     * d'y dépenser. Un seul test peut donc rougir sur les deux moitiés de la décision — le code
     * fermé, et le fait que le compteur soit **toujours là**.
     */
    public function test_a_seat_cannot_spend_a_buff_on_a_unit_it_does_not_control(): void
    {
        $game = $this->board();
        $unit = $this->unit();

        (new Buff())->place($game, 1, $unit);
        $game->drainEvents();

        try {
            (new Buff())->spend($game, 1, $unit);
            self::fail('rule 702.2.b.2 : le siège 1 ne contrôle pas cette unité');
        } catch (TurnRuleViolationException $e) {
            self::assertSame(RefusalCode::UnitNotControlled->value, $e->refusalCode);
            self::assertSame('702.2.b.2', $e->rule);
        }

        self::assertTrue($unit->isBuffed(), 'le compteur du contrôleur est intact');
        self::assertSame([], $game->drainEvents(), 'un refus ne crie rien');
    }

    /**
     * **702.2.b.2 est vérifiée AVANT le compteur**, et l'ordre est une décision.
     *
     * Une unité adverse **nue** doit se faire refuser pour ce qu'elle est, et non passer pour le
     * no-op de la 702.2.b.1 : un refus dont la présence dépendrait du compteur serait un refus
     * qu'un joueur ne pourrait pas prédire. C'est le seul test qui distingue les deux ordres.
     */
    public function test_the_control_check_comes_before_the_counter_check(): void
    {
        $game = $this->board();
        $unit = $this->unit();

        $this->expectException(TurnRuleViolationException::class);

        (new Buff())->spend($game, 1, $unit);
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
