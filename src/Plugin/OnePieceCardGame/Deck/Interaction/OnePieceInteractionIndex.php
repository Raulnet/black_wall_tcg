<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction;

use App\Plugin\OnePieceCardGame\Deck\Interaction\Reading\OnePieceAstSpot;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Reading\OnePieceAstSpots;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Reading\OnePieceCharacteristicProvisions;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Reading\OnePieceConditionDemands;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Reading\OnePieceDemandCollector;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Reading\OnePieceDescriptionDemands;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Reading\OnePieceInstructionDemands;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Reading\OnePieceTextProvisions;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Reading\OnePieceTimingDemands;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompiledKnowledge;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulationCard;

/**
 * A card → what it asks for, what it provides and what it does not let the index read, in the keys of
 * `Resources/Dictionary/interactions.json` — one-piece E8/2.1, `document/deck-analyse/interactions.md#index`.
 *
 * A pure function of the card's CardAst artifact (what `onepiece:ast:generate` wrote) and of its printed
 * characteristics on its English face (ADR 0206): no database, no file but the dictionary. A card the compiler's
 * ledger does not read whole (`partial`, `unread`, no artifact) is outside the index and said so, as in the KPI. A key
 * is composed at reading with the complete description (ADR 0612); the rule providers belong to no card
 * ({@see OnePieceInteractionVocabulary::ruleProviders()}). A demand on a side the dictionary does not declare for its
 * form is named `outside_vocabulary`, never kept.
 */
final readonly class OnePieceInteractionIndex
{
    private OnePieceConditionDemands $conditions;
    private OnePieceInstructionDemands $instructions;
    private OnePieceDescriptionDemands $descriptions;

    public function __construct(private OnePieceInteractionVocabulary $vocabulary)
    {
        $this->descriptions = new OnePieceDescriptionDemands($vocabulary);
        $this->conditions = new OnePieceConditionDemands($vocabulary, $this->descriptions);
        $this->instructions = new OnePieceInstructionDemands($this->descriptions);
    }

    public static function fromProjectDir(string $projectDir): self
    {
        return new self(new OnePieceInteractionVocabulary($projectDir));
    }

    public function vocabulary(): OnePieceInteractionVocabulary
    {
        return $this->vocabulary;
    }

    /**
     * @param array<string, mixed>|null $artifact the card's CardAst, null when the compiler wrote none
     * @param string                    $state    the card's state in the compiler's ledger
     */
    public function of(OnePiecePopulationCard $card, ?array $artifact, string $state): OnePieceCardInteractions
    {
        if (null === $artifact || !\in_array($state, OnePieceCompiledKnowledge::READ_STATES, true)) {
            return OnePieceCardInteractions::outside($card->number, null === $artifact ? 'no_artifact' : $state);
        }
        $demands = new OnePieceDemandCollector();
        $provisions = OnePieceCharacteristicProvisions::of($card);
        foreach (OnePieceAstSpots::of($artifact) as $spot) {
            $this->demands($spot, $demands);
            array_push($provisions, ...OnePieceTextProvisions::read($spot));
        }

        return $this->interactions($card->number, $state, $demands, $provisions);
    }

    private function demands(OnePieceAstSpot $spot, OnePieceDemandCollector $demands): void
    {
        match ($spot->kind) {
            OnePieceAstSpot::EFFECT => OnePieceTimingDemands::read($spot, $demands),
            OnePieceAstSpot::EVENT, OnePieceAstSpot::CONDITION => $this->conditions->read($spot, $demands),
            default => $this->instructions->read($spot, $demands),
        };
    }

    /** @param list<OnePieceInteractionProvision> $provisions */
    private function interactions(
        string $number,
        string $state,
        OnePieceDemandCollector $demands,
        array $provisions,
    ): OnePieceCardInteractions {
        $kept = [];
        foreach ($demands->demands() as $demand) {
            $opponent = 'opponent' === $this->vocabulary->family($demand->form);
            if ($this->vocabulary->knows($demand->form)
                && $opponent === (OnePieceInteractionSide::Opponent === $demand->side)) {
                $kept[] = $demand;
                continue;
            }
            $demands->outside($demand);
        }
        $unique = [];
        foreach ($provisions as $provision) {
            if ($this->vocabulary->knows($provision->form)) {
                $unique[implode('|', [$provision->form, $provision->by, $provision->value ?? ''])] = $provision;
            }
        }

        return new OnePieceCardInteractions($number, $state, $kept, array_values($unique), $demands->unreadEntries());
    }
}
