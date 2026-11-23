<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * What a search of the deck takes — one-piece E3/2.9, documented in `document/deck-analyse/kpi-search.md#selection`.
 *
 * A search is a `look_at` of the deck (11.3.1) followed, in the same effect, by an instruction whose target refers to
 * the cards looked at (`refersTo`, `../ast/assembler.md#parmi-les-cartes-regardees`) — a `reveal`, or an `add` to the
 * hand —, or by a choice whose every option opens with one (`reveal up to 1 [X] or up to 1 card with a type including
 * "Y"`). The target of that instruction is the DESCRIPTION; a choice gives one description per option, a card
 * answering any of them. The number of cards looked at is the quantity of the `look_at`.
 *
 * Not a search, and said why (`reason`): a `look_at` whose quantity is not a number (`looked_unread`), one followed by
 * nothing that takes a looked card (`no_selection` — « look at the top 5 and put them back »), a `reveal` of the deck
 * without a `look_at` (`reveal_from_deck`, whose continuation is too varied to read here).
 */
final class OnePieceSearchSelection
{
    /**
     * @param array<string, mixed> $effect
     * @param array<string, mixed> $look   the `look_at` (or `reveal`) node the index names
     *
     * @return array{looked: int|null, selection: string|null, descriptions: list<array<string, mixed>>,
     *     reason: string|null}
     */
    public static function of(array $effect, array $look): array
    {
        $target = \is_array($look['target'] ?? null) ? $look['target'] : [];
        $quantity = \is_array($target['quantity'] ?? null) ? $target['quantity'] : [];
        $looked = \is_int($quantity['value'] ?? null) ? $quantity['value'] : null;
        $none = ['looked' => $looked, 'selection' => null, 'descriptions' => []];
        if ('look_at' !== ($look['verb'] ?? null)) {
            return $none + ['reason' => 'reveal_from_deck'];
        }
        if (null === $looked) {
            return $none + ['reason' => 'looked_unread'];
        }
        $reference = (string) ($target['id'] ?? ((string) ($look['id'] ?? '') . '.target'));
        foreach (array_filter((array) ($effect['instructions'] ?? []), 'is_array') as $instruction) {
            $taken = self::taken($instruction, $reference);
            if (null !== $taken) {
                return ['looked' => $looked, 'selection' => (string) ($instruction['id'] ?? ''),
                    'descriptions' => $taken, 'reason' => null];
            }
            $options = [];
            foreach ((array) ($instruction['choices'] ?? []) as $option) {
                $first = array_values(array_filter((array) $option, 'is_array'))[0] ?? [];
                $options[] = self::taken($first, $reference);
            }
            if ([] !== $options && !\in_array(null, $options, true)) {
                return ['looked' => $looked, 'selection' => (string) ($instruction['id'] ?? ''),
                    'descriptions' => array_merge(...$options), 'reason' => null];
            }
        }

        return $none + ['reason' => 'no_selection'];
    }

    /**
     * The description an instruction takes among the looked cards, or null.
     *
     * @param array<string, mixed> $instruction
     *
     * @return list<array<string, mixed>>|null
     */
    private static function taken(array $instruction, string $reference): ?array
    {
        $target = \is_array($instruction['target'] ?? null) ? $instruction['target'] : [];
        if (($target['refersTo'] ?? null) !== $reference) {
            return null;
        }
        $verb = $instruction['verb'] ?? null;
        $toHand = 'hand_zone' === OnePieceEffectNodes::zone($instruction, 'to');

        return 'reveal' === $verb || ('add' === $verb && $toHand) ? [$target] : null;
    }
}
