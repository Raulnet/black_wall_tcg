<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;

/**
 * **Le verdict de {@see PreconditionBoxChecker} sur une précondition** (task E2/2.5) : lisible, avec la case qui l'a
 * rendue lisible (`null` quand aucune n'était requise), ou refusée, avec son motif et la case requise.
 *
 * <a id="place"></a>
 * ## Pourquoi ici et pas dans `Game/Decision/Playbook/Play/`
 *
 * `Play/` porte le schéma d'un Play — ce qu'un fichier de `Resources/Plays/` contient. Un `BoxCheck` n'est dans
 * aucun fichier : c'est le résultat d'un service de compilation, qui ne vit que le temps que le compilateur (task
 * 2.8) le traduise en usage servi ou en `RefusedUsage`. Il est donc à côté du service qui le produit.
 *
 * Un refus nomme **toujours** une case — `own_hand` absente, `full_state` interdite — : un refus sans case ne dirait
 * pas quoi cocher, et la fabrique ne le permet pas.
 */
final readonly class BoxCheck
{
    private function __construct(
        private ?InformationBox $box,
        private ?BoxRefusal $reason,
    ) {
    }

    /** La variable se lit ; `$box` est la case qui l'a rendue lisible, `null` si aucune n'était requise. */
    public static function readable(?InformationBox $box): self
    {
        return new self($box, null);
    }

    /** La variable ne se lit pas ; `$box` est la case qu'elle requiert. */
    public static function refused(BoxRefusal $reason, InformationBox $box): self
    {
        return new self($box, $reason);
    }

    public function isReadable(): bool
    {
        return null === $this->reason;
    }

    /** Lisible : la case qui a servi, ou `null`. Refusé : la case requise, jamais `null`. */
    public function box(): ?InformationBox
    {
        return $this->box;
    }

    /** `null` ssi lisible. */
    public function reason(): ?BoxRefusal
    {
        return $this->reason;
    }
}
