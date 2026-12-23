<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Scenario;

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCapabilities;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCoverage;
use App\Plugin\CyberpunkTCG\Native\Scenario\ScenarioExport;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

/**
 * The tracked cases of `native/cyberpunk/tests/scenarios/` (cyberpunk E12/2.9): each plays to the byte in the PHP
 * engine from what it says alone; the books are those the cases name, and the register counts them.
 */
final class TrackedScenariosTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../../../../';
    private const string DIRECTORY = self::ROOT . ScenarioExport::DIRECTORY;

    public function test_every_case_plays_to_the_byte_from_what_it_says_alone(): void
    {
        $corpus = AbilityCharacteristics::inPlugin(self::ROOT . 'src/Plugin/CyberpunkTCG');
        $books = array_map(static fn (array $book): BookCards => new BookCards($book), self::books());
        $differ = [];
        foreach (self::cases() as $path => $case) {
            $cards = match ($case['cards']) {
                null => $corpus,
                false => null,
                default => $books[$case['cards']],
            };
            $abilities = $cards instanceof BookCards ? $cards->abilities : $cards?->abilities();
            $differs = (new ScenarioReplay($case, $cards, $abilities))->differs();
            if (null !== $differs) {
                $differ[$path] = $differs;
            }
        }

        self::assertSame([], $differ);
    }

    public function test_the_verdicts_of_a_book_are_those_of_its_cardast(): void
    {
        $coverage = new EngineCoverage(EngineCapabilities::declared());
        foreach (self::books() as $name => $book) {
            $abilities = (new BookCards($book))->abilities;
            foreach ($book['cards'] as $card) {
                $slug = $card['printed']['slug'];
                $lines = null === $card['ast'] ? [] : ($abilities?->abilities($slug)->lines ?? []);
                $verdicts = array_map(static fn ($line): array => $coverage->verdict($line)->toArray(), $lines);

                self::assertSame($verdicts, $card['verdicts'], $name . ' : ' . $slug);
            }
        }
    }

    public function test_the_books_are_those_the_cases_name_and_the_register_counts_them(): void
    {
        $named = [];
        $cases = [];
        foreach (self::cases() as $case) {
            $named[] = $case['cards'];
            $method = (string) preg_replace('/( \[.+\])?#\d+$/', '', $case['name']);
            $cases[$method] = ($cases[$method] ?? 0) + 1;
        }
        $named = array_unique(array_filter($named, is_string(...)));
        sort($named);
        $register = self::read(self::ROOT . ScenarioExport::REGISTER);
        $exported = array_column(array_filter(
            $register['methods'],
            static fn (array $method): bool => isset($method['cases']),
        ), 'cases', 'method');
        ksort($exported);
        ksort($cases);

        self::assertSame(array_keys(self::books()), $named);
        self::assertSame($exported, $cases);
        self::assertSame($register['total']['methods'], \count($register['methods']));
    }

    /** @return iterable<string, array<string, mixed>> */
    private static function cases(): iterable
    {
        foreach ((new Finder())->files()->in(self::DIRECTORY)->exclude('books')->sortByName() as $file) {
            yield $file->getRelativePathname() => self::read($file->getPathname());
        }
    }

    /** @return array<string, array<string, mixed>> by name */
    private static function books(): array
    {
        $books = [];
        foreach (glob(self::DIRECTORY . '/books/*.json') ?: [] as $path) {
            $books[basename($path, '.json')] = self::read($path);
        }
        ksort($books, \SORT_STRING);

        return $books;
    }

    /** @return array<string, mixed> */
    private static function read(string $path): array
    {
        return json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
    }
}
