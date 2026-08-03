<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Query\Kpi;

use App\Core\Deck\Entity\DeckAnalyse;

/**
 * Famille **Auto-fourniture** — ce que le deck s'apporte à lui-même. Deux KPI.
 *
 * **« Mesuré, non injecté »**, et c'est la seule chose à retenir de cette famille. Ces deux
 * KPI mesurent la part d'`extraDrawsByTurn` et d'`extraRunesByTurn` qui n'est **pas** une
 * hypothèse d'appelant — mais aucun des deux n'alimente son paramètre, parce qu'étaler un
 * potentiel sur les tours supposerait qu'on joue la carte dès qu'elle est payable, ce qui est
 * une décision et pas un calcul.
 *
 * Sans marque explicite, un lecteur qui voit « le deck peut piocher 6 cartes tout seul »
 * croira que les vingt-cinq autres KPI en tiennent compte. Ils n'en tiennent pas compte :
 * chaque carte porte donc `notInjected`, et la famille porte son bandeau (§12.7).
 */
final readonly class RiftboundSupplyKpiView
{
    public function __construct(private RiftboundKpiCatalog $catalog = new RiftboundKpiCatalog())
    {
    }

    /**
     * @return list<KpiCard>
     */
    public function cards(DeckAnalyse $analysis): array
    {
        return array_values(array_filter([
            $this->drawPotential($analysis),
            $this->runePotential($analysis),
        ]));
    }

    /**
     * KPI 13 — le plafond de pioche que le deck se donne.
     *
     * `ceiling` ne compte que la pioche qui se résout à la mise en jeu, sans déclencheur ni
     * coût. Les deux compteurs qui l'accompagnent disent ce qui en a été **délibérément**
     * exclu, pour qu'il ne se lise jamais comme la pioche totale du deck.
     */
    private function drawPotential(DeckAnalyse $analysis): ?KpiCard
    {
        $payload = $analysis->getDrawPotential();
        if ($payload === []) {
            return null;
        }

        return $this->catalog->card(
            13,
            KpiFormat::added((int) ($payload['ceiling'] ?? 0)),
            'cartes',
            sprintf(
                'Plafond inconditionnel. %d cartes derrière un déclencheur ou un coût, %d dont la taille dépend'
                .' du plateau.',
                (int) ($payload['conditionalCards'] ?? 0),
                (int) ($payload['scaledCards'] ?? 0),
            ),
            notInjected: true,
        );
    }

    /**
     * KPI 27 — les ressources que le deck ajoute à son propre Rune Pool.
     *
     * Deux nombres et non un : une capacité activée payée par un exhaust se recharge chaque
     * tour, un sort n'ajoute qu'une fois, et sommer un débit avec un total nommerait une
     * quantité que le jeu n'a pas.
     */
    private function runePotential(DeckAnalyse $analysis): ?KpiCard
    {
        $payload = $analysis->getRunePotential();
        if ($payload === []) {
            return null;
        }

        $perTurn = (int) ($payload['perTurnCeiling'] ?? 0);
        $domains = array_keys($payload['byDomain'] ?? []);

        return $this->catalog->card(
            27,
            KpiFormat::added($perTurn),
            'par tour',
            sprintf(
                '%s ponctuels en plus, %d garantis par le Legend ou le Champion.%s',
                KpiFormat::added((int) ($payload['oneShotTotal'] ?? 0)),
                (int) ($payload['guaranteedPerTurn'] ?? 0),
                $domains === [] ? '' : ' Domaines : '.implode(', ', $domains).'.',
            ),
            notInjected: true,
        );
    }
}
