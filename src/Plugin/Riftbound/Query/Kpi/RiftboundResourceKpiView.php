<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Query\Kpi;

use App\Core\Deck\Entity\DeckAnalyse;
use App\Core\Deck\Query\DeckAnalysisSummary;

/**
 * Famille **Ressources** — population : main deck × rune deck. Sept KPI.
 *
 * Deux piles distinctes (règle 103.3), donc deux tirages indépendants : c'est ce qui
 * autorise `playability` à multiplier « je l'ai en main » par « j'ai la couleur » sans
 * approximation, et c'est aussi ce qui sépare cette famille de la précédente.
 *
 * **Le KPI 4 est repris de `DeckAnalysisSummary`, pas recalculé.** La colonne collante de la
 * fiche de deck affiche déjà la consistance de runes, et deux lectures indépendantes de la
 * même charge utile finiraient par afficher deux nombres différents pour la même question.
 * Le résumé porte la décision (« la pire des domaines, pas la moyenne ») ; cette page ne fait
 * que la rendre.
 */
final readonly class RiftboundResourceKpiView
{
    public function __construct(private RiftboundKpiCatalog $catalog = new RiftboundKpiCatalog())
    {
    }

    /**
     * @return list<KpiCard>
     */
    public function cards(DeckAnalyse $analysis, DeckAnalysisSummary $summary, ?int $validThrough): array
    {
        return array_values(array_filter([
            $this->runeConsistency($summary),
            $this->screwRisk($analysis, $validThrough),
            $this->playability($analysis, $validThrough),
            $this->openingHandKeep($analysis),
            $this->domainBalance($analysis),
            $this->runeEconomy($analysis, $validThrough),
            $this->powerBalance($analysis),
        ]));
    }

    /** KPI 4 — la pire consistance de domaine, au dernier tour couvert. */
    private function runeConsistency(DeckAnalysisSummary $summary): ?KpiCard
    {
        if ($summary->runeConsistency === null) {
            return null;
        }

        return $this->catalog->card(
            4,
            KpiFormat::percent($summary->runeConsistency),
            '%',
            sprintf(
                'Pire domaine, %s — jamais une moyenne.',
                KpiFormat::turn($summary->runeConsistencyTurn, 'dernier tour couvert'),
            ),
        );
    }

    /**
     * KPI 8 — le risque de main blanche.
     *
     * La valeur de tête est celle du **tour 1**, pas du dernier : le risque décroît à mesure
     * que les runes arrivent, donc le dernier tour serait toujours le chiffre le plus flatteur
     * de la série. C'est au premier tour que la question se pose.
     */
    private function screwRisk(DeckAnalyse $analysis, ?int $validThrough): ?KpiCard
    {
        $byTurn = $analysis->getScrewRisk();
        if ($byTurn === []) {
            return null;
        }

        $first = array_key_first($byTurn);

        return $this->catalog->card(
            8,
            KpiFormat::percent((float) $byTurn[$first]['probability']),
            '%',
            sprintf(
                'Au tour %d, %d ressources — %s %% en tenant compte du Champion.',
                (int) $first,
                (int) $byTurn[$first]['resources'],
                KpiFormat::percent((float) $byTurn[$first]['probabilityWithChampion']),
            ),
            KpiSparkline::fromSeries(
                KpiFormat::series($byTurn, static fn (array $t): float => (float) $t['probability']),
                $validThrough,
            ),
        );
    }

    /** KPI 10 — l'avoir en main **et** pouvoir la payer, sur la carte la mieux servie. */
    private function playability(DeckAnalyse $analysis, ?int $validThrough): ?KpiCard
    {
        $best = KpiFormat::highest(
            $analysis->getPlayability(),
            static function (array $card): ?float {
                $last = KpiFormat::lastTurn(
                    KpiFormat::series($card['byTurn'] ?? [], static fn (array $t): float => (float) $t['probability']),
                );

                return $last === null ? null : $last[1];
            },
        );

        if ($best === null) {
            return null;
        }

        [$card, $probability] = $best;

        return $this->catalog->card(
            10,
            KpiFormat::percent($probability),
            '%',
            sprintf(
                '%s — coût %d/%d, %d runes du domaine.',
                $card['name'],
                $card['energy'],
                $card['power'],
                $card['runesInDomain'],
            ),
            KpiSparkline::fromSeries(
                KpiFormat::series($card['byTurn'] ?? [], static fn (array $t): float => (float) $t['probability']),
                $validThrough,
            ),
        );
    }

    /**
     * KPI 11 — la main d'ouverture gardable.
     *
     * `criterion` est affiché tel quel et non traduit en verdict : la charge utile dit
     * elle-même quelle question a été mesurée, précisément pour qu'un nombre ne passe pas
     * pour une appréciation de la main.
     */
    private function openingHandKeep(DeckAnalyse $analysis): ?KpiCard
    {
        $payload = $analysis->getOpeningHandKeep();
        if ($payload === []) {
            return null;
        }

        $gain = $payload['gain'] ?? [];

        return $this->catalog->card(
            11,
            KpiFormat::percent((float) $payload['keepable']),
            '%',
            sprintf(
                'Critère mesuré : %s.%s',
                $payload['criterion'] ?? 'non précisé',
                $gain === []
                    ? ''
                    : sprintf(' Mulligan : %s pts au mieux.', KpiFormat::added((int) round(max($gain) * 100))),
            ),
        );
    }

    /**
     * KPI 15 — la demande du main deck contre l'offre du rune deck.
     *
     * La valeur de tête est **l'écart le plus négatif**, c'est-à-dire le domaine le moins
     * bien servi : un écart positif ne coûte rien, un écart négatif rend des cartes
     * injouables. Le rune deck tient exactement douze cartes, donc un petit écart est normal
     * et le chiffre est un diagnostic, pas une prescription.
     */
    private function domainBalance(DeckAnalyse $analysis): ?KpiCard
    {
        $byDomain = $analysis->getDomainBalance()['byDomain'] ?? [];
        if ($byDomain === []) {
            return null;
        }

        $worst = null;
        $worstDomain = null;

        foreach ($byDomain as $domain => $entry) {
            $gap = (float) ($entry['gap'] ?? 0.0);
            if ($worst === null || $gap < $worst) {
                $worst = $gap;
                $worstDomain = (string) $domain;
            }
        }

        return $this->catalog->card(
            15,
            KpiFormat::added((int) round(($worst ?? 0.0) * 100)),
            'pts d\'écart',
            sprintf('Domaine le moins servi : %s (offre − demande).', $worstDomain),
        );
    }

    /**
     * KPI 16 — la vitesse : le tour où plus aucune carte n'est individuellement hors de portée.
     *
     * Un tour et non un score de 0 à 1, comme le modèle l'a tranché : aucune règle ne fournit
     * d'échelle sur laquelle 0,7 voudrait dire quelque chose, alors que le tour est l'unité
     * que les règles fournissent.
     */
    private function runeEconomy(DeckAnalyse $analysis, ?int $validThrough): ?KpiCard
    {
        $payload = $analysis->getRuneEconomy();
        if ($payload === []) {
            return null;
        }

        $beyond = (int) ($payload['beyondRuneDeck'] ?? 0);

        return $this->catalog->card(
            16,
            KpiFormat::turn($payload['curveClearedTurn'] ?? null, 'jamais dans la fenêtre'),
            'courbe dégagée',
            sprintf(
                'Coût maximum %d.%s',
                (int) ($payload['maxCost'] ?? 0),
                $beyond === 0
                    ? ''
                    : sprintf(' %d copies au-delà du rune deck entier — injouables en runes.', $beyond),
            ),
            KpiSparkline::fromSeries(
                KpiFormat::series(
                    $payload['byTurn'] ?? [],
                    static fn (array $t): float => (float) $t['strandedShare'],
                ),
                $validThrough,
            ),
        );
    }

    /** KPI 17 — Energy contre Power : à quelle vitesse le deck consume son propre plateau. */
    private function powerBalance(DeckAnalyse $analysis): ?KpiCard
    {
        $payload = $analysis->getPowerBalance();
        if ($payload === []) {
            return null;
        }

        return $this->catalog->card(
            17,
            KpiFormat::decimal((float) ($payload['attritionPressure'] ?? 0.0)),
            'pression',
            sprintf(
                'Au-dessus de 1, le plateau rétrécit plus vite qu\'il ne se recharge. %d Power demandé, %d tours'
                .' pour rattraper le plus lourd.',
                (int) ($payload['powerDemanded'] ?? 0),
                (int) ($payload['recoveryTurns'] ?? 0),
            ),
            KpiSparkline::fromSeries(
                KpiFormat::series($payload['byPower'] ?? [], static fn (int $copies): float => (float) $copies),
                null,
            ),
        );
    }
}
