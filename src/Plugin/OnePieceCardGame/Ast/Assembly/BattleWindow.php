<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

/**
 * **« If this Character battles … , <an action> » is an AUTOMATIC effect** (one-piece E4/5.1.27, ADR 0279,
 * `document/ast/assembler.md#combat-declenche`): « [DON!! x1] [Once Per Turn] [Your Turn] If this Character battles
 * your opponent's Character, set this card as active. » (`ST02-010`) is the older wording of « When this Character
 * battles … » (`ST05-010`, 8.1.3.1.1): a permanent effect that carries an action does nothing, and the decision reads
 * it as triggered when the battle begins. The header condition becomes the effect's window `when`, its event the
 * condition as read, and the effect is `automatic`; the restrictions (`[DON!! x1]`, `[Once Per Turn]`, `[Your Turn]`)
 * stay its conditions.
 *
 * Read off the assembled node, never off words: a `permanent` effect with no window, whose header condition is ONE
 * resolved leaf of the predicate `battles` on `this` card, and whose every instruction is an action (a verb, no
 * predicate). Anything else is left as it is — an effect with a window (`OP12-020`, `[Activate: Main]`), another
 * event, or a continuous instruction (`gains`).
 */
final class BattleWindow
{
    private const BATTLES = 'battles';
    private const WHEN = 'when';
    private const THIS = 'this';

    /**
     * @param array<string, mixed> $node
     *
     * @return array{array<string, mixed>, ?string} the node and its category
     */
    public static function resolve(array $node, ?string $category): array
    {
        $condition = $node['condition'] ?? null;
        if ($category !== EffectCategory::PERMANENT || !\is_array($condition) || !self::applies($node, $condition)) {
            return [$node, $category];
        }
        $prefix = (string) $node['id'];
        $id = "{$prefix}.w" . \count((array) $node['windows']);
        $event = self::renamed($condition, (string) $condition['id'], $id);
        $node['windows'] = [...(array) $node['windows'], ['window' => self::WHEN, 'event' => $event, 'phase' => null,
            'source' => $condition['source']]];
        $node['condition'] = null;
        $node['category'] = EffectCategory::AUTOMATIC;

        return [$node, EffectCategory::AUTOMATIC];
    }

    /**
     * @param array<string, mixed> $node
     * @param array<string, mixed> $condition
     */
    private static function applies(array $node, array $condition): bool
    {
        $windows = array_filter((array) $node['windows'], static fn (mixed $window): bool
            => isset(((array) $window)['window']));
        $instructions = (array) $node['instructions'];
        $actions = array_filter($instructions, static fn (mixed $instruction): bool
            => (((array) $instruction)['verb'] ?? null) !== null && (((array) $instruction)['predicate'] ?? null) === null);

        return $windows === [] && ($condition['resolved'] ?? false) === true && !isset($condition['operator'])
            && ($condition['predicate'] ?? null) === self::BATTLES
            && (((array) ($condition['subject'] ?? []))['owner'] ?? null) === self::THIS
            && $instructions !== [] && \count($actions) === \count($instructions);
    }

    /** Every id under `$from` renamed under `$to`. */
    private static function renamed(mixed $value, string $from, string $to): mixed
    {
        if (!\is_array($value)) {
            return $value;
        }
        $out = [];
        foreach ($value as $key => $item) {
            $out[$key] = $key === 'id' && \is_string($item) && str_starts_with($item, $from)
                ? $to . substr($item, \strlen($from)) : self::renamed($item, $from, $to);
        }

        return $out;
    }
}
