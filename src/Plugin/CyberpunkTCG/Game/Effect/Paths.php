<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Ability;
use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\AbilityNode;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;

/**
 * <a id="les-places"></a>
 * The places of the instructions an effect walks — cyberpunk E8/2.12, written as `effects.resolving.next` stores them
 * (`effects.1`, `effects.0.options.1.effects.0`, `effects.1.effects.0`): the instructions resolve in the order they
 * appear (10.2), so the next one is the following index of the same list. **A place past the last instruction of its
 * list names nothing**: the effect has no instruction left, and its next step finishes it — the state can hold it
 * between two steps, `AbilityPath` checking its shape only.
 */
final class Paths
{
    /** An instruction of an option of a choice: the choice's place, the option's index. */
    private const string IN_OPTION = '/^(.+)\.options\.(\d+)\.effects\.\d+$/';

    /** The first instruction of an effect: its line's `effects`, or the `effects` of the created trigger it brings. */
    public static function first(EffectInstance $effect): string
    {
        return null === $effect->node ? 'effects.0' : $effect->node . '.effects.0';
    }

    public static function after(string $path): string
    {
        $segments = explode('.', $path);
        $last = array_key_last($segments);
        $segments[$last] = (string) ((int) $segments[$last] + 1);

        return implode('.', $segments);
    }

    /** The instruction before, `null` for the first of its list. */
    public static function before(string $path): ?string
    {
        $segments = explode('.', $path);
        $last = array_key_last($segments);
        if (0 === (int) $segments[$last]) {
            return null;
        }
        $segments[$last] = (string) ((int) $segments[$last] - 1);

        return implode('.', $segments);
    }

    /** The place past the last instruction of the list `$path` is in: nothing left to resolve. */
    public static function end(Ability $ability, string $path): string
    {
        $segments = explode('.', $path);
        $segments[array_key_last($segments)] = (string) count(self::siblings($ability, $path));

        return implode('.', $segments);
    }

    /**
     * <a id="sortir-d-une-option"></a>
     * The place to go on from once `$path` is past the last instruction of an option (E8/2.17, 10.31, FAQ A215, A269):
     * the next option of a choice of both — or of [effects given](GivenEffects.php#ces-effets) —, in printed order,
     * else the node after the choice — climbing as long as that one is past its list too. A place outside any option
     * is returned as is: nothing is left of the effect.
     */
    public static function onward(Ability $ability, string $path): string
    {
        while (null === self::node($ability, $path) && 1 === preg_match(self::IN_OPTION, $path, $m)) {
            $choice = AbilityNode::at($ability, $m[1]);
            $option = (int) $m[2] + 1;
            $both = 'both' === ($choice->fields['mode'] ?? null) || GivenEffects::is($choice); // E8/2.23.2
            $path = $both && isset($choice->options[$option])
                ? $m[1] . '.options.' . $option . '.effects.0'
                : self::after($m[1]);
        }

        return $path;
    }

    /** The instruction at that place, `null` past the last of its list. */
    public static function node(Ability $ability, string $path): ?Effect
    {
        $segments = explode('.', $path);

        return self::siblings($ability, $path)[(int) end($segments)] ?? null;
    }

    /** @return list<Effect> the list the place indexes: the line's `effects`, an option's, a created trigger's */
    private static function siblings(Ability $ability, string $path): array
    {
        $segments = explode('.', $path);
        array_pop($segments);
        if ('effects' !== array_pop($segments)) {
            throw new \LogicException(sprintf('The place "%s" is not an instruction of a list of effects.', $path));
        }
        if ([] === $segments) {
            return $ability->effects;
        }
        $count = count($segments);
        if ($count >= 2 && 'options' === $segments[$count - 2]) {
            $choice = AbilityNode::at($ability, implode('.', array_slice($segments, 0, -2)));

            return $choice->options[(int) $segments[$count - 1]] ?? [];
        }

        return AbilityNode::at($ability, implode('.', $segments))->effects;
    }
}
