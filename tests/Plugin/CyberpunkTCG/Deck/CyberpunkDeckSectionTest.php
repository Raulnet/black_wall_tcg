<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The sections a Cyberpunk deck stores in `DeckCard::$section` (rules 7.3, 1.7.1, ADR 0563) and the reference deck
 * that the list format was read from — cyberpunk E4/1.1.
 *
 * The expectations come through providers: written inline against the enum, PHPStan proves them from the types and
 * refuses the assertion as always true. The reference deck is read here only to pin that it is tracked and speaks the
 * vocabulary; reading a list is the parser's job (E4/2.1).
 */
final class CyberpunkDeckSectionTest extends TestCase
{
    private const DECK = '/src/Plugin/CyberpunkTCG/Resources/Decks/gig_control_ggy.txt';

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function sections(): iterable
    {
        yield 'legends' => ['legends', 'Legends'];
        yield 'main' => ['main', 'Main deck'];
        yield 'sideboard' => ['sideboard', 'Sideboard'];
    }

    #[DataProvider('sections')]
    public function testEachStoredValueHasItsLabel(string $value, string $label): void
    {
        self::assertSame($label, CyberpunkDeckSection::from($value)->label());
    }

    public function testThereAreExactlyThreeSections(): void
    {
        self::assertCount(iterator_count(self::sections()), CyberpunkDeckSection::cases());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function notASection(): iterable
    {
        // The three main-deck headings are a presentation, not sections.
        yield 'units' => ['units'];
        yield 'gears' => ['gears'];
        yield 'programs' => ['programs'];
        // ADR 0563: the six dice are not part of the deck.
        yield 'the dice' => ['dice'];
        yield 'a One Piece section' => ['leader'];
    }

    #[DataProvider('notASection')]
    public function testNoOtherValueIsASection(string $value): void
    {
        self::assertNull(CyberpunkDeckSection::tryFrom($value));
    }

    public function testEveryHeadingOpensExactlyOneSection(): void
    {
        $headings = array_merge(...array_map(
            static fn (CyberpunkDeckSection $section): array => $section->headings(),
            CyberpunkDeckSection::cases(),
        ));

        self::assertSame(['Legends', 'Units', 'Gears', 'Programs', 'Sideboard'], $headings);
    }

    /**
     * The reference deck is in the repository, titled, and every heading it prints belongs to the vocabulary.
     */
    public function testTheReferenceDeckIsTrackedAndSpeaksTheVocabulary(): void
    {
        $lines = $this->referenceDeck();
        self::assertSame('# gig control GGY', $lines[0]);

        $known = array_merge(...array_map(
            static fn (CyberpunkDeckSection $section): array => $section->headings(),
            CyberpunkDeckSection::cases(),
        ));
        $printed = [];
        foreach ($lines as $line) {
            if (1 === preg_match('#^// (\w+) \((\d+)\)$#', $line, $match)) {
                $printed[$match[1]] = (int) $match[2];
            }
        }

        self::assertSame(['Legends' => 3, 'Units' => 15, 'Gears' => 12, 'Programs' => 13], $printed);
        self::assertSame([], array_diff(array_keys($printed), $known));
    }

    /**
     * Its Legends count is the one rule 7.3 prints, read in the served rulebook rather than restated.
     */
    public function testItsLegendsCountIsTheOneRule73Prints(): void
    {
        $rulebook = (string) file_get_contents(
            dirname(__DIR__, 4) . '/src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md',
        );
        self::assertSame(1, preg_match('/^7\.3 (.+)$/m', $rulebook, $rule));
        self::assertContains('// Legends (3)', $this->referenceDeck());
        self::assertStringContainsString('contains 3 Legend cards', $rule[1]);
    }

    /**
     * Every card line names a card of the tracked corpus by its displayed name (`Name: Subtitle`) — a deck carries
     * the card, never a printing (ADR 0563).
     */
    public function testEveryLineNamesACardOfTheCorpus(): void
    {
        /** @var array{cards: list<array{display_name: string}>} $corpus */
        $corpus = json_decode(
            (string) file_get_contents(dirname(__DIR__, 4) . '/src/Plugin/CyberpunkTCG/Cards/cards.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        $names = array_column($corpus['cards'], 'display_name');

        $unknown = [];
        foreach ($this->referenceDeck() as $line) {
            if (1 === preg_match('/^(\d+) (.+)$/', $line, $match) && !in_array($match[2], $names, true)) {
                $unknown[] = $match[2];
            }
        }

        self::assertSame([], $unknown);
    }

    /**
     * @return list<string>
     */
    private function referenceDeck(): array
    {
        $path = dirname(__DIR__, 4) . self::DECK;
        self::assertFileExists($path);

        return array_values(array_filter(
            array_map('trim', explode("\n", (string) file_get_contents($path))),
            static fn (string $line): bool => '' !== $line,
        ));
    }
}
