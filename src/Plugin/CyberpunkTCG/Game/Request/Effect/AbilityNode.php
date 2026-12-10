<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Ability;
use App\Plugin\CyberpunkTCG\Game\Ability\Effect;

/**
 * The node of an ability at a place — cyberpunk E8/1.8: `effects.1`, `effects.0.options.1.effects.0` (an option of a
 * choice), `effects.1.effects.0` (an effect of a created trigger, `delayed`), the place written as the CardAst writes
 * an `antecedent.at` and as `effects.resolving.next` stores it (`State\Effect\AbilityPath`). A place that names no
 * node throws: the state and the CardAst disagree.
 */
final class AbilityNode
{
    public static function at(Ability $ability, string $path): Effect
    {
        $segments = explode('.', $path);
        $node = self::step($ability->effects, $segments, $path);
        while ([] !== $segments) {
            $key = array_shift($segments);
            if ('options' === $key) {
                $option = $node->options[(int) array_shift($segments)] ?? self::none($path);
                if ('effects' !== array_shift($segments)) {
                    self::none($path);
                }
                $node = self::index($option, $segments, $path);
            } elseif ('effects' === $key) {
                $node = self::index($node->effects, $segments, $path);
            } else {
                self::none($path);
            }
        }

        return $node;
    }

    /**
     * @param list<Effect> $effects
     * @param list<string> $segments
     */
    private static function step(array $effects, array &$segments, string $path): Effect
    {
        if ('effects' !== array_shift($segments)) {
            self::none($path);
        }

        return self::index($effects, $segments, $path);
    }

    /**
     * @param list<Effect> $effects
     * @param list<string> $segments
     */
    private static function index(array $effects, array &$segments, string $path): Effect
    {
        $index = array_shift($segments);
        if (null === $index || 1 !== preg_match('/^\d+$/', $index)) {
            self::none($path);
        }

        return $effects[(int) $index] ?? self::none($path);
    }

    private static function none(string $path): never
    {
        throw new \LogicException(sprintf('The place "%s" names no node of the ability.', $path));
    }
}
