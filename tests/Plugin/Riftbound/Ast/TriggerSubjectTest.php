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
            ['object' => 'self', 'filter' => null, 'location' => 'any'],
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
            ['object' => 'any', 'filter' => null, 'location' => 'here'],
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
            ['object' => 'self', 'filter' => null, 'location' => 'any'],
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
            ['object' => 'self', 'filter' => null, 'location' => 'any'],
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
