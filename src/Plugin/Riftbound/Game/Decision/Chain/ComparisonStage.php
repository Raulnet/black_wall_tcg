<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **Les cinq étages de la comparaison, puis le recours** — guideline §7.3 : « *Cinq étages, chacun muet avant le
 * précédent, puis un recours (`08-6-2` §8)* ». Un vocabulaire fermé et **ordonné** : l'ordre des cas est l'ordre des
 * étages, {@see self::next()} le lit, {@see ComparisonTrace} le tient par construction. Aucun étage ne se calcule ici
 * (2.15 la dominance, 2.16 la comparaison, 2.17 le tirage).
 *
 * <a id="sources"></a>
 * ## Ce que chaque étage lit — la table de §7.3
 *
 * | Étage | Critère | {@see self::source()} | Côté |
 * |---|---|---|---|
 * | `dominance` | gain au moins égal, aucun coût supérieur ; puis les classes d'importance | `deck_objective` | deck |
 * | `alignment` | la ligne qui sert l'étape suivante du Play actif ou un plan viable | `portfolio` | deck |
 * | `cost_priority` | la priorité des dimensions de coût, en filet | `playbook` | deck |
 * | `profile` | attitude et orientation, poids `heuristic_weights` | `profile` | profil |
 * | `deck_memory` | ce qui a le mieux marché en simulation ; **vide en v1** | `simulations` | aucun |
 * | `draw` | le recours : tirage à graine, première option seulement sans graine (⚖️ E3-7) | `seed` | aucun |
 *
 * <a id="frontiere"></a>
 * ## Le deck filtre, le profil départage — RFT-IA-005
 *
 * « *Les étages 1 à 3 sont le deck, l'étage 4 est le profil, et aucun nombre ne traverse la frontière* » (§7.3,
 * `04-2-1` §8). La frontière s'écrit en **deux** prédicats et non en un booléen : {@see self::isDeckSide()} vrai pour
 * les étages 1 à 3, {@see self::isProfileSide()} vrai pour l'étage 4 seul. La mémoire du deck et le recours rendent
 * `false` aux deux — la mémoire lit des simulations et non les valeurs du Playbook, le recours lit une graine : ni
 * l'un ni l'autre n'est un côté de la frontière, et un seul booléen les aurait rangés de force d'un côté.
 */
enum ComparisonStage: string
{
    /** §7.3 étage 1 — gain au moins égal, coût supérieur sur aucune dimension, puis les classes d'importance. */
    case Dominance = 'dominance';

    /** §7.3 étage 2 — la ligne qui sert l'étape suivante du Play actif ou un plan viable. */
    case Alignment = 'alignment';

    /** §7.3 étage 3 — la priorité des dimensions de coût du deck, en filet ; un aveu dans les 34 Playbooks. */
    case CostPriority = 'cost_priority';

    /** §7.3 étage 4 — le profil de l'IA, `LinearFeatureScorer` et `heuristic_weights`, conservé tel quel. */
    case Profile = 'profile';

    /** §7.3 étage 5 — la mémoire du deck, indexée par signature de situation ; vide en v1, et dite. */
    case DeckMemory = 'deck_memory';

    /** §7.3 recours — le tirage à graine sous `decision_tiebreak:{n}` (⚖️ E3-7). */
    case Draw = 'draw';

    /** L'étage qui suit celui-ci dans l'ordre, `null` après le recours. */
    public function next(): ?self
    {
        $reached = false;
        foreach (self::cases() as $stage) {
            if ($reached) {
                return $stage;
            }
            $reached = $stage === $this;
        }

        return null;
    }

    /** `#sources` — d'où l'étage tire sa donnée, la colonne « Source » de §7.3. */
    public function source(): string
    {
        return match ($this) {
            self::Dominance => 'deck_objective',
            self::Alignment => 'portfolio',
            self::CostPriority => 'playbook',
            self::Profile => 'profile',
            self::DeckMemory => 'simulations',
            self::Draw => 'seed',
        };
    }

    /** `#frontiere` — les étages 1 à 3 : le deck filtre. */
    public function isDeckSide(): bool
    {
        return match ($this) {
            self::Dominance, self::Alignment, self::CostPriority => true,
            self::Profile, self::DeckMemory, self::Draw => false,
        };
    }

    /** `#frontiere` — l'étage 4 seul : le profil départage. */
    public function isProfileSide(): bool
    {
        return self::Profile === $this;
    }
}
