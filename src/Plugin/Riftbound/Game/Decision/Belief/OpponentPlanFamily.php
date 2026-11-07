<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Belief;

/**
 * **Les trois familles génériques du plan adverse** — « *sans catalogue pour la légende adverse, la plage contient
 * trois familles génériques (pression sur les champs de bataille, qualité de ressources à long terme, combo
 * différé), qui sont des Plays du magasin ; la croyance n'est jamais vide* » (guideline §3.2,
 * `docs/guideline-ia-coach.md#32-le-snapshot-de-lia`), tranché par Raulnet en réponse à Q23
 * (`docs/etude/fiches/06-4-3-plage-de-continuations.md`, §8).
 *
 * En E1 ce sont des **noms**, et rien d'autre : les Plays du magasin qui les incarnent (une ligne normale, des tours
 * clés grossiers) sont l'étape E5, et le catalogue d'une légende, quand il existe, les **remplace** sans s'y mélanger
 * (`06-4-3` §8, point 3). Un cas de plus ou de moins est un vocabulaire qui change sans décision : un test les compte.
 */
enum OpponentPlanFamily: string
{
    /**
     * Pression sur les champs de bataille : l'adversaire gagne par la présence, en occupant, conquérant et tenant
     * les champs de bataille (`06-4-3` §8).
     */
    case BattlefieldPressure = 'battlefield_pressure';

    /**
     * Qualité de ressources à long terme : l'adversaire gagne par l'usure, en accumulant cartes et ressources pour
     * dominer la fin de partie (`06-4-3` §8).
     */
    case LongTermResources = 'long_term_resources';

    /**
     * Combo différé : l'adversaire réunit les pièces d'une combinaison qu'il déclenchera d'un coup, plus tard
     * (`06-4-3` §8).
     */
    case DelayedCombo = 'delayed_combo';
}
