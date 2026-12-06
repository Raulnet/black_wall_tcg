<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Graph;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkCardInteractions;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionProvision;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionSide;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionVocabulary;

/**
 * The working state of one graph while {@see CyberpunkDeckInteractions} builds it — cyberpunk E5/2.10. It is fed the
 * demands first, so that a key exists only when a card of the deck demands it; then the provisions, kept only for a
 * demanded key outside the rival family, and only from a card of a type the demand names when it is a printed
 * characteristic (« a BRAINDANCE Program » is fed by a BRAINDANCE Program). One instance per build.
 */
final class CyberpunkGraphAssembly
{
    /** @var array<string, array<string, array{sides: array<string, true>, forms: array<string, true>, accepts: list<string>}>> */
    private array $demanders = [];

    /** @var array<string, array<string, array{origins: array<string, true>, forms: array<string, true>}>> */
    private array $providers = [];

    /** @var list<array{card: string, key: string, printed: string}> */
    private array $selfContained = [];

    /** @var list<array{card: string, reason: string, key: string, printed: string, need: string}> */
    private array $unread = [];

    public function __construct(private readonly CyberpunkInteractionVocabulary $vocabulary)
    {
    }

    public function demands(CyberpunkCardInteractions $read): void
    {
        foreach ($read->demands as $demand) {
            $self = CyberpunkInteractionSide::Self === $demand->side;
            if ($self && [] === $this->rules($demand->key, true)) {
                $this->selfContained[] = ['card' => $read->cardId, 'key' => $demand->key, 'printed' => $demand->printed];
                continue;
            }
            $entry = $this->demanders[$demand->key][$read->cardId]
                ?? ['sides' => [], 'forms' => [], 'accepts' => $demand->accepts];
            $entry['sides'][$demand->side->value] = true;
            $entry['forms'][$demand->form] = true;
            $entry['accepts'] = [] === $entry['accepts'] || [] === $demand->accepts
                ? [] : array_values(array_unique([...$entry['accepts'], ...$demand->accepts]));
            $this->demanders[$demand->key][$read->cardId] = $entry;
        }
        foreach ($read->unread as $unread) {
            $this->unread[] = [
                'card' => $read->cardId,
                'reason' => $unread->reason,
                'key' => $unread->key,
                'printed' => $unread->printed,
                'need' => $unread->need(),
            ];
        }
    }

    public function provisions(CyberpunkPopulationCard $card, CyberpunkCardInteractions $read): void
    {
        foreach ($read->provisions as $provision) {
            $key = $provision->key;
            if ($provision->toRival || !isset($this->demanders[$key]) || $this->vocabulary->isRival($key)) {
                continue;
            }
            $accepts = $this->accepts($key);
            $characteristic = CyberpunkInteractionProvision::CHARACTERISTIC === $provision->by;
            if ($characteristic && [] !== $accepts && !\in_array(mb_strtolower($card->type), $accepts, true)) {
                continue;
            }
            $entry = $this->providers[$key][$card->cardId] ?? ['origins' => [], 'forms' => []];
            $entry['origins'][$provision->by] = true;
            $entry['forms'][$provision->form] = true;
            $this->providers[$key][$card->cardId] = $entry;
        }
    }

    /**
     * @param array<string, CyberpunkGraphCardNode> $cards the deck's cards by source id
     */
    public function graph(array $cards): CyberpunkInteractionGraph
    {
        $keys = [];
        $rules = [];
        $edges = [];
        foreach ($this->demanders as $key => $demanders) {
            $self = [] !== array_filter($demanders, static fn (array $entry): bool => isset($entry['sides']['self']));
            $feeding = $this->rules($key, $self);
            foreach ($feeding as $rule) {
                $rules[$rule['rule']] = new CyberpunkGraphRuleNode($rule['rule'], $rule['label']);
                $from = 'rule:'.$rule['rule'];
                $edges[] = new CyberpunkGraphEdge($from, 'key:'.$key, CyberpunkGraphEdge::PROVIDES, ['rule'], [], []);
            }
            $keys[] = $this->keyNode($key, $cards, array_column($feeding, 'rule'));
            array_push($edges, ...$this->cardEdges($key));
        }

        return CyberpunkGraphOrder::graph(
            $this->vocabulary,
            $keys,
            $cards,
            $rules,
            $edges,
            $this->selfContained,
            $this->unread,
        );
    }

    /**
     * @param array<string, CyberpunkGraphCardNode> $cards
     * @param list<string>                          $rules
     */
    private function keyNode(string $key, array $cards, array $rules): CyberpunkGraphKeyNode
    {
        $providers = array_keys($this->providers[$key] ?? []);
        $demanders = array_keys($this->demanders[$key]);
        $copies = static fn (array $ids): int => array_sum(array_map(
            static fn (string $id): int => $cards[$id]->copies,
            $ids,
        ));

        return new CyberpunkGraphKeyNode(
            $key,
            (string) $this->vocabulary->family($key),
            $this->vocabulary->label($key),
            $this->vocabulary->isRival($key),
            \count($providers),
            $copies($providers),
            \count($demanders),
            $copies($demanders),
            $rules,
        );
    }

    /** @return list<CyberpunkGraphEdge> */
    private function cardEdges(string $key): array
    {
        $edges = [];
        foreach ($this->providers[$key] ?? [] as $cardId => $entry) {
            $edges[] = new CyberpunkGraphEdge(
                'card:'.$cardId,
                'key:'.$key,
                CyberpunkGraphEdge::PROVIDES,
                self::sorted($entry['origins']),
                [],
                self::sorted($entry['forms']),
            );
        }
        foreach ($this->demanders[$key] as $cardId => $entry) {
            $edges[] = new CyberpunkGraphEdge(
                'key:'.$key,
                'card:'.$cardId,
                CyberpunkGraphEdge::DEMANDS,
                [],
                self::sorted($entry['sides']),
                self::sorted($entry['forms']),
            );
        }

        return $edges;
    }

    /**
     * The rules that feed a key: those that feed every demand, and those that feed a demand on the card itself when
     * one is there (ADR 0600).
     *
     * @return list<array{rule: string, label: string, feeds: string}>
     */
    private function rules(string $key, bool $self): array
    {
        return array_values(array_filter(
            $this->vocabulary->rules($key),
            static fn (array $rule): bool => 'every' === $rule['feeds'] || ($self && 'self' === $rule['feeds']),
        ));
    }

    /** @return list<string> the card types every demander of the key accepts together, empty for any */
    private function accepts(string $key): array
    {
        $accepts = [];
        foreach ($this->demanders[$key] ?? [] as $entry) {
            if ([] === $entry['accepts']) {
                return [];
            }
            array_push($accepts, ...$entry['accepts']);
        }

        return array_values(array_unique($accepts));
    }

    /**
     * @param array<string, true> $set
     *
     * @return list<string>
     */
    private static function sorted(array $set): array
    {
        $values = array_map('strval', array_keys($set));
        sort($values, \SORT_STRING);

        return $values;
    }
}
