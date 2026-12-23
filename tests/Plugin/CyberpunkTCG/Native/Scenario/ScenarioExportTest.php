<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Scenario;

use App\Plugin\CyberpunkTCG\Native\Scenario\ScenarioExport;
use PHPUnit\Framework\TestCase;

/** The tape of the tests written as files, and the register of the tests (cyberpunk E12/2.9). */
final class ScenarioExportTest extends TestCase
{
    /** One tracked example of the format, whose state every case below starts from. */
    private const string EXAMPLE = __DIR__ . '/../../Schema/scenarios/call-not-paid-in-full.json';

    public function test_a_test_gives_a_file_per_case_and_a_line_of_the_register(): void
    {
        $export = new ScenarioExport([
            self::test('Turn/StealTest', 'test_a_steal', [self::refused(), self::refused()], 'Two: Gigs', true),
            self::test('Turn/StealTest', 'test_a_steal', [self::refused()], 'one'),
            self::test('Effect/QueueTest', 'test_the_queue', [], null, true),
            self::test('State/ReadTest', 'test_a_read', []),
        ]);
        $files = $export->files();
        $register = json_decode($files[ScenarioExport::REGISTER], true);

        self::assertSame([
            ScenarioExport::DIRECTORY . '/Turn/StealTest/a-steal--two-gigs-1.json',
            ScenarioExport::DIRECTORY . '/Turn/StealTest/a-steal--two-gigs-2.json',
            ScenarioExport::DIRECTORY . '/Turn/StealTest/a-steal--one-1.json',
            ScenarioExport::REGISTER,
        ], array_keys($files));
        $case = json_decode($files[ScenarioExport::DIRECTORY . '/Turn/StealTest/a-steal--two-gigs-2.json'], true);
        self::assertSame('Turn/StealTest::test_a_steal [Two: Gigs]#2', $case['name']);
        self::assertSame([
            ['method' => 'Turn/StealTest::test_a_steal', 'cases' => 3, 'besides' => 'effects_engine'],
            ['method' => 'Effect/QueueTest::test_the_queue', 'absent' => 'effects_engine'],
            ['method' => 'State/ReadTest::test_a_read', 'absent' => 'state_reading'],
        ], $register['methods']);
        self::assertSame(
            ['methods' => 3, 'exported' => 1, 'absent' => 2, 'cases' => 3, 'twice' => 0, 'books' => 0],
            $register['total'],
        );
    }

    public function test_a_case_off_its_schema_stops_the_export(): void
    {
        $case = self::refused();
        $case['gestures'][0]['route'] = 'settle';

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('a-steal-1.json leaves its schema');
        (new ScenarioExport([self::test('Turn/StealTest', 'test_a_steal', [$case])]))->files();
    }

    public function test_a_directory_without_a_declared_cause_stops_the_export(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('No cause is declared for Market/PriceTest');
        (new ScenarioExport([self::test('Market/PriceTest', 'test_a_price', [])]))->files();
    }

    /** @return array<string, mixed> */
    private static function refused(): array
    {
        $case = json_decode((string) file_get_contents(self::EXAMPLE), true);

        return ['declared' => null, 'start' => $case['start'], 'gestures' => $case['gestures'],
            'reads' => ['mode' => 'none']];
    }

    /** @param list<array<string, mixed>> $cases */
    private static function test(
        string $test,
        string $method,
        array $cases,
        ?string $data = null,
        bool $effects = false,
    ): string {
        return json_encode(['test' => $test, 'method' => $method, 'data' => $data, 'effects' => $effects, 'twice' => 0,
            'cases' => $cases], \JSON_THROW_ON_ERROR);
    }
}
