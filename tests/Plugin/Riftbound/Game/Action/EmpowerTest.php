<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Action\Empower;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **441 — Empower**, la Game Action de la tranche 1 de la task-41 : un statut binaire est posé sur
 * un Game Object du Board.
 *
 * Trois choses seulement, et chacune est une phrase du règlement :
 *
 * | Ce qui est vérifié | La règle |
 * |---|---|
 * | le statut est posé, et le fait est crié | 441.1, 441.2.a |
 * | un objet déjà Empowered ne le devient pas une seconde fois | 441.1.b, 441.1.c |
 * | et surtout : **rien n'est crié** dans ce cas | 441.1.c + 441.2.a |
 *
 * <a id="la-troisieme-se-deduit-de-deux-regles"></a>
 * ## La troisième est la seule qui ne se devine pas, et elle se lit en DEUX morceaux
 *
 * `BuffTest` `#la-troisieme-est-la-seule-qui-compte` avait un exemple tout fait : la 426.1.c
 * illustre un « *when you buff me* » qui **ne part pas**. La 441 n'illustre rien — elle dit
 * « *nothing additional happens* » (441.1.c) d'un côté et fait de **devenir** Empowered
 * l'événement (441.2.a) de l'autre, et c'est la conjonction des deux qui interdit le cri.
 *
 * Un émetteur inconditionnel produirait donc un plateau strictement conforme (le statut reste
 * binaire) et une partie fausse : un « *When I become Empowered* » (828.1.d) partirait sur un
 * objet qui l'était déjà, c'est-à-dire dirait qu'il est **devenu** ce qu'il était.
 */
final class EmpowerTest extends TestCase
{
    /**
     * **441.1** — « *Empowering is the act of rendering one or more Game Objects Empowered.* »
     */
    public function test_the_status_is_placed_on_an_object_that_has_none(): void
    {
        $game = $this->board();
        $unit = $this->unit();

        self::assertTrue((new Empower())->perform($game, 0, $unit));
        self::assertTrue($unit->isEmpowered());
    }

    /**
     * **441.2.a — le fait est crié, et il porte l'objet qui vient de le devenir.**
     *
     * L'objet est dans l'événement pour la raison de tous les autres : un déclenchement qui dit
     * « *When **I** become Empowered* » (828.1.d) a besoin de savoir lequel (383.4.a).
     *
     * **Le siège est celui qui EXÉCUTE** (441.3.a) et non le contrôleur de l'objet — d'où le `1`
     * passé sur une unité du siège 0, exactement comme `BuffTest` le fait pour la 426.2.a. Rien
     * dans la 441 ne borne l'Empower aux objets qu'on contrôle, donc les deux peuvent différer.
     */
    public function test_the_event_is_emitted_and_carries_the_empowered_object(): void
    {
        $game = $this->board();
        $unit = $this->unit();

        (new Empower())->perform($game, 1, $unit);
        $events = $game->drainEvents();

        self::assertCount(1, $events);
        self::assertSame(GameEvent::BecameEmpowered, $events[0]->event);
        self::assertSame(1, $events[0]->seatIndex, 'rule 441.3.a : le siège qui exécute');
        self::assertSame($unit->instanceId, $events[0]->sourceInstanceId);
    }

    /**
     * **441.1.b / 441.1.c** — « *An Empowered Game Object can not be Empowered* », et « *nothing
     * additional happens* ».
     */
    public function test_an_object_that_is_already_empowered_does_not_become_it_again(): void
    {
        $game = $this->board();
        $unit = $this->unit();

        (new Empower())->perform($game, 0, $unit);

        self::assertFalse((new Empower())->perform($game, 0, $unit));
        self::assertTrue($unit->isEmpowered(), 'le statut est toujours là');
    }

    /**
     * **441.1.c + 441.2.a — et RIEN n'est crié**
     * (`#la-troisieme-se-deduit-de-deux-regles`).
     *
     * Le test vide la file après la première pose, précisément pour que la seconde ne puisse pas
     * être lue comme un reliquat de la première — la stance de `BuffTest`.
     */
    public function test_nothing_is_emitted_when_the_object_was_already_empowered(): void
    {
        $game = $this->board();
        $unit = $this->unit();

        (new Empower())->perform($game, 0, $unit);
        $game->drainEvents();

        (new Empower())->perform($game, 0, $unit);

        self::assertSame([], $game->drainEvents(), 'rule 441.1.c : rien de plus ne se produit');
    }

    /**
     * **441.3.a — elle ne LÈVE jamais**, et c'est l'asymétrie avec `Buff::spend()`.
     *
     * La 702.2.b.2 borne la dépense d'un compteur aux unités qu'on contrôle ; **rien** dans la 441
     * n'écrit l'équivalent, et la 827.1.b.1 retire même le seul contrôle qui resterait pour la
     * forme du mot-clef (« *The source game object is not a target* »). Un refus inventé ici
     * refuserait des cartes que le règlement autorise (`Empower` `#pas-de-refus`).
     */
    public function test_a_seat_can_empower_an_object_it_does_not_control(): void
    {
        $game = $this->board();
        $unit = $this->unit();

        self::assertTrue((new Empower())->perform($game, 1, $unit));
        self::assertTrue($unit->isEmpowered());
    }

    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-empower', 'Alice', 'Bo', rngSeed: 7, firstPlayerIndex: 0);
    }

    private function unit(): CardInstance
    {
        return new CardInstance('p0:unit:0', 'ogn-000-000', 0, 0, ZoneId::Battlefield);
    }
}
