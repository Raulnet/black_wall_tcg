<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Effect\Condition\AdditionalCostWasPaid;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use PHPUnit\Framework\TestCase;

/**
 * **356.4.f.1 — « *if you paid the additional cost* » se lit sur un FAIT** (task-143, schéma 1.53,
 * [ADR 0075](../../../../../docs/adr/0075-schema-1-53-le-cout-additionnel-declare.md)).
 *
 * Ce que ces tests tiennent est ce que l'ADR promet : un booléen et jamais un montant, une clef
 * absente qui n'est pas un `false`, et une relecture qui LÈVE plutôt que de convertir en silence.
 */
final class RiftboundAdditionalCostPaidTest extends TestCase
{
    /**
     * **356.4.f.1 — « *It doesn't matter how much the player actually paid* »**, donc un booléen.
     *
     * Un entier serait faux deux fois : une remise de la 356.4.f peut ramener le coût à zéro sans
     * que la décision cesse d'avoir été prise, et un coût non standard (357.2) ne se chiffre pas.
     */
    public function test_the_fact_carries_a_decision_and_never_an_amount(): void
    {
        self::assertTrue(EventFact::AdditionalCostPaid->accepts(true));
        self::assertTrue(EventFact::AdditionalCostPaid->accepts(false));
        self::assertFalse(EventFact::AdditionalCostPaid->accepts(1));
        self::assertSame('356.4.f.1', EventFact::AdditionalCostPaid->rule());
    }

    /**
     * **La relecture LÈVE sur une valeur du mauvais type**, la stance de `EventFacts` depuis la
     * 1.42 : PHP convertirait `1` en `true` en silence, et le fait se relirait comme un montant.
     */
    public function test_a_payload_that_carries_an_amount_is_never_read_as_a_decision(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new EventFacts([EventFact::AdditionalCostPaid->value => 1]);
    }

    /**
     * **Une clef ABSENTE et un `false` ne disent pas la même chose**, et le prédicat répond `false`
     * aux deux : « la question ne se posait pas » et « il a décliné » ne font rien ni l'un ni
     * l'autre, mais seul le second se compte ({@see AdditionalCostWasPaid} `#absente-repond-non`).
     */
    public function test_the_predicate_answers_only_to_a_decision_that_was_taken(): void
    {
        $predicate = new AdditionalCostWasPaid();
        $board = Boardgame::newDuel('m-143', 'Alice', 'Bo', rngSeed: 143);

        self::assertFalse($predicate->isSatisfiedBy($board, 0, null, EventFacts::none()));
        self::assertFalse($predicate->isSatisfiedBy(
            $board,
            0,
            null,
            EventFacts::none()->with(EventFact::AdditionalCostPaid, false),
        ));
        self::assertTrue($predicate->isSatisfiedBy(
            $board,
            0,
            null,
            EventFacts::none()->with(EventFact::AdditionalCostPaid, true),
        ));
    }

    /**
     * **Il ne pose AUCUNE question au plateau**, et c'est ce qui le range à côté d'`EventFactIs` :
     * le même plateau et le même siège rendent deux réponses différentes selon le seul fait.
     */
    public function test_the_predicate_reads_the_fact_and_not_the_board(): void
    {
        $predicate = new AdditionalCostWasPaid();
        $facts = EventFacts::none()->with(EventFact::AdditionalCostPaid, true);

        $board = Boardgame::newDuel('m-143', 'Alice', 'Bo', rngSeed: 143);

        self::assertTrue($predicate->isSatisfiedBy($board, 0, null, $facts));
        self::assertTrue($predicate->isSatisfiedBy($board, 1, 'p0:anything', $facts));
    }
}
