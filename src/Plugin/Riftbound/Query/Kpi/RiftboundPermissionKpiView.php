<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Query\Kpi;

use App\Core\Deck\Entity\DeckAnalyse;

/**
 * Famille **Permissions** — population : aucune. Trois KPI.
 *
 * « Aucune pile tirée » n'est pas une famille vide, c'est ce qui la définit : ces trois-là
 * répondent à des questions de **droit** et non de probabilité. Ce que le deck a le droit de
 * contenir, ce qu'il a le droit de faire pendant le tour adverse, ce qu'il n'a pas le droit
 * de jouer. Aucune loi hypergéométrique n'intervient, donc aucune sparkline non plus.
 *
 * L'exception est le KPI 20, qui a bien une série par tour — mais elle porte sur ce qui est
 * *payable*, une borne haute, et pas sur un tirage.
 */
final readonly class RiftboundPermissionKpiView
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
            $this->interaction($analysis, $validThrough),
            $this->legend($analysis),
            $this->legality($analysis),
        ]));
    }

    /**
     * KPI 20 — ce que le deck peut faire pendant le tour adverse.
     *
     * `payable` est une **borne haute** : répondre demande aussi que les runes soient encore
     * prêtes, et les garder ouvertes est une décision que cette couche ne prend jamais.
     */
    private function interaction(DeckAnalyse $analysis, ?int $validThrough): ?KpiCard
    {
        $payload = $analysis->getInteractionSpeed();
        if ($payload === []) {
            return null;
        }

        $cheapest = $payload['cheapestCost'] ?? null;

        return $this->catalog->card(
            20,
            (string) (int) ($payload['openCopies'] ?? 0),
            'copies ouvertes',
            sprintf(
                '%s %% du deck. %d réactions, %d actions, %d capacités.%s',
                KpiFormat::percent((float) ($payload['openShare'] ?? 0.0)),
                (int) ($payload['reactionCopies'] ?? 0),
                (int) ($payload['actionCopies'] ?? 0),
                (int) ($payload['abilityOpenCopies'] ?? 0),
                $cheapest === null ? '' : sprintf(' La moins chère coûte %d.', $cheapest),
            ),
            KpiSparkline::fromSeries(
                KpiFormat::series($payload['byTurn'] ?? [], static fn (array $t): float => (float) $t['payable']),
                $validThrough,
            ),
        );
    }

    /**
     * KPI 22 — la permission dans laquelle tout le deck est construit.
     *
     * `unusedDomains` est la lecture qui mord : un domaine d'identité dont le rune deck ne
     * stocke rien rend injouable, pour toute la partie, chaque carte qui demande cette
     * couleur — une cause unique qu'aucune probabilité par carte n'attribuerait.
     */
    private function legend(DeckAnalyse $analysis): ?KpiCard
    {
        $payload = $analysis->getLegendProfile();
        if ($payload === []) {
            return null;
        }

        $identity = $payload['identity'] ?? [];
        $unused = $identity['unusedDomains'] ?? [];
        $offIdentity = (int) ($identity['offIdentityCopies'] ?? 0);

        return $this->catalog->card(
            22,
            implode(' · ', $payload['identityDomains'] ?? []) ?: 'aucune identité',
            null,
            sprintf(
                '%s.%s%s',
                $payload['name'] ?? 'Legend inconnu',
                $unused === []
                    ? ''
                    : sprintf(
                        ' Domaines sans rune : %s — les cartes qui les demandent sont injouables.',
                        implode(', ', $unused),
                    ),
                $offIdentity === 0
                    ? ''
                    : sprintf(' %d copies hors identité, signalées et non interdites.', $offIdentity),
            ),
        );
    }

    /**
     * KPI 25 — ce que le deck n'a pas le droit de jouer.
     *
     * `format` est toujours `null` côté modèle, et la carte le dit : un booléen ne peut pas
     * nommer le format dans lequel il interdit, et l'écrire est plus honnête que d'inventer
     * un nom de format.
     */
    private function legality(DeckAnalyse $analysis): ?KpiCard
    {
        $payload = $analysis->getLegality();
        if ($payload === []) {
            return null;
        }

        $banned = (int) ($payload['bannedCopies'] ?? 0);

        return $this->catalog->card(
            25,
            $banned === 0 ? 'aucune' : (string) $banned,
            $banned === 0 ? 'copie interdite' : 'copies interdites',
            sprintf(
                'Signalé, jamais appliqué — aucun format nommé%s.',
                $banned === 0 ? '' : sprintf(', %d cartes concernées', count($payload['bannedCards'] ?? [])),
            ),
        );
    }
}
