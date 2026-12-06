<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction\Reading;

use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionSide;

/**
 * The demands of one INSTRUCTION, of the effect or of its cost — one-piece E8/2.1.
 *
 * Its target and its recipient are descriptions ({@see OnePieceDescriptionDemands}); taking from a trash asks for
 * cards in it (`trash`, `opponent_trash`, 3.5); taking from the player's own Life asks for Life cards (`life_taken`,
 * 3.10); resting one of the player's DON!! (in a cost or not) or giving it asks for DON!! on the field (`don_field`,
 * 10.2.10) — setting a DON!! active or returning it is not read as a demand, as the dictionary declares. The event a
 * REPLACEMENT effect replaces (« If this Character would be K.O.'d ») is read as an instruction: its target is a
 * description, and its K.O. asks for one (`ko`). A PERMISSION or a PROHIBITION
 * (`can`, `cannot`: « your opponent cannot attack any card other than [Kid] ») designates no card to act on and is not
 * read; « will not become active » is, its target being chosen.
 */
final class OnePieceInstructionDemands
{
    private const array PERMISSIONS = ['can', 'cannot'];

    /** The verbs that use one of the player's DON!! already on the field: rest it, give it. */
    private const array USES_DON = ['rest', 'give_don'];

    public function __construct(private readonly OnePieceDescriptionDemands $descriptions)
    {
    }

    public function read(OnePieceAstSpot $spot, OnePieceDemandCollector $demands): void
    {
        $node = $spot->node;
        if (\in_array($node['predicate'] ?? null, self::PERMISSIONS, true)) {
            return;
        }
        foreach (['target', 'recipient'] as $role) {
            $description = $node[$role] ?? null;
            if (\is_array($description) && !isset($description['of'])) {
                $side = OnePieceNodeSide::of($description, $node, $spot);
                $this->descriptions->read($description, $side, $spot, $demands);
            }
        }
        foreach (self::zones($node['from'] ?? null) as $zone) {
            $side = OnePieceNodeSide::zone($zone) ?? OnePieceNodeSide::OWNERLESS;
            $opponent = OnePieceInteractionSide::Opponent === $side;
            if ('trash_zone' === ($zone['zone'] ?? null)) {
                $demands->demand($spot, $opponent ? 'opponent_trash' : 'trash', $side);
            }
            if ('life_zone' === ($zone['zone'] ?? null) && !$opponent) {
                $demands->demand($spot, 'life_taken', $side);
            }
        }
        $target = \is_array($node['target'] ?? null) ? $node['target'] : [];
        if (\in_array($node['verb'] ?? null, self::USES_DON, true)
            && \in_array('don_card', (array) ($target['categories'] ?? []), true)) {
            $side = OnePieceNodeSide::zone($node['from'] ?? null) ?? OnePieceNodeSide::zone($target)
                ?? OnePieceInteractionSide::Own;
            if (OnePieceInteractionSide::Opponent !== $side) {
                $demands->demand($spot, 'don_field', OnePieceInteractionSide::Own);
            }
        }
        if (OnePieceAstSpot::REPLACED === $spot->kind && 'ko' === ($node['verb'] ?? null)) {
            $side = OnePieceNodeSide::of($target, null, $spot);
            $demands->demand($spot, OnePieceInteractionSide::Opponent === $side ? 'opponent_ko' : 'ko', $side);
        }
    }

    /**
     * The zones of a `from`, one or the options of an `any`.
     *
     * @return list<array<string, mixed>>
     */
    public static function zones(mixed $zone): array
    {
        if (!\is_array($zone)) {
            return [];
        }

        return isset($zone['any']) ? array_values(array_filter((array) $zone['any'], 'is_array')) : [$zone];
    }
}
