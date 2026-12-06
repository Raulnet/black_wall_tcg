<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction\Reading;

use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionProvision;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionSide;

/**
 * What a card's TEXT provides — one-piece E8/2.1, the `providers` of `by: text` in the dictionary.
 *
 * Read on the effect (its keyword lines, its windows, its `[Trigger]` section, its `DON!! −N` cost) and on each
 * instruction of the effect or of its cost that is not a permission or a prohibition. The side of a target says
 * whether the key is the player's or the opponent's (« K.O. up to 1 of your opponent's Characters » provides
 * `opponent_ko`); a target that names no side takes {@see OnePieceNodeSide::OWNERLESS} and is the player's unless
 * that reading says the opponent's. Discarding from the hand provides `trash` and no key of its own (`withoutKey`).
 */
final class OnePieceTextProvisions
{
    private const array LIFE_ADD = ['add', 'place', 'return'];
    private const array DECREASE = ['cost_decrease', 'power_decrease'];

    /** @return list<OnePieceInteractionProvision> */
    public static function read(OnePieceAstSpot $spot): array
    {
        return match ($spot->kind) {
            OnePieceAstSpot::EFFECT => self::effect($spot),
            OnePieceAstSpot::COST, OnePieceAstSpot::INSTRUCTION => \in_array(
                $spot->node['predicate'] ?? null,
                ['can', 'cannot', 'will_not'],
                true,
            ) ? [] : self::instruction($spot),
            default => [],
        };
    }

    /** @return list<OnePieceInteractionProvision> */
    private static function effect(OnePieceAstSpot $spot): array
    {
        $effect = $spot->node;
        $keywords = 'trigger' === $spot->section ? ['trigger'] : [];
        foreach (['effectKeywords', 'windows'] as $list) {
            foreach (array_filter((array) ($effect[$list] ?? []), 'is_array') as $entry) {
                if (\is_string($entry['keyword'] ?? null)) {
                    $keywords[] = $entry['keyword'];
                }
            }
        }
        $provisions = array_map(
            static fn (string $k): OnePieceInteractionProvision => self::of($spot, 'keyword', $k),
            array_values(array_unique($keywords)),
        );
        if (OnePieceTimingDemands::costsDon($effect)) {
            $provisions[] = self::of($spot, 'don_returned', 'don_minus_x');
        }

        return $provisions;
    }

    /** @return list<OnePieceInteractionProvision> */
    private static function instruction(OnePieceAstSpot $spot): array
    {
        $node = $spot->node;
        $verb = (string) ($node['verb'] ?? '');
        $target = \is_array($node['target'] ?? null) ? $node['target'] : [];
        $don = \in_array('don_card', (array) ($target['categories'] ?? []), true);
        $opponent = OnePieceInteractionSide::Opponent === OnePieceNodeSide::of($target, $node, $spot);
        $forms = [...self::don($node, $verb, $don, $spot), ...self::life($node, $verb)];
        $forms = [...$forms, ...self::grants($node, $opponent), ...match (true) {
            'treat_name_as' === $verb => [['name', (string) ($node['name']['text'] ?? '')]],
            'ko' === $verb && $opponent => [['opponent_ko', null], ['opponent_trash', null]],
            'ko' === $verb => [['ko', null], ['trash', null]],
            'trash' === $verb && !self::fromLife($node) => [[$opponent ? 'opponent_trash' : 'trash', null]],
            'rest' === $verb && !$don => [[$opponent ? 'opponent_rested' : 'rested', null]],
            'give_modifier' === $verb && $opponent
                && \in_array($node['modifier']['modifier'] ?? null, self::DECREASE, true) => [['opponent_bound', null]],
            'deal_damage' === $verb => [['opponent_life_low', null]],
            default => [],
        }];

        return array_map(static fn (array $f): OnePieceInteractionProvision => self::of($spot, $f[0], $f[1]), $forms);
    }

    /**
     * @param array<string, mixed> $node
     *
     * @return list<array{string, string|null}>
     */
    private static function don(array $node, string $verb, bool $don, OnePieceAstSpot $spot): array
    {
        $from = OnePieceInstructionDemands::zones($node['from'] ?? null)[0] ?? [];
        $to = \is_array($node['to'] ?? null) ? $node['to'] : [];
        $own = static fn (array $zone): bool => OnePieceInteractionSide::Opponent !== OnePieceNodeSide::zone($zone);

        return match (true) {
            'give_don' === $verb => [[OnePieceInteractionSide::Opponent === OnePieceNodeSide::of(
                (array) ($node['recipient'] ?? []),
                null,
                $spot,
            ) ? 'opponent_don_given' : 'don_given', null]],
            'add' === $verb && 'don_deck_zone' === ($from['zone'] ?? null) && $own($from) => [['don_field', null]],
            'set_active' === $verb && $don && $own((array) ($node['target'] ?? [])) => [['don_field', null]],
            'return' === $verb && 'don_deck_zone' === ($to['zone'] ?? null) && $own($to) => [['don_returned', null]],
            default => [],
        };
    }

    /**
     * @param array<string, mixed> $node
     *
     * @return list<array{string, string|null}>
     */
    private static function life(array $node, string $verb): array
    {
        $to = \is_array($node['to'] ?? null) ? $node['to'] : [];
        if (\in_array($verb, self::LIFE_ADD, true) && 'life_zone' === ($to['zone'] ?? null)) {
            return OnePieceInteractionSide::Opponent === OnePieceNodeSide::zone($to) ? []
                : [['life_taken', null], ['life_high', null]];
        }
        if (!self::fromLife($node)) {
            return [];
        }
        $from = OnePieceInstructionDemands::zones($node['from'] ?? null)[0] ?? [];

        return [[OnePieceInteractionSide::Opponent === OnePieceNodeSide::zone($from) ? 'opponent_life_low' : 'life_low',
            null]];
    }

    /**
     * @param array<string, mixed> $node
     *
     * @return list<array{string, string|null}>
     */
    private static function grants(array $node, bool $opponent): array
    {
        $grants = [];
        foreach (array_filter((array) ($node['grants'] ?? []), 'is_array') as $grant) {
            if (!$opponent && \is_string($grant['keyword'] ?? null)) {
                $grants[] = ['keyword', $grant['keyword']];
            }
        }

        return $grants;
    }

    /** @param array<string, mixed> $node */
    private static function fromLife(array $node): bool
    {
        foreach (OnePieceInstructionDemands::zones($node['from'] ?? null) as $zone) {
            if ('life_zone' === ($zone['zone'] ?? null)) {
                return true;
            }
        }

        return false;
    }

    private static function of(OnePieceAstSpot $spot, string $form, ?string $value): OnePieceInteractionProvision
    {
        return new OnePieceInteractionProvision(
            $form,
            OnePieceInteractionProvision::TEXT,
            $value,
            $spot->printed(),
            $spot->effectId(),
        );
    }
}
