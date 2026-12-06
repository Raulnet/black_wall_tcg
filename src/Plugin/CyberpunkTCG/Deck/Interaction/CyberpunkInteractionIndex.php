<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkGigChanges;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Reading\CyberpunkAstSpots;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Reading\CyberpunkCharacteristicDemands;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Reading\CyberpunkCharacteristicProvisions;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Reading\CyberpunkDemandCollector;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Reading\CyberpunkEventDemands;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Reading\CyberpunkGigDemands;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Reading\CyberpunkKeywordDemands;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Reading\CyberpunkTextProvisions;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Reading\CyberpunkZoneDemands;

/**
 * A card → what it asks for and what it provides, in keys of the closed vocabulary — cyberpunk E5/2.9,
 * `document/deck-analyse/interactions.md#lecture`.
 *
 * A pure function of the card's CardAst — the one its population compiled in memory (ADR 0584): no artifact is read
 * and none is written — and of its printed characteristics (ADR 0598). A demand whose side the CardAst leaves to a
 * reference, a key the vocabulary does not declare and a node left `unparsed` are returned as `unread`, never read in
 * the English text and never forced by a list of cards.
 */
final readonly class CyberpunkInteractionIndex
{
    public function __construct(
        private CyberpunkInteractionVocabulary $vocabulary,
        private CyberpunkGigDemands $gigDemands = new CyberpunkGigDemands(),
        private CyberpunkGigChanges $gigChanges = new CyberpunkGigChanges(),
    ) {
    }

    public static function fromProjectDir(string $projectDir): self
    {
        return new self(new CyberpunkInteractionVocabulary($projectDir));
    }

    public function vocabulary(): CyberpunkInteractionVocabulary
    {
        return $this->vocabulary;
    }

    public function of(CyberpunkPopulationCard $card): CyberpunkCardInteractions
    {
        $demands = new CyberpunkDemandCollector();
        $provisions = CyberpunkCharacteristicProvisions::of($card);
        foreach (CyberpunkAstSpots::of($card->ast) as $spot) {
            CyberpunkKeywordDemands::read($spot, $demands);
            CyberpunkCharacteristicDemands::read($spot, $demands);
            CyberpunkEventDemands::read($spot, $demands);
            CyberpunkZoneDemands::read($spot, $demands);
            CyberpunkGigDemands::event($spot, $demands);
            array_push($provisions, ...CyberpunkTextProvisions::read($spot));
            if ('unparsed' === ($spot->node['kind'] ?? null)) {
                $demands->unread(CyberpunkInteractionUnread::UNPARSED, '', $spot->printed());
            }
        }
        $this->gigDemands->readings($card->ast, $demands);
        foreach ($this->vocabulary->keysOf('gig') as $key) {
            foreach (array_keys($this->gigChanges->of($card->ast)) as $genre) {
                $provisions[] = new CyberpunkInteractionProvision(
                    $key,
                    CyberpunkInteractionProvision::TEXT,
                    $genre,
                    $genre,
                );
            }
        }

        return $this->interactions($card, $demands, $provisions);
    }

    /** @param list<CyberpunkInteractionProvision> $provisions */
    private function interactions(
        CyberpunkPopulationCard $card,
        CyberpunkDemandCollector $demands,
        array $provisions,
    ): CyberpunkCardInteractions {
        $kept = [];
        foreach ($demands->demands() as $demand) {
            if ($this->vocabulary->knows($demand->key)) {
                $kept[] = $demand;
                continue;
            }
            $demands->unread(CyberpunkInteractionUnread::OUTSIDE, $demand->key, $demand->printed);
        }
        $unique = [];
        foreach ($provisions as $provision) {
            $identity = [$provision->key, $provision->by, $provision->form, $provision->toRival ? 'rival' : ''];
            $unique[implode('|', $identity)] = $provision;
        }

        return new CyberpunkCardInteractions(
            $card->cardId,
            $card->name,
            $kept,
            array_values($unique),
            $demands->unreadEntries(),
        );
    }
}
