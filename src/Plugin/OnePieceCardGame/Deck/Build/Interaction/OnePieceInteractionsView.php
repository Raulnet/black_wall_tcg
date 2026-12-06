<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build\Interaction;

use App\Plugin\OnePieceCardGame\Deck\Interaction\Graph\OnePieceDeckGraph;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Graph\OnePieceGraphAside;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Graph\OnePieceGraphCard;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Graph\OnePieceGraphKey;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionVocabulary;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * What the One Piece builder serves of a deck's interaction graph — one-piece E8/3.1: the graph of 2.3
 * ({@see OnePieceDeckGraph::payload()}) with everything the screen would otherwise have to guess resolved here:
 * - each **card** its name, illustration, page (`path`) and preview fragment (`preview`, the card preview route the
 *   builder's modal opens) — those of the printing the deck shows ({@see OnePieceDeckPrintings});
 * - each **key** its English label composed for the screen ({@see OnePieceKeyLabel}), its family and the mark
 *   « Your opponent can also fill it » (ADR 0616) kept;
 * - the **families** of the dictionary that have a key, in its order, with their English label (ADR 0615);
 * - each **rule** its number, its one label and its page;
 * - each **aside** its reason in plain English and, when its detail is a composed key, its label.
 */
final readonly class OnePieceInteractionsView
{
    private const array REASONS = [
        OnePieceGraphAside::LEADER_NOT_MET => 'The Leader does not meet this condition',
        OnePieceGraphAside::LEADER_UNREAD => 'Leader condition not read',
        OnePieceGraphAside::NO_PROVIDER => 'No card of the deck and no rule provides it',
        OnePieceGraphAside::ONLY_ITSELF => 'Only the card itself provides it',
        'description_unread' => 'Description not read',
        'opponent_characteristic' => "A printed characteristic of your opponent's cards",
        'absence' => 'Asks that a card be absent',
        'outside_vocabulary' => 'Outside the vocabulary of the keys',
    ];

    public function __construct(
        private UrlGeneratorInterface $urls,
        private OnePieceKeyLabel $labels,
        private OnePieceInteractionVocabulary $vocabulary,
    ) {
    }

    /**
     * @param array<string, CardOnePiece> $printings card number => the printing the deck shows
     *
     * @return array<string, mixed>
     */
    public function view(OnePieceDeckGraph $graph, array $printings, int $gameId): array
    {
        $payload = $graph->payload();

        return [
            'status' => $payload['status'],
            'reason' => $payload['reason'],
            'leader' => $payload['leader'],
            'nodes' => $payload['nodes'],
            'edges' => $payload['edges'],
            'families' => $this->families($graph->keys),
            'cards' => array_map(fn (OnePieceGraphCard $c): array => $this->card($c, $printings), $graph->cards),
            'keys' => array_map(fn (OnePieceGraphKey $k): array => ['label' => $this->labels->of($k->form, $k->key)]
                + $k->payload(), $graph->keys),
            'rules' => array_map(
                fn (string $number, string $label): array => ['number' => $number, 'label' => $label,
                'path' => $this->urls->generate('app_rule_show', ['index' => $number, 'game' => $gameId])],
                array_map('strval', array_keys($graph->rules)),
                array_values($graph->rules),
            ),
            'aside' => array_map(fn (OnePieceGraphAside $a): array => $this->aside($a), $graph->aside),
            'outside' => array_map(
                static fn (string $number, string $state): array => ['number' => $number, 'state' => $state],
                array_map('strval', array_keys($graph->outside)),
                array_values($graph->outside),
            ),
        ];
    }

    /**
     * @param list<OnePieceGraphKey> $keys
     *
     * @return list<array{id: string, label: string, opponent: bool, keys: int}>
     */
    private function families(array $keys): array
    {
        $counts = array_count_values(array_map(static fn (OnePieceGraphKey $k): string => $k->family, $keys));
        $families = [];
        foreach ($this->vocabulary->families() as $family) {
            if (isset($counts[$family['id']])) {
                $families[] = $family + ['keys' => $counts[$family['id']]];
            }
        }

        return $families;
    }

    /**
     * @param array<string, CardOnePiece> $printings
     *
     * @return array<string, mixed>
     */
    private function card(OnePieceGraphCard $card, array $printings): array
    {
        $printing = $printings[$card->number] ?? null;
        $id = $printing?->getId();

        return [
            'name' => $card->name ?? $printing?->getName(),
            'image' => $printing?->getImgUrl(),
            'path' => null === $id ? null : $this->urls->generate('app_card_show', ['id' => $id]),
            'preview' => null === $id ? null : $this->urls->generate('app_card_preview', ['id' => $id]),
        ] + $card->payload();
    }

    /** @return array<string, mixed> */
    private function aside(OnePieceGraphAside $aside): array
    {
        $key = str_starts_with($aside->detail, $aside->form . ':');

        return $aside->payload() + [
            'reasonLabel' => self::REASONS[$aside->reason] ?? $aside->reason,
            'label' => $key ? $this->labels->of($aside->form, $aside->detail) : null,
        ];
    }
}
