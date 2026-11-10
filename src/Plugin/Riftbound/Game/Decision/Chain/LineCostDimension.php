<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluationTerm;
use App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature;
use App\Plugin\Riftbound\Game\Decision\Scoring\StateReading;

/**
 * **Une dimension du coût d'une LIGNE** — `08-6-2` §4 point 3 et `06-4-7` §4 point 1 : « *le coût d'une ligne est la
 * somme des coûts de ses actions (runes, cartes, tempo, flexibilité, engagement de plateau, développement perdu)* »,
 * gardé en vecteur, jamais ramené à un nombre. Six cas, fermés : une dimension de plus est une fiche d'étude et un ADR,
 * jamais une clef libre — deux lignes aux vecteurs libres ne se compareraient pas (étage 1, `08-6-2` §8).
 *
 * <a id="lectures"></a>
 * ## Chaque dimension nomme ce qu'elle lit
 *
 * {@see self::reads()} rend la valeur d'un cas existant de {@see ActionFeature}, de {@see StateReading} ou
 * d'{@see EvaluationTerm} — jamais un nom neuf. Ce type ne lit rien lui-même : la 3.6 (`ChainViewFactory`) remplit le
 * vecteur d'une option depuis ces lectures, sur la copie où l'option a été jouée.
 *
 * | Dimension | Lit | Dérivée | Règle |
 * |---|---|---|---|
 * | `runes` | `energy_cost` (`ActionFeature`) — le coût payé, sommé sur les actions de la ligne | non | 203 |
 * | `cards` | `hand` (`StateReading`) — les cartes qui quittent la main | non | 108.7 |
 * | `tempo` | `point_tempo` (`EvaluationTerm`) — le tempo de points perdu | oui | — |
 * | `flexibility` | `flexibility` (`EvaluationTerm`) — la baisse de `\|D(S)\|` à l'arrivée | oui | — |
 * | `commitment` | `battlefield_might` (`StateReading`) — la Might engagée, que l'adversaire voit | oui | — |
 * | `lost_development` | `expected_income` (`EvaluationTerm`) — les runes que la ligne ne dépense pas | non | 107 |
 *
 * <a id="derivees"></a>
 * ## Trois dérivées, qui viennent des termes de C
 *
 * `tempo`, `flexibility` et `commitment` ne se comptent pas sur les actions de la ligne : elles se lisent sur l'état
 * d'ARRIVÉE, par les termes de l'évaluateur (`point_tempo` du lecteur 2.4, `flexibility` = `|D(S)|` de la 1.13, la
 * Might engagée par champ de bataille du lecteur 2.1). C'est la phrase du cadrage, bloc E : « *trois sont des lectures
 * dérivées (tempo, flexibilité, engagement) et viennent des termes de C* ». Comme un terme de système
 * ({@see EvaluationTerm::rule()}), une dérivée n'a pas de règle propre ; les trois autres en citent une.
 *
 * <a id="pas-reservation"></a>
 * ## Ce vecteur n'est PAS {@see \App\Plugin\Riftbound\Game\Decision\Playbook\Play\Reservation}
 *
 * Deux vecteurs, deux objets (⚖️ E2-5) : `Reservation` est le coût qu'une ÉTAPE d'un Play **réserve** — ce que le
 * siège doit garder disponible pour la jouer, quatre dimensions (`energy`, `power`, `cards`, `might`, `04-2-2`) ; ce
 * vecteur-ci est le coût qu'une LIGNE **paie** — ce qu'elle a consommé une fois jouée, six dimensions (`08-6-2`). D'où
 * `runes` et non `energy` : `energy` est une Energy à garder ouverte avant l'étape (131.2), `runes` est ce que la
 * ligne a effectivement dépensé (203, un coût se paie pour obtenir son effet). Une seule valeur est commune aux deux
 * enums, `cards`, et ne dit pas la même chose : dans `Reservation`, les cartes que la main doit **garder** ; ici, les
 * cartes qui la **quittent**. Aucun des deux types ne se convertit en l'autre, et aucun ne lit l'autre.
 */
enum LineCostDimension: string
{
    /** Le coût payé par la ligne (203) : la somme, sur ses actions, de l'Energy imprimée qu'elles demandent. */
    case Runes = 'runes';

    /** Les cartes qui quittent la main (108.7) — jouées, défaussées, révélées pour un coût. */
    case Cards = 'cards';

    /** Dérivée : le tempo de points que la ligne fait perdre (`PT`, `07-5-3`). */
    case Tempo = 'tempo';

    /** Dérivée : la baisse de la souplesse `|D(S)|` à l'état d'arrivée (`07-5-1`). */
    case Flexibility = 'flexibility';

    /** Dérivée : ce que la ligne engage et que l'adversaire voit — unités exposées, Might engagée (`06-4-7`). */
    case Commitment = 'commitment';

    /** Le développement que la ligne ne fait pas : les runes du Board (107) qu'elle laisse sans emploi. */
    case LostDevelopment = 'lost_development';

    /** La lecture dont la dimension est faite : une valeur d'`ActionFeature`, de `StateReading` ou d'`EvaluationTerm`. */
    public function reads(): string
    {
        return match ($this) {
            self::Runes => ActionFeature::EnergyCost->value,
            self::Cards => StateReading::Hand->value,
            self::Tempo => EvaluationTerm::PointTempo->value,
            self::Flexibility => EvaluationTerm::Flexibility->value,
            self::Commitment => StateReading::BattlefieldMight->value,
            self::LostDevelopment => EvaluationTerm::ExpectedIncome->value,
        };
    }

    /** Vrai pour les trois dimensions qui se lisent sur l'état d'arrivée, par les termes de C (`#derivees`). */
    public function isDerived(): bool
    {
        return match ($this) {
            self::Tempo, self::Flexibility, self::Commitment => true,
            self::Runes, self::Cards, self::LostDevelopment => false,
        };
    }

    /** Le numéro de la règle qui définit la dimension ; `null` pour une dérivée, qui n'a pas de règle propre. */
    public function rule(): ?string
    {
        return match ($this) {
            self::Runes => '203',
            self::Cards => '108.7',
            self::LostDevelopment => '107',
            self::Tempo, self::Flexibility, self::Commitment => null,
        };
    }
}
