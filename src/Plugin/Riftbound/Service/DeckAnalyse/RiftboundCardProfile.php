<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

/**
 * What one card is and does, as far as the usage bound is concerned: its printed
 * identity (card types and tags, from the database) and its AST-derived behaviour
 * (keywords, and the trash recursion it enables).
 *
 * `$astAvailable` is carried explicitly rather than inferred from empty collections: a
 * card with no generated AST and a card with an AST holding no recursion look identical
 * otherwise, and only the first one is a gap in the data.
 */
final readonly class RiftboundCardProfile
{
    /**
     * @param list<string>                  $cardTypeIds     printed card types (`unit`, `spell`, `gear`...)
     * @param list<string>                  $tagIds          slugified printed tags
     * @param list<string>                  $keywordIds      keywords found in the card's own AST
     * @param list<RiftboundTrashRecursion> $trashRecursions trash-to-hand returns this card enables
     * @param list<RiftboundTrashRecursion> $trashPlays      plays straight from the trash this card enables
     * @param int                           $unconditionalDraw cards drawn on resolution, no trigger, no cost
     * @param bool                          $conditionalDraw   the card also draws behind a trigger or a cost
     */
    public function __construct(
        public string $originId,
        public array $cardTypeIds,
        public array $tagIds,
        public array $keywordIds,
        public array $trashRecursions,
        public array $trashPlays,
        public int $unconditionalDraw,
        public bool $conditionalDraw,
        public bool $astAvailable,
    ) {
    }

    /**
     * Flow lets a spell be played once more, straight from the trash, and banishes it
     * afterwards (rule 829.1.b) — one extra execution per copy.
     */
    public function hasFlow(): bool
    {
        return in_array('flow', $this->keywordIds, true);
    }

    /**
     * The card brings *itself* back from the trash, and nothing banishes it afterwards —
     * `Immortal Phoenix`, `Undying Legion`, `Super Mega Death Rocket!`.
     *
     * This is the shape Flow deliberately is *not*: rule 829.1.b banishes the copy played
     * for its Flow cost, which is what makes Flow one extra execution rather than a cycle.
     * Without that terminator, the trash → play → trash loop repeats as often as the
     * trigger fires and the resources allow — neither of which a static count can bound.
     */
    public function replaysItselfFromTrash(): bool
    {
        foreach ([...$this->trashRecursions, ...$this->trashPlays] as $effect) {
            if ($effect->self) {
                return true;
            }
        }

        return false;
    }

    /**
     * A standing "you may play cards from your trash" permission (`Endless Riches`): no
     * filter, no count, so it lifts the ceiling off every card of the deck at once.
     */
    public function grantsBlanketTrashAccess(): bool
    {
        foreach ($this->trashPlays as $effect) {
            if ($effect->blanket) {
                return true;
            }
        }

        return false;
    }
}
