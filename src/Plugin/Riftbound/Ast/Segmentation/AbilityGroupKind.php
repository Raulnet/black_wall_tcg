<?php

namespace App\Plugin\Riftbound\Ast\Segmentation;

enum AbilityGroupKind
{
    /** One segment (KeywordWithTrailer, or a StandaloneReference whose term is a
     *  known KeywordDictionary id) that will become exactly one KeywordAbilityNode,
     *  TriggeredAbilityNode, or StaticAbilityNode at the AstAssembler stage -
     *  which one depends on the keyword's category, decided later, not here. */
    case KeywordAbility;

    /** One or more Content segments (plus any non-keyword StandaloneReference
     *  segments folded in, e.g. "[Predict]."), in original order. On a Spell this
     *  is always exactly one group per card (rule 359.3.d: a spell's whole rules
     *  text executes top to bottom as one resolution). On any other card type,
     *  each Content segment gets its own single-segment group instead, since
     *  Permanents keep separate paragraphs as genuinely independent abilities. */
    case ContentAbility;
}
