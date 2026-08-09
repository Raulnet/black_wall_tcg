<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Mulligan;

use InvalidArgumentException;

/**
 * How far a hand is from a **chain** — the criterion step 12 made possible, and the one the pause
 * of step 10 asked for by name.
 *
 * A chain is not a combo. `HoldsComboPiecesCriterion` asks KPI 6's question — every group present,
 * yes or no — and a combo deck's plan is exactly that. But a chain is an *interaction between two
 * cards* (`Ride the Wind` moves a unit, `Traveling Merchant` triggers on the move), and holding
 * half of one is not the same as holding none: half a chain plus a draw engine is a legitimate
 * keep. Asking "assembled?" of a chain throws away the only distinction that matters.
 *
 * <a id="distance"></a>
 * **So the answer is a distance, and the distance is published as a curve.** This criterion is
 * built for one value of `d` and asks "is this hand within d of the chain"; the caller runs it for
 * every d and prints the whole curve — `d0`, `d1`, … — exactly the shape KPI 3 and KPI 11 use for
 * `after[0..2]`, and the shape step 6 chose for the distribution of m. **No line of this class
 * decides where to cut**, because a cut would be a chosen threshold and this dossier only allows
 * measured ones (`corpus-baseline.md`).
 *
 * **The distance is counted in roles, not in cards.** A chain has ends: who provides the event and
 * who consumes it. A hand holding two providers and no consumer is one role short, not zero — it
 * cannot run the chain at all. Counting cards would make a deck that plays four copies of one end
 * look closer to its plan than a deck that plays both ends once, which is the opposite of true.
 *
 * <a id="derive"></a>
 * **The roles are derived, the choice of chain is declared.** Step 12's index produces the chains
 * a deck contains — those are facts about two cards, and deriving a fact is allowed. *Which* chain
 * a deck plays is a plan, so it is named in the playbook and never inferred: picking "the chain
 * with the highest ceiling" would be a verdict, which is step 10's first prohibition. This class
 * receives roles as plain card ids for that reason — it is handed the fact, it does not go and
 * choose one.
 *
 * **`$resources` and `$supply` are ignored on purpose**, the same as for the combo criterion:
 * being near a chain is a question about which cards are held, not about paying for them this
 * turn. Reading them here would silently make this the conjunction of two plans, which the step
 * forbids summing.
 */
final class ChainDistanceCriterion implements MulliganCriterion
{
    public const NAME = 'chain_distance';

    /** @var list<list<string>> */
    private readonly array $roles;

    /**
     * @param string             $chainName the chain's own key, as step 12's index writes it
     *                                      (`event:move_completed`) — what makes two measurements
     *                                      of two different chains distinguishable, the lesson
     *                                      `MulliganPolicyCatalog` paid for on `declared`
     * @param list<list<string>> $roles     one list of card ids per role of the chain: who
     *                                      provides, who consumes. Taken as data because the
     *                                      choice of chain belongs to the playbook, [not
     *                                      here](#derive)
     * @param int                $maxDistance how many roles the hand may still be missing
     */
    public function __construct(
        private readonly string $chainName,
        array $roles,
        private readonly int $maxDistance,
    ) {
        $kept = [];
        foreach ($roles as $role) {
            $cards = array_values(array_unique($role));
            if ($cards !== []) {
                $kept[] = $cards;
            }
        }

        // **Un rôle n'est pas une chaîne.** Une carte qui produit un événement que personne ne
        // consomme ne fait rien de plus qu'elle-même : mesurer une « distance » à ça mesurerait
        // la présence d'une carte, ce que le KPI 3 fait déjà et mieux.
        if (\count($kept) < 2) {
            throw new InvalidArgumentException(sprintf(
                'Chain "%s" has %d role(s): a chain needs two ends, otherwise it is a card.',
                $chainName,
                \count($kept),
            ));
        }

        // Une distance égale au nombre de rôles est satisfaite par **toute** main, y compris une
        // main vide. Refusé pour la raison exacte qui fait refuser une combo sans groupe : une
        // colonne de 1,0 se lit comme un résultat.
        if ($maxDistance < 0 || $maxDistance >= \count($kept)) {
            throw new InvalidArgumentException(sprintf(
                'Distance %d on a %d-role chain is satisfied by every hand, empty ones included.',
                $maxDistance,
                \count($kept),
            ));
        }

        $this->roles = $kept;
    }

    /**
     * Le nom porte **la chaîne et la distance**, parce que les deux changent la question. Deux
     * `d` d'une même chaîne sont deux points d'une courbe, deux chaînes d'un même `d` sont deux
     * plans — dans les deux cas, deux nombres de même forme qu'un champ anonyme rendrait
     * comparables à tort.
     */
    public function name(): string
    {
        return self::NAME . ':' . $this->chainName . ':d' . $this->maxDistance;
    }

    public function isSatisfied(array $hand, int $resources, array $supply): bool
    {
        return $this->distance($hand) <= $this->maxDistance;
    }

    /**
     * Combien de rôles manquent à cette main — **la mesure elle-même**, exposée à part du
     * prédicat pour qu'un appelant puisse en tracer la distribution sans instancier une classe
     * par valeur de `d`.
     *
     * @param list<MulliganCardView> $hand
     */
    public function distance(array $hand): int
    {
        $held = [];
        foreach ($hand as $card) {
            $held[$card->cardId] = true;
        }

        $missing = 0;
        foreach ($this->roles as $role) {
            foreach ($role as $cardId) {
                if (isset($held[$cardId])) {
                    continue 2;
                }
            }

            ++$missing;
        }

        return $missing;
    }

    /** Combien de rôles cette chaîne demande — le nombre de points que sa courbe peut avoir. */
    public function roleCount(): int
    {
        return \count($this->roles);
    }
}
