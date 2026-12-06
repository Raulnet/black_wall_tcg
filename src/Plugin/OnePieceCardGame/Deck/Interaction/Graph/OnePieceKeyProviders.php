<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction\Graph;

use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceCardInteractions;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionDemand;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionProvision;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionVocabulary;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCardDescription;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceLeaderConditions;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulationCard;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceSelfModifiers;

/**
 * What feeds ONE demand inside one deck — one-piece E8/2.3, `document/deck-analyse/interactions.md#graphe`.
 *
 * - a **described** demand (name, type, attribute, colour, category, bound, keyword: a description a printed card
 *   answers) is fed by every card of the deck, the Leader included (ADR 0611), that answers its WHOLE description
 *   ({@see OnePieceCardDescription::matches()}, ADR 0612) — the cost and power of a Character read with its own
 *   permanent effect, the « +12 cost » of EB05-047, OP17-089, OP17-119, which depends on the deck's Leader
 *   ({@see OnePieceSelfModifiers}, ADR 0333); a card whose text gives it a name (`treat_name_as`) or a keyword
 *   (a keyword line, `grants`) answers it as its text makes it, by `text`;
 * - a **Leader condition** is fed by the Leader when the KPI `leader_conditions` reads its leaf `met` for this Leader,
 *   the same verdict ({@see self::leaderVerdict()}, ADR 0613);
 * - any other demand is fed by the cards whose TEXT provides its form, and by the rules that provide it (ADR 0610),
 *   whatever its side — a demand on the card itself included (ADR 0614).
 */
final readonly class OnePieceKeyProviders
{
    private const array TEXT_VARIANTS = ['name', 'keyword'];

    /** @var list<string> */
    private array $described;

    /** @var array<string, list<array{rule: string, label: string}>> */
    private array $rules;

    /**
     * @param list<OnePiecePopulationCard>             $cards        the Leader, then the main deck
     * @param array<string, OnePieceCardInteractions> $interactions number => what the index read of it
     */
    public function __construct(
        OnePieceInteractionVocabulary $vocabulary,
        private array $cards,
        private array $interactions,
        private OnePieceSelfModifiers $modifiers,
        private OnePieceLeaderConditions $leader,
    ) {
        $forms = $vocabulary->describedForms();
        $this->described = array_values(array_unique([...array_values($forms['filters']), ...$forms['categories']]));
        $this->rules = $vocabulary->ruleProviders();
    }

    /** The KPI's verdict of a Leader condition's leaf for this Leader: `met`, `not_met` or `unread`. */
    public function leaderVerdict(OnePieceInteractionDemand $demand): string
    {
        return $this->leader->read($demand->description ?? [])['verdict'];
    }

    /**
     * The providers of a demand made by the card `$from`: rules first (by number), then cards (by number).
     *
     * @return list<OnePieceGraphEdge>
     */
    public function of(OnePieceInteractionDemand $demand, string $from): array
    {
        if ('leader_condition' === $demand->form) {
            return OnePieceLeaderConditions::MET === $this->leaderVerdict($demand)
                ? [new OnePieceGraphEdge($this->leader->number, OnePieceGraphEdge::LEADER)] : [];
        }
        $rules = array_map(
            static fn (array $r): OnePieceGraphEdge => new OnePieceGraphEdge($r['rule'], OnePieceGraphEdge::RULE),
            $this->rules[$demand->form] ?? [],
        );
        $cards = [];
        foreach ($this->cards as $card) {
            $by = $this->provides($demand, $card, $from);
            if (null !== $by) {
                $cards[$card->number] = new OnePieceGraphEdge($card->number, $by);
            }
        }
        ksort($cards, \SORT_STRING);
        usort($rules, static fn (OnePieceGraphEdge $a, OnePieceGraphEdge $b): int => strcmp($a->node, $b->node));

        return [...$rules, ...array_values($cards)];
    }

    /** How a card of the deck feeds a demand, or null when it does not. */
    private function provides(OnePieceInteractionDemand $demand, OnePiecePopulationCard $card, string $from): ?string
    {
        $provisions = $this->interactions[$card->number] ?? null;
        if (null === $demand->description || !\in_array($demand->form, $this->described, true)) {
            $text = $provisions?->provisionsOf($demand->form, OnePieceInteractionProvision::TEXT) ?? [];

            return [] !== $text ? OnePieceGraphEdge::TEXT : null;
        }
        if (OnePieceCardDescription::matches($demand->description, $card, $from, $this->modifiers)) {
            return OnePieceGraphEdge::CHARACTERISTIC;
        }
        foreach ($this->variants($card, $provisions) as $variant) {
            if (OnePieceCardDescription::matches($demand->description, $variant, $from, $this->modifiers)) {
                return OnePieceGraphEdge::TEXT;
            }
        }

        return null;
    }

    /**
     * The card as its text makes it: one variant per name it is also treated as (2.1.3) and per keyword its text
     * prints or grants.
     *
     * @return list<OnePiecePopulationCard>
     */
    private function variants(OnePiecePopulationCard $card, ?OnePieceCardInteractions $provisions): array
    {
        $variants = [];
        foreach (self::TEXT_VARIANTS as $form) {
            foreach ($provisions?->provisionsOf($form, OnePieceInteractionProvision::TEXT) ?? [] as $provision) {
                $value = (string) $provision->value;
                $variants[] = new OnePiecePopulationCard(
                    $card->number,
                    $card->copies,
                    $card->category,
                    $card->colors,
                    $card->types,
                    $card->attributes,
                    $card->cost,
                    $card->power,
                    $card->counter,
                    $card->hasTrigger || ('keyword' === $form && 'trigger' === $value),
                    'keyword' === $form ? [...$card->keywords, $value] : $card->keywords,
                    'name' === $form ? $value : $card->englishName,
                    $card->englishTypes,
                );
            }
        }

        return $variants;
    }
}
