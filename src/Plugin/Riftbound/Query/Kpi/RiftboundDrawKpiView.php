<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Query\Kpi;

use App\Core\Deck\Entity\DeckAnalyse;

/**
 * Famille **Pioche** — population : le main deck seul. Huit KPI.
 *
 * Une classe par famille, et le découpage est celui de `src/Plugin/Riftbound/Kpi/` : c'est
 * la population tirée qui sépare, pas le thème. Une lecture unique pour les vingt-six KPI
 * aurait effacé la frontière que le modèle passe son temps à rendre visible.
 *
 * **Le KPI 12 sort en premier.** §12.7 : « un KPI qui borne la validité de tous les autres
 * ne peut pas être une carte parmi les autres » — il reste dans Pioche parce que c'est sa
 * population, mais il est épinglé en tête et porte `meta: true`.
 */
final readonly class RiftboundDrawKpiView
{
    public function __construct(private RiftboundKpiCatalog $catalog = new RiftboundKpiCatalog())
    {
    }

    /**
     * @return list<KpiCard>
     */
    public function cards(DeckAnalyse $analysis, ?int $validThrough): array
    {
        return array_values(array_filter([
            $this->exhaustion($analysis),
            $this->openingHand($analysis),
            $this->cumulativeDraw($analysis, $validThrough),
            $this->mulligan($analysis),
            $this->redundancy($analysis, $validThrough),
            $this->flood($analysis, $validThrough),
            $this->roles($analysis, $validThrough),
            $this->costCurve($analysis),
        ]));
    }

    /**
     * KPI 12 — le méta-KPI : jusqu'à quel tour les vingt-six autres disent vrai.
     *
     * La valeur affichée est `validThroughTurn` et non `exhaustionTurn` : le second est
     * `null` dans le cas ordinaire (la fenêtre de six tours ne voit que dix cartes sur
     * trente-neuf), et afficher « — » là où il y a une borne parfaitement définie ferait
     * croire qu'aucune ne s'applique.
     */
    private function exhaustion(DeckAnalyse $analysis): ?KpiCard
    {
        $payload = $analysis->getDeckExhaustion();
        if ($payload === []) {
            return null;
        }

        $exhaustion = $payload['exhaustionTurn'] ?? null;

        return $this->catalog->card(
            12,
            KpiFormat::turn($payload['validThroughTurn'] ?? null, '—'),
            null,
            $exhaustion === null
                ? sprintf('Pile de %d cartes, jamais épuisée dans la fenêtre.', $payload['mainDeckSize'] ?? 0)
                : sprintf('Pile épuisée au tour %d (règle 431.2).', $exhaustion),
            KpiSparkline::fromSeries(
                KpiFormat::series($payload['byTurn'] ?? [], static fn (array $t): float => (float) $t['remaining']),
                null,
            ),
            meta: true,
        );
    }

    /** KPI 1 — extremum nommé : la carte la plus probable en main d'ouverture. */
    private function openingHand(DeckAnalyse $analysis): ?KpiCard
    {
        $best = KpiFormat::highest(
            $analysis->getOpeningHandProbabilities(),
            static fn (array $card): ?float => isset($card['probability']) ? (float) $card['probability'] : null,
        );

        if ($best === null) {
            return null;
        }

        [$card, $probability] = $best;

        return $this->catalog->card(
            1,
            KpiFormat::percent($probability),
            '%',
            sprintf('Meilleure copie : %s (%s).', $card['name'], KpiFormat::copies((int) $card['copies'])),
        );
    }

    /** KPI 2 — la même probabilité cumulée, sur la carte que le KPI 1 a retenue. */
    private function cumulativeDraw(DeckAnalyse $analysis, ?int $validThrough): ?KpiCard
    {
        $best = KpiFormat::highest(
            $analysis->getCumulativeDrawProbabilityByTurn(),
            static function (array $card): ?float {
                $last = KpiFormat::lastTurn($card['byTurn'] ?? []);

                return $last === null ? null : $last[1];
            },
        );

        if ($best === null) {
            return null;
        }

        [$card, $probability] = $best;
        $threshold = $card['thresholdTurn'] ?? null;

        return $this->catalog->card(
            2,
            KpiFormat::percent($probability),
            '%',
            sprintf(
                '%s (%d ex.) — seuil franchi %s.',
                $card['name'],
                $card['copies'],
                KpiFormat::turn($threshold, 'jamais dans la fenêtre'),
            ),
            KpiSparkline::fromSeries(
                KpiFormat::series($card['byTurn'] ?? [], static fn (float $p): float => $p),
                $validThrough,
            ),
        );
    }

    /**
     * KPI 3 — ce que rapporte un mulligan.
     *
     * Le gain est déjà une différence de fractions (`0.07` = +7 points), donc il s'affiche
     * en **points de pourcentage** et jamais avec un « % » qui le ferait lire comme une
     * probabilité.
     */
    private function mulligan(DeckAnalyse $analysis): ?KpiCard
    {
        $best = KpiFormat::highest(
            $analysis->getMulliganGain(),
            static fn (array $card): ?float => $card['gain'] === [] ? null : (float) max($card['gain']),
        );

        if ($best === null) {
            return null;
        }

        [$card, $gain] = $best;

        return $this->catalog->card(
            3,
            KpiFormat::added((int) round($gain * 100)),
            'pts',
            sprintf('Meilleur gain, sur %s (%d ex.).', $card['name'], $card['copies']),
        );
    }

    /** KPI 5 — le calcul inverse : combien de copies pour franchir le seuil. */
    private function redundancy(DeckAnalyse $analysis, ?int $validThrough): ?KpiCard
    {
        $payload = $analysis->getRedundancyThresholds();
        if ($payload === [] || ($payload['byTurn'] ?? []) === []) {
            return null;
        }

        $byTurn = $payload['byTurn'];
        $lastTurn = array_key_last($byTurn);
        $required = $byTurn[$lastTurn]['requiredCopies'] ?? null;

        return $this->catalog->card(
            5,
            $required === null ? 'hors de portée' : (string) $required,
            $required === null ? null : 'copies',
            sprintf(
                'Pour atteindre le seuil au tour %d, plafond %d copies.',
                (int) $lastTurn,
                $payload['maxCopies'] ?? 0,
            ),
            KpiSparkline::fromSeries(
                KpiFormat::series(
                    $byTurn,
                    static fn (array $t): ?float => isset($t['probability']) ? (float) $t['probability'] : null,
                ),
                $validThrough,
            ),
        );
    }

    /** KPI 7 — le risque de noyade, lu sur la carte la plus exposée. */
    private function flood(DeckAnalyse $analysis, ?int $validThrough): ?KpiCard
    {
        $best = KpiFormat::highest(
            $analysis->getFloodRisk(),
            static function (array $card): ?float {
                $last = KpiFormat::lastTurn($card['byTurn'] ?? []);

                return $last === null ? null : $last[1];
            },
        );

        if ($best === null) {
            return null;
        }

        [$card, $risk] = $best;

        return $this->catalog->card(
            7,
            KpiFormat::percent($risk),
            '%',
            sprintf('%s (%d ex.), au-delà de %d en main.', $card['name'], $card['copies'], $card['threshold']),
            KpiSparkline::fromSeries(
                KpiFormat::series($card['byTurn'] ?? [], static fn (float $p): float => $p),
                $validThrough,
            ),
        );
    }

    /**
     * KPI 9 — la densité de rôles, lue sur le **pire** rôle.
     *
     * Le pire et non le meilleur, contrairement aux autres extremums de cette famille : un
     * deck se tient par le rôle qu'il trouve le moins souvent, et prendre le maximum
     * afficherait un chiffre rassurant produit par le rôle le plus courant.
     */
    private function roles(DeckAnalyse $analysis, ?int $validThrough): ?KpiCard
    {
        $roles = $analysis->getRoleDensity();
        if ($roles === []) {
            return null;
        }

        $worst = null;
        $worstValue = null;
        $worstKey = null;

        foreach ($roles as $key => $role) {
            $last = KpiFormat::lastTurn($role['byTurn'] ?? []);
            if ($last === null || ($worstValue !== null && $last[1] >= $worstValue)) {
                continue;
            }

            $worst = $role;
            $worstValue = $last[1];
            $worstKey = (string) $key;
        }

        if ($worst === null) {
            return null;
        }

        return $this->catalog->card(
            9,
            KpiFormat::percent($worstValue),
            '%',
            sprintf('Pire rôle : %s (%s).', $worstKey, KpiFormat::copies((int) $worst['copies'])),
            KpiSparkline::fromSeries(
                KpiFormat::series($worst['byTurn'] ?? [], static fn (float $p): float => $p),
                $validThrough,
            ),
        );
    }

    /**
     * KPI 14 — la courbe de coûts.
     *
     * La sparkline trace la **distribution par coût**, pas une série par tour : c'est le seul
     * KPI de la famille dont l'axe horizontal n'est pas le temps, donc l'horizon ne s'y
     * applique pas et rien n'y est hachuré.
     */
    private function costCurve(DeckAnalyse $analysis): ?KpiCard
    {
        $payload = $analysis->getCostCurve();
        if ($payload === []) {
            return null;
        }

        $byCost = $payload['byCost'] ?? [];

        return $this->catalog->card(
            14,
            KpiFormat::decimal($payload['mean'] ?? null),
            'coût moyen',
            $byCost === []
                ? null
                : sprintf('Coûts %s à %s.', (string) array_key_first($byCost), (string) array_key_last($byCost)),
            KpiSparkline::fromSeries(
                KpiFormat::series($byCost, static fn (int $copies): float => (float) $copies),
                null,
            ),
        );
    }
}
