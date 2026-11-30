<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Instruction;

/**
 * **The two readings the witness Set `OP-01` added to the instruction parser** (one-piece E4/5.1,
 * `document/ast/op-01.md`), each on the card that prints it and on a card of another Set that prints the same form:
 *
 * - the DOUBLE OBJECT of a verb that gives a DON!! card (« give this Character up to 2 rested DON!! cards », 6.5.5.1):
 *   the first group is the recipient, the second the DON!! cards given — the second group used to be left unread;
 * - a card STATE alone after a predicate (« If this Character is rested », 4.4.1): the object of the condition is the
 *   `state` filter, no longer a group without a category left unresolved.
 *
 * Neither reads a word in the parser: the first is told by the category the lexicon's declaration of `give` names
 * (`don_card`), the second by the shape of what the selector parser returns.
 */
final class WitnessSetReadingsTest extends InstructionTestCase
{
    public function testADoubleObjectGivesTheDonCardsToTheFirstGroup(): void
    {
        $node = $this->nodes('OP01-024')['t1.i0'];

        self::assertTrue($node['resolved']);
        self::assertSame('give_don', $node['verb']);
        self::assertSame('this Character', $node['recipient']['source']['text']);
        self::assertSame(['character'], $node['recipient']['categories']);
        self::assertSame('this', $node['recipient']['owner']);
        self::assertSame('up to 2 rested DON!! cards', $node['target']['source']['text']);
        self::assertSame(['don_card'], $node['target']['categories']);
        self::assertSame(['quantity' => 'up_to_n', 'value' => 2], array_intersect_key(
            $node['target']['quantity'],
            ['quantity' => 1, 'value' => 1],
        ));
        self::assertSame([['state' => 'rested']], array_column($node['target']['filters'], 'value'));
        self::assertSame([], $this->schemaErrors($node));
    }

    public function testADoubleObjectAfterThen(): void
    {
        $node = $this->nodes('OP01-013')['t0.i1'];

        self::assertTrue($node['resolved']);
        self::assertSame('then', $node['link']);
        self::assertSame('give_don', $node['verb']);
        self::assertSame('t0.i1.recipient', $node['recipient']['id']);
        self::assertSame('t0.i1.target', $node['target']['id']);
    }

    /** A distributive « each » is read since E4/5.1.24 (schema 1.9): the quantity holds for each recipient. */
    public function testADistributiveEachIsLeft(): void
    {
        $node = $this->nodes('ST30-014')['t0.i0'];

        self::assertTrue($node['resolved']);
        self::assertSame('give_don', $node['verb']);
        self::assertSame(['don_card'], $node['target']['categories']);
        self::assertTrue($node['each']);
        self::assertArrayNotHasKey('_unparsed', $node);
    }

    /** A group followed by a modifier is the plain reading: one object, the modifier (`give_modifier`). */
    public function testAModifierIsNotADoubleObject(): void
    {
        $node = $this->nodes('OP01-006')['t0.i0'];

        self::assertTrue($node['resolved']);
        self::assertSame('give_modifier', $node['verb']);
        self::assertNull($node['recipient']);
        self::assertSame(-2000, $node['modifier']['value']);
    }

    public function testAStateAloneIsTheObjectOfACondition(): void
    {
        $condition = $this->nodes('OP01-051')['t0.c'];

        self::assertTrue($condition['resolved']);
        self::assertSame('is', $condition['predicate']);
        self::assertSame('this Character', $condition['subject']['source']['text']);
        self::assertSame('state', $condition['object']['filter']);
        self::assertSame(['state' => 'rested'], $condition['object']['value']);
        self::assertArrayNotHasKey('id', $condition['object']);
        self::assertSame([], $this->schemaErrors($condition, 'Condition'));
    }

    public function testAStateAloneAfterAPluralSubject(): void
    {
        $condition = $this->nodes('OP02-027')['t0.c'];

        self::assertTrue($condition['resolved']);
        self::assertSame(['state' => 'rested'], $condition['object']['value']);
        self::assertSame('all of your DON!! cards', $condition['subject']['source']['text']);
    }

    /** A state with a category after it is still a group (« 2 or more rested Characters »). */
    public function testAStateBeforeACategoryStaysAGroup(): void
    {
        $condition = $this->nodes('OP01-032')['t0.c'];

        self::assertTrue($condition['resolved']);
        self::assertSame('t0.c.object', $condition['object']['id']);
        self::assertSame(['character'], $condition['object']['categories']);
    }
}
