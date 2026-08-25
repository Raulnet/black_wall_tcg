<?php

declare(strict_types=1);

namespace App\Core\AI\Scoring;

use App\Core\Contract\FeatureScorerInterface;

/**
 * La seule implémentation de {@see FeatureScorerInterface} — **une combinaison linéaire**, et
 * `Core/AI/` tout entier pour l'instant.
 *
 * <a id="sans-etat"></a>
 * ## Sans état, sans dépendance, sans configuration
 *
 * Elle ne lit rien, ne mémorise rien et n'a pas de constructeur. C'est ce qui autorise
 * `RiftboundSeatPolicyResolver` à la construire au `new` à côté des politiques, sous la doctrine
 * que ce résolveur écrit déjà : « *une politique est un objet sans état ni dépendance, donc en
 * faire des services donnerait à la configuration un pouvoir sur ce qu'une partie mesurée a
 * jouée* ». Un scoreur injecté par `services.yaml` serait exactement ce pouvoir-là, un cran plus
 * bas.
 *
 * <a id="deterministe"></a>
 * ## Le déterminisme se joue sur l'ORDRE, et il est imposé ici
 *
 * `docs/PROJECT_GUIDELINES.md` exige un runtime déterministe, et une somme de flottants ne l'est
 * qu'à ordre d'addition constant — deux tableaux portant les mêmes clefs dans deux ordres
 * différents peuvent rendre deux `float` distincts au dernier bit, donc deux parties différentes.
 * Les deux méthodes trient donc les noms de features **avant** de sommer, ce qui rend le score
 * indépendant de l'ordre d'insertion. Sans ce tri, une graine rejouée pourrait ne pas rejouer la
 * même partie — le défaut le plus cher que ce dépôt puisse s'offrir, et le plus silencieux.
 *
 * Le même tri sert à départager `decisive()` : à contribution égale, c'est le premier nom dans
 * l'ordre alphabétique, ce qui est arbitraire et **dit** plutôt que dépendant de l'appelant.
 */
final readonly class LinearFeatureScorer implements FeatureScorerInterface
{
    public function score(array $features, array $weights): float
    {
        $total = 0.0;
        foreach ($this->contributions($features, $weights) as $contribution) {
            $total += $contribution;
        }

        return $total;
    }

    public function decisive(array $features, array $weights): ?string
    {
        $best = null;
        $bestWeight = 0.0;

        foreach ($this->contributions($features, $weights) as $name => $contribution) {
            $magnitude = abs($contribution);
            // `>` et non `>=` : à égalité, le premier de l'ordre trié gagne (`#deterministe`).
            if ($magnitude > $bestWeight) {
                $best = $name;
                $bestWeight = $magnitude;
            }
        }

        // Une contribution nulle n'explique rien — `null` dit « aucune lecture n'a pesé », là où un
        // nom rendu affirmerait une raison que le calcul n'a pas.
        return $bestWeight === 0.0 ? null : $best;
    }

    /**
     * Ce que chaque lecture apporte au total, dans un ordre **stable** (`#deterministe`).
     *
     * L'intersection des deux tableaux et rien d'autre : une feature sans poids et un poids sans
     * feature disent tous deux « rien à ajouter » ({@see FeatureScorerInterface::score()}
     * `#absente`), donc ni l'un ni l'autre n'apparaît.
     *
     * @param array<string, float> $features
     * @param array<string, float> $weights
     *
     * @return array<string, float>
     */
    private function contributions(array $features, array $weights): array
    {
        $names = array_values(array_intersect(array_keys($features), array_keys($weights)));
        sort($names);

        $contributions = [];
        foreach ($names as $name) {
            $contributions[$name] = $features[$name] * $weights[$name];
        }

        return $contributions;
    }
}
