<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Card;

/**
 * Reads the {@see Characteristics} of one entry of `Cards/cards.json` — cyberpunk E8/2.5, for
 * {@see TrackedPrintedCorpus}.
 *
 * The fields of the CARD, never of a printing: `card_type` (4.1), `cost` (3.11, `null` the null cost of 3.11.2),
 * `is_eddiable` (the Sell Tag, 3.12) and `power` (3.17.4). Since E8/1.6 it reads nothing of the text: what the text
 * prints (an effect text, {CALL}, {PLAY}, the triggers of an attack) comes from the card's CardAst, by
 * {@see AbilityCharacteristics}; the four stay `false` and empty here.
 *
 * What it refuses, as a reason and not an exception — the corpus still loads, and only the card it cannot describe
 * throws, naming itself, when a turn reads it: a type that is none of the four (4.1), a null cost on anything but a
 * Legend (3.11.2 grants it to Legends alone), a Unit or a Gear that prints no power (3.17.2, 3.17.3.2 read one), a
 * negative cost or power.
 */
final class CorpusCharacteristics
{
    /** @param array<mixed> $card one entry of `cards` */
    public static function describe(array $card): Characteristics|string
    {
        $type = \is_string($card['card_type'] ?? null) ? CardType::tryFrom($card['card_type']) : null;
        if (null === $type) {
            return 'its type is none of the four of 4.1';
        }
        $cost = self::number($card, 'cost');
        $power = self::number($card, 'power');
        if (null === $cost && CardType::Legend !== $type) {
            return 'only a Legend has a null cost (3.11.2)';
        }
        if (null === $power && (CardType::Unit === $type || CardType::Gear === $type)) {
            return sprintf('a %s prints a power (3.17.2, 3.17.3.2)', $type->value);
        }
        if ((null !== $cost && $cost < 0) || (null !== $power && $power < 0)) {
            return 'a printed cost or power is not negative';
        }
        $tags = array_values(array_filter((array) ($card['classifications'] ?? []), 'is_string'));

        return new Characteristics($type, $cost, true === ($card['is_eddiable'] ?? null), $power, tags: $tags);
    }

    /** @param array<mixed> $card */
    private static function number(array $card, string $key): ?int
    {
        $value = $card[$key] ?? null;

        return \is_int($value) ? $value : null;
    }
}
