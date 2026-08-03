<?php

declare(strict_types=1);

namespace App\Core\Deck\Query;

use App\Core\Deck\Entity\DeckAnalyse;

/**
 * Ce que la colonne d'analyse de la fiche de deck affiche (`getdesign.md` §12.3-12.4),
 * dérivé d'un `DeckAnalyse` déjà calculé.
 *
 * **Rien n'est calculé ici** : ni probabilité, ni moyenne. Les KPI sont produits hors ligne
 * par `DeckAnalyzer` et persistés ; cette classe les met à la forme du graphe (hauteurs de
 * barres en pourcentage du pic, segments d'une barre empilée) et s'arrête là. Un chiffre
 * recalculé à l'affichage finirait par diverger de celui de la table.
 *
 * Elle vit dans le Core parce que les formes qu'elle lit sont celles de l'entité `DeckAnalyse`,
 * qui est du Core (`docs/DECK_ANALYSE.md`) — pas celles d'un jeu.
 */
final readonly class DeckAnalysisSummary
{
    /**
     * @param array<int, array{cost: string, copies: int, height: int, peak: bool}> $costCurve
     * @param array<int, array{key: string, copies: int, share: float}> $domainBalance
     */
    public function __construct(
        public \DateTimeImmutable $computedAt,
        public ?float $keepableOpeningHand,
        public ?float $runeConsistency,
        public ?int $runeConsistencyTurn,
        public array $costCurve,
        public ?float $meanCost,
        public array $domainBalance,
        public ?int $exhaustionTurn,
        public ?int $validThroughTurn,
    ) {
    }

    public static function fromAnalysis(DeckAnalyse $analysis): self
    {
        $keep = $analysis->getOpeningHandKeep();
        $curve = $analysis->getCostCurve();
        $exhaustion = $analysis->getDeckExhaustion();
        [$consistency, $turn] = self::worstRuneConsistency($analysis->getRuneConsistencyByTurn());

        return new self(
            $analysis->getComputedAt() ?? new \DateTimeImmutable(),
            isset($keep['keepable']) ? (float) $keep['keepable'] : null,
            $consistency,
            $turn,
            self::bars($curve['byCost'] ?? []),
            isset($curve['mean']) ? (float) $curve['mean'] : null,
            self::segments($analysis->getDomainBalance()),
            isset($exhaustion['exhaustionTurn']) ? $exhaustion['exhaustionTurn'] : null,
            isset($exhaustion['validThroughTurn']) ? (int) $exhaustion['validThroughTurn'] : null,
        );
    }

    /**
     * Courbe de coût : une série, une teinte, hauteurs relatives au pic (§12.4). Le pic est
     * marqué parce que c'est la seule barre étiquetée — l'étiquetage direct est **sélectif**,
     * un nombre sur chaque barre transforme le graphe en table mal alignée.
     *
     * Les coûts absents du deck sont conservés à zéro : un trou dans une courbe de coût est
     * une information, le masquer donnerait une courbe faussement lisse.
     *
     * @param array<array-key, int|string> $byCost
     * @return array<int, array{cost: string, copies: int, height: int, peak: bool}>
     */
    private static function bars(array $byCost): array
    {
        if ($byCost === []) {
            return [];
        }

        $copies = array_map(intval(...), $byCost);
        $peak = max($copies);
        $bars = [];

        for ($cost = 0, $max = max(array_map(intval(...), array_keys($copies))); $cost <= $max; ++$cost) {
            $value = $copies[$cost] ?? $copies[(string) $cost] ?? 0;
            $bars[] = [
                'cost' => (string) $cost,
                'copies' => $value,
                'height' => $peak > 0 ? (int) round($value / $peak * 100) : 0,
                'peak' => $value === $peak && $value > 0,
            ];
        }

        return $bars;
    }

    /**
     * Équilibre de domaine : parts d'une barre empilée horizontale, ordre fixe, le neutre
     * en dernier. Les cartes sans domaine sont un segment à part et non un oubli — elles
     * sont jouables sous n'importe quelle identité, c'est une information de construction.
     *
     * **Ce segment est normalement absent**, et c'est le bon comportement : toute carte
     * incolore du jeu est un battlefield, un token ou un marqueur, et aucun des trois n'est
     * pioché. Il est apparu sur tous les decks tant que le KPI 15 comptait « ne demande aucun
     * Power » comme « incolore » — une carte Calm qui ne coûte que de l'Energy se retrouvait
     * dans la barre des couleurs sous une teinte qu'elle n'a pas.
     *
     * @param array<string, mixed> $balance
     * @return array<int, array{key: string, copies: int, share: float}>
     */
    private static function segments(array $balance): array
    {
        $segments = [];
        foreach ($balance['byDomain'] ?? [] as $domain => $values) {
            $segments[] = ['key' => (string) $domain, 'copies' => (int) ($values['printedCopies'] ?? 0)];
        }

        $colourless = (int) ($balance['colourlessCopies'] ?? 0);
        if ($colourless > 0) {
            $segments[] = ['key' => 'colorless', 'copies' => $colourless];
        }

        $total = array_sum(array_column($segments, 'copies'));

        return array_map(
            static fn (array $s): array => $s + ['share' => $total > 0 ? $s['copies'] / $total * 100 : 0.0],
            $segments,
        );
    }

    /**
     * La consistance de runes affichée est **la pire des domaines**, au dernier tour couvert
     * par le calcul. Afficher une moyenne masquerait exactement le cas qui fait perdre : un
     * deck dont un domaine sort à 99 % et l'autre à 60 % ne joue pas ses cartes bi-domaine.
     *
     * @param array<string, mixed> $byDomain
     * @return array{0: ?float, 1: ?int}
     */
    private static function worstRuneConsistency(array $byDomain): array
    {
        $worst = null;
        $atTurn = null;

        foreach ($byDomain as $domain) {
            $demand = (int) ($domain['maxDemand'] ?? 0);
            $turns = $domain['byTurn'] ?? [];
            if ($demand === 0 || $turns === []) {
                continue;
            }

            $lastTurn = max(array_map(intval(...), array_keys($turns)));
            $probability = $turns[$lastTurn]['atLeast'][$demand]
                ?? $turns[(string) $lastTurn]['atLeast'][(string) $demand]
                ?? null;

            if ($probability !== null && ($worst === null || $probability < $worst)) {
                $worst = (float) $probability;
                $atTurn = $lastTurn;
            }
        }

        return [$worst, $atTurn];
    }
}
