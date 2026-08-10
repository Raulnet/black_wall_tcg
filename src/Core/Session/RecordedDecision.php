<?php

declare(strict_types=1);

namespace App\Core\Session;

use App\Core\Session\Entity\SeatController;

/**
 * Une décision **à consigner**, telle que le plugin la décrit.
 *
 * Le pendant en entrée de `SessionDecision`, comme `SeatRequest` l'est de `GameSessionSeat`, et
 * pour la même raison : ce que l'appelant déclare n'est pas encore une ligne en base, et une
 * entité Doctrine à moitié remplie est le mauvais endroit où porter cette étape.
 *
 * **Tout y est opaque au Core sauf `controller`.** Le plugin nomme ce qui était attendu, la règle
 * qui le fonde, l'action retenue et la stratégie qui a répondu ; le Core recopie sans interpréter.
 * C'est ce qui permet à un second jeu de journaliser ses décisions sans qu'une ligne du Core
 * bouge, et à celui-ci de servir le tiroir sans connaître aucune règle.
 */
final readonly class RecordedDecision
{
    /**
     * @param string                    $kind         ce qui était attendu (`mulligan`)
     * @param string                    $rule         le numéro de règle qui le fonde (`117`)
     * @param string                    $actionId     l'action retenue (`declared:0,2`)
     * @param ?string                   $decidedBy    la stratégie qui a répondu pour un CPU, `null`
     *                                                pour un humain — **jamais** le `behaviour` du
     *                                                siège, qui dit ce qu'on a demandé et non ce
     *                                                qui a décidé
     * @param list<array<string,mixed>> $alternatives les actions qui étaient ouvertes
     * @param array<string,mixed>       $detail       ce que la décision a fait, dans la forme du plugin
     */
    public function __construct(
        public int $seatIndex,
        public SeatController $controller,
        public string $kind,
        public string $rule,
        public string $actionId,
        public ?string $decidedBy = null,
        public array $alternatives = [],
        public array $detail = [],
    ) {
    }
}
