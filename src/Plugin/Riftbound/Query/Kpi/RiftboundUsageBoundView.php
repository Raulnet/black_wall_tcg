<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Query\Kpi;

use App\Core\Deck\Entity\DeckAnalyse;

/**
 * La **borne d'usage** — `maxUses`, hors numérotation et sur son propre axe.
 *
 * Elle n'entre pas dans la grille des vingt-sept : pas de pourcentage, pas de jauge, pas de
 * sparkline, et surtout **aucune moyenne avec les autres**. `maxUses` compte les
 * *exécutions* et non les pioches — une carte ramenée du trash est rejouée sans être tirée à
 * nouveau — donc la comparer à une probabilité n'aurait aucun sens dimensionnel.
 *
 * **`null` s'affiche « non bornée », jamais « — » ni « 0 ».** La distinction est sémantique
 * dans la charge utile : `null` signifie qu'aucune borne n'existe (la carte se relance
 * elle-même, ou le deck porte une permission générale de jouer depuis le trash), pas qu'on
 * n'a pas calculé. Un tiret laisserait croire à une absence de calcul, un zéro à une carte
 * injouable.
 */
final readonly class RiftboundUsageBoundView
{
    /**
     * Les lignes du bloc, les non bornées d'abord puis les bornes les plus serrées.
     *
     * Cet ordre est le seul qui mette en tête ce qui se remarque : une carte sans borne est
     * une boucle, et une borne de 3 sur une carte jouée une fois n'apprend rien.
     *
     * @return list<array{name: string, copies: int, bound: string, unbounded: bool, note: string}>
     */
    public function rows(DeckAnalyse $analysis): array
    {
        $rows = [];

        foreach ($analysis->getMaxUses() as $card) {
            $bound = $card['maxUses'] ?? null;

            $rows[] = [
                'name' => (string) $card['name'],
                'copies' => (int) $card['copies'],
                'bound' => $bound === null ? 'non bornée' : (string) $bound,
                'unbounded' => $bound === null,
                'note' => $this->note($card),
            ];
        }

        usort($rows, static function (array $left, array $right): int {
            if ($left['unbounded'] !== $right['unbounded']) {
                return $left['unbounded'] ? -1 : 1;
            }

            if ($left['unbounded']) {
                return strcmp($left['name'], $right['name']);
            }

            return ((int) $left['bound'] <=> (int) $right['bound'])
                ?: strcmp($left['name'], $right['name']);
        });

        return $rows;
    }

    /**
     * Pourquoi cette carte a la borne qu'elle a.
     *
     * La borne est **optimiste** : elle suppose que chaque relanceur est pioché, payé et
     * résolu. Nommer d'où viennent les réexécutions est donc le minimum pour qu'on ne la
     * lise pas comme une prévision.
     *
     * @param array<string, mixed> $card
     */
    private function note(array $card): string
    {
        if (($card['selfLooping'] ?? false) === true) {
            return 'Se relance elle-même, sans rien pour la bannir.';
        }

        $enablers = count($card['enablers'] ?? []);
        if ($enablers > 0) {
            return sprintf(
                '%s · %d relanceurs%s',
                KpiFormat::copies((int) $card['copies']),
                $enablers,
                ($card['astAvailable'] ?? false) === true ? '' : ' · AST absent, borne partielle',
            );
        }

        return sprintf('%s · aucune réexécution', KpiFormat::copies((int) $card['copies']));
    }
}
