<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Graph\CyberpunkGraphAssembly;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Graph\CyberpunkGraphCardNode;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Graph\CyberpunkInteractionGraph;

/**
 * A deck → its interaction graph — cyberpunk E5/2.10, `document/deck-analyse/interactions.md#graphe`.
 *
 * The population is the deck's 3 Legends and its main deck (the sideboard is outside, ADR 0592), each card read once
 * by {@see CyberpunkInteractionIndex}. A key enters the graph when a card of the deck demands it — fed by the list
 * (its text, a printed characteristic, ADR 0598), by a rule (ADR 0597, ADR 0600), by nothing (a demand without a
 * provider), or the rival's (ADR 0601). Edges go provider → key → demander, never card → card: the deck is crossed
 * key by key, never card against card. Pure and deterministic; no artifact is read or written (ADR 0584).
 */
final readonly class CyberpunkDeckInteractions
{
    public function __construct(private CyberpunkInteractionIndex $index)
    {
    }

    public static function fromProjectDir(string $projectDir): self
    {
        return new self(CyberpunkInteractionIndex::fromProjectDir($projectDir));
    }

    public function of(CyberpunkDeckPopulation $population): CyberpunkInteractionGraph
    {
        $assembly = new CyberpunkGraphAssembly($this->index->vocabulary());
        $cards = [];
        $reads = [];
        $sections = [
            CyberpunkDeckSection::Legends->value => $population->legends,
            CyberpunkDeckSection::Main->value => $population->main,
        ];
        foreach ($sections as $section => $list) {
            foreach ($list as $card) {
                $cards[$card->cardId] = new CyberpunkGraphCardNode(
                    $card->cardId,
                    $card->name,
                    $section,
                    $card->type,
                    ($cards[$card->cardId]->copies ?? 0) + $card->copies,
                );
                $reads[$card->cardId] = [$card, $this->index->of($card)];
                $assembly->demands($reads[$card->cardId][1]);
            }
        }
        foreach ($reads as [$card, $read]) {
            $assembly->provisions($card, $read);
        }

        return $assembly->graph($cards);
    }
}
