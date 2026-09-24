<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

/**
 * The SUBJECT of a trigger - what the event happened to, and where - as the
 * required `TriggerNode.subject` of CardAst.schema.json (schema 2.150).
 *
 * WHY THIS EXISTS. `TriggerNode.reference` carries the GRAMMATICAL subject of
 * the trigger clause, which is not the same question. "When you play me" and
 * "When you play a card with Power cost [R][R] or more" have the same
 * grammatical subject ("you" -> role=controller), so before this field
 * `Cloud Drake` (ven-048-166) and `Yordle Explorer` (sfd-100-221) emitted
 * trigger nodes identical to the byte, with zero diagnostics and an empty
 * `_unparsedContext` - the exact "structurally valid, semantically wrong"
 * trap docs/CARDAST.md warns about, and invisible to all three health
 * reports because nothing recorded the loss. Believing them would make
 * Cloud Drake draw on every card its controller plays instead of once, as it
 * enters the board.
 *
 * WHY THESE VALUES, AND NOT OTHERS. The vocabulary is not invented: rule
 * 383.4 is the rulebook's own taxonomy of trigger conditions, and it turns on
 * exactly this axis twice over.
 *
 *   - 383.4.a defines Play Effects as Triggered Abilities "whose Condition
 *     includes THE PERMANENT THAT HAS THE PLAY EFFECT being played to the
 *     board", commonly "When you play me..." / "When you play this..."
 *     (383.4.a.1) - and 383.4.a.4 states the contrast outright: "Abilities
 *     that trigger when ANOTHER object is played are not considered Play
 *     Effects." That sentence is this field: `self` versus everything else.
 *   - 383.4.b (Targeting), 383.4.c (Conquer) and 383.4.d (Hold) repeat the
 *     same split in their own words ("When you choose me" vs "When you choose
 *     a [Game Object]"; 383.4.c.2 separates a trigger carried by a Unit that
 *     was present from one that merely references the player).
 *   - 383.4.g then has effects INSTRUCT a player to "activate the conquer
 *     effects of units here" - so naming a trigger's category is something
 *     the game itself asks for, not an analysis convenience.
 *
 * The category itself is deliberately NOT a field: it is a function of
 * `events` plus this subject, and storing a derived fact next to the facts it
 * derives from is how the two drift apart.
 *
 * LOCATION is the second half, and it is a separate question from the first:
 * 359.3.f.1 names "here" among the words by which "information used by
 * abilities is referenced FROM THE SOURCE of those abilities". "When you hold
 * here" and "When you hold" differ by nothing else, and the difference is not
 * cosmetic - `Grove of the God-Willow` (ogn-280-298) fired once per
 * battlefield held instead of once, because the node carried no locality.
 *
 * FOUR OBJECT VALUES, AND WHY NOT FIVE. `self`, `filtered`, `any`,
 * `unrecorded`. A fifth value `none` - "this event has no object to
 * constrain", true of `beginning_phase_started` and its siblings - was
 * written and removed: deciding it requires asking `EventParameterIndex`
 * whether the event declares an object, and that dependency is optional and
 * null in every unit test. A value that flips according to whether an
 * optional collaborator was injected is worse than a value that is merely
 * coarse, so an event with no object reports `any`, which is true of it
 * ("nothing restricts which occurrence matters") if less precise.
 *
 * `unrecorded` IS THE POINT OF THE WHOLE FIELD. Requirement four of this
 * change was that an EXPLICIT absence of restriction ("when you play a card",
 * genuinely any) must be distinguishable from a restriction the grammar
 * consumed without representing. `any` and `unrecorded` are that distinction,
 * and it is why `subject` is REQUIRED rather than optional on the model of
 * `useRestriction`/`replacesPrevious`: an optional field would make a silent
 * artifact and an old artifact look alike again, which is the defect this
 * change exists to remove. Every `unrecorded` is also priced in
 * `AstDiscardJournal` (site `TriggerClauseParser::subjectRestriction`), so
 * `report-gaps` counts what is still lost instead of the corpus looking
 * finished.
 *
 * THE PLACE IS A CLOSED VOCABULARY SINCE SCHEMA 2.155, AND IT CARRIES A DIRECTION.
 * `location` had three values, of which `unrecorded` covered every place that was not
 * the bare "here" - and the corpus census (94 discards over 46 distinct leftovers,
 * `TriggerClauseParser::subjectRestriction`) showed the biggest single idiom in it was
 * "to a battlefield", 16 cards. `battlefield` (141.1.a.1) and `other_battlefield`
 * (740.1.a, read relatively to the source) are those places named.
 *
 * `direction` is beside them and not inside them, because the two questions are
 * independent: `move_completed` (453) is the one event whose place has a SENSE, and
 * "When I move TO a battlefield" (Ribbon Dancer) and "When I move FROM a battlefield"
 * (Harpoon Squad sfd-137-221) are the same place with opposite meanings. Folding the
 * sense into the place would have needed `to_battlefield`/`from_battlefield` and would
 * have said nothing about "at a battlefield" (Loyal Pup sfd-126-221), where no move
 * happens at all and the honest answer is `null`.
 *
 * `base` IS DELIBERATELY ABSENT, and it is a measurement rather than an omission: the
 * cadrage named it, and NO trigger clause of the corpus names a Base. The 29 corpus
 * lines that print "base" beside a trigger all put it in the EFFECT ("...move an enemy
 * unit to its base"), which no `TriggerNode.subject` ever reads. A value with zero
 * occupants is a branch no artifact takes and no test can hold honestly.
 *
 * `restrictions` IS THE OTHER HALF (SCHEMA 2.156), AND IT DOES NOT REPLACE `unrecorded`.
 * A trigger clause restricts WHICH OCCURRENCE counts by more than an object and a
 * place: an ordinal ("your second card in a turn"), whose turn it is, an open window,
 * where the played card came from, how the unit was designated, a parameter of the
 * event itself. None of those is an object - widening `object` to hold them would make
 * "what it happened to" and "under what circumstances" one field - so they are a list
 * beside it, each entry a closed `{kind, ...}` shape drawn from the same census.
 *
 * WHAT NO FAMILY CLAIMS STAYS `unrecorded` AND STAYS JOURNALED, and a circumstance read
 * does not make the OBJECT read: "an activated ability of a gear" (Prize of Progress
 * sfd-075-221) carries its qualifier and still cannot say what the ability was, so it is
 * both `restrictions: [event_qualifier]` and `object: unrecorded`. The two answers are
 * independent because the two questions are.
 *
 * WHY THE VOCABULARY IS INLINE IN THE SCHEMA AND NOT IN Resources/Knowledge/.
 * The closed dictionaries hold the GAME's named mechanics - events, effects,
 * keywords, tags - each entry a thing a card can print. `self`/`any`/
 * `filtered`/`unrecorded` name no mechanic; they are a structural distinction
 * about how much of a clause got represented, the same class of enum as
 * `TriggerNode.logic` and `TargetNode.determiner`, both of which the schema
 * already declares inline and no dictionary carries.
 */
final class TriggerSubject
{
    /** The event happened to the source of this ability itself - 383.4.a's Play Effect and its siblings. */
    public const OBJECT_SELF = 'self';

    /** The clause restricts the event's object, and `filter` carries the restriction. */
    public const OBJECT_FILTERED = 'filtered';

    /** The clause states no restriction: any occurrence of the event counts. */
    public const OBJECT_ANY = 'any';

    /** The clause carries a restriction this grammar consumed without representing - journaled, never silent. */
    public const OBJECT_UNRECORDED = 'unrecorded';

    /** No locality stated: the event counts wherever it happened. */
    public const LOCATION_ANY = 'any';

    /** "here" - 359.3.f.1, referenced from the source of the ability. */
    public const LOCATION_HERE = 'here';

    /** The clause names a place this grammar consumed without representing - journaled like its object counterpart. */
    public const LOCATION_UNRECORDED = 'unrecorded';

    /**
     * ANY Battlefield (141.1.a.1) - "to/at/from a battlefield". Distinct from `here`, which is
     * the source's own Location (359.3.f.1): "When I move to a battlefield" counts a move to a
     * place the source had nothing to do with a moment earlier.
     */
    public const LOCATION_BATTLEFIELD = 'battlefield';

    /**
     * "a battlefield OTHER THAN MINE" (Volibear, Imposing ogn-158-298) - read RELATIVELY TO THE
     * SOURCE, which is 740.1.a's rule for every filter a card prints about itself. It is a
     * separate value rather than `battlefield` plus a flag because the two select disjoint sets
     * of occurrences and an engine comparing them must not be able to confuse one for the other.
     */
    public const LOCATION_OTHER_BATTLEFIELD = 'other_battlefield';

    /**
     * "a battlefield YOU CONTROL" (Nine-Tailed Fox ogn-255-298) - a Battlefield controlled (190.2.b)
     * by the controller of the ability, read relatively to the source per 740.1.a like
     * `other_battlefield`. Schema 2.165. A separate value for the reason `other_battlefield` is one:
     * it selects a set of occurrences `battlefield` does not, and an engine must not confuse the two.
     */
    public const LOCATION_CONTROLLED_BATTLEFIELD = 'controlled_battlefield';

    /** The place is the move's DESTINATION - "move TO a battlefield". */
    public const DIRECTION_TO = 'to';

    /** The place is the move's ORIGIN - "move FROM a battlefield". */
    public const DIRECTION_FROM = 'from';

    /**
     * The event happened to the source itself ("When you play me", "When I attack").
     *
     * @param list<array<string, mixed>> $restrictions
     * @return array{object: string, filter: null, location: string, direction: string|null, restrictions: list<array<string, mixed>>}
     */
    public static function self(
        string $location = self::LOCATION_ANY,
        ?string $direction = null,
        array $restrictions = [],
    ): array {
        return self::node(self::OBJECT_SELF, null, $location, $direction, $restrictions);
    }

    /**
     * Nothing restricts which occurrence of the event matters ("When you conquer").
     *
     * @param list<array<string, mixed>> $restrictions
     * @return array{object: string, filter: null, location: string, direction: string|null, restrictions: list<array<string, mixed>>}
     */
    public static function any(
        string $location = self::LOCATION_ANY,
        ?string $direction = null,
        array $restrictions = [],
    ): array {
        return self::node(self::OBJECT_ANY, null, $location, $direction, $restrictions);
    }

    /**
     * The event's object is restricted, and the restriction is a TargetNode.
     *
     * @param array<string, mixed> $filter a TargetNode-shaped array
     * @param list<array<string, mixed>> $restrictions
     * @return array{object: string, filter: array<string, mixed>, location: string, direction: string|null, restrictions: list<array<string, mixed>>}
     */
    public static function filtered(
        array $filter,
        string $location = self::LOCATION_ANY,
        ?string $direction = null,
        array $restrictions = [],
    ): array {
        return self::node(self::OBJECT_FILTERED, $filter, $location, $direction, $restrictions);
    }

    /**
     * The single assembly point of a `TriggerSubjectNode`, so that a field added to the schema
     * reaches every shape at once - the `'kind' => '...'` synchronisation that docs/CARDAST.md
     * §4 demands, made structural instead of being a grep.
     *
     * @template T of array<string, mixed>|null
     *
     * @param T $filter
     * @param list<array<string, mixed>> $restrictions
     * @return array{object: string, filter: T, location: string, direction: string|null, restrictions: list<array<string, mixed>>}
     */
    private static function node(
        string $object,
        ?array $filter,
        string $location,
        ?string $direction,
        array $restrictions,
    ): array {
        return [
            'object' => $object,
            'filter' => $filter,
            'location' => $location,
            'direction' => $direction,
            'restrictions' => $restrictions,
        ];
    }

    /**
     * The subject read off a node's own `reference`, for the shapes whose watched event has
     * no separate object: "If <SUBJECT> would <event>, instead ..." (ReplacementAbilityParser's
     * whole family) states its object in subject position, exactly as the passive voice does.
     *
     * The one asymmetry is deliberate and is 383.4.c.2's: a PLAYER role names who acted, never
     * what it happened to, so it yields `any` rather than pretending the player is the object.
     *
     * @param array<string, mixed>|null $reference a ReferenceNode- or TargetNode-shaped array
     * @param list<array<string, mixed>> $restrictions
     * @return array{object: string, filter: array<string, mixed>|null, location: string, direction: string|null, restrictions: list<array<string, mixed>>}
     */
    public static function fromReference(
        ?array $reference,
        string $location = self::LOCATION_ANY,
        ?string $direction = null,
        array $restrictions = [],
    ): array {
        if ($reference === null) {
            return self::any($location, $direction, $restrictions);
        }

        if (!array_key_exists('filter', $reference)) {
            // <a id="les-restrictions-suivent"></a>
            // Les restrictions passent des DEUX cotes, et le `self` les perdait (schema 2.159) :
            // « *When I'm played FROM [Hidden]* » (Teemo ogn-121-298) rend un sujet `self` dont la
            // circonstance disparaissait, c'est-a-dire une capacite qui part sur toute pose au
            // lieu d'une seule - un `restrictions[]` lu puis jete est pire qu'un `unrecorded`,
            // qui au moins se compte.
            return ($reference['role'] ?? null) === 'self'
                ? self::self($location, $direction, $restrictions)
                : self::any($location, $direction, $restrictions);
        }

        $inner = $reference['reference'] ?? null;
        if (is_array($inner) && ($inner['role'] ?? null) === 'self' && ($reference['determiner'] ?? null) === 'self') {
            return self::self($location, $direction, $restrictions);
        }

        return self::filtered($reference, $location, $direction, $restrictions);
    }

    /**
     * The event's object is restricted, and the restriction is already carried by this
     * node's own `filters[]` rather than by a TargetNode.
     *
     * One corpus family needs this and it is instructive: "When you play a unit, gear, or
     * activated ability with Energy cost [E]7 or more" (Curator of the Sands ven-145-166)
     * mixes card types with an ACTIVATED ABILITY, and rule 417.6.b.2.a says an ability is
     * not a card - so the restriction cannot be a `SelectorFilterNode` at all and lives as
     * a `matches_filter` ConditionNode in `filters[]`. `filtered` still means "represented";
     * `filter: null` says where to look.
     *
     * @param list<array<string, mixed>> $restrictions
     * @return array{object: string, filter: null, location: string, direction: string|null, restrictions: list<array<string, mixed>>}
     */
    public static function filteredByConditions(
        string $location = self::LOCATION_ANY,
        ?string $direction = null,
        array $restrictions = [],
    ): array {
        return self::node(self::OBJECT_FILTERED, null, $location, $direction, $restrictions);
    }

    /**
     * A restriction exists in the printed text and this grammar does not represent it.
     *
     * @param list<array<string, mixed>> $restrictions
     * @return array{object: string, filter: null, location: string, direction: string|null, restrictions: list<array<string, mixed>>}
     */
    public static function unrecorded(
        string $location = self::LOCATION_UNRECORDED,
        ?string $direction = null,
        array $restrictions = [],
    ): array {
        return self::node(self::OBJECT_UNRECORDED, null, $location, $direction, $restrictions);
    }
}
