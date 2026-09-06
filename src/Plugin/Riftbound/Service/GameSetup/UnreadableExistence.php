<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **Ce qu'une condition d'existence porte et que {@see ExistenceConditionShape} ne sait pas lire** —
 * le DÉTAIL du refus, sans sa famille.
 *
 * <a id="pourquoi-pas-effectnotcompilable"></a>
 * ## Elle existe parce que la MÊME forme est refusée sous TROIS familles
 *
 * La même condition d'existence est lue par trois appelants qui ne nomment pas leurs refus de la
 * même façon : un `conditional` d'effet répond `unsupported_node: conditional:existence:…`, une
 * passive `unsupported_ability: static:condition:…`, un modificateur de coût `unsupported_ability:
 * static:cost_modifier:condition:…`. La forme, elle, est la même — donc la lire au même endroit est
 * `#jamais-deux-listes` appliqué à une grammaire.
 *
 * Ce que le lecteur partagé ne peut pas savoir est **sous quel nom** son refus doit sortir. Il rend
 * donc le détail nu et laisse chaque appelant le préfixer, ce qui garde le vocabulaire de chacun
 * intact — plutôt qu'un quatrième nom qui n'appartiendrait à personne.
 */
final class UnreadableExistence extends \DomainException
{
    public function __construct(
        /** Le détail nu — `state:count`, `state:zone:trash`… — que l'appelant préfixe. */
        public readonly string $detail,
    ) {
        parent::__construct($detail);
    }
}
