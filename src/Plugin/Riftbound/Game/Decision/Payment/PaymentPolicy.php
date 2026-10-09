<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Payment;

use App\Plugin\Riftbound\Game\Decision\NamedPolicy;
use App\Plugin\Riftbound\Game\Play\PaymentOption;

/**
 * Comment un siège CPU répond à la 445 — la moitié « répondeur » du contrat des deux moitiés
 * (`docs/tasks/task-07`) : toute attente que le moteur sait produire pour un humain doit avoir un
 * répondeur **nommé** pour une machine, dans le même commit.
 *
 * Même forme que `MulliganPolicy` et pour la même raison : le nom de la politique est ce que
 * `session_decisions.decided_by` consigne, donc ce qu'une mesure compare. Une décision prise par
 * du code anonyme est une décision qu'on ne peut ni rejouer ni contredire.
 */
interface PaymentPolicy extends NamedPolicy
{
    /**
     * @param non-empty-list<PaymentOption> $options les façons de payer, telles que `PaymentSolver` les a produites
     */
    public function choose(array $options): PaymentOption;
}
