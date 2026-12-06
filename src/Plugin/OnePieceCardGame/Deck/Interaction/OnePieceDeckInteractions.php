<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction;

use App\Plugin\OnePieceCardGame\Deck\Interaction\Graph\OnePieceDeckGraph;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Graph\OnePieceGraphCard;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Graph\OnePieceGraphKeys;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Graph\OnePieceKeyProviders;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompiledDeck;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompiledKnowledge;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceLeaderConditions;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulation;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulationCard;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceSelfModifiers;

/**
 * A deck → its interaction graph — one-piece E8/2.3, `document/deck-analyse/interactions.md#graphe`.
 *
 * The deck is its Leader and its main deck, as the analysis reads them ({@see OnePiecePopulation}); the DON!! deck is
 * outside the graph. Each card the compiler reads whole goes through the index ({@see OnePieceInteractionIndex}), and
 * its demands become keys fed by the rules (ADR 0610, ADR 0614), the printed characteristics of the deck's cards and
 * of its Leader (ADR 0611), the Leader for the conditions it meets (ADR 0613) and the text of the deck's cards —
 * the family « Against the opponent » (ADR 0615) and the mark of an unsided key (ADR 0616) included
 * ({@see OnePieceKeyProviders}, {@see OnePieceGraphKeys}). Pure: no database, no file but the dictionary; it receives
 * the population and what the compiler left on disk ({@see OnePieceCompiledKnowledge::of()}).
 */
final readonly class OnePieceDeckInteractions
{
    public function __construct(private OnePieceInteractionIndex $index)
    {
    }

    public static function fromProjectDir(string $projectDir): self
    {
        return new self(OnePieceInteractionIndex::fromProjectDir($projectDir));
    }

    public function of(OnePiecePopulation $population, OnePieceCompiledDeck $compiled): OnePieceDeckGraph
    {
        $leaderNumber = (string) $population->leader->getCardNumber();
        if (!$compiled->isMeasured()) {
            return new OnePieceDeckGraph($compiled->reason, $leaderNumber);
        }
        $cards = [OnePiecePopulationCard::of($population->leader, 1), ...$population->cards];
        $leader = OnePieceLeaderConditions::of($population->leader, $compiled->artifacts[$leaderNumber] ?? null);
        $interactions = [];
        // the compiled deck holds the artifacts of the cards read whole only (`treated` or `no_text`)
        $read = OnePieceCompiledKnowledge::READ_STATES[0];
        foreach ($cards as $card) {
            $artifact = $compiled->artifacts[$card->number] ?? null;
            if (null !== $artifact) {
                $interactions[$card->number] = $this->index->of($card, $artifact, $read);
            }
        }
        $modifiers = OnePieceSelfModifiers::of($compiled, $population, $leader);
        $vocabulary = $this->index->vocabulary();
        $keys = new OnePieceGraphKeys(
            $vocabulary,
            new OnePieceKeyProviders($vocabulary, $cards, $interactions, $modifiers, $leader),
        );
        foreach ($interactions as $read) {
            $keys->read($read);
        }

        return new OnePieceDeckGraph(
            null,
            $leaderNumber,
            self::nodes($cards, $leaderNumber),
            $keys->keys(),
            $keys->rules(),
            $keys->aside(),
            $compiled->unread,
        );
    }

    /**
     * @param list<OnePiecePopulationCard> $cards
     *
     * @return list<OnePieceGraphCard>
     */
    private static function nodes(array $cards, string $leader): array
    {
        return array_map(static fn (OnePiecePopulationCard $c): OnePieceGraphCard => new OnePieceGraphCard(
            $c->number,
            $c->englishName,
            $c->category?->value,
            $c->copies,
            $c->number === $leader,
        ), $cards);
    }
}
