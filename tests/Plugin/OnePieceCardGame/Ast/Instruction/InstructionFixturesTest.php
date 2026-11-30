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
 * Every node is read as the fixture writes it. `OP01-029 t0.i1` (`that card gains an additional +2000 power`) carries
 * the flag `Modifier.additional` since E4/2.4.2 ({@see $this->testAnAdditionalModifierIsReadAsTheFixtureWritesIt()}).
 */
final class InstructionFixturesTest extends InstructionTestCase
{
    /** @return iterable<string, array{string, string, array<string, mixed>}> */
    public static function fixtureNodes(): iterable
    {
        foreach (glob(self::FIXTURES . '/*.json') ?: [] as $file) {
            $fixture = json_decode((string) file_get_contents($file), true);
            foreach (self::collect($fixture['artifact']) as [$section, $node]) {
                yield "{$fixture['card']} {$node['id']}" => [$fixture['card'], $section, $node];
            }
        }
    }

    /** @param array<string, mixed> $expected */
    #[DataProvider('fixtureNodes')]
    public function testTheParserReadsTheFixture(string $card, string $section, array $expected): void
    {
        $read = $this->nodes($card, $section)[$expected['id']] ?? null;

        self::assertNotNull($read, "{$card} {$expected['id']} is read");
        self::assertEquals(self::comparable($expected), self::comparable($read));
    }

    public function testEveryNodeOfTheFixturesIsCounted(): void
    {
        $all = 0;
        foreach (glob(self::FIXTURES . '/*.json') ?: [] as $file) {
            $all += \count(self::collect(json_decode((string) file_get_contents($file), true)['artifact']));
        }

        self::assertSame($all, iterator_count(self::fixtureNodes()));
    }

    /** `OP01-029 t0.i1`: « an additional +2000 power » is a modifier whose flag says it adds (E4/2.4.2). */
    public function testAnAdditionalModifierIsReadAsTheFixtureWritesIt(): void
    {
        $fixture = json_decode((string) file_get_contents(self::FIXTURES . '/OP01-029.json'), true);
        $read = $this->nodes('OP01-029')['t0.i1'];

        self::assertEquals(self::comparable($fixture['artifact']['text'][0]['instructions'][1]), self::comparable($read));
        self::assertTrue($read['resolved']);
        self::assertTrue($read['modifier']['additional']);
        self::assertSame('an additional +2000 power', $read['modifier']['source']['text']);
        self::assertSame('t0.i0.target', $read['target']['refersTo']);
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
