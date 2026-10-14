<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast;

use App\Plugin\Riftbound\Ast\AstAssemblerFactory;
use App\Plugin\Riftbound\Ast\Grammar\AstAssembler;
use PHPUnit\Framework\TestCase;

/**
 * Regression guard for `TriggerNode.subject` (schema 2.150): WHAT a trigger is about, and
 * WHERE.
 *
 * The defect it closes was not a parse failure - it was two cards agreeing when they should
 * not have. `Cloud Drake` ("When you play me, draw 1.") and `Yordle Explorer` ("When you
 * play a card with Power cost [R][R] or more, draw 1.") emitted trigger nodes identical to
 * the byte: same events, same `reference`, empty `filters`, zero diagnostics, empty
 * `_unparsedContext`. Nothing in the pipeline could tell them apart, and believing the
 * artifact would make Cloud Drake draw on every card its controller plays instead of once,
 * as it enters the board - rule 383.4.a's Play Effect, whose 383.4.a.4 says in as many
 * words that "abilities that trigger when ANOTHER object is played are not considered Play
 * Effects".
 *
 * SO EVERY TEST HERE ASSERTS A VALUE, AND SEVERAL ASSERT A DIFFERENCE. An assertion that
 * the field merely exists would have passed against the bug the day before it was found;
 * the pairs below are the point - two cards whose printed text differs must not produce the
 * same subject, and `test_two_cards_that_read_differently_do_not_agree` states that
 * directly rather than leaving it implied by two separate expectations.
 *
 * The `unrecorded` value is asserted too, deliberately. It is not a placeholder to be
 * quietly upgraded later: it is how an EXPLICIT absence of restriction ("when you play a
 * card", genuinely any) stays distinguishable from a restriction nobody recorded. A change
 * that starts representing one of those clauses should flip the value and break the
 * corresponding assertion, which is a review prompt, not a nuisance.
 *
 * Assembled from the real corpus text through the production `AstAssemblerFactory`, never a
 * retyped paraphrase - the discipline docs/CARDAST.md sets out, and the reason the card ids
 * are spelt out here rather than the sentences.
 */
final class TriggerSubjectTest extends TestCase
{
    private static ?AstAssembler $assembler = null;

    /** @var array<string, array{rulesText: string, isSpell: bool}> */
    private static array $cards = [];

    public static function setUpBeforeClass(): void
    {
        $root = \dirname(__DIR__, 4);
        self::$assembler = AstAssemblerFactory::create($root . '/src/Plugin/Riftbound/Resources/Knowledge');

        $raw = json_decode(
            (string) file_get_contents($root . '/src/Plugin/Riftbound/Resources/Cards/cards.normalized.json'),
            true,
        );
        foreach ($raw['cards'] ?? $raw as $card) {
            $id = $card['id'] ?? null;
            if ($id === null) {
                continue;
            }
            $cardTypeIds = array_column($card['classification']['cardTypes'] ?? [], 'id');
            self::$cards[$id] = [
                'rulesText' => $card['rules']['text'] ?? '',
                'isSpell' => \in_array('spell', $cardTypeIds, true),
            ];
        }
    }

    /**
     * `Cloud Drake` (ven-048-166) - "When you play me, draw 1." A Play Effect by 383.4.a:
     * the condition includes the permanent that HAS the ability being played to the board.
     * `reference` says "you" and always did; only `subject` says "me".
     */
    public function test_a_play_effect_names_the_source_as_the_events_object(): void
    {
        self::assertSame(
            ['object' => 'self', 'filter' => null, 'location' => 'any', 'direction' => null, 'restrictions' => []],
            $this->subjectOf('ven-048-166'),
        );
    }

    /**
     * `Yordle Explorer` (sfd-100-221) - "When you play a card with Power cost [R][R] or
     * more, draw 1." 383.4.a.4's other side: another object is played, so this is not a Play
     * Effect, and the threshold is a real restriction rather than decoration.
     *
     * The amount is read from the SURFACE symbol on purpose: the lexer canonicalizes
     * `:rb_rune_rainbow:` to "rune_any" and the canonical stream no longer carries a number,
     * so two rainbow pips are counted rather than parsed - which is what the printed cost
     * means, two Power of any domain.
     */
    public function test_a_cost_threshold_on_the_played_card_is_represented(): void
    {
        $subject = $this->subjectOf('sfd-100-221');

        self::assertSame('filtered', $subject['object']);
        self::assertSame('any', $subject['location']);
        // assertEquals, not assertSame: the `of` target's empty filter is an stdClass (it must
        // serialize as `{}` and not `[]`), and identity on a fresh object can never hold.
        self::assertEquals(
            [[
                'kind' => 'comparison',
                'operator' => 'greater_than_or_equal',
                'left' => [
                    'kind' => 'stat_ref',
                    'stat' => 'power_cost',
                    'of' => [
                        'bindingId' => null, 'determiner' => 'self', 'quantity' => null,
                        'filter' => (object) [], 'zone' => null,
                        'reference' => ['role' => 'filtered_object'],
                    ],
                    'aggregation' => null,
                ],
                'right' => ['kind' => 'constant', 'amount' => 2],
            ]],
            $subject['filter']['filter']['statComparisons'],
        );
    }

    /**
     * The pair, stated as a pair. These two cards are the whole reason the field exists: they
     * used to be indistinguishable, and this is the assertion that fails first if a future
     * change collapses them again.
     */
    public function test_two_cards_that_read_differently_do_not_agree(): void
    {
        self::assertNotEquals(
            $this->subjectOf('ven-048-166'),
            $this->subjectOf('sfd-100-221'),
            '"When you play me" and "when you play a card with Power cost 2 or more" are'
            .' different triggers; before schema 2.150 they emitted identical nodes.',
        );
    }

    /**
     * `Grove of the God-Willow` (ogn-280-298) - "When you hold here, draw 1." The locality of
     * 359.3.f.1, which names "here" among the words by which information "is referenced from
     * the source of those abilities".
     *
     * This one was found by playing rather than by reading: the card fired once per
     * battlefield held, because the node carried no locality at all. Nothing restricts WHAT
     * was held - 383.4.d.2's "references the player that performed the Hold" reading - so the
     * object is `any` and the whole restriction is the place.
     */
    public function test_here_is_carried_as_the_triggers_location(): void
    {
        self::assertSame(
            ['object' => 'any', 'filter' => null, 'location' => 'here', 'direction' => null, 'restrictions' => []],
            $this->subjectOf('ogn-280-298'),
        );
    }

    /**
     * `Dunebreaker` (sfd-027-221) - "When I hold, draw 2." The other half of 383.4.d.2: a Hold
     * Effect carried by the Unit that was present, not one referencing the player. The clause
     * has nothing after its verb, and that emptiness is exactly what must NOT be read as "no
     * restriction" - the subject "I" is the event's object.
     */
    public function test_an_empty_leftover_reads_the_clause_subject_and_not_a_blank(): void
    {
        self::assertSame(
            ['object' => 'self', 'filter' => null, 'location' => 'any', 'direction' => null, 'restrictions' => []],
            $this->subjectOf('sfd-027-221', 'held'),
        );
    }

    /**
     * `Dunebreaker` again, its other ability: "If you have two or fewer cards in your hand, I
     * enter ready." A replacement's `watchedEvent` is a TriggerNode too, so it carries the
     * field on the same terms - and a replacement family that skipped it would be exactly the
     * silent shape this change removes.
     */
    public function test_a_replacements_watched_event_carries_a_subject_too(): void
    {
        self::assertSame(
            ['object' => 'self', 'filter' => null, 'location' => 'any', 'direction' => null, 'restrictions' => []],
            $this->subjectOf('sfd-027-221', 'entered_board'),
        );
    }

    /**
     * `Lady of Luminosity - Starter` (ogs-021-024) - "When you play a spell that costs [E]5 or
     * more, draw 1." The energy sibling of the Yordle Explorer shape, and the reason the two
     * resources of rule 445 are read into two different stats rather than one.
     */
    public function test_an_energy_cost_threshold_names_the_card_type_as_well(): void
    {
        $subject = $this->subjectOf('ogs-021-024');

        self::assertSame('filtered', $subject['object']);
        self::assertSame(['spell'], $subject['filter']['filter']['cardTypeIds']);
        self::assertSame(
            'energy_cost',
            $subject['filter']['filter']['statComparisons'][0]['left']['stat'],
        );
        self::assertSame(
            5,
            $subject['filter']['filter']['statComparisons'][0]['right']['amount'],
        );
    }

    /**
     * The value that keeps the field honest. `Zero Point Inflection` (rad-069-167) reads "When you
     * draw 1 or more cards WITH 9 OR MORE OTHER CARDS IN YOUR HAND", a circumstance this grammar does
     * not say. Reporting `any` there would claim the trigger fires on every draw, which is the class
     * of wrong answer the whole change exists to stop; `unrecorded` says so instead, and the loss
     * stays priced in `AstDiscardJournal`.
     *
     * `Ripper's Bay` (unl-214-219) stood here until task-187: "returned TO A PLAYER'S HAND" names
     * the only place a returned card ever goes (its owner's hand, 108.7), so it restricts nothing and
     * reads `any` (`PLACE_PHRASES`); the "here" of its subject is the predicate the engine reads as
     * the Location the unit LEFT. It is asserted from the other side below.
     *
     * `Prize of Progress` (sfd-075-221) stood here until task-171: "an activated ability of a gear"
     * now reads `any` WITH its `of_gear` qualifier - the ability is the event's own noun (377.2), so
     * naming it again restricts nothing, and the gear is the circumstance already recorded. It is
     * asserted from the other side below.
     *
     * THIS TEST HAS NAMED FOUR CARDS AND THE MOVES ARE THE POINT. `Treasure Trove` (ogn-186-298)
     * stood here until task-155: "When this leaves THE BOARD" read "the board" (the tokenizer's
     * `the play area`) as a place, where it is the object of the verb (319.6) -
     * `TriggerVerbMap` now reads "leave the play area" as one verb and the subject is `self`. `Heart of the Tempest`
     * (ven-155-166) left at schema 2.156 - "from anywhere other than your hand" became an `origin`
     * restriction - and `Aphelios, Exalted` (sfd-049-221) left at 2.159: "attach an Equipment TO
     * ME" is now a `participant` circumstance on a `self` subject (435.1.a.1). The docblock of
     * this class promised exactly that: "a change that starts representing one of those clauses
     * should flip the value and break the corresponding assertion, which is a review prompt, not a
     * nuisance". It broke twice, and this is the second review.
     */
    public function test_a_restriction_this_grammar_cannot_read_says_so(): void
    {
        // `Zero Point Inflection` stood here until task-218: « *1 or more cards* » is the `act` restriction (414.1) and
        // « *with 9 or more other cards in your hand* » a trigger filter (383.2.a.1). Asserted from the other side.
        self::assertSame([['kind' => 'act', 'atLeast' => 1]], $this->subjectOf('rad-069-167', 'draw')['restrictions']);
        self::assertSame('filtered', $this->subjectOf('unl-214-219')['object'], '« to a player’s hand » ne restreint rien (108.7)');
        self::assertSame('any', $this->subjectOf('sfd-075-221')['object'], '« an activated ability » est le nom de l’événement (377.2)');
        self::assertSame('self', $this->subjectOf('ogn-186-298')['object'], '« leave the board » est un verbe (319.6)');

        // And the two cards that used to stand here, asserted from the other side: both are read
        // now, so the trio states every half of the moves rather than only the newest.
        $wasUnrecorded = $this->subjectOf('ven-155-166');
        self::assertSame('filtered', $wasUnrecorded['object']);
        self::assertSame(
            [['kind' => 'origin', 'origin' => 'not_hand']],
            $wasUnrecorded['restrictions'],
        );

        $aphelios = $this->subjectOf('sfd-049-221');
        self::assertSame('self', $aphelios['object']);
        self::assertSame('participant', $aphelios['restrictions'][0]['kind']);
        self::assertSame(['Equipment'], $aphelios['restrictions'][0]['filter']['filter']['tags']);
    }

    /**
     * And its counterpart, without which `unrecorded` would mean nothing: a clause that
     * genuinely restricts nothing. `Void Burrower` (sfd-187-221) - "When you conquer, you may
     * exhaust me to reveal..." names no battlefield, so `any` is the true answer and not an
     * admission.
     */
    public function test_an_explicit_absence_of_restriction_is_not_unrecorded(): void
    {
        $subject = $this->subjectOf('sfd-187-221');

        self::assertSame('any', $subject['object']);
        self::assertNotSame('unrecorded', $subject['location']);
    }

    /**
     * `Noxian Drummer` (ogn-222-298) - "When I move TO a battlefield, play a 1 [M] Recruit unit
     * token here." The largest single idiom the discard site was pricing: 16 cards, all
     * reporting `location: unrecorded` before schema 2.155.
     *
     * Both halves matter and neither is the other: the object is the source (383.4.a's reading
     * of "I"), the place is any Battlefield (141.1.a.1), and the sense is the DESTINATION.
     */
    public function test_a_move_to_a_battlefield_names_the_place_and_its_sense(): void
    {
        self::assertSame(
            ['object' => 'self', 'filter' => null, 'location' => 'battlefield', 'direction' => 'to', 'restrictions' => []],
            $this->subjectOf('ogn-222-298'),
        );
    }

    /**
     * `Harpoon Squad` (sfd-137-221) - "When I move FROM a battlefield, give me +2 [M] this
     * turn." The pair that forced `direction` to exist: same event, same object, same place,
     * opposite meaning. Stated as a pair for the reason
     * `test_two_cards_that_read_differently_do_not_agree` is - the assertion that fails first
     * if the sense is ever folded away.
     */
    public function test_a_move_from_a_battlefield_is_not_the_same_node_as_a_move_to_one(): void
    {
        self::assertSame(
            ['object' => 'self', 'filter' => null, 'location' => 'battlefield', 'direction' => 'from', 'restrictions' => []],
            $this->subjectOf('sfd-137-221'),
        );

        self::assertNotEquals(
            $this->subjectOf('ogn-222-298'),
            $this->subjectOf('sfd-137-221'),
            '"move to a battlefield" and "move from a battlefield" are opposite triggers;'
            .' before schema 2.155 they emitted identical nodes.',
        );
    }

    /**
     * `Loyal Pup` (sfd-126-221) - "When you defend AT a battlefield, you may move me there."
     * A place with no move at all, so `direction` is null - and null here is an ANSWER, not a
     * gap: reading "at" as "to" would make the card watch a move it never mentions.
     */
    public function test_a_place_without_a_move_carries_no_direction(): void
    {
        self::assertSame(
            ['object' => 'any', 'filter' => null, 'location' => 'battlefield', 'direction' => null, 'restrictions' => []],
            $this->subjectOf('sfd-126-221'),
        );
    }

    /**
     * `Volibear, Imposing` (ogn-158-298) - "When an opponent moves to a battlefield OTHER THAN
     * MINE, draw 1." Read relatively to the source (740.1.a), which is why it is a value of its
     * own and not `battlefield` with a flag: the two select disjoint sets of moves, and
     * answering `battlefield` here would draw a card on the one move the card excludes.
     */
    public function test_a_battlefield_other_than_the_sources_is_its_own_place(): void
    {
        self::assertSame(
            ['object' => 'any', 'filter' => null, 'location' => 'other_battlefield', 'direction' => 'to', 'restrictions' => []],
            $this->subjectOf('ogn-158-298'),
        );
    }

    /**
     * `Pyke, Returned` (unl-145-219) - "When an enemy unit dies WHILE I'M AT A BATTLEFIELD,
     * play a Gold gear token exhausted."
     *
     * "at a battlefield" here is a condition on the SOURCE (383.2.a.1) and not the place the
     * death happened. Peeling it off as a place left "while i'm", which names no object, and the
     * guard of `namedPlace()` kept it `unrecorded` for that reason. Since task-184 the condition
     * the AstAssembler RECOGNISES is cut from the span before the subject is read - it lives on
     * the ability's `condition` - so what reaches this class is "an enemy unit dies", whose place
     * is any.
     */
    public function test_a_source_condition_is_cut_from_the_span_before_the_subject_is_read(): void
    {
        $subject = $this->subjectOf('unl-145-219');

        self::assertSame('any', $subject['location']);
        self::assertSame('filtered', $subject['object']);
        self::assertNull($subject['direction']);
    }

    /**
     * `Lillia, Fae Fawn` (unl-082-219) - "When I move FROM A LOCATION, play a 3 [M] Sprite
     * token there." Read since task-181: 197 makes a Base and a Battlefield both Locations, so the
     * phrase restricts nothing - every Move leaves one (421.1). It is `any` with `from`, the
     * direction kept so the effect's "there" (`event_param: from`) still names an origin.
     */
    public function test_from_a_location_is_any_location_left(): void
    {
        $subject = $this->subjectOf('unl-082-219');

        self::assertSame('any', $subject['location']);
        self::assertSame('from', $subject['direction']);
        self::assertSame('self', $subject['object']);
    }

    /**
     * FAMILY B - an ordinal. `Darius, Trifarian` (ogn-027-298) - "When you play your SECOND card
     * IN A TURN". Read in two pieces because the card writes it in two, and the object survives
     * the reading: what is left after the number comes out is "your card", a real filter.
     */
    public function test_an_ordinal_is_recorded_with_its_scope_and_leaves_the_object_readable(): void
    {
        $subject = $this->subjectOf('ogn-027-298');

        self::assertSame([['kind' => 'ordinal', 'n' => 2, 'scope' => 'turn']], $subject['restrictions']);
        self::assertSame('filtered', $subject['object']);
    }

    /**
     * FAMILY C, first half - whose turn it is. `Ionian Nightblade` (ogn-117-298) - "When you play
     * a card ON AN OPPONENT'S TURN, play a 1 [M] Recruit unit token in your base." The Turn Player
     * of 304, read relatively to the ability's controller (740.1.a).
     */
    public function test_the_turn_owner_is_recorded(): void
    {
        $subject = $this->subjectOf('ogn-117-298');

        self::assertSame([['kind' => 'turn_owner', 'player' => 'opponent']], $subject['restrictions']);
        self::assertSame('filtered', $subject['object']);
    }

    /**
     * FAMILY C, second half - an open window. `Draven, Audacious` (sfd-148-221) - "When I die IN
     * COMBAT". 466's Combat, which is NOT 308.1's Showdown: a single value for both would make a
     * card watching one fire during the other.
     */
    public function test_a_window_is_recorded_and_combat_is_not_showdown(): void
    {
        self::assertSame(
            [['kind' => 'window', 'window' => 'combat']],
            $this->subjectOf('sfd-148-221', 'permanent_killed')['restrictions'],
        );
        self::assertSame(
            [['kind' => 'window', 'window' => 'showdown']],
            $this->subjectOf('unl-011-219')['restrictions'],
        );
    }

    /**
     * FAMILY D - where the played card came from. `Evelynn, Entrancing` (unl-141-219) - "When you
     * play me FROM FACE DOWN ON YOUR TURN". Two restrictions in one clause, which is why the field
     * is a LIST, and the object is read after both come off: "me", the source itself.
     */
    public function test_two_restrictions_of_one_clause_are_both_recorded(): void
    {
        $subject = $this->subjectOf('unl-141-219');

        self::assertSame(
            [
                ['kind' => 'turn_owner', 'player' => 'self'],
                ['kind' => 'origin', 'origin' => 'facedown'],
            ],
            $subject['restrictions'],
        );
        self::assertSame('self', $subject['object']);
    }

    /**
     * FAMILY E - how the unit was designated. `Mask of Foresight` (ogn-060-298) - "When a friendly
     * unit attacks or defends ALONE". A count taken at the instant of the designation (466.2.c),
     * and not the same count as "one on one", which counts both sides.
     */
    public function test_a_designation_qualifier_is_recorded(): void
    {
        self::assertSame(
            [['kind' => 'designation', 'designation' => 'alone']],
            $this->subjectOf('ogn-060-298')['restrictions'],
        );
        self::assertSame(
            [['kind' => 'designation', 'designation' => 'one_on_one']],
            $this->subjectOf('sfd-110-221')['restrictions'],
        );
    }

    /**
     * FAMILY F - a parameter of the event itself. `Prize of Progress` (sfd-075-221) - "When you use
     * an activated ability OF A GEAR". The two halves are independent: the qualifier is recorded,
     * and the OBJECT - "an activated ability", which 418.6.b.2.a keeps from being a card and no
     * `TargetNode` can say - is the noun of `ability_activated` itself (377.2), so it restricts
     * nothing and reads `any` (task-171). Until then a circumstance read did not make the object
     * read, and the object stayed `unrecorded`.
     */
    public function test_an_event_qualifier_is_recorded_without_claiming_the_object(): void
    {
        $subject = $this->subjectOf('sfd-075-221');

        self::assertSame(
            [['kind' => 'event_qualifier', 'qualifier' => 'of_gear']],
            $subject['restrictions'],
        );
        self::assertSame('any', $subject['object']);
    }

    /**
     * FAMILY G - a COMPOUND clause, and the negative that became a positive at schema 2.159.
     * `Illaoi, Prophet of the Great Kraken` (ven-182-166) - "When you play me OR WHEN I SCORE" -
     * is ONE ability whose Condition holds two clauses (383.2.a, and 383.3.a.3 quotes the same
     * shape word for word). The second clause used to fall into the leftover and vanish; it is now
     * `TriggerNode.alternatives[0]`, with its OWN events and its own subject.
     *
     * "The day a sentence splitter reaches this shape, this test fails and the review that follows
     * is the point" - it did, and this is that review, kept in place rather than deleted so the
     * two states are readable side by side.
     */
    public function test_a_compound_clause_states_its_second_condition(): void
    {
        $trigger = $this->triggerNodesOf('ven-182-166')[0];

        self::assertSame(['card_played'], $trigger['events']);
        self::assertSame('self', $trigger['subject']['object']);
        self::assertSame([], $trigger['subject']['restrictions']);

        self::assertCount(1, $trigger['alternatives']);
        // "I score" is a Conquer or a Hold (471.1/471.2), which is why the alternative carries
        // TWO events under its own `or` - the head clause carries one.
        self::assertSame(['conquered', 'held'], $trigger['alternatives'][0]['events']);
        self::assertSame('or', $trigger['alternatives'][0]['logic']);
        self::assertSame('self', $trigger['alternatives'][0]['subject']['object']);
    }

    /**
     * The AGGRAVATED shape of the same family, and the one that says why the alternative had to
     * carry its own restrictions. `Teemo, Strategist` (ogn-121-298) reads "When I defend OR I'M
     * PLAYED FROM [Hidden]": before schema 2.159 the second clause was lost AND its "from
     * [Hidden]" was re-glued onto the first as an `origin` circumstance, so a card printing "or"
     * asserted "and" - it would not have fired on a plain defence.
     */
    public function test_the_restriction_of_a_lost_clause_no_longer_hardens_the_kept_one(): void
    {
        $trigger = $this->triggerNodesOf('ogn-121-298')[0];

        self::assertSame(['gains_defender_designation'], $trigger['events']);
        self::assertSame([], $trigger['subject']['restrictions']);

        self::assertSame(['card_played'], $trigger['alternatives'][0]['events']);
        self::assertSame(
            [['kind' => 'origin', 'origin' => 'hidden']],
            $trigger['alternatives'][0]['subject']['restrictions'],
        );
    }

    /**
     * ⚖️ n°2 of the change - "When you play ME OR ANOTHER DRAGON" (`Gentle Gemdragon`
     * unl-104-219): one verb, two objects. Two alternatives on the SAME event, 383.1 firing the
     * ability "once for each time its condition is met", rather than a fifth `object` value that
     * would have made the engine compare two things under one word.
     */
    public function test_one_verb_with_two_objects_states_the_second_as_an_alternative(): void
    {
        $trigger = $this->triggerNodesOf('unl-104-219')[0];

        self::assertSame('self', $trigger['subject']['object']);
        self::assertSame($trigger['events'], $trigger['alternatives'][0]['events']);
        self::assertSame('filtered', $trigger['alternatives'][0]['subject']['object']);
        self::assertSame(
            ['Dragon'],
            $trigger['alternatives'][0]['subject']['filter']['filter']['tags'],
        );
    }

    /**
     * The guard that bounds the split, and it is the reason the change rewrote 25 artifacts and
     * not hundreds: a span that ALREADY reads as one subject is never cut. "a unit or gear" is one
     * object whose middle is an "or", and splitting it would have rewritten artifacts nothing
     * asked to touch. `TriggerClauseParser::splitAlternatives()` therefore asks
     * `classifyStrict()` first, so only what the grammar was already journaling can be split.
     */
    public function test_a_span_that_already_reads_as_one_subject_is_not_split(): void
    {
        foreach (array_keys(self::$cards) as $cardId) {
            foreach ($this->triggerNodesOf($cardId) as $trigger) {
                if (!isset($trigger['alternatives'])) {
                    continue;
                }
                self::assertNotSame(
                    'unrecorded',
                    $trigger['subject']['object'],
                    "{$cardId} was split and its head clause still says nothing.",
                );
            }
        }
    }

    /**
     * The counterpart that keeps the list honest, exactly as `any` keeps `unrecorded` honest for
     * the object: `Cloud Drake` (ven-048-166) states no circumstance at all, and `[]` is that
     * answer. An empty list must stay COMMON - it is what most triggers say.
     */
    public function test_a_clause_with_no_circumstance_carries_an_empty_list(): void
    {
        self::assertSame([], $this->subjectOf('ven-048-166')['restrictions']);
    }

    /**
     * Every trigger node in the corpus carries the field, whichever of the nine parsers built
     * it. This is the assertion that makes `subject` REQUIRED in practice rather than only in
     * the schema - `NoopJsonSchemaValidator` means nothing else enforces it, and the field
     * being optional in fact is precisely the state that made the defect invisible.
     */
    public function test_every_trigger_node_of_the_corpus_carries_a_subject(): void
    {
        $missing = [];
        foreach (array_keys(self::$cards) as $cardId) {
            foreach ($this->triggerNodesOf($cardId) as $trigger) {
                if (!\array_key_exists('subject', $trigger)) {
                    $missing[] = $cardId;
                }
            }
        }

        self::assertSame([], array_values(array_unique($missing)));
    }

    /**
     * The vocabulary is CLOSED, and the corpus is what closes it. A place or a sense the schema
     * does not declare would pass every other assertion here - the enum lives in a JSON file no
     * validator reads (`NoopJsonSchemaValidator`), so this is the only thing standing between a
     * typo and an artifact nobody can interpret.
     *
     * `base` is absent from both lists on purpose and it is a MEASUREMENT: no trigger clause of
     * this corpus names a Base, every "base" printed beside a trigger sitting in the effect.
     */
    public function test_no_trigger_names_a_place_or_a_sense_outside_the_vocabulary(): void
    {
        $places = [];
        $senses = [];
        foreach (array_keys(self::$cards) as $cardId) {
            foreach ($this->triggerNodesOf($cardId) as $trigger) {
                $places[] = $trigger['subject']['location'];
                $senses[] = $trigger['subject']['direction'];
            }
        }

        self::assertSame(
            // task-214 — `unrecorded` n'a plus d'occupant : « *a battlefield that was uncontrolled* » (`Yone`,
            // rad-181-167) est une circonstance du Conquer (170.11.b), et non un lieu.
            ['any', 'battlefield', 'controlled_battlefield', 'here', 'other_battlefield'],
            $this->sortedUnique($places),
        );
        self::assertSame(['from', 'to'], $this->sortedUnique(array_filter($senses)));
    }

    /**
     * The same guard for the circumstances, and it is the one that matters most: a `restrictions`
     * entry is a free-form array in PHP, so a typo in a `kind` or a payload key would travel all
     * the way into the artifacts and be read by the engine as an unknown restriction. Six kinds,
     * and the payload keys each one is allowed to carry.
     */
    public function test_no_trigger_carries_a_restriction_outside_the_vocabulary(): void
    {
        $allowed = [
            'ordinal' => ['kind', 'n', 'scope'],
            'turn_owner' => ['kind', 'player'],
            'window' => ['kind', 'window'],
            'origin' => ['kind', 'origin'],
            'designation' => ['kind', 'designation'],
            'event_qualifier' => ['kind', 'qualifier'],
            'participant' => ['kind', 'filter'],
            'act' => ['atLeast', 'kind'],
            // CardAst 2.187 (task-223) — « *by 1 or more* » après « *reduce the Might of* » (`Ahri, Confident`).
            'reduced_by' => ['atLeast', 'kind'],
            // CardAst 2.192 (task-230) — « *Units you PLAY to battlefields you control enter ready* » (`The Exile`).
            'entry_origin' => ['kind', 'origin'],
        ];

        $seen = [];
        foreach (array_keys(self::$cards) as $cardId) {
            foreach ($this->triggerNodesOf($cardId) as $trigger) {
                self::assertIsArray($trigger['subject']['restrictions'], $cardId);
                foreach ($trigger['subject']['restrictions'] as $restriction) {
                    $kind = $restriction['kind'] ?? null;
                    self::assertArrayHasKey($kind, $allowed, "{$cardId} carries an unknown kind.");
                    $keys = array_keys($restriction);
                    sort($keys);
                    $expected = $allowed[$kind];
                    sort($expected);
                    self::assertSame($expected, $keys, "{$cardId} ({$kind}) carries unexpected keys.");
                    $seen[$kind] = true;
                }
            }
        }

        // And every kind has a producer: a shape the corpus never takes is a branch no test can
        // hold honestly, which is exactly why `base` is not a `location` value.
        $produced = array_keys($seen);
        sort($produced);
        $declared = array_keys($allowed);
        sort($declared);
        self::assertSame($declared, $produced);
    }

    /**
     * @param array<int|string, string|null> $values
     * @return list<string>
     */
    private function sortedUnique(array $values): array
    {
        $unique = array_values(array_unique(array_map(static fn ($v): string => (string) $v, $values)));
        sort($unique);

        return $unique;
    }

    /** @return array<string, mixed> */
    private function subjectOf(string $cardId, ?string $event = null): array
    {
        foreach ($this->triggerNodesOf($cardId) as $trigger) {
            if ($event === null || \in_array($event, $trigger['events'] ?? [], true)) {
                self::assertArrayHasKey('subject', $trigger, "{$cardId} has a trigger with no subject.");
                self::assertIsArray($trigger['subject']);

                return $trigger['subject'];
            }
        }

        self::fail("No trigger node for {$cardId}" . ($event !== null ? " on {$event}" : '') . '.');
    }

    /** @return list<array<mixed>> */
    private function triggerNodesOf(string $cardId): array
    {
        self::assertArrayHasKey($cardId, self::$cards, "Unknown corpus card {$cardId}.");
        $card = self::$cards[$cardId];
        $ast = self::$assembler?->assemble($cardId, $card['rulesText'], $card['isSpell']) ?? [];

        $found = [];
        self::collectTriggers($ast, $found);

        return $found;
    }

    /**
     * @param mixed              $node
     * @param list<array<mixed>> $found
     */
    private static function collectTriggers($node, array &$found): void
    {
        if (\is_array($node)) {
            if (($node['kind'] ?? null) === 'triggered' && \is_array($node['trigger'] ?? null)) {
                $found[] = $node['trigger'];
            }
            if (($node['kind'] ?? null) === 'replacement' && \is_array($node['watchedEvent'] ?? null)) {
                $found[] = $node['watchedEvent'];
            }
            // Schema 2.159 - an alternative carries a `TriggerSubjectNode` of its own, so every
            // corpus-wide guard of this class must see it. It is collected explicitly because an
            // alternative has no `kind`: the two tests above would otherwise check half a clause.
            foreach ($node['alternatives'] ?? [] as $alternative) {
                if (\is_array($alternative) && \is_array($alternative['subject'] ?? null)) {
                    $found[] = $alternative;
                }
            }
            foreach ($node as $child) {
                self::collectTriggers($child, $found);
            }
        }
    }
}
