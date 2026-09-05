<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Action\Stun;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **423 — Stun**, la Game Action de la tranche 2 de la task-70 : un statut binaire est posé sur une
 * Unit du Board, et l'événement suit **le geste** et non l'instruction.
 *
 * Quatre choses, et chacune est une phrase du règlement :
 *
 * | Ce qui est vérifié | La règle |
 * |---|---|
 * | le statut est posé, et le fait est crié | 423.1 |
 * | une unité déjà Stunned ne le devient pas une seconde fois | 423.1.a.1 |
 * | et surtout : **rien n'est crié** dans ce cas | 423.1.a.1, l'exemple |
 * | le siège crié est celui qui EXÉCUTE | 423.2.a, 411.4 |
 *
 * <a id="la-regle-nomme-la-carte"></a>
 * ## La troisième est la seule qui compte, et c'est la première fois que la RÈGLE la donne
 *
 * `BuffTest` a dû tirer l'absence de cri d'un exemple voisin, `EmpowerTest` de la conjonction de
 * deux sous-règles. Ici la 423.1.a.1 écrit les deux moitiés dans une phrase, **et nomme la carte** :
 * « *They may choose a unit that's already stunned, but if they do, Eclipse Herald will not
 * trigger.* » Un émetteur inconditionnel produirait donc un plateau strictement conforme et une
 * partie fausse — `Eclipse Herald` (ogn-059-298) se readierait sur un Stun qui n'a rien changé.
 */
final class StunTest extends TestCase
{
    /** **423.1** — « *selecting one or more Units on the Board and rendering them Stunned* ». */
    public function test_the_status_is_placed_on_a_unit_that_has_none(): void
    {
        $game = $this->board();
        $unit = $this->unit();

        self::assertTrue((new Stun())->perform($game, 0, $unit));
        self::assertTrue($unit->isStunned());
    }

    /**
     * **423.1 — le fait est crié, et il porte l'unité qui vient de le devenir.**
     *
     * L'unité est dans l'événement parce que les six écoutantes du corpus en ont besoin :
     * `Eclipse Herald` dit « *when you stun an **enemy** unit* », donc le déclenchement doit lire un
     * filtre sur l'objet (383.4.a).
     *
     * **Le siège est celui qui EXÉCUTE** (423.2.a) et non le contrôleur de l'unité — d'où le `1`
     * passé sur une unité du siège 0, exactement comme `EmpowerTest` et `BuffTest`. C'est ce que le
     * « *when **you** stun* » de la 411.4 lira.
     */
    public function test_the_event_is_emitted_and_carries_the_stunned_unit(): void
    {
        $game = $this->board();
        $unit = $this->unit();

        (new Stun())->perform($game, 1, $unit);
        $events = $game->drainEvents();

        self::assertCount(1, $events);
        self::assertSame(GameEvent::UnitStunned, $events[0]->event);
        self::assertSame(1, $events[0]->seatIndex, 'rule 423.2.a : le siège qui exécute');
        self::assertSame($unit->instanceId, $events[0]->sourceInstanceId);
    }

    /** **423.1.a.1** — « *A Stunned Unit can not be Stunned again.* » */
    public function test_a_unit_that_is_already_stunned_does_not_become_it_again(): void
    {
        $game = $this->board();
        $unit = $this->unit();

        (new Stun())->perform($game, 0, $unit);

        self::assertFalse((new Stun())->perform($game, 0, $unit));
        self::assertTrue($unit->isStunned(), 'le statut est toujours là');
    }

    /**
     * **423.1.a.1 — et RIEN n'est crié** (`#la-regle-nomme-la-carte`).
     *
     * Le test vide la file après la première pose, précisément pour que la seconde ne puisse pas
     * être lue comme un reliquat de la première — la stance de `BuffTest` et d'`EmpowerTest`.
     */
    public function test_nothing_is_emitted_when_the_unit_was_already_stunned(): void
    {
        $game = $this->board();
        $unit = $this->unit();

        (new Stun())->perform($game, 0, $unit);
        $game->drainEvents();

        (new Stun())->perform($game, 0, $unit);

        self::assertSame([], $game->drainEvents(), 'rule 423.1.a.1 : « *will not trigger* »');
    }

    /**
     * **423.2.a — elle ne LÈVE jamais**, et le filtre du corpus vit ailleurs.
     *
     * Rien dans la 423 ne borne le Stun aux unités qu'on ne contrôle pas : `Facebreaker`
     * (ogn-220-298) écrit « *stun a friendly unit* » et `Sanguine Bolt` un filtre `friendly` aussi.
     * Ce que les filtres `enemy` / `friendly` du corpus décident est la `TargetRequirement` de
     * l'instruction, jamais ce geste (`Stun` `#pas-de-refus-non-plus`).
     */
    public function test_a_seat_can_stun_a_unit_it_controls(): void
    {
        $game = $this->board();
        $unit = $this->unit();

        self::assertTrue((new Stun())->perform($game, 0, $unit));
        self::assertTrue($unit->isStunned());
    }

    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-stun', 'Alice', 'Bo', rngSeed: 7, firstPlayerIndex: 0);
    }

    private function unit(): CardInstance
    {
        return new CardInstance('p0:unit:0', 'ogn-000-000', 0, 0, ZoneId::Battlefield);
    }
}
