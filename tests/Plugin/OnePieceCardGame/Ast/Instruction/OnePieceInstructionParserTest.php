<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Instruction\InstructionContext;
use App\Plugin\OnePieceCardGame\Ast\Instruction\ParsedClause;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\AnaphoraKind;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * **The instruction parser of the One Piece text compiler** (one-piece E4/2.4, `document/ast/instruction.md`), on the
 * English faces of the tracked corpus: each form of clause it reads, on a real card, and what it leaves.
 */
final class OnePieceInstructionParserTest extends InstructionTestCase
{
    /**
     * Census examples whose verb is printed outside any clause, so not this parser's: the next forms are taken in
     * their place, and the twenty kept are all read on their example.
     */
    private const OUTSIDE_A_CLAUSE = [
        'rest EB01-011' => '`rest`: in the cost (« You may rest this card … : »), read by the cost parser (E4/2.5)',
        'is EB01-047' => '`is`: in the window « When a Character is K.O.\'d », the event the assembler (E4/3.1) places',
    ];

    /**
     * The twenty most frequent verb forms of the census (`instructions.json`, `predicates.json` and the `instruction`
     * keywords, family `verbs`), each on the card the census gives as its example.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function censusVerbs(): iterable
    {
        $evidence = [];
        foreach (['instructions' => 'instructions', 'predicates' => 'predicates'] as $file => $list) {
            $document = json_decode((string) file_get_contents(self::PLUGIN . "/Resources/Dictionary/{$file}.json"), true);
            foreach ([...$document[$list], ...($document['keywordReferences'] ?? [])] as $entry) {
                foreach ($entry['evidence'] ?? [] as $line) {
                    if ($line['family'] === 'verbs') {
                        $evidence[] = [$line['occurrences'], $line['censusForm'], $entry['id'] ?? $entry['keyword'],
                            $line['example']];
                    }
                }
            }
        }
        usort($evidence, static fn (array $a, array $b): int => [$b[0], $a[1]] <=> [$a[0], $b[1]]);
        $kept = 0;
        foreach ($evidence as [, $form, $id, $example]) {
            if ($kept < 20 && !isset(self::OUTSIDE_A_CLAUSE["{$id} {$example}"])) {
                ++$kept;
                yield "{$form} → {$id} ({$example})" => [$id, $example];
            }
        }
    }

    #[DataProvider('censusVerbs')]
    public function testAFrequentVerbOfTheCensusIsReadOnItsExample(string $id, string $card): void
    {
        $found = [];
        foreach (['text', 'trigger'] as $section) {
            try {
                $nodes = $this->nodes($card, $section);
            } catch (\Throwable) {
                continue;
            }
            array_walk_recursive($nodes, static function (mixed $value, string|int $key) use (&$found): void {
                if (($key === 'verb' || $key === 'predicate') && \is_string($value)) {
                    $found[$value] = true;
                }
            });
        }

        self::assertArrayHasKey($id, $found, "{$card} reads a `{$id}`");
    }

    public function testADeclarativeReadsItsLongSubjectWholeBeforeItsPredicate(): void
    {
        $read = $this->nodes('EB01-001')['t0.i0'];

        self::assertSame('All of your {Land of Wano} type Character cards without a Counter', $read['target']['source']['text']);
        self::assertSame('has', $read['predicate']);
        self::assertNull($read['verb']);
        self::assertSame(['modifier' => 'counter_value', 'value' => 1000], array_slice($read['modifier'], 0, 2));
        self::assertTrue($read['resolved']);
    }

    public function testASimpleConditionIsALeaf(): void
    {
        $condition = $this->nodes('OP01-029')['t0.i1']['condition'];

        self::assertSame(['t0.i1.c', 'has', false], [$condition['id'], $condition['predicate'], $condition['negated']]);
        self::assertSame(['self_player'], $condition['subject']['categories']);
        self::assertSame('or_less', $condition['object']['quantity']['comparator']);
        self::assertSame([], $this->schemaErrors($condition, 'Condition'));
    }

    public function testTwoConditionsJoinedByAndAreACompound(): void
    {
        $condition = $this->nodes('EB01-012')['t0.i0']['condition'];

        self::assertSame('and', $condition['operator']);
        self::assertSame(['t0.i0.c.c0', 't0.i0.c.c1'], array_column($condition['operands'], 'id'));
        self::assertTrue($condition['operands'][0]['resolved']);
        // `no` is a quantity of value 0 (E4/1.4.2): « you have no other [Cavendish] Characters » is resolved.
        self::assertSame(['exactly_n', 0], [$condition['operands'][1]['object']['quantity']['quantity'],
            $condition['operands'][1]['object']['quantity']['value']]);
        self::assertTrue($condition['resolved']);
        self::assertSame([], $this->schemaErrors($condition, 'Condition'));
    }

    /**
     * `If you don't have [Penguin]`: the marker of the `predicate_negation` fold before the predicate makes the leaf
     * `negated`, read from the lexicon (E4/1.4.2) — never guessed.
     */
    public function testANegatedConditionIsNegatedByTheFoldMarker(): void
    {
        $condition = $this->nodes('OP01-044')['t1.i0']['condition'];

        self::assertSame('has', $condition['predicate']);
        self::assertTrue($condition['negated']);
        self::assertTrue($condition['resolved']);
        self::assertArrayNotHasKey('_unparsed', $condition);
        self::assertSame([], $this->schemaErrors($condition, 'Condition'));
    }

    /** `If they do not,`: the form `do not` of `did` printed alone is that predicate, negated (OP05-099). */
    public function testADidPrintedNegativeIsNegated(): void
    {
        $condition = $this->nodes('OP05-099')['t0.i1']['condition'];

        self::assertSame(['did', true, true], [$condition['predicate'], $condition['negated'], $condition['resolved']]);
    }

    /**
     * `… do not become active …`: an `Instruction` carries no `negated`; the negated `becomes` and a card state are the
     * prohibition `will not become active` says (E4/5.1.25, 6.2.4) — never read as the positive (OP05-040).
     */
    public function testANegatedArrivalIsAProhibition(): void
    {
        $node = $this->firstWith('OP05-040', 'predicate');

        self::assertSame(['will_not', 'active', true], [$node['predicate'], $node['state'], $node['resolved']]);
        self::assertArrayNotHasKey('_unparsed', $node);
    }

    /** `If there is a Character with a cost of 8 or more`: a predicate before its subject (OP10-058). */
    public function testThereIsOpensAConditionOfExistence(): void
    {
        $condition = $this->nodes('OP10-058')['t0.i0']['condition'];

        self::assertSame(['is', false, true], [$condition['predicate'], $condition['negated'], $condition['resolved']]);
        self::assertSame(['character'], $condition['subject']['categories']);
        self::assertNull($condition['object']);
        self::assertSame([], $this->schemaErrors($condition, 'Condition'));
    }

    /** `If the only Characters on your field are {X} type Characters`: `the only` is the quantity `all` (EB02-010). */
    public function testTheOnlyIsAllInTheSubject(): void
    {
        $condition = $this->nodes('EB02-010')['t0.i0']['condition'];

        self::assertSame('all', $condition['subject']['quantity']['quantity']);
        self::assertTrue($condition['resolved']);
    }

    /** `add up to 1 DON!! card as rested from your DON!! deck`: `as rested` is the state (OP18-075). */
    public function testAsRestedIsTheState(): void
    {
        $node = $this->nodes('OP18-075')['t0.i1'];

        self::assertSame(['add', 'rested', true], [$node['verb'], $node['state'], $node['resolved']]);
    }

    /**
     * `and no base effect from your hand` is never the object of an elided verb: a group of none (EB02-022) — since
     * E4/5.1.24 (schema 1.9), the filter `no_base_effect` of the group played.
     */
    public function testNoneIsNeverTheObjectOfAnElidedVerb(): void
    {
        $nodes = $this->nodes('EB02-022');

        self::assertArrayNotHasKey('t0.i1', $nodes);
        self::assertArrayNotHasKey('_unparsed', $nodes['t0.i0']);
        self::assertContains('no_base_effect', array_column($nodes['t0.i0']['target']['filters'], 'filter'));
    }

    public function testAPossessiveSubjectAndItsFilterAreAnIncludes(): void
    {
        $node = $this->firstWith('EB02-028', 'condition');

        self::assertSame('includes', $node['condition']['predicate']);
        self::assertSame('type_including', $node['condition']['object']['filter']);
    }

    public function testGainsAKeywordIsAGrant(): void
    {
        $read = $this->nodes('EB04-030')['t1.i0'];

        self::assertSame([['keyword' => 'rush', 'source' => ['text' => '[Rush]', 'start' => 202, 'end' => 208],
            'longForm' => false]], $read['grants']);
        self::assertSame('gains', $read['predicate']);
    }

    public function testASignedModifierWithADuration(): void
    {
        $gain = $this->nodes('OP01-003')['t0.i1'];
        $give = $this->nodes('OP13-003')['t1.i0'];

        self::assertSame([1000, 'this_turn'], [$gain['modifier']['value'], $gain['duration']]);
        self::assertSame(['power_decrease', -2000, 'give_modifier'], [$give['modifier']['modifier'],
            $give['modifier']['value'], $give['verb']]);
    }

    public function testTwoInstructionsOfOneBodyAreLinkedByAnd(): void
    {
        $nodes = $this->clauseWith('OP04-001', 'Draw 1 card')->instructions;

        self::assertSame(['draw', null], [$nodes[0]['verb'], $nodes[0]['link']]);
        self::assertSame(['gains', 'and', ['rush']], [$nodes[1]['predicate'], $nodes[1]['link'],
            array_column($nodes[1]['grants'], 'keyword')]);
        self::assertTrue($nodes[1]['resolved']);
    }

    public function testAListJoinedByAndStaysInsideTheGroup(): void
    {
        $nodes = $this->clauseWith('EB02-007', 'Leader and Character cards')->instructions;

        self::assertCount(1, $nodes);
        self::assertSame(['leader_or_character'], $nodes[0]['target']['categories']);
        self::assertTrue($nodes[0]['resolved']);
    }

    public function testAnElidedVerbTakesTheVerbBeforeIt(): void
    {
        $nodes = $this->clauseWith('OP01-096', 'K.O. up to 1')->instructions;

        self::assertSame(['ko', 'ko'], array_column($nodes, 'verb'));
        self::assertSame('and', $nodes[1]['link']);
        self::assertSame($nodes[1]['source'], $nodes[1]['target']['source']);
    }

    public function testATrailingIfIsTheInstructionsCondition(): void
    {
        $node = $this->clauseWith('OP01-078', 'Draw 1 card if')->instructions[0];

        self::assertSame('Draw 1 card if you have 5 or less cards in your hand', $node['source']['text']);
        self::assertSame('has', $node['condition']['predicate']);
        self::assertTrue($node['resolved']);
    }

    public function testAnAnaphoraTakesUpTheLatestSelectorAndTheRestTheCardsLookedAt(): void
    {
        $nodes = $this->nodes('OP01-016');

        self::assertSame('t0.i1.target', $nodes['t0.i2']['target']['refersTo']);
        self::assertSame('t0.i0.target', $nodes['t0.i3']['target']['refersTo']);
    }

    public function testAnAnaphoraWithNoReferentStaysOpen(): void
    {
        $text = $this->face('OP01-016');
        $clause = $this->segments($text)[0]->clauses[2];
        $parsed = $this->parser()->parse($clause, new InstructionContext('t0', 'text', $text, 'en', 2));

        self::assertSame(['t0.i2.target' => AnaphoraKind::Pronoun], $parsed->anaphora);
        self::assertNull($parsed->instructions[0]['target']['refersTo']);
        self::assertFalse($parsed->instructions[0]['resolved']);
        self::assertNotSame([], $this->schemaErrors($parsed->instructions[0]));
    }

    public function testAListOfOptionsIsTheChoicesOfTheClause(): void
    {
        $node = $this->nodes('ST07-010')['t0.i0'];

        self::assertSame('choose', $node['verb']);
        self::assertCount(2, $node['choices']);
        self::assertSame(['t0.i0.o0.i0', 't0.i0.o1.i0'], [$node['choices'][0][0]['id'], $node['choices'][1][0]['id']]);
        self::assertSame(['trash', 'add'], [$node['choices'][0][0]['verb'], $node['choices'][1][0]['verb']]);
        // `Your opponent chooses one` — the subject is the actor (E4/2.4.1), no longer a remainder.
        self::assertSame(['opponent_player'], $node['actor']['categories']);
        self::assertArrayNotHasKey('_unparsed', $node);
        // `one` is ONE OPTION, which no selector designates (8.4.4, E4/5.1.2): the verb and its choices say it, and the
        // group « one » is not kept as a target — the instruction is resolved.
        self::assertNull($node['target']);
        self::assertTrue($node['resolved']);
    }

    public function testAReplacedEventIsAWouldInstruction(): void
    {
        $replaced = $this->nodes('EB04-030')['t0.r'];

        self::assertSame(['ko', 'would'], [$replaced['verb'], $replaced['predicate']]);
        self::assertSame('this Character would be K.O.\'d', $replaced['source']['text']);
        self::assertSame('t0.r.target', $replaced['target']['id']);
        self::assertSame([], $this->schemaErrors($replaced));
    }

    /**
     * `cannot be K.O.'d in battle by  attribute cards` (the attribute icon lost upstream): what the `Cause` cannot hold
     * is left, never forced. `OP11-005` (« by effects of Characters without the ＜Special＞ attribute ») was this test's
     * card until E4/5.1.14 read the cards whose effects a cause is (`Cause.of`).
     */
    public function testWhatTheSchemaDoesNotRepresentIsLeft(): void
    {
        $node = $this->nodes('OP03-032')['t0.i0'];

        self::assertSame(['ko', 'cannot'], [$node['verb'], $node['predicate']]);
        self::assertFalse($node['resolved']);
        self::assertSame(['in battle by', 'attribute cards'], array_column($node['_unparsed'], 'text'));
    }

    public function testAClauseWithNoVerbOfTheDictionariesIsOneUnresolvedInstruction(): void
    {
        $parsed = $this->clauses('OP15-058')[0];

        self::assertSame(ParsedClause::UNRESOLVED, $parsed->status());
        self::assertSame([null, null], [$parsed->instructions[0]['verb'], $parsed->instructions[0]['predicate']]);
        self::assertSame($parsed->instructions[0]['source'], $parsed->instructions[0]['_unparsed'][0]);
        self::assertSame([], $this->schemaErrors($parsed->instructions[0]));
    }

    /** The sources and the remainders cover every word of the body; a connector between two is the second's `link`. */
    #[DataProvider('cards')]
    public function testTheSourcesCoverTheBody(string $card): void
    {
        $text = $this->face($card);
        $clauses = $this->clauses($card);
        $all = [];
        foreach ($this->segments($text) as $segment) {
            array_push($all, ...$segment->clauses);
        }
        foreach ($all as $index => $clause) {
            $nodes = $clauses[$index]->instructions;
            foreach ($clause->body() as $token) {
                if (\in_array($token->kind, [TokenKind::Space, TokenKind::Newline], true)) {
                    continue;
                }
                $covered = false;
                foreach ($nodes as $rank => $node) {
                    $covered = $covered || ($token->start >= $node['source']['start'] && $token->end <= $node['source']['end'])
                        || ($rank > 0 && $node['link'] !== null && $token->end <= $node['source']['start']
                            && $token->start >= $nodes[$rank - 1]['source']['end']);
                }
                self::assertTrue($covered, "{$card}: « {$token->text} » at {$token->start} is covered");
            }
        }
    }

    /** @return iterable<string, array{string}> */
    public static function cards(): iterable
    {
        foreach (['OP01-016', 'EB04-030', 'OP01-029', 'EB05-059', 'ST07-010', 'OP04-001', 'EB02-016', 'OP05-001'] as $card) {
            yield $card => [$card];
        }
    }

    public function testTheSameClauseGivesTheSameNodes(): void
    {
        self::assertSame(json_encode($this->clauses('OP01-016')), json_encode($this->clauses('OP01-016')));
        self::assertSame(json_encode($this->nodes('EB04-030')), json_encode($this->nodes('EB04-030')));
    }

    public function testAPrefixOfAnotherSectionIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new InstructionContext('g0', 'text', 'Draw 1 card.', 'en');
    }

    private function clauseWith(string $card, string $fragment): ParsedClause
    {
        foreach ($this->clauses($card) as $parsed) {
            foreach ($parsed->instructions as $node) {
                if (str_contains((string) $node['source']['text'], $fragment)) {
                    return $parsed;
                }
            }
        }
        self::fail("{$card} has no clause reading « {$fragment} »");
    }

    /** @return array<string, mixed> */
    private function firstWith(string $card, string $field): array
    {
        foreach ($this->nodes($card) as $node) {
            if (($node[$field] ?? null) !== null) {
                return $node;
            }
        }
        self::fail("{$card} has no node with a {$field}");
    }
}
