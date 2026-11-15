<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build\State;

use App\Plugin\OnePieceCardGame\Deck\Legality\DeckVerdict;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;

/**
 * The state of a One Piece deck as the builder reads it, in one object — one-piece E2/3.5.
 *
 * `toArray()` is the payload the API (E2/4.2) will serve, described by `Resources/Schema/DeckBuildState.schema.json`
 * ({@see self::VERSION}). **Everything the screen shows of a judgement comes from here**: the checklist, the verdict,
 * the failing lines, the limits — the front computes no check (design spec §5.2).
 */
final readonly class OnePieceDeckState
{
    /** The version of `DeckBuildState.schema.json` this payload carries. */
    public const VERSION = '1.0';

    /** 5.1.2 — « un deck de 50 cartes ». */
    public const DECK_SIZE = 50;

    /**
     * @param list<array{category: OnePieceCardCategory, label: string, lines: list<OnePieceDeckLine>}> $groups
     * @param list<array<string, mixed>>                                                                 $checklist
     * @param list<string>                                                                               $culprits
     */
    public function __construct(
        public ?int $deckId,
        public string $name,
        public ?string $format,
        public ?OnePieceDeckLine $leader,
        public array $groups,
        public array $checklist,
        public DeckVerdict $verdict,
        public array $culprits,
        public string $text,
    ) {
    }

    /** The number of cards of the deck, copies included — never the Leader. */
    public function count(): int
    {
        return array_sum(array_map(
            static fn (OnePieceDeckLine $line): int => $line->quantity,
            OnePieceDeckGroups::flatten($this->groups),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $count = $this->count();

        return [
            'version' => self::VERSION,
            'deck' => ['id' => $this->deckId, 'name' => $this->name],
            'format' => $this->format,
            'leader' => $this->leader?->toArray(),
            'counter' => [
                'count' => $count,
                'target' => self::DECK_SIZE,
                'remaining' => self::DECK_SIZE - $count,
                'label' => OnePieceDeckChecklist::gap($count, self::DECK_SIZE) ?? 'Nothing to add',
            ],
            'groups' => array_map(static fn (array $group): array => [
                'category' => $group['category']->value,
                'label' => $group['label'],
                'count' => array_sum(array_map(static fn (OnePieceDeckLine $l): int => $l->quantity, $group['lines'])),
                'lines' => array_map(static fn (OnePieceDeckLine $l): array => $l->toArray(), $group['lines']),
            ], $this->groups),
            'counts' => OnePieceDeckCounts::of(OnePieceDeckGroups::flatten($this->groups)),
            'checklist' => $this->checklist,
            'verdict' => [
                'state' => $this->verdict->state->value,
                'label' => $this->verdict->label(),
                'failingCount' => $this->verdict->failingCount,
                'openCount' => $this->verdict->openCount,
                'failingSubjects' => $this->verdict->failingSubjects,
                'culprits' => $this->culprits,
            ],
            'text' => $this->text,
        ];
    }
}
