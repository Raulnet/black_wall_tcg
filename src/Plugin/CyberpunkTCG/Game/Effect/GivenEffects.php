<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Ability\EffectKind;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\AbilityNode;

/**
 * <a id="ces-effets"></a>
 * « Give a friendly Unit these effects » — cyberpunk E8/2.23.2, Gunpoint Diplomacy, 10.2, FAQ A111, A112: a `give`
 * whose `object` is « these effects » and whose `options` are the effects given. Its controller chooses the Unit
 * (A112, even when a Rival chooses the effect instead); then each option resolves in printed order, as a choice of both
 * (A111, [`Paths::onward()`](Paths.php#sortir-d-une-option)), unless the choice that follows it with `instead` holds —
 * then that choice resolves, the Unit already chosen.
 *
 * **« This Unit » of an option is the Unit given** ([`holder()`](#le-porteur)): an option of the `give`, or of the
 * `instead` choice right after it, reads the binding of the `give`'s `target` (4.14: a Program's « this » is no Unit).
 */
final class GivenEffects
{
    private const string IN_OPTION = '/^(.+)\.options\.\d+\.effects\.\d+$/';

    public static function is(Effect $node): bool
    {
        $object = $node->fields['object'] ?? null;

        return EffectKind::Instruction === $node->kind && 'give' === $node->verb && [] !== $node->options
            && \is_array($object) && 'this' === ($object['ref'] ?? null) && ['effect'] === ($object['types'] ?? null);
    }

    /**
     * <a id="le-porteur"></a>
     * The Unit the effects were given to, when the instruction resolving now is in one of their options; `null` else.
     *
     * @return list<string>|null
     */
    public static function holder(Resolving $context): ?array
    {
        if (1 !== preg_match(self::IN_OPTION, $context->resolution->next, $m)) {
            return null;
        }
        $given = self::given($context, $m[1]);

        return null === $given ? null : $context->bound($given . '.target')->cards ?? [];
    }

    /** The place of the `give` of these effects that the options at `$parent` belong to, `null` for none. */
    private static function given(Resolving $context, string $parent): ?string
    {
        $node = AbilityNode::at($context->ability, $parent);
        if (self::is($node)) {
            return $parent;
        }
        $before = 'instead' === $node->link ? Paths::before($parent) : null;
        $previous = null === $before ? null : Paths::node($context->ability, $before);

        return null !== $previous && self::is($previous) ? $before : null;
    }
}
