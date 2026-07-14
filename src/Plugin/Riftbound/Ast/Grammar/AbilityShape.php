<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

/**
 * Coarse top-level shape of a ContentAbility group, decided BEFORE any
 * condition/effect/target tree is parsed. This is deliberately the first slice
 * of "GrammarMatcher" to build - it answers "which AbilityNode variant is this
 * going to become", not yet "what exactly does it say". Parsing the interior
 * (the condition tree, the effect tree, the cost list) is later, separate work
 * once this dispatch is trusted.
 */
enum AbilityShape
{
    case Triggered;
    case Activated;
    case Static;
    case Replacement;
    case SpellEffect;
}
