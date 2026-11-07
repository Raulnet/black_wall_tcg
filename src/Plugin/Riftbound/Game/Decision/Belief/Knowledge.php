<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Belief;

/**
 * **La Connaissance d'un siège** — « *ce que l'IA infère de l'historique public* », jamais l'état de jeu
 * (guideline §1, `docs/guideline-ia-coach.md#1-vocabulaire-ferme`).
 *
 * **Vide aujourd'hui, et vide par construction** : seule {@see self::empty()} la fabrique. Son contenu aux
 * niveaux 1 et 2 est la task D de l'étape E1 — la fiche 1.12 (`Knowledge`, le contenu) et la fiche 3.8
 * (`BeliefService`, qui la produit par `extend` et `rebuild`). Le dossier `Belief/` est celui que fixe le ⚖️
 * n°7 de l'ADR 0166 (`docs/adr/0166-le-decoupage-de-e1-est-valide-utrecht-en-pause.md`).
 */
final readonly class Knowledge
{
    private function __construct()
    {
    }

    /** La Connaissance d'un siège qui n'a encore rien inféré — la seule qui existe avant la task D. */
    public static function empty(): self
    {
        return new self();
    }
}
