<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Instruction;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * **The alternative, the computed values, the name, the effect of a card, leaving the field** (one-piece E4/2.4.2,
 * `document/ast/instruction.md`), one test per family on cards that print it, and the readings each must NOT make —
 * the rule that comes first: a node read `resolved: true` says what the card says.
 *
 * - the ALTERNATIVE (E4-16): a container with no verb, one option per action or group, the second linked by `or`, its
 *   anaphora taking up the first's target; two zones (`from your hand or trash`), two verbs sharing an object (`K.O. or
 *   rest up to 1 …`), a group without a quantity, a recipient, text left after the last option: nothing is formed;
 * - the COUNT (E4-18): the counted group, the divisor printed before it, the modifier's value as the multiplier — a
 *   group qualified past what it reads (`given to that Character`) is not counted; `additional`;
 * - `treat_name_as` and the effect of a card (E4-19), `also` and `leave` (ADR 0219).
 */
final class AlternativeAndValuesTest extends InstructionTestCase
{
    public function testTwoActionsAreTwoOptionsOfAContainer(): void
    {
        $node = $this->nodes('OP11-050')['t0.i0'];

        self::assertTrue($node['resolved']);
        self::assertSame([null, null, null], [$node['verb'], $node['predicate'], $node['target']]);
        self::assertCount(2, $node['choices']);
        [[$first], [$second]] = $node['choices'];
        self::assertSame(['t0.i0.o0.i0', 'return', null], [$first['id'], $first['verb'], $first['link']]);
        self::assertSame(['t0.i0.o1.i0', 'place', 'or'], [$second['id'], $second['verb'], $second['link']]);
        self::assertSame('t0.i0.o0.i0.target', $second['target']['refersTo']);
        self::assertSame(['deck_zone', 'bottom'], [$second['to']['zone'], $second['to']['position']]);
    }

    /** `reveal up to 1 red Event or up to 1 Character card …`: the elided verb; what follows takes up neither. */
    /**
     * `reveal up to 1 [Monkey.D.Luffy] or 1 red Event and add it to your hand`: the pronoun after the alternative takes
     * up the alternative itself — whichever option was applied (schema 1.5, E4/3.1.1) —, never its first option.
     */
    public function testTwoGroupsAreTwoOptionsAndAPronounAfterThemTakesUpTheAlternative(): void
    {
        $nodes = $this->nodes('OP12-017');
        [[$first], [$second]] = $nodes['t0.i1']['choices'];

        self::assertSame(['reveal', 'reveal'], [$first['verb'], $second['verb']]);
        self::assertSame(['up_to_n', 'up_to_n'], [$first['target']['quantity']['quantity'],
            $second['target']['quantity']['quantity']]);
        self::assertTrue($nodes['t0.i1']['resolved']);
        self::assertSame('t0.i1', $nodes['t0.i2']['target']['refersTo']);
        self::assertTrue($nodes['t0.i2']['resolved']);
    }

    /**
     * What is NOT an alternative between two instructions: two zones, two verbs sharing one object, the recipient of a
     * gift, text left after the last option. A group without its own quantity is a branch of one group (`any`, schema
     * 1.9, `SchemaOneNineReadingsTest`).
     *
     * @return iterable<string, array{string, string, string}>
     */
    public static function notAlternatives(): iterable
    {
        // « from your hand or trash » (EB01-060) is a zone alternative since E4/5.1.31 (schema 1.10 `ZoneRef.any`).
        yield 'two verbs, one object' => ['EB05-043', 't0.i0',
            "or rest up to 1 of your opponent's Characters with a cost of 6 or less"];
        yield 'text left after the options' => ['OP13-035', 't0.i0', 'or up to 1 of your DON!! cards as active'];
    }

    #[DataProvider('notAlternatives')]
    public function testWhatIsNotAnAlternativeIsLeft(string $card, string $id, string $left): void
    {
        $node = $this->nodes($card)[$id];

        self::assertSame([], $node['choices']);
        self::assertFalse($node['resolved']);
        self::assertSame($left, $node['_unparsed'][0]['text']);
    }

    public function testACountIsTheModifiersValue(): void
    {
        $node = $this->nodes('OP01-083')['t0.i0'];
        $count = $node['modifier']['value'];

        self::assertTrue($node['resolved']);
        self::assertSame([2, 1000], [$count['divisor'], $count['multiplier']]);
        self::assertSame(['t0.i0.count', 'Events in your trash', null], [$count['counted']['id'],
            $count['counted']['source']['text'], $count['counted']['quantity']]);
        self::assertSame('for every 2 Events in your trash', $count['source']['text']);
        self::assertSame('+1000 power', $node['modifier']['source']['text']);
    }

    /**
     * `for each of` (the lexicon 1.7), a sign carried by the multiplier; « for every DON!! card given to that
     * Character » is the sum of `given_don` over that card (E4/5.1.27, ADR 0274) — its anaphora, open in the
     * instruction alone, is the assembler's to resolve.
     */
    public function testACountOfEachAndTheGivenDonCards(): void
    {
        $each = $this->nodes('P-024')['t0.i0']['modifier']['value'];
        $given = $this->nodes('OP15-008')['t1.i0']['modifier']['value'];

        self::assertSame([1, 1000, 'your Characters'], [$each['divisor'], $each['multiplier'],
            $each['counted']['source']['text']]);
        self::assertSame([1, -1000, 'given_don', 'that Character', 'demonstrative'], [$given['divisor'],
            $given['multiplier'], $given['sum'], $given['counted']['source']['text'], $given['counted']['owner']]);
        self::assertSame('for every DON!! card given to that Character', $given['source']['text']);
    }

    public function testTreatThisCardsNameAsIsTheVerbAndTheName(): void
    {
        $node = $this->nodes('OP01-121')['t0.i0'];

        self::assertTrue($node['resolved']);
        self::assertTrue($node['also']);
        self::assertSame(['treat_name_as', 'this card'], [$node['verb'], $node['target']['source']['text']]);
        self::assertSame(['reference' => 'name', 'text' => 'Kouzuki Oden', 'target' => null], $node['name']);
    }

    /**
     * Two names (`as [Trafalgar Law] and [Donquixote Rosinante]`): `name` holds one; the second is never an object, it
     * is a second `treat_name_as` (E4/5.1.17, `SecondName`), the card and `also` recopied.
     */
    public function testASecondNameIsASecondInstruction(): void
    {
        $nodes = $this->nodes('EB04-038');

        self::assertTrue($nodes['t0.i0']['resolved']);
        self::assertSame(['treat_name_as', true, 'this card', 'Donquixote Rosinante', '[Donquixote Rosinante]'], [
            $nodes['t0.i1']['verb'], $nodes['t0.i1']['also'], $nodes['t0.i1']['target']['source']['text'],
            $nodes['t0.i1']['name']['text'], $nodes['t0.i1']['source']['text'],
        ]);
    }

    public function testTheEffectOfACardIsTheTargetOfActivate(): void
    {
        $node = $this->nodes('OP01-115', 'trigger')['g0.i0'];

        self::assertTrue($node['resolved']);
        self::assertSame(['g0.i0.target', 'main', 'g0.i0.target.of', 'this card'], [$node['target']['id'],
            $node['target']['window'], $node['target']['of']['id'], $node['target']['of']['source']['text']]);
    }

    public function testRemovedFromTheFieldIsLeave(): void
    {
        $node = $this->nodes('OP02-027')['t0.i0'];

        self::assertTrue($node['resolved']);
        self::assertSame(['leave', 'cannot', 'field'], [$node['verb'], $node['predicate'], $node['from']['zone']]);
        self::assertSame(['card_effect', 'opponents'], [$node['cause']['cause'], $node['cause']['owner']]);
    }
}
