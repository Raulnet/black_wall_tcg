<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Query\Kpi;

use App\Core\Deck\Entity\DeckAnalyse;

/**
 * Famille **Combo** — population : le main deck, par groupes. Un seul KPI.
 *
 * Une famille d'un élément est un découpage qui paraît excessif, et il ne l'est pas : la
 * population tirée n'est pas la même que celle de Pioche. Les autres KPI de pioche tirent des
 * **cartes** ; celui-ci tire des **groupes disjoints** et fait de l'inclusion-exclusion sur
 * leurs sous-ensembles. Le fondre dans Pioche effacerait exactement la couture que
 * `KPI_INDEX.md` demande de rendre visible.
 *
 * **Une carte sans combo reste une carte.** `parameters.combos` est vide par défaut, donc ce
 * KPI n'a le plus souvent rien à mesurer — et c'est une absence d'entrée, pas un résultat
 * nul. Afficher « 0 % » ferait croire qu'aucune combo ne se réunit jamais.
 */
final readonly class RiftboundComboKpiView
{
    public function __construct(private RiftboundKpiCatalog $catalog = new RiftboundKpiCatalog())
    {
    }

    /**
     * @return list<KpiCard>
     */
    public function cards(DeckAnalyse $analysis, ?int $validThrough): array
    {
        $combos = $analysis->getComboProbabilities();

        if ($combos === []) {
            return [$this->catalog->card(
                6,
                null,
                null,
                'Aucune combo déclarée : le paramètre `combos` est vide, donc il n\'y a rien à réunir.',
            )];
        }

        // La combo la plus probable au dernier tour couvert. Les autres restent dans la
        // charge utile : la carte de la grille en montre une, le détail les montrera toutes.
        $best = KpiFormat::highest(
            $combos,
            static function (array $combo): ?float {
                $last = KpiFormat::lastTurn($combo['byTurn'] ?? []);

                return $last === null ? null : $last[1];
            },
        );

        if ($best === null) {
            return [$this->catalog->card(6, null, null, 'Combos déclarées, mais aucune probabilité calculée.')];
        }

        [$combo, $probability] = $best;

        return [$this->catalog->card(
            6,
            KpiFormat::percent($probability),
            '%',
            sprintf(
                '%s — %d groupes%s.',
                $combo['name'],
                count($combo['groups'] ?? []),
                count($combos) > 1 ? sprintf(', la meilleure des %d déclarées', count($combos)) : '',
            ),
            KpiSparkline::fromSeries(
                KpiFormat::series($combo['byTurn'] ?? [], static fn (float $p): float => $p),
                $validThrough,
            ),
        )];
    }
}
