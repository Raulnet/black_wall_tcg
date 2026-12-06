<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction\Reading;

use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionSide;

/**
 * The side of a description of the CardAst — one-piece E8/2.1, the `sides` of the dictionary.
 *
 * Read in this order, the first that names a side wins: the description's own `owner` (`your`, `opponents` / `their`,
 * `this`, `indefinite`), its zone's owner, the description its `refersTo` names (« reveal up to 1 {Elbaph} type card »
 * is the deck the `look_at` looks at), then the zones of the instruction it belongs to (`from your hand`), then its
 * actor (« Your opponent trashes »). A player subject (`self_player`, `opponent_player`) is its side.
 *
 * A description that names NO side by any of these — « K.O. up to 1 Character with a cost of 3 or less » (ST27-005,
 * Teach) — takes {@see self::OWNERLESS}. **That constant is the one place of the open doubt of the one-piece E8/1.1**:
 * lecture A (kept until Raulnet answers) reads it as a demand without side, marked « Your opponent can also fill it »
 * (ADR 0616); lecture B — a removal the play directs at the opponent — is `OnePieceInteractionSide::Opponent`, which
 * makes its bound an `opponent_bound` and its K.O. an `opponent_ko`.
 */
final class OnePieceNodeSide
{
    public const OnePieceInteractionSide OWNERLESS = OnePieceInteractionSide::Unsided;

    private const array OWNERS = [
        'your' => OnePieceInteractionSide::Own,
        'opponents' => OnePieceInteractionSide::Opponent,
        'their' => OnePieceInteractionSide::Opponent,
        'this' => OnePieceInteractionSide::Self,
        'indefinite' => OnePieceInteractionSide::Unsided,
    ];

    private const array PLAYERS = [
        'self_player' => OnePieceInteractionSide::Own,
        'opponent_player' => OnePieceInteractionSide::Opponent,
    ];

    /**
     * @param array<string, mixed>      $description
     * @param array<string, mixed>|null $instruction
     */
    public static function of(
        array $description,
        ?array $instruction,
        OnePieceAstSpot $spot,
        int $depth = 0,
    ): OnePieceInteractionSide {
        $named = self::named($description);
        if (null !== $named) {
            return $named;
        }
        $referred = $spot->reference($description['refersTo'] ?? null);
        if (null !== $referred && $depth < 4 && $referred !== $instruction) {
            return self::of((array) ($referred['target'] ?? []), $referred, $spot, $depth + 1);
        }

        return (null === $instruction ? null : self::ofInstruction($instruction)) ?? self::OWNERLESS;
    }

    /** The side a player subject names, or null when it is no player. */
    public static function player(mixed $subject): ?OnePieceInteractionSide
    {
        $categories = \is_array($subject) ? (array) ($subject['categories'] ?? []) : [];

        return 1 === \count($categories) ? self::PLAYERS[(string) reset($categories)] ?? null : null;
    }

    /** The side the owner of a zone names (`from your hand`), or null. */
    public static function zone(mixed $zone): ?OnePieceInteractionSide
    {
        if (!\is_array($zone)) {
            return null;
        }
        if (isset($zone['any'])) {
            foreach (array_filter((array) $zone['any'], 'is_array') as $option) {
                return self::zone($option);
            }
        }
        $owner = $zone['owner'] ?? null;

        return \is_string($owner) ? self::OWNERS[$owner] ?? null : null;
    }

    /** @param array<string, mixed> $description */
    private static function named(array $description): ?OnePieceInteractionSide
    {
        $owner = $description['owner'] ?? null;

        return (\is_string($owner) ? self::OWNERS[$owner] ?? null : null)
            ?? self::player($description)
            ?? self::zone($description['zone'] ?? null);
    }

    /** @param array<string, mixed> $instruction */
    private static function ofInstruction(array $instruction): ?OnePieceInteractionSide
    {
        foreach (['from', 'zone'] as $key) {
            $side = self::zone($instruction[$key] ?? null);
            if (null !== $side) {
                return $side;
            }
        }

        return self::player($instruction['actor'] ?? null);
    }
}
