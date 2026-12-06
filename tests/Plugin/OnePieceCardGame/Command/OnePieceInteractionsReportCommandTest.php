<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Command\OnePieceInteractionsReportCommand;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionIndex;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionSide;
use App\Tests\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceTrackedDecks;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * one-piece E8/2.2 — `onepiece:interactions:report` on the tracked corpus and lists: its counts are those of the index
 * card by card (nothing recounted), `--deck` narrows to one list, the tracked markdown is its output byte for byte,
 * and without artifacts it says so and exits non-zero — never a table of zeros.
 */
final class OnePieceInteractionsReportCommandTest extends TestCase
{
    private const string COUNTS = '/src/Plugin/OnePieceCardGame/document/deck-analyse/interactions-counts.md';

    private string $project;

    protected function setUp(): void
    {
        $this->project = (string) realpath(OnePieceTrackedDecks::PROJECT);
    }

    public function test_without_artifacts_nothing_is_counted_and_the_command_fails(): void
    {
        $empty = sys_get_temp_dir() . '/onepiece-interactions-' . bin2hex(random_bytes(4));
        mkdir($empty);
        try {
            $tester = new CommandTester(new OnePieceInteractionsReportCommand($empty));
            self::assertSame(Command::FAILURE, $tester->execute(['--format' => 'json']));
            self::assertStringContainsString("RIEN N'EST COMPTÉ", $tester->getDisplay());
            self::assertStringContainsString('make onepiece-ast-generate', $tester->getDisplay());
            self::assertStringNotContainsString('"cards"', $tester->getDisplay());
        } finally {
            rmdir($empty);
        }
    }

    public function test_a_wrong_format_or_an_unknown_list_is_refused(): void
    {
        self::assertTrue(OnePieceTrackedDecks::artifactsOnDisk(), 'make onepiece-ast-generate, onepiece-index-build');
        $tester = new CommandTester(new OnePieceInteractionsReportCommand($this->project));

        self::assertSame(Command::INVALID, $tester->execute(['--format' => 'csv']));
        self::assertSame(Command::FAILURE, $tester->execute(['--deck' => 'no_such_list']));
        self::assertStringContainsString('Liste inconnue : no_such_list', $tester->getDisplay());
    }

    public function test_the_corpus_counts_are_those_of_the_index_card_by_card(): void
    {
        $report = $this->json([]);
        $decks = new OnePieceTrackedDecks();
        $index = OnePieceInteractionIndex::fromProjectDir($this->project);
        $expected = ['cards' => 0, 'read' => 0, 'typeOwn' => 0, 'trashText' => 0, 'selfKo' => 0, 'outside' => []];
        foreach ($decks->numbers() as $number) {
            $card = $index->of($decks->populationCard($number), $decks->artifact($number), $decks->state($number));
            ++$expected['cards'];
            if (!$card->isRead()) {
                $expected['outside'][$card->state] = ($expected['outside'][$card->state] ?? 0) + 1;
                continue;
            }
            ++$expected['read'];
            $expected['typeOwn'] += [] === $card->demandsOf('type', OnePieceInteractionSide::Own) ? 0 : 1;
            $expected['trashText'] += [] === $card->provisionsOf('trash', 'text') ? 0 : 1;
            $expected['selfKo'] += [] === $card->demandsOf('ko', OnePieceInteractionSide::Self) ? 0 : 1;
        }
        ksort($expected['outside']);
        $corpus = $report['corpus'];

        self::assertSame($expected['cards'], $corpus['cards']);
        self::assertSame($expected['read'], $corpus['read']);
        self::assertSame($expected['outside'], $corpus['outside']);
        self::assertSame($expected['typeOwn'], $corpus['forms']['type']['demand']['own']);
        self::assertSame($expected['trashText'], $corpus['forms']['trash']['provide']['text']);
        self::assertSame($expected['selfKo'], $corpus['forms']['ko']['demand']['self']);
        self::assertSame(['3.5.1'], $corpus['forms']['trash']['rules']);
        self::assertCount(24, $corpus['forms']);
        self::assertCount(9, $corpus['families']);
        self::assertSame(
            array_map(static fn (string $f): string => basename($f, '.txt'), OnePieceTrackedDecks::lists()),
            array_keys($report['decks']),
        );
    }

    public function test_one_list_is_counted_alone_its_leader_providing_its_conditions(): void
    {
        $report = $this->json(['--deck' => 'robin_dalen_11_12_2026.txt']);

        self::assertArrayNotHasKey('corpus', $report);
        self::assertSame(['robin_dalen_11_12_2026'], array_keys($report['decks']));
        $scope = $report['decks']['robin_dalen_11_12_2026']['scope'];
        self::assertSame(51, $scope['copies']);
        self::assertSame(1, $scope['forms']['leader_condition']['provide']['leader']);
        self::assertSame($scope['cards'], $scope['read'] + array_sum($scope['outside']));
    }

    public function test_the_tracked_counts_are_the_markdown_output_and_writing_twice_changes_nothing(): void
    {
        $file = sys_get_temp_dir() . '/onepiece-interactions-' . bin2hex(random_bytes(4)) . '.md';
        $tester = new CommandTester(new OnePieceInteractionsReportCommand($this->project));
        try {
            self::assertSame(Command::SUCCESS, $tester->execute(['--format' => 'markdown', '--output' => $file]));
            self::assertStringStartsWith('Écrit', $tester->getDisplay());
            self::assertFileEquals($this->project . self::COUNTS, $file, 'make onepiece-interactions-report');
            $tester->execute(['--format' => 'markdown', '--output' => $file]);
            self::assertStringStartsWith('Inchangé', $tester->getDisplay());
        } finally {
            @unlink($file);
        }
    }

    /**
     * @param array<string, string> $options
     *
     * @return array<string, mixed>
     */
    private function json(array $options): array
    {
        self::assertTrue(OnePieceTrackedDecks::artifactsOnDisk(), 'make onepiece-ast-generate, onepiece-index-build');
        $tester = new CommandTester(new OnePieceInteractionsReportCommand($this->project));
        self::assertSame(Command::SUCCESS, $tester->execute(['--format' => 'json', ...$options]));
        $decoded = json_decode($tester->getDisplay(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }
}
