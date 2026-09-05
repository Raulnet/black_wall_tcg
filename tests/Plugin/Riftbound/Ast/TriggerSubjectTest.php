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
            ['object' => 'self', 'filter' => null, 'location' => 'any', 'direction' => null],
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
            ['object' => 'any', 'filter' => null, 'location' => 'here', 'direction' => null],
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
            ['object' => 'self', 'filter' => null, 'location' => 'any', 'direction' => null],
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
            ['object' => 'self', 'filter' => null, 'location' => 'any', 'direction' => null],
            $this->subjectOf('sfd-027-221', 'entered_board'),
        );
    }

    /**
     * `Lady of Luminosity - Starter` (ogs-021-024) - "When you play a spell that costs [E]5 or
     * more, draw 1." The energy sibling of the Yordle Explorer shape, and the reason the two
     * resources of rule 444 are read into two different stats rather than one.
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
     * The value that keeps the field honest. `Heart of the Tempest` (ven-155-166) reads "When
     * you play a card from anywhere other than your hand, empower me." - a real restriction
     * on the zone the card came from, which this grammar does not represent. Reporting `any`
     * there would claim the trigger fires on every card played, which is the class of wrong
     * answer the whole change exists to stop; `unrecorded` says so instead, and the loss is
     * priced in `AstDiscardJournal` under `TriggerClauseParser::subjectRestriction`.
     */
    public function test_a_restriction_this_grammar_cannot_read_says_so(): void
    {
        self::assertSame('unrecorded', $this->subjectOf('ven-155-166')['object']);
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
            ['object' => 'self', 'filter' => null, 'location' => 'battlefield', 'direction' => 'to'],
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
            ['object' => 'self', 'filter' => null, 'location' => 'battlefield', 'direction' => 'from'],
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
            ['object' => 'any', 'filter' => null, 'location' => 'battlefield', 'direction' => null],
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
            ['object' => 'any', 'filter' => null, 'location' => 'other_battlefield', 'direction' => 'to'],
            $this->subjectOf('ogn-158-298'),
        );
    }

    /**
     * `Pyke, Returned` (unl-145-219) - "When an enemy unit dies WHILE I'M AT A BATTLEFIELD,
     * play a Gold gear token exhausted." The guard, asserted as a value.
     *
     * "at a battlefield" here is a condition on the SOURCE (383.2.a.1) and not the place the
     * death happened, and peeling it off unconditionally left "while i'm", which names no
     * object - so the card lost the subject it already had AND gained a place it never stated.
     * Four artifacts moved that way while this table was being written. The place stays
     * `unrecorded` and stays journaled, which is the honest answer for a clause whose place
     * this grammar does not read.
     */
    public function test_a_place_is_not_peeled_off_when_what_remains_names_no_object(): void
    {
        $subject = $this->subjectOf('unl-145-219');

        self::assertSame('unrecorded', $subject['location']);
        self::assertNotSame('unrecorded', $subject['object']);
        self::assertNull($subject['direction']);
    }

    /**
     * `Lillia, Fae Fawn` (unl-082-219) - "When I move FROM A LOCATION, play a 3 [M] Sprite
     * token there." A place this closed vocabulary cannot say: neither a Battlefield nor the
     * source's own Location, but either of them (141.1.a.1). It stays `unrecorded`, and that is
     * the point of adding a vocabulary rather than a catch-all - `docs/CARDAST.md` §2's
     * "consuming without representing is worse than leaving it visible", applied to a place.
     */
    public function test_a_place_outside_the_vocabulary_is_still_unrecorded(): void
    {
        self::assertSame('unrecorded', $this->subjectOf('unl-082-219')['location']);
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
            ['any', 'battlefield', 'here', 'other_battlefield', 'unrecorded'],
            $this->sortedUnique($places),
        );
        self::assertSame(['from', 'to'], $this->sortedUnique(array_filter($senses)));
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
            foreach ($node as $child) {
                self::collectTriggers($child, $found);
            }
        }
    }
}
