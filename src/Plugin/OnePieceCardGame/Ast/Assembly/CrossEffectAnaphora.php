<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

/**
 * **An anaphora that finds no referent in its own effect looks in the EARLIER effects of the same card** (one-piece
 * E4/5.1.27, ADR 0274, `document/ast/assembler.md#anaphore-entre-effets`): « [On Play] Give up to 3 of your opponent's
 * rested DON!! cards **to 1 of your opponent's Characters**. … » then « [Activate: Main] … for every DON!! card given
 * to **that Character** » (`OP15-008`) — the second effect takes up the Character the first designated.
 *
 * The rule applies only when ONE referent is possible: the targets and recipients of the instructions of the earlier
 * effects of the same section (an alternative's options included), that designate cards — neither a player, nor the
 * card itself (`this`), nor the effect of a card (its card is taken) — and whose categories meet the anaphora's when
 * it prints one (`that Character`: a Character); an earlier anaphora counts as its own referent. Two possible
 * referents, or none: the anaphora stays open, and {@see OpenAnaphora} renders it as not read. No word of a language
 * is written here.
 */
final class CrossEffectAnaphora
{
    private const PLAYERS = ['self_player', 'opponent_player'];
    private const ANAPHORIC = ['pronoun', 'rest_of_cards'];
    private const THIS = 'this';

    /**
     * @param array<mixed>       $node     the effect being assembled
     * @param list<array<mixed>> $previous the effects of the same section before it
     *
     * @return array<mixed>
     */
    public static function resolve(array $node, array $previous): array
    {
        if ($previous === []) {
            return $node;
        }
        $candidates = [];
        foreach ($previous as $effect) {
            foreach ((array) ($effect['instructions'] ?? []) as $instruction) {
                $candidates = [...$candidates, ...self::selectors((array) $instruction)];
            }
        }

        if ($candidates === []) {
            return $node;
        }
        foreach ((array) ($node['instructions'] ?? []) as $k => $instruction) {
            $filled = self::fill((array) $instruction, $candidates);
            if ($filled !== $instruction) {
                // The open anaphora was what left the instruction unread: read now, it is resolved if nothing else is
                // left in it.
                $filled['resolved'] = !isset($filled['_unparsed']) && self::below($filled);
            }
            $node['instructions'][$k] = $filled;
        }

        return $node;
    }

    /**
     * Whether every node under `$node` (itself excluded) is resolved.
     *
     * @param array<mixed> $node
     */
    private static function below(array $node): bool
    {
        foreach ($node as $key => $value) {
            if (!\is_array($value) || $key === 'source' || $key === '_unparsed') {
                continue;
            }
            if ((\is_string($value['id'] ?? null) && ($value['resolved'] ?? true) === false) || !self::below($value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The card selectors an instruction designates, its options' included: [referent id, categories].
     *
     * @param array<mixed> $instruction
     *
     * @return list<array{string, list<string>}>
     */
    private static function selectors(array $instruction): array
    {
        $found = [];
        foreach (['target', 'recipient'] as $field) {
            $selector = $instruction[$field] ?? null;
            $selector = \is_array($selector) && \array_key_exists('of', $selector) ? $selector['of'] : $selector;
            $categories = \is_array($selector) ? array_values(array_map('strval', (array) ($selector['categories'] ?? [])))
                : [];
            if (!\is_array($selector) || array_intersect($categories, self::PLAYERS) !== []
                || ($selector['owner'] ?? null) === self::THIS || OpenAnaphora::open($selector)) {
                continue;
            }
            $found[] = [\is_string($selector['refersTo'] ?? null) ? $selector['refersTo'] : (string) $selector['id'],
                $categories];
        }
        foreach ((array) ($instruction['choices'] ?? []) as $option) {
            foreach ((array) $option as $inner) {
                $found = [...$found, ...self::selectors((array) $inner)];
            }
        }

        return $found;
    }

    /**
     * @param array<mixed>                      $node
     * @param list<array{string, list<string>}> $candidates
     *
     * @return array<mixed>
     */
    private static function fill(array $node, array $candidates): array
    {
        if (OpenAnaphora::open($node)) {
            $wanted = array_values(array_diff(array_map('strval', (array) ($node['categories'] ?? [])), self::ANAPHORIC));
            $referents = [];
            foreach ($candidates as [$referent, $categories]) {
                if ($wanted === [] || array_intersect($wanted, $categories) !== []) {
                    $referents[$referent] = true;
                }
            }
            if (\count($referents) === 1) {
                $node['refersTo'] = (string) array_key_first($referents);
            }

            return $node;
        }
        foreach ($node as $key => $value) {
            if (\is_array($value) && $key !== 'source' && $key !== '_unparsed') {
                $node[$key] = self::fill($value, $candidates);
            }
        }

        return $node;
    }
}
