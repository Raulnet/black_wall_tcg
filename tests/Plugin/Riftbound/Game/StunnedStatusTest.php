<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game;

use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **424.1.a — l'état Stunned porté par l'instance**, la tranche 1 de la task-70.
 *
 * Ce que ce fichier tient est le CHAMP et rien d'autre : la pose, le refus d'une seconde pose
 * (424.1.a.1), le retrait que le Cleanup appelle (424.1.a.2), la chute au franchissement de la
 * ligne Board / Non-Board (124.1) et l'aller-retour de sérialisation (schéma 1.33).
 *
 * Le GESTE et son cri sont la tranche 2 (`StunTest`), le ménage de fin de tour est dans
 * `CleanupTest` (les trois tests du 3d), et la somme de Combat dans `CombatProcessTest`.
 */
final class StunnedStatusTest extends TestCase
{
    /** **424.1** — « *rendering them Stunned* ». */
    public function test_a_unit_starts_unstunned_and_becomes_stunned(): void
    {
        $unit = $this->unit();

        self::assertFalse($unit->isStunned());
        self::assertTrue($unit->stun());
        self::assertTrue($unit->isStunned());
    }

    /**
     * **424.1.a.1** — « *A Stunned Unit can not be Stunned again.* »
     *
     * Le booléen rendu est ce dont la tranche 2 tire l'absence de cri : l'exemple de la règle dit
     * qu'Eclipse Herald **ne se déclenche pas** sur une unité déjà stunnée, alors même que la
     * désignation reste légale.
     */
    public function test_a_stunned_unit_can_not_be_stunned_again(): void
    {
        $unit = $this->unit();
        $unit->stun();

        self::assertFalse($unit->stun(), 'rule 424.1.a.1');
        self::assertTrue($unit->isStunned(), 'le statut est toujours là');
    }

    /**
     * **424.1.a.2** — le retrait, et son booléen qui dit s'il y avait quelque chose à retirer.
     *
     * Le second appel rend `false` pour la même raison que `stun()` sur une unité déjà stunnée :
     * un geste qui ne change rien le **dit**, plutôt que de laisser croire qu'il a agi.
     */
    public function test_the_status_is_cleared_once_and_only_once(): void
    {
        $unit = $this->unit();
        $unit->stun();

        self::assertTrue($unit->clearStun());
        self::assertFalse($unit->isStunned());
        self::assertFalse($unit->clearStun(), 'il n’y avait plus rien à retirer');
    }

    /**
     * **124.1 / 124.2** — « *Statuses are cleared* » en franchissant la ligne Board / Non-Board,
     * et la 124.2 nomme Stunned parmi les statuses.
     */
    public function test_the_status_falls_when_the_unit_leaves_the_board(): void
    {
        $unit = $this->unit();
        $unit->stun();

        $unit->moveTo(ZoneId::Trash);

        self::assertFalse($unit->isStunned(), 'rule 124.1');
    }

    /**
     * **124.1 lue par son autre bout** : Base ↔ Battlefield ne franchit aucune ligne, donc c'est
     * le même objet qui marche et il garde son statut. Le cas est réel — la 3d d'un Combat Cleanup
     * rappelle un Repelled Attacker à sa Base (468.1.a.2) au milieu d'un tour, et la 424.1.a.2 ne
     * retire le statut qu'à la **fin** de ce tour.
     */
    public function test_the_status_survives_a_move_between_two_board_zones(): void
    {
        $unit = $this->unit();
        $unit->stun();

        $unit->moveTo(ZoneId::Base);

        self::assertTrue($unit->isStunned(), 'rule 124.1 : aucune ligne franchie');
    }

    /**
     * **Schéma 1.33** — la clef voyage dans les deux sens, et un payload 1.32 se lit « aucune unité
     * n'est Stunned » (ADR 0045).
     */
    public function test_the_status_survives_a_serialization_round_trip(): void
    {
        $unit = $this->unit();
        $unit->stun();

        $payload = $unit->jsonSerialize();
        self::assertTrue($payload['stunned']);

        self::assertTrue(CardInstance::fromArray($payload)->isStunned());
    }

    /** Un payload d'avant la 1.33 n'a pas la clef, et il se lit `false` — jamais une erreur. */
    public function test_a_payload_without_the_key_reads_as_not_stunned(): void
    {
        $payload = $this->unit()->jsonSerialize();
        unset($payload['stunned']);

        self::assertFalse(CardInstance::fromArray($payload)->isStunned());
    }

    private function unit(): CardInstance
    {
        return new CardInstance('p0:unit:0', 'ogn-000-000', 0, 0, ZoneId::Battlefield);
    }
}
