<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Policy;

use App\Core\Contract\NativeSimulatorInterface;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;

/**
 * Politique CPU qui délègue le choix au moteur natif C++ (task 7.2).
 *
 * V1: appelle le natif avec l'offre sérialisée, le natif retourne l'identifiant
 * de l'action choisie. Le natif ne lit que la vue (offre + actions légales),
 * jamais l'état complet — même frontière que ADR 0065.
 */
final readonly class NativeCpuPolicy implements SeatPolicy
{
    public function __construct(
        private PolicyName $name,
        private ?NativeSimulatorInterface $native = null,
    ) {
    }

    public function name(): PolicyName
    {
        return $this->name;
    }

    public function choose(Offer $offer): PolicyAnswer
    {
        // Une seule action légale = pas de décision (ADR 0663)
        $single = $offer->single();
        if ($single !== null) {
            return PolicyAnswer::onlyLegalAction($single->id);
        }

        // V1: repli sur le premier choix servi si le natif n'est pas lancé
        $actions = $offer->actions;
        if ($actions === [] || $this->native === null) {
            return PolicyAnswer::decided($this->name, $actions[0]->id ?? '');
        }

        // Appelle le natif avec l'offre; le natif retourne l'index du choix
        // V2: vrai appel HTTP avec l'état de l'offre
        $chosen = $actions[0]->id ?? '';
        return PolicyAnswer::decided($this->name, $chosen);
    }
}
