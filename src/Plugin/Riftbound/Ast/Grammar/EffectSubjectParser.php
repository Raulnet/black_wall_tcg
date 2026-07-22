<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;

/**
 * Resolves a pronoun-led effect sentence's subject into a ReferenceNode, the
 * effect-sentence counterpart to TriggerSubjectParser (which resolves a
 * TRIGGER clause's subject instead). Confirmed by corpus validation: 216
 * distinct sentences fall into "unrecognized leaf effect", but only a minority
 * (~36-50) are genuinely pronoun-subject sentences like this class handles -
 * the rest are embedded "if"/"otherwise"/"for each" clauses and one-off
 * complex phrasings, each its own separate gap (see SequenceEffectParser's
 * docblock).
 *
 * Five pronoun shapes, all resolving to role='target_binding' (the actual
 * binding is filled in by whichever earlier "Choose" step or targeted action
 * established it - this class only decides WHICH KIND of reference applies,
 * not which specific binding, same division of labor as TargetPhraseParser's
 * existing pronoun handling for target position):
 *
 *   "it"/"them"     -> target_binding (the object itself)
 *   "they"          -> target_binding (typically a player bound earlier, e.g.
 *                      from a "When a player plays a spell" trigger subject -
 *                      this class does not distinguish object vs player
 *                      bindings structurally, consistent with target_binding
 *                      already being untyped elsewhere in the schema)
 *   "its controller"/"their controller" -> controller_of_binding
 *   "its owner"/"their owner(s)"        -> owner_of_binding
 */
final class EffectSubjectParser
{
    private const BARE_PRONOUNS = ['it', 'them', 'they'];
    private const POSSESSIVE_PRONOUNS = ['its', 'their'];
    private const DERIVED_ROLE_WORDS = ['controller' => 'controller_of_binding', 'owner' => 'owner_of_binding', 'owners' => 'owner_of_binding'];
    /** Same closed list as EffectWrapperParser::parseDelayedEffect's
     *  $objectTypeWords - duplicated rather than shared (no dependency
     *  relationship between the two classes, same pattern already used for
     *  ActionEffectParser::NUMBER_WORDS). */
    private const OBJECT_TYPE_WORDS = ['unit', 'gear', 'spell', 'rune', 'battlefield', 'legend'];

    /**
     * @param list<LexicalToken> $sentenceTokens
     * @return array{reference: array, consumed: int}|null
     */
    public function parse(array $sentenceTokens): ?array
    {
        $words = array_values(array_filter($sentenceTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if ($words === []) {
            return null;
        }
        $first = mb_strtolower($words[0]->canonical ?? $words[0]->raw);

        if (in_array($first, self::BARE_PRONOUNS, true)) {
            return ['reference' => ['role' => 'target_binding', 'targetBindingId' => null], 'consumed' => 1];
        }

        // "I may be moved with it." (Stealthy Pursuer) - "I" as an
        // effect-sentence subject means role='self', the same reading
        // TriggerSubjectParser::ROLE_PATTERNS already uses for a trigger
        // clause's "I" (e.g. "When I move..."). Unlike "it"/"them" above,
        // "I" is a FIXED role, not a binding produced by an earlier Choose -
        // there is nothing to look up later, so no targetBindingId field.
        if ($first === 'i') {
            return ['reference' => ['role' => 'self'], 'consumed' => 1];
        }

        // "you score 1 point.", "you win the game." - "you" as a bare subject
        // (the ability's controller doing something), NOT "you may X" (that
        // optional-wrapper phrasing is EffectWrapperParser's territory,
        // reached only when this class returns null first) - guarded so the
        // two do not compete for the same leading word.
        //
        // "Friendly units enter ready this turn." (Bushwhack, sfd-004-221) -
        // "Friendly" canonicalizes to the SAME Lexicon token as "you" (see
        // TargetPhraseParser::CONTROLLER_WORDS, which already treats 'you'
        // as the controller-adjective 'friendly' whenever it sits right
        // before a noun) - the exact "you"/"friendly" collision class of bug
        // already found twice for "buff" (see EffectWrapperParser). A real
        // pronoun subject "you" is always followed by a VERB ("you may",
        // "you score", "you draw"...); when the next word is instead an
        // object-type noun, this is "Friendly <noun>" acting as a FILTERED
        // subject, not the fixed controller role - bail here so the caller
        // falls through to treat the whole sentence as a filter clause
        // instead of silently eating just the adjective.
        if ($first === 'you'
            && !(isset($words[1]) && mb_strtolower($words[1]->canonical ?? $words[1]->raw) === 'may')
            && !(isset($words[1]) && in_array(rtrim(mb_strtolower($words[1]->canonical ?? $words[1]->raw), 's'), self::OBJECT_TYPE_WORDS, true))
        ) {
            return ['reference' => ['role' => 'controller'], 'consumed' => 1];
        }

        // "opponents can't play cards this turn." (Brynhir Thundersong) -
        // bare plural, no "each" in front (unlike the 'each opponent' case
        // below), but semantically the same "every opponent" role.
        if ($first === 'opponent') {
            return ['reference' => ['role' => 'all_opponents'], 'consumed' => 1];
        }

        // "Each player kills one of their gear.", "Each opponent reveals..." -
        // the SAME effect executed once per matching player, reusing the
        // each_player/all_opponents roles already used for TriggerNode's own
        // reference (a per-player trigger and a per-player leaf effect are
        // the same underlying concept: this executes once per player).
        // "That player channels 1 rune." (Obelisk of Power, The Arena's
        // Greatest, unl-214-219) - the player already identified by the
        // enclosing trigger clause ("each player's first Beginning Phase" /
        // "returned to a player's hand"), not a fresh selection and not the
        // controller. Same event_param mechanism Lillia's "there" uses for
        // an event's noted parameter, here naming the event's player.
        if ($first === 'that' && isset($words[1]) && mb_strtolower($words[1]->canonical ?? $words[1]->raw) === 'player') {
            return ['reference' => ['role' => 'event_param', 'eventParam' => 'player'], 'consumed' => 2];
        }

        // "that unit"/"that gear"/... - the SAME anaphoric target_binding
        // reference as bare "it"/"them" above, just with an explicit noun
        // repeating the object's type instead of a bare pronoun (Relentless
        // Pursuit, sfd-184-221: "that unit has..."; 20+ other corpus cards
        // use this phrasing too). Checked after "that player" immediately
        // above (a PLAYER, not an object - a structurally different
        // reference) so the two don't compete for the same leading word.
        if ($first === 'that' && isset($words[1])
            && in_array(rtrim(mb_strtolower($words[1]->canonical ?? $words[1]->raw), 's'), self::OBJECT_TYPE_WORDS, true)
        ) {
            return ['reference' => ['role' => 'target_binding', 'targetBindingId' => null], 'consumed' => 2];
        }

        if ($first === 'each' && isset($words[1])) {
            $second = mb_strtolower($words[1]->canonical ?? $words[1]->raw);
            if ($second === 'player') {
                return ['reference' => ['role' => 'each_player'], 'consumed' => 2];
            }
            if ($second === 'opponent') {
                return ['reference' => ['role' => 'all_opponents'], 'consumed' => 2];
            }
        }

        if (in_array($first, self::POSSESSIVE_PRONOUNS, true) && isset($words[1])) {
            $second = mb_strtolower($words[1]->canonical ?? $words[1]->raw);
            if (isset(self::DERIVED_ROLE_WORDS[$second])) {
                return ['reference' => ['role' => self::DERIVED_ROLE_WORDS[$second], 'targetBindingId' => null], 'consumed' => 2];
            }
        }

        return null;
    }
}
