<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Instruction;

/**
 * **The actor, the cause and the object zone** (one-piece E4/2.4.1, `document/ast/instruction.md#acteur`), each on
 * cards that print them, and the readings each must NOT make — the rule that comes first: a node read `resolved: true`
 * says what the card says, and who acts is never who undergoes.
 *
 * - the ACTOR (E4-11): the subject of a conjugated verb (`Your opponent trashes`), of a prohibition or a permission
 *   (`This Leader cannot attack`, `you cannot play`); a passive subject (`cannot be K.O.'d`) stays the target; the
 *   subject a conjugated verb after `and` elides is the actor before it; an imperative has none;
 * - the CAUSE (E4-12): `in battle`, its agent, `by … effects` and the effect's owner; `by` before anything but an
 *   effect is no cause; the event of a condition named by a verb (`would be K.O.'d`), never a fact over a duration;
 * - the OBJECT ZONE (E4-13): `shuffle your deck`.
 */
final class ActorCauseZoneTest extends InstructionTestCase
{
    public function testTheSubjectOfAConjugatedVerbIsItsActor(): void
    {
        $node = $this->nodes('OP01-102')['t0.i0'];

        self::assertTrue($node['resolved']);
        self::assertSame('trash', $node['verb']);
        self::assertSame(['t0.i0.actor', 'Your opponent', ['opponent_player']], [$node['actor']['id'],
            $node['actor']['source']['text'], $node['actor']['categories']]);
        self::assertSame(['card'], $node['target']['categories']);
        self::assertSame(['hand_zone', 'their'], [$node['from']['zone'], $node['from']['owner']]);
        self::assertSame([], $this->schemaErrors($node));
    }

    public function testTheSubjectOfAProhibitionIsItsActorNotItsTarget(): void
    {
        $node = $this->nodes('OP04-001')['t0.i0'];

        self::assertTrue($node['resolved']);
        self::assertSame(['attack', 'cannot'], [$node['verb'], $node['predicate']]);
        self::assertSame(['this', ['leader']], [$node['actor']['owner'], $node['actor']['categories']]);
        self::assertNull($node['target']);
        self::assertSame([], $this->schemaErrors($node));
    }

    public function testAProhibitionOnAPlayerHasItsObjectAsTarget(): void
    {
        $node = $this->firstWith('OP14-020', 'actor');

        self::assertTrue($node['resolved']);
        self::assertSame(['play', 'cannot', 'this_turn'], [$node['verb'], $node['predicate'], $node['duration']]);
        self::assertSame(['self_player'], $node['actor']['categories']);
        self::assertSame(['character_card'], $node['target']['categories']);
    }

    /**
     * `can also attack` (E4/2.4.2, ADR 0219): the permission is read, `also` is the flag `Instruction.also` — it adds to
     * the rule, replacing nothing —, the node resolved; a permission printed without it keeps the flag down.
     */
    public function testAlsoIsTheFlagOfThePermission(): void
    {
        $node = $this->nodes('OP01-021')['t0.i0'];

        self::assertTrue($node['resolved']);
        self::assertTrue($node['also']);
        self::assertArrayNotHasKey('_unparsed', $node);
        self::assertSame(['attack', 'can'], [$node['verb'], $node['predicate']]);
        self::assertSame(['this', ['character']], [$node['actor']['owner'], $node['actor']['categories']]);
        self::assertSame(['opponents', ['character']], [$node['target']['owner'], $node['target']['categories']]);
    }

    /** `Your opponent trashes 1 card … and reveals their hand`: `reveals` has the subject of `trashes`. */
    public function testAConjugatedVerbAfterAndHasTheActorBeforeIt(): void
    {
        $nodes = $this->nodes('OP07-090');

        self::assertSame(['reveal', 't0.i1.actor', ['opponent_player']], [$nodes['t0.i1']['verb'],
            $nodes['t0.i1']['actor']['id'], $nodes['t0.i1']['actor']['categories']]);
        self::assertSame(['hand_zone', 'their'], [$nodes['t0.i1']['zone']['zone'], $nodes['t0.i1']['zone']['owner']]);
        self::assertTrue($nodes['t0.i1']['resolved']);
    }

    /** `Your opponent chooses 1 card from your hand; trash that card.`: the imperative is the effect's player's. */
    public function testAnImperativeHasNoActor(): void
    {
        $nodes = $this->nodes('OP01-038');

        self::assertSame(['opponent_player'], $nodes['t1.i0']['actor']['categories']);
        self::assertSame('trash', $nodes['t1.i1']['verb']);
        self::assertNull($nodes['t1.i1']['actor']);
    }

    public function testAPassiveSubjectStaysTheTargetAndInBattleIsTheCause(): void
    {
        $node = $this->nodes('OP06-012')['t0.i0'];

        self::assertTrue($node['resolved']);
        self::assertNull($node['actor']);
        self::assertSame(['this', ['character']], [$node['target']['owner'], $node['target']['categories']]);
        self::assertSame(['cause' => 'battle', 'owner' => null, 'agent' => null], array_diff_key(
            $node['cause'],
            ['source' => 1],
        ));
        self::assertSame('in battle', $node['cause']['source']['text']);
        self::assertSame([], $this->schemaErrors($node));
    }

    public function testInBattleByNamesTheAgent(): void
    {
        $node = $this->nodes('OP09-025')['t0.i0'];

        self::assertTrue($node['resolved']);
        self::assertSame(['battle', 't0.i0.cause', ['leader']], [$node['cause']['cause'],
            $node['cause']['agent']['id'], $node['cause']['agent']['categories']]);
        self::assertSame('in battle by Leaders', $node['cause']['source']['text']);
    }

    public function testByAnEffectIsTheCauseWithTheEffectsOwner(): void
    {
        $owned = $this->firstWith('OP10-070', 'cause');
        $any = $this->nodes('OP02-102')['t0.i0'];

        self::assertSame(['card_effect', 'opponents', null], [$owned['cause']['cause'], $owned['cause']['owner'],
            $owned['cause']['agent']]);
        self::assertSame(['card_effect', null], [$any['cause']['cause'], $any['cause']['owner']]);
        self::assertTrue($owned['resolved'] && $any['resolved']);
    }

    /**
     * `the cost will be reduced by 1`: `by` before no effect and no player is no cause; `removed from the field by your
     * opponent` is the cause `player` (schema 1.9, ADR 0273, E4/5.1.26).
     */
    public function testByBeforeAnythingButAnEffectIsNoCause(): void
    {
        foreach ($this->nodes('OP02-025') as $id => $node) {
            self::assertNull($node['cause'] ?? null, "OP02-025 {$id}");
        }
        foreach (['EB05-061', 'OP15-098'] as $card) {
            self::assertSame(['player', 'opponents'], [$this->nodes($card)['t0.r']['cause']['cause'],
                $this->nodes($card)['t0.r']['cause']['owner']], $card);
        }
    }

    public function testTheEventOfAConditionIsAVerb(): void
    {
        $condition = $this->nodes('OP05-001')['t0.c'];

        self::assertTrue($condition['resolved']);
        self::assertSame(['would', 'ko'], [$condition['predicate'], $condition['verb']]);
        self::assertSame(['character'], $condition['subject']['categories']);
    }

    /**
     * `If this Character was played on this turn`: a fact over a duration (`past_event`), not an event — the object
     * the selector parser reads since E4/2.3.2, after the predicate `is`.
     */
    public function testAFactOverADurationIsNotAnEvent(): void
    {
        $condition = $this->nodes('EB03-013')['t0.i0']['condition'];

        self::assertNull($condition['verb']);
        self::assertTrue($condition['resolved']);
        self::assertSame(['is', 'past_event'], [$condition['predicate'], $condition['object']['filter'] ?? null]);
    }

    public function testAZonePrintedAsTheObjectIsTheZone(): void
    {
        $node = $this->nodes('OP01-069')['t0.i1'];

        self::assertTrue($node['resolved']);
        self::assertSame(['shuffle', null], [$node['verb'], $node['target']]);
        self::assertSame(['deck_zone', 'your', 'your deck'], [$node['zone']['zone'], $node['zone']['owner'],
            $node['zone']['source']['text']]);
        self::assertSame([null, null], [$node['from'], $node['to']]);
        self::assertSame([], $this->schemaErrors($node));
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
