<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Instruction;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * **Every instruction and every condition of the ten hand-written fixtures, read by the parser and compared to the
 * fixture WHOLE** (one-piece E4/2.4). The fixtures are the target: each effect's `instructions`, its `condition`
 * (`t0.c`, a permanent effect's) and its `replaces` (`t0.r`).
 *
 * **Excluded from the comparison, and only this**: every `Reference.target`, set to null on both sides — the assembler
 * resolves a name or a type against the corpus (E4/3.1). `refersTo` IS compared: the parser fills it.
 *
 * One node is not read as the fixture writes it, for a named reason, held by its own test below so that the day the
 * reason goes, the test says so:
 *
 * - `OP01-029 t0.i1` (`that card gains an additional +2000 power`): the lexicon carries no form for `an additional`
 *   before a modifier, so the parser keeps those words in `_unparsed` and leaves the instruction unresolved, where
 *   the fixture reads them as nothing at all (no node covers them, the instruction is resolved). The parser does not
 *   drop text in silence; either the lexicon gains the form, or the fixture keeps `_unparsed`.
 */
final class InstructionFixturesTest extends InstructionTestCase
{
    private const NOT_AS_WRITTEN = ['OP01-029 t0.i1'];

    /** @return iterable<string, array{string, string, array<string, mixed>}> */
    public static function fixtureNodes(): iterable
    {
        foreach (glob(self::FIXTURES . '/*.json') ?: [] as $file) {
            $fixture = json_decode((string) file_get_contents($file), true);
            foreach (self::collect($fixture['artifact']) as [$section, $node]) {
                $key = "{$fixture['card']} {$node['id']}";
                if (!\in_array($key, self::NOT_AS_WRITTEN, true)) {
                    yield $key => [$fixture['card'], $section, $node];
                }
            }
        }
    }

    /** @param array<string, mixed> $expected */
    #[DataProvider('fixtureNodes')]
    public function testTheParserReadsTheFixture(string $card, string $section, array $expected): void
    {
        $read = self::nodes($card, $section)[$expected['id']] ?? null;

        self::assertNotNull($read, "{$card} {$expected['id']} is read");
        self::assertEquals(self::comparable($expected), self::comparable($read));
    }

    public function testEveryNodeOfTheFixturesIsCounted(): void
    {
        $all = 0;
        foreach (glob(self::FIXTURES . '/*.json') ?: [] as $file) {
            $all += \count(self::collect(json_decode((string) file_get_contents($file), true)['artifact']));
        }

        self::assertSame($all, iterator_count(self::fixtureNodes()) + \count(self::NOT_AS_WRITTEN));
    }

    public function testAnAdditionalModifierIsKeptAsTextLeft(): void
    {
        $read = self::nodes('OP01-029')['t0.i1'];

        self::assertFalse($read['resolved']);
        self::assertSame('an additional +2000 power', $read['_unparsed'][0]['text'] ?? null);
        self::assertSame('gains', $read['predicate']);
        self::assertSame('t0.i0.target', $read['target']['refersTo']);
        self::assertTrue($read['condition']['resolved']);
    }

    /**
     * @param array<string, mixed> $artifact
     *
     * @return list<array{string, array<string, mixed>}>
     */
    private static function collect(array $artifact): array
    {
        $nodes = [];
        foreach (['text', 'trigger'] as $section) {
            foreach ($artifact[$section] as $effect) {
                foreach (['condition', 'replaces'] as $field) {
                    if ($effect[$field] !== null) {
                        $nodes[] = [$section, $effect[$field]];
                    }
                }
                foreach ($effect['instructions'] as $instruction) {
                    $nodes[] = [$section, $instruction];
                }
            }
        }

        return $nodes;
    }
}
