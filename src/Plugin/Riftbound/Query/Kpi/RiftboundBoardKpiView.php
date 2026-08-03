<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Query\Kpi;

use App\Core\Deck\Entity\DeckAnalyse;

/**
 * Famille **Plateau** — population : unités et battlefields. Six KPI.
 *
 * C'est la seule famille qui touche à la statistique avec laquelle la partie se gagne : les
 * points viennent de conquérir ou de tenir un battlefield, et qui en contrôle un se règle sur
 * la somme des Might.
 *
 * **Deux de ces six se contredisent, et c'est voulu** : le 18 lit le Might imprimé, le 21 le
 * Might qui se bat. La page les apparie explicitement dans le bloc de tensions plutôt que de
 * les afficher loin l'un de l'autre — un lecteur qui voit deux Might pour le même deck sans
 * explication conclut à un bug.
 */
final readonly class RiftboundBoardKpiView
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
            $this->boardPressure($analysis, $validThrough),
            $this->battlefields($analysis),
            $this->combatModifiers($analysis),
            $this->removal($analysis, $validThrough),
            $this->tokens($analysis),
            $this->points($analysis),
        ]));
    }

    /**
     * KPI 18 — le corps que le deck peut poser.
     *
     * `meanMight` est descriptif et ne dit rien de plus que la moyenne : il est affiché
     * comme tel, à côté du Might atteignable par tour qui, lui, discrimine.
     */
    private function boardPressure(DeckAnalyse $analysis, ?int $validThrough): ?KpiCard
    {
        $payload = $analysis->getBoardPressure();
        if ($payload === []) {
            return null;
        }

        $guaranteed = $payload['guaranteedMight'] ?? null;

        return $this->catalog->card(
            18,
            KpiFormat::decimal((float) ($payload['meanMight'] ?? 0.0), 1),
            'Might moyen',
            sprintf(
                '%d unités, %s Might par rune.%s',
                (int) ($payload['unitCopies'] ?? 0),
                KpiFormat::decimal((float) ($payload['mightPerRune'] ?? 0.0)),
                $guaranteed === null ? '' : sprintf(' Champion garanti : %d Might.', $guaranteed),
            ),
            KpiSparkline::fromSeries(
                KpiFormat::series(
                    $payload['byTurn'] ?? [],
                    static fn (array $t): float => (float) $t['reachableMight'],
                ),
                $validThrough,
            ),
        );
    }

    /**
     * KPI 19 — la loterie à un tiers.
     *
     * Un joueur en apporte trois et **une seule est tirée** au setup : lire la capacité d'un
     * battlefield comme toujours présente la surestimerait d'un facteur trois.
     */
    private function battlefields(DeckAnalyse $analysis): ?KpiCard
    {
        $payload = $analysis->getBattlefieldSelection();
        if ($payload === []) {
            return null;
        }

        $tokens = (int) ($payload['tokenBattlefields'] ?? 0);

        return $this->catalog->card(
            19,
            sprintf('%d/%d', (int) ($payload['selected'] ?? 0), (int) ($payload['provided'] ?? 0)),
            'tirés',
            sprintf(
                '%d en jeu, %d au maximum.%s%s',
                (int) ($payload['inPlay'] ?? 0),
                (int) ($payload['maxInPlay'] ?? 0),
                ($payload['certain'] ?? false) ? ' Le deck a retiré la variance lui-même.' : '',
                $tokens === 0 ? '' : sprintf(' %d surfaces ajoutées par des tokens.', $tokens),
            ),
        );
    }

    /**
     * KPI 21 — de combien le 18 se trompe.
     *
     * La valeur de tête est l'**écart** et non un troisième Might : c'est la correction qui
     * est l'information, et un deck à 0,00 sur les deux upliftts est un deck que le KPI 18
     * décrivait déjà exactement.
     */
    private function combatModifiers(DeckAnalyse $analysis): ?KpiCard
    {
        $payload = $analysis->getCombatModifiers();
        if ($payload === []) {
            return null;
        }

        $becomes = (int) ($payload['becomesMightyAttacking'] ?? 0);

        return $this->catalog->card(
            21,
            KpiFormat::percent((float) ($payload['attackUplift'] ?? 0.0)),
            '% en attaque',
            sprintf(
                'Might imprimé %d, en attaque %d, en défense %d.%s',
                (int) ($payload['printedMight'] ?? 0),
                (int) ($payload['attackMight'] ?? 0),
                (int) ($payload['defenceMight'] ?? 0),
                $becomes === 0 ? '' : sprintf(' %d unités deviennent Mighty en attaquant.', $becomes),
            ),
        );
    }

    /** KPI 23 — ce que le deck retire du plateau d'en face. */
    private function removal(DeckAnalyse $analysis, ?int $validThrough): ?KpiCard
    {
        $payload = $analysis->getRemovalDensity();
        if ($payload === []) {
            return null;
        }

        return $this->catalog->card(
            23,
            (string) (int) ($payload['unconditionalCopies'] ?? 0),
            'copies sûres',
            sprintf(
                '%d conditionnelles en plus, %s %% du deck. %d contres — qui répondent à un sort, pas à un corps.',
                (int) ($payload['conditionalCopies'] ?? 0),
                KpiFormat::percent((float) ($payload['removalShare'] ?? 0.0)),
                (int) ($payload['counterCopies'] ?? 0),
            ),
            KpiSparkline::fromSeries(
                KpiFormat::series($payload['byTurn'] ?? [], static fn (array $t): float => (float) $t['payable']),
                $validThrough,
            ),
        );
    }

    /**
     * KPI 24 — les corps qui ne sont jamais piochés.
     *
     * Un token ne se trouve dans aucune pile : aucune loi hypergéométrique ne l'atteint, et
     * toute la famille Pioche lui est aveugle par construction.
     */
    private function tokens(DeckAnalyse $analysis): ?KpiCard
    {
        $payload = $analysis->getTokenPressure();
        if ($payload === []) {
            return null;
        }

        return $this->catalog->card(
            24,
            KpiFormat::percent((float) ($payload['mightUplift'] ?? 0.0)),
            '% que le 18 sous-estime',
            sprintf(
                '%d tokens garantis, %d conditionnels, %d Might sur %d corps.',
                (int) ($payload['guaranteedTokens'] ?? 0),
                (int) ($payload['conditionalTokens'] ?? 0),
                (int) ($payload['tokenMight'] ?? 0),
                (int) ($payload['bodiedTokens'] ?? 0),
            ),
            KpiSparkline::fromSeries(
                KpiFormat::series($payload['byMight'] ?? [], static fn (int $count): float => (float) $count),
                null,
            ),
        );
    }

    /** KPI 26 — l'autre route vers la victoire. */
    private function points(DeckAnalyse $analysis): ?KpiCard
    {
        $payload = $analysis->getPointScoring();
        if ($payload === []) {
            return null;
        }

        $symmetric = (int) ($payload['symmetricCards'] ?? 0);

        return $this->catalog->card(
            26,
            (string) (int) ($payload['offBattlefieldCopies'] ?? 0),
            'sources hors battlefield',
            sprintf(
                'Score de victoire %d. %d points garantis, %s attendus des battlefields.%s',
                (int) ($payload['victoryScore'] ?? 0),
                (int) ($payload['guaranteedPoints'] ?? 0),
                KpiFormat::decimal((float) ($payload['battlefieldPoints'] ?? 0.0), 1),
                $symmetric === 0
                    ? ''
                    : sprintf(' %d sources marquent pour tout le monde, exclues du total.', $symmetric),
            ),
        );
    }
}
