<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

/**
 * **Une dimension du coût qu'une étape d'un Play réserve** — les quatre clefs de la forme indicative de la guideline
 * §5.1 (`"reservation": {"energy": 3, "power": 1, "cards": 1, "might": 0}`), fermées par le ⚖️ E2-5 : une dimension
 * de plus est une version du schéma et un ADR, jamais une clef libre (deux Plays aux vecteurs libres seraient
 * incomparables).
 *
 * Trois des quatre sont des champs de la carte aux mêmes noms (`CardRiftbound::$energy`, `$power`, `$might`) ; la
 * quatrième, `cards`, compte ce que la main garde. Chaque cas nomme ce qu'il mesure et la règle qui le définit
 * ({@see self::rule()}).
 */
enum CostDimension: string
{
    /** L'Energy à garder disponible : la partie générique du coût, le numéral du coin supérieur gauche (131.2). */
    case Energy = 'energy';

    /** La Power à garder disponible : les symboles de Domain du coût (131.3). */
    case Power = 'power';

    /** Les cartes à garder en main, la zone privée d'où l'on joue (108.7). */
    case Cards = 'cards';

    /** La Might à garder en jeu : la statistique de combat d'une unité (143.2). */
    case Might = 'might';

    /** Le numéro de la règle qui définit la dimension, une ligne du règlement (`^131.2. `). */
    public function rule(): string
    {
        return match ($this) {
            self::Energy => '131.2',
            self::Power => '131.3',
            self::Cards => '108.7',
            self::Might => '143.2',
        };
    }
}
