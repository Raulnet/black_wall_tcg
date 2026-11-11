<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\NoDeclaredOrder;
use App\Plugin\Riftbound\Game\Random\RandomOperations;

/**
 * **Le recours d'un siège `chain:` sous une partie SANS graine** (E3/3.7, ⚖️ E3-7) : rien n'est déclaré, donc chaque
 * demande est refusée comme la refuserait une source déclarée vide — `NoDeclaredOrder` à l'occurrence 0 —, et
 * `DecisionDraw` prend la première option en le disant (`first_without_seed`).
 *
 * Une classe à elle et non une `DeclaredRandomOperations` vide : celle-ci ne se construit que par `DeclaredInputs`
 * (RFT-IA-011, `DeclaredInputsTest::test_no_other_file_of_src_builds_a_declared_input`), et ce refus n'a rien à
 * déclarer.
 */
final class UnseededDraw implements RandomOperations
{
    public function shuffle(string $operation, array $cards): array
    {
        throw NoDeclaredOrder::for($operation, 'order');
    }

    public function pickOne(string $operation, int $count): int
    {
        throw NoDeclaredOrder::for($operation, 'pick');
    }
}
