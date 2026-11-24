<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Journal;

use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalCardNames;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalEntry;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalKey;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalText;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;

/**
 * One-piece E5/4.10 — the hole `{cardname}`: the English name in English, the French name in French, the other when
 * one is missing; and the line `main.give_don` filled in the two languages of the real pool.
 */
final class JournalCardNamesTest extends TestCase
{
    private const string POOL = __DIR__
        . '/../../../../../../src/Plugin/OnePieceCardGame/Resources/translations/onepiece_journal+intl-icu.%s.yaml';

    public function test_the_name_is_the_one_of_the_language_served_else_the_other(): void
    {
        self::assertSame('Portgas.D.Ace', JournalCardNames::pick('Portgas D. Ace', 'Portgas.D.Ace', 'en'));
        self::assertSame('Portgas D. Ace', JournalCardNames::pick('Portgas D. Ace', 'Portgas.D.Ace', 'fr'));
        self::assertSame('Portgas D. Ace', JournalCardNames::pick('Portgas D. Ace', null, 'en'));
        self::assertSame('Portgas.D.Ace', JournalCardNames::pick(null, 'Portgas.D.Ace', 'fr'));
        self::assertSame('Portgas.D.Ace', JournalCardNames::pick('', 'Portgas.D.Ace', 'fr_FR'));
        self::assertNull(JournalCardNames::pick(null, null, 'en'));
    }

    public function test_the_line_of_a_gift_reads_in_both_languages(): void
    {
        $params = ['subject' => 'Player 1', 'count' => 2, 'number' => 'OP16-001'];
        $english = JournalEntry::of(40, 3, 0, JournalKey::MainGiveDon, [...$params, 'cardname' => 'Portgas.D.Ace']);
        $french = JournalEntry::of(40, 3, 0, JournalKey::MainGiveDon, [...$params, 'cardname' => 'Portgas D. Ace']);

        self::assertSame('Player 1 give 2 DON!! to Portgas.D.Ace', self::text('en')->text($english));
        self::assertSame('Player 1 donne 2 DON!! à Portgas D. Ace', self::text('fr')->text($french));
    }

    public function test_a_line_without_its_name_throws(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('main.give_don has no value for cardname');

        $params = ['subject' => 'Player 1', 'count' => 2, 'number' => 'OP16-001'];
        self::text('en')->text(JournalEntry::of(40, 3, 0, JournalKey::MainGiveDon, $params));
    }

    private static function text(string $locale): JournalText
    {
        $translator = new Translator($locale);
        $translator->addLoader('yaml', new YamlFileLoader());
        foreach (['en', 'fr'] as $one) {
            $translator->addResource('yaml', sprintf(self::POOL, $one), $one, JournalText::DOMAIN . '+intl-icu');
        }

        return new JournalText($translator);
    }
}
