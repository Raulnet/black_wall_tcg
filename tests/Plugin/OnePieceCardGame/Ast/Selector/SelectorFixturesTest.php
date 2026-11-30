<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Selector;

use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * **Every selector of the ten hand-written fixtures, read by the parser and compared to the fixture** (one-piece
 * E4/2.3). The fixtures are the target.
 *
 * **Excluded from the comparison, and only these**: `refersTo` (the caller resolves an anaphora, it knows the earlier
 * selectors) and every `Reference.target` (the assembler resolves a name or a type against the corpus, E4/3.1) — both
 * are set to null on the two sides. Everything else is compared: `id`, `source`, `resolved`, `_unparsed`, the quantity,
 * the owner, the categories, each filter whole, the zone.
 *
 * One selector is not read as the fixture writes it, for a named reason, held by its own test below so that the day
 * the reason goes, the test says so:
 *
 * - `OP13-003 t0.i0.target` (`1 DON!! card placed during your DON!! Phase`): the participle is the caller's to place —
 *   the parser stops at `card`, and {@see \App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector::withRemainder()}
 *   gives the fixture once the caller hands it the remainder.
 * - `OP18-080 t0.w0.cause` (`your [Marshall.D.Teach] Leader`, schema 1.7): the card whose effect is the cause
 *   (`Cause.of`) — the parser reads the possessive group whole (`… Leader's effect`, the effect it possesses kept
 *   apart), and the cause reader keeps the possessor, as a `CardEffect` keeps its `of`.
 * - the selectors of TWO COUNTS COMPARED (schema 1.8, `EB05-033 t0.i0.c.c1.*`, `OP08-074 t0.i2.until.object*`): the
 *   leaf is written by `Instruction/CountComparison`, which reads the printed groups around the comparison, gives
 *   the player as subject (its source the count printed), the first group a computed quantity and the second the
 *   elided noun of the first — the parser, given the subject's source, reads « the number of … » as a group.
 * - `OP16-034 t0.i0.count` (`your Characters`, E4/5.1.24): the group reads « with a different card name » as what the
 *   cards chosen have distinct (`Selector.distinct`, schema 1.9); in a count, the value reader takes it back as
 *   `Count.distinct` and the group's source ends before it.
 */
final class SelectorFixturesTest extends SelectorTestCase
{
    /**
     * `OP13-003 t0.c.object` (`any` alone) and `EB01-001 t0.i0.target` (`without a Counter`) left this list in
     * E4/1.4.1, when the lexicon gained the form `any` and the `negation` fold: both are read as the fixture writes them.
     */
    private const NOT_AS_WRITTEN = ['OP13-003 t0.i0.target', 'OP18-080 t0.w0.cause', 'EB05-033 t0.i0.c.c1.subject',
        'EB05-033 t0.i0.c.c1.object', 'EB05-033 t0.i0.c.c1.object.count', 'OP08-074 t0.i2.until.object',
        'OP08-074 t0.i2.until.object.count', 'OP16-034 t0.i0.count'];

    /** @return iterable<string, array{string, array<string, mixed>}> */
    public static function selectors(): iterable
    {
        foreach (glob(self::FIXTURES . '/*.json') ?: [] as $file) {
            $fixture = json_decode((string) file_get_contents($file), true);
            foreach (self::collect($fixture['artifact']) as $selector) {
                $key = "{$fixture['card']} {$selector['id']}";
                if (!\in_array($key, self::NOT_AS_WRITTEN, true)) {
                    yield $key => [$fixture['card'], $selector];
                }
            }
        }
    }

    /** @param array<string, mixed> $expected */
    #[DataProvider('selectors')]
    public function testTheParserReadsTheFixture(string $card, array $expected): void
    {
        $read = $this->readFixture($card, $expected);

        self::assertNotNull($read['node']);
        self::assertEquals(self::comparable($expected), self::comparable($read['node']));
    }

    public function testEverySelectorOfTheFixturesIsCounted(): void
    {
        $all = 0;
        foreach (glob(self::FIXTURES . '/*.json') ?: [] as $file) {
            $all += \count(self::collect(json_decode((string) file_get_contents($file), true)['artifact']));
        }

        self::assertSame($all, iterator_count(self::selectors()) + \count(self::NOT_AS_WRITTEN));
    }

    /**
     * `placed during your DON!! Phase`: the instruction parser reads the participle and its phase (E4/5.1.25, schema
     * 1.9, `EventValue.phase`) and hands the selector the filter with the tokens it covers.
     */
    public function testTheCallerHandsTheParticipleItRead(): void
    {
        $expected = self::find('OP13-003', 't0.i0.target');
        $text = $this->face('OP13-003');
        $tokens = self::from($this->tokens($text), $expected['source']['start']);
        $parsed = $this->parser()->parse($tokens, 't0.i0', 'target', 'text', 'en');

        self::assertSame('1 DON!! card', $parsed->node['source']['text'] ?? null);
        $remainder = array_values(array_filter(
            \array_slice($tokens, $parsed->consumed),
            static fn ($token): bool => $token->end <= $expected['source']['end'],
        ));
        $node = $parsed->withRemainder($remainder, $expected['filters'][0])->node;

        self::assertEquals(self::comparable($expected), self::comparable((array) $node));
    }

    public function testTheCauseReaderKeepsThePossessorOfTheEffect(): void
    {
        $expected = self::find('OP18-080', 't0.w0.cause');
        $read = $this->readFixture('OP18-080', $expected);

        self::assertSame("your [Marshall.D.Teach] Leader's effect", $read['node']['source']['text'] ?? null);
        self::assertSame($expected['source'], $read['parsed']->effect['possessor'] ?? null);
    }

    public function testTheComparisonOfTwoCountsWritesItsOwnSelectors(): void
    {
        $expected = self::find('EB05-033', 't0.i0.c.c1.subject');
        $read = $this->readFixture('EB05-033', $expected);

        self::assertSame(['self_player'], $expected['categories']);
        self::assertSame(['don_card'], $read['node']['categories'] ?? null, 'the parser reads the printed group');
    }

    public function testACountTakesTheDistinctFormBackFromItsGroup(): void
    {
        $expected = self::find('OP16-034', 't0.i0.count');
        $read = $this->readFixture('OP16-034', $expected);

        self::assertSame('your Characters', $expected['source']['text']);
        self::assertSame(['your Characters with a different card name', 'card_name'], [
            $read['node']['source']['text'] ?? null, $read['node']['distinct'] ?? null]);
    }

    /**
     * @param array<string, mixed> $expected
     *
     * @return array{parsed: \App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector, node: ?array<string, mixed>}
     */
    private function readFixture(string $card, array $expected): array
    {
        $section = str_starts_with($expected['id'], 'g') ? 'trigger' : 'text';
        $text = $this->face($card, $section === 'trigger' ? 'triggerText' : 'text');
        $cut = strrpos($expected['id'], '.');
        $parsed = $this->parser()->parse(
            self::from($this->tokens($text), $expected['source']['start']),
            substr($expected['id'], 0, (int) $cut),
            substr($expected['id'], (int) $cut + 1),
            $section,
            'en',
        );

        return ['parsed' => $parsed, 'node' => $parsed->node];
    }

    /** @return array<string, mixed> */
    private static function find(string $card, string $id): array
    {
        $fixture = json_decode((string) file_get_contents(self::FIXTURES . "/{$card}.json"), true);
        foreach (self::collect($fixture['artifact']) as $selector) {
            if ($selector['id'] === $id) {
                return $selector;
            }
        }
        self::fail("{$card} has no selector {$id}.");
    }

    /**
     * Every `Selector` node of an artifact, depth first.
     *
     * @return list<array<string, mixed>>
     */
    private static function collect(mixed $node): array
    {
        if (!\is_array($node)) {
            return [];
        }
        $found = isset($node['categories'], $node['id']) && \array_key_exists('refersTo', $node) ? [$node] : [];
        foreach ($node as $child) {
            array_push($found, ...self::collect($child));
        }

        return $found;
    }

    /** The node with `refersTo` and every reference `target` set to null: what the parser does not fill. */
    private static function comparable(mixed $node): mixed
    {
        if (!\is_array($node)) {
            return $node;
        }
        if (\array_key_exists('refersTo', $node)) {
            $node['refersTo'] = null;
        }
        if (isset($node['reference']) && \array_key_exists('target', $node)) {
            $node['target'] = null;
        }
        // What the parser hands to the assembler, which completes and removes it (E4/2.3.2).
        unset($node[ParsedSelector::PARTICIPLE], $node[ParsedSelector::BARE_PLURAL]);

        return array_map(self::comparable(...), $node);
    }
}
