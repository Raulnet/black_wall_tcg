<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Card;

/**
 * Reads the {@see Characteristics} of one entry of `Cards/cards.json` — cyberpunk E8/2.5, for
 * {@see TrackedPrintedCorpus}.
 *
 * The fields of the CARD, never of a printing: `card_type` (4.1), `cost` (3.11, `null` the null cost of 3.11.2),
 * `is_eddiable` (the Sell Tag, 3.12), `power` (3.17.4) and `official_rules_text_en` (an effect text when not blank,
 * a {CALL} effect when it prints the term, 11.22.1, a {PLAY}
 * trigger the same way, 11.24.1, and the triggers an attack reaches, {@see Trigger}).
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
        $text = $card['official_rules_text_en'] ?? null;

        return new Characteristics(
            $type,
            $cost,
            true === ($card['is_eddiable'] ?? null),
            $power,
            \is_string($text) && '' !== trim($text),
            \is_string($text) && false !== stripos($text, '{call}'),
            \is_string($text) && false !== stripos($text, '{play}'),
            \is_string($text) ? Trigger::printedIn($text) : [],
        );
    }

    /** @param array<mixed> $card */
    private static function number(array $card, string $key): ?int
    {
        $value = $card[$key] ?? null;

        return \is_int($value) ? $value : null;
    }
}
