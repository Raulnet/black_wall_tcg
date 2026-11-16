<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Query;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;
use App\Plugin\OnePieceCardGame\Query\OnePieceKeywordDictionary;
use PHPUnit\Framework\TestCase;

/**
 * The two labels of a keyword (one-piece E1/5.1.4, ADR 0201): as a CARD prints it, in that card's language with the
 * French form as fallback; and as a CRITERION names it, the reference form with the English one beside it.
 */
final class OnePieceKeywordDictionaryTest extends TestCase
{
    private const DICTIONARY = __DIR__ . '/../../../../src/Plugin/OnePieceCardGame/Resources/Dictionary/keywords.json';

    private OnePieceKeywordDictionary $dictionary;

    protected function setUp(): void
    {
        $this->dictionary = new OnePieceKeywordDictionary(self::DICTIONARY);
    }

    public function test_a_card_prints_a_keyword_in_its_own_language(): void
    {
        self::assertSame('[Your Turn]', $this->dictionary->printedIn('your_turn', OnePieceCardLanguage::English));
        self::assertSame('[Votre tour]', $this->dictionary->printedIn('your_turn', OnePieceCardLanguage::French));
        self::assertSame(
            [['id' => 'blocker', 'printed' => '[Blocker]'], ['id' => 'rush', 'printed' => '[Rush]']],
            $this->dictionary->carriedBy(['blocker', 'rush'], OnePieceCardLanguage::English),
        );
    }

    /**
     * `[Fin du tour adverse]` has no recorded English form (`english: null`): an English card shows the French one.
     * It was `[Imblocable]` until `keywords.json` 1.2 (one-piece E4/1.3) gave it its English form `[Unblockable]`.
     */
    public function test_a_keyword_without_an_english_form_falls_back_on_the_french_one(): void
    {
        $id = 'end_of_opponents_turn';
        self::assertNull($this->dictionary->entries()[$id]['english']);
        self::assertSame('[Fin du tour adverse]', $this->dictionary->printedIn($id, OnePieceCardLanguage::English));
        self::assertSame('[Fin du tour adverse]', $this->dictionary->criterion($id));
        self::assertSame('[Imblocable] · [Unblockable]', $this->dictionary->criterion('unblockable'));
    }

    public function test_an_unknown_id_is_shown_as_itself(): void
    {
        self::assertSame('nope', $this->dictionary->printedIn('nope', OnePieceCardLanguage::English));
        self::assertSame('nope', $this->dictionary->criterion('nope'));
    }

    public function test_a_criterion_is_the_reference_form_then_the_english_one(): void
    {
        self::assertSame('[Bloqueur] · [Blocker]', $this->dictionary->criterion('blocker'));
        self::assertSame('KO · K.O.', $this->dictionary->criterion('ko'));
    }
}
