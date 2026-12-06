<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction\Graph;

use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceCardInteractions;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionDemand;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionSide;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionVocabulary;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceLeaderConditions;

/**
 * The keys of one deck, gathered card by card — one-piece E8/2.3.
 *
 * A demand joins its key — its composed key (ADR 0612) on its side — when a rule feeds it or a card OTHER than the
 * demanding one does (the copies of a number are one card, ADR 0206); the key's providers are then every provider of
 * its demands, the demanding card included when it answers its own description. A Leader condition joins when the
 * Leader meets it, the KPI's verdict (ADR 0613). Anything else is set aside with its reason
 * ({@see OnePieceGraphAside}), never dropped. The order is the dictionary's order of the forms, then the key, then the
 * side (own, unsided, self, opponent); deterministic whatever the order the cards are read in.
 */
final class OnePieceGraphKeys
{
    /** @var array<string, array{demand: OnePieceInteractionDemand, by: array<string, list<OnePieceInteractionDemand>>}> */
    private array $groups = [];

    /** @var list<OnePieceGraphAside> */
    private array $aside = [];

    /** @var array<string, string> */
    private array $rules = [];

    public function __construct(
        private readonly OnePieceInteractionVocabulary $vocabulary,
        private readonly OnePieceKeyProviders $providers,
    ) {
    }

    /** Reads what the index found on one card of the deck. */
    public function read(OnePieceCardInteractions $card): void
    {
        foreach ($card->unread as $unread) {
            $this->aside[] = new OnePieceGraphAside(
                $unread->reason,
                $card->number,
                $unread->form,
                $unread->detail,
                null,
                $unread->printed,
                $unread->effect,
                $unread->node,
            );
        }
        foreach ($card->demands as $demand) {
            if ('leader_condition' === $demand->form) {
                $verdict = $this->providers->leaderVerdict($demand);
                if (OnePieceLeaderConditions::MET !== $verdict) {
                    $this->setAside(OnePieceLeaderConditions::NOT_MET === $verdict ? OnePieceGraphAside::LEADER_NOT_MET
                        : OnePieceGraphAside::LEADER_UNREAD, $card->number, $demand);
                    continue;
                }
            }
            $id = $demand->key . '@' . $demand->side->value;
            $this->groups[$id] ??= ['demand' => $demand, 'by' => []];
            $this->groups[$id]['by'][$card->number][] = $demand;
        }
    }

    /** @return list<OnePieceGraphKey> */
    public function keys(): array
    {
        $keys = [];
        foreach ($this->groups as $group) {
            $key = $this->key($group['demand'], $group['by']);
            if (null !== $key) {
                $keys[] = $key;
            }
        }
        $forms = array_flip($this->vocabulary->forms());
        $sides = array_flip(array_map(
            static fn (OnePieceInteractionSide $s): string => $s->value,
            OnePieceInteractionSide::cases(),
        ));
        usort($keys, static fn (OnePieceGraphKey $a, OnePieceGraphKey $b): int => [$forms[$a->form] ?? \PHP_INT_MAX,
            $a->key, $sides[$a->side]] <=> [$forms[$b->form] ?? \PHP_INT_MAX, $b->key, $sides[$b->side]]);
        ksort($this->rules, \SORT_STRING);

        return $keys;
    }

    /** @return array<string, string> the rules that feed a key of the graph, after {@see self::keys()} */
    public function rules(): array
    {
        return $this->rules;
    }

    /** @return list<OnePieceGraphAside> sorted by card number, reason and detail */
    public function aside(): array
    {
        $aside = $this->aside;
        usort($aside, static fn (OnePieceGraphAside $a, OnePieceGraphAside $b): int => [$a->number, $a->reason,
            $a->form, $a->detail, $a->node] <=> [$b->number, $b->reason, $b->form, $b->detail, $b->node]);

        return $aside;
    }

    /** @param array<string, list<OnePieceInteractionDemand>> $by demanding number => its demands of the key */
    private function key(OnePieceInteractionDemand $demand, array $by): ?OnePieceGraphKey
    {
        ksort($by, \SORT_STRING);
        $providers = [];
        $demanders = [];
        foreach ($by as $number => $demands) {
            $number = (string) $number;
            $edges = $this->providers->of($demand, $number);
            $fed = array_filter($edges, static fn (OnePieceGraphEdge $e): bool => $e->node !== $number
                || OnePieceGraphEdge::LEADER === $e->by);
            if ([] === $fed) {
                $provides = [] !== $edges;
                foreach ($demands as $one) {
                    $this->setAside(
                        $provides ? OnePieceGraphAside::ONLY_ITSELF : OnePieceGraphAside::NO_PROVIDER,
                        $number,
                        $one,
                    );
                }
                continue;
            }
            foreach ($edges as $edge) {
                $providers[$edge->by . '|' . $edge->node] ??= $edge;
            }
            $demanders[] = new OnePieceGraphEdge($number, OnePieceGraphEdge::DEMAND, self::sites($demands));
        }

        return [] === $demanders ? null : $this->build($demand, $providers, $demanders);
    }

    /**
     * @param array<string, OnePieceGraphEdge> $providers
     * @param list<OnePieceGraphEdge>          $demanders
     */
    private function build(OnePieceInteractionDemand $demand, array $providers, array $demanders): OnePieceGraphKey
    {
        $labels = [];
        foreach ($this->vocabulary->ruleProviders()[$demand->form] ?? [] as $rule) {
            $labels[$rule['rule']] = $rule['label'];
        }
        $rules = [];
        $cards = [];
        foreach ($providers as $edge) {
            if (OnePieceGraphEdge::RULE === $edge->by) {
                $rules[$edge->node] = $edge;
                $this->rules[$edge->node] = $labels[$edge->node] ?? $edge->node;
            } else {
                $cards[$edge->node] ??= $edge;
            }
        }
        ksort($rules, \SORT_STRING);
        ksort($cards, \SORT_STRING);
        $label = str_replace('{value}', (string) $demand->value, (string) $this->vocabulary->label($demand->form));

        return new OnePieceGraphKey(
            $demand->key,
            $demand->form,
            (string) $this->vocabulary->family($demand->form),
            $demand->side->value,
            trim($label),
            $this->vocabulary->label($demand->side->value, true),
            [...array_values($rules), ...array_values($cards)],
            $demanders,
        );
    }

    /**
     * @param list<OnePieceInteractionDemand> $demands
     *
     * @return list<array{effect: string, node: string, printed: string}>
     */
    private static function sites(array $demands): array
    {
        return array_map(static fn (OnePieceInteractionDemand $d): array => ['effect' => $d->effect,
            'node' => $d->node, 'printed' => $d->printed], $demands);
    }

    private function setAside(string $reason, string $number, OnePieceInteractionDemand $demand): void
    {
        $this->aside[] = new OnePieceGraphAside(
            $reason,
            $number,
            $demand->form,
            $demand->key,
            $demand->side->value,
            $demand->printed,
            $demand->effect,
            $demand->node,
        );
    }
}
