<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Deck;

use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckSection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The sections a One Piece deck list stores in `DeckCard::$section` (Règles complètes 5.1.2) — one-piece E2/1.2.
 *
 * The expectations come through providers: written inline against the enum, PHPStan proves them from the types and
 * refuses the assertion as always true, which is exactly why a stored value needs a test that does not read its type.
 */
final class OnePieceDeckSectionTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function sections(): iterable
    {
        yield 'leader' => ['leader', 'Leader'];
        yield 'main' => ['main', 'Deck'];
    }

    #[DataProvider('sections')]
    public function testEachStoredValueIsLabelledAsTheRulesNameIt(string $value, string $label): void
    {
        self::assertSame($label, OnePieceDeckSection::from($value)->label());
    }

    public function testThereAreExactlyTwoSections(): void
    {
        self::assertCount(iterator_count(self::sections()), OnePieceDeckSection::cases());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function notASection(): iterable
    {
        // ⚖️ E2-2 (ADR 0193): the DON!! deck is a fact of the game, not a composed section.
        yield 'the DON!! deck' => ['don'];
        yield 'a Riftbound section' => ['runes'];
    }

    #[DataProvider('notASection')]
    public function testNoOtherValueIsASection(string $value): void
    {
        self::assertNull(OnePieceDeckSection::tryFrom($value));
    }

    /**
     * The size is read against the rulebook the plugin serves, not restated: 5.1.2 printing another number would turn
     * this red, where `assertSame(10, …)` would only repeat the constant.
     */
    public function testTheDonDeckSizeIsTheOneRule512Prints(): void
    {
        $rulebook = (string) file_get_contents(
            dirname(__DIR__, 4) . '/src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR.md',
        );
        self::assertSame(1, preg_match('/^5\.1\.2\. (.+)$/m', $rulebook, $rule));
        self::assertStringContainsString(
            sprintf("d'un deck DON!! de %d cartes", OnePieceDeckSection::DON_DECK_SIZE),
            $rule[1],
        );
    }
}
