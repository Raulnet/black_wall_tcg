<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Journal;

use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalEntry;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalKey;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalText;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;

/**
 * One-piece E5/4.7 — the sentence of a journal line: its template filled, a hole left open throws, a kind of fact
 * without a template is served `text: null`. On the real pool, through Symfony's ICU formatter.
 */
final class JournalTextTest extends TestCase
{
    private const string POOL = __DIR__
        . '/../../../../../../src/Plugin/OnePieceCardGame/Resources/translations/onepiece_journal+intl-icu.%s.yaml';

    public function test_a_line_is_its_template_filled_in_the_language_of_the_translator(): void
    {
        $entry = JournalEntry::of(9, 1, 0, JournalKey::TurnStart, ['subject' => 'Player 1', 'turn' => 1]);

        self::assertSame([
            'sequence' => 9,
            'turn' => 1,
            'seat' => 0,
            'key' => 'turn.start',
            'params' => ['subject' => 'Player 1', 'turn' => 1],
            'text' => 'Player 1 start turn 1',
        ], self::text('en')->line($entry));
        self::assertSame('Player 1 commence le tour 1', self::text('fr')->text($entry));
    }

    public function test_a_hole_left_open_throws(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('setup.life has no value for count');

        self::text('en')->text(JournalEntry::of(9, 0, 1, JournalKey::Life, ['subject' => 'Player 2']));
    }

    /**
     * E5/4.21.1 — `{until}` is the label of the duration, its `{subject}` the seat it names; a line without `until` is
     * the value alone, no hole left empty; a duration the engine does not know, its identifier.
     */
    public function test_the_duration_of_a_value_is_its_label_or_nothing(): void
    {
        $line = static fn (array $until): JournalEntry => JournalEntry::of(9, 1, 0, JournalKey::EffectPower, [
            'number' => 'OP01-001', 'cardname' => 'Zoro', 'amount' => '+1000', ...$until]);

        self::assertSame('Zoro: +1000 power until the end of the turn', self::text('en')->text($line(
            ['until' => 'this_turn'],
        )));
        $next = ['until' => 'until_end_of_opponents_next_turn', 'until_subject' => 'Player 2'];
        self::assertSame('Zoro : +1000 de puissance jusqu\'à la fin du prochain tour de Player 2', self::text('fr')
            ->text($line($next)));
        $now = ['until' => 'until_end_of_opponents_next_end_phase', 'until_label' => 'this_end_phase'];
        self::assertSame('Zoro: +1000 power until the end of the End Phase', self::text('en')->text($line($now)));
        self::assertSame('Zoro: +1000 power', self::text('en')->text($line([])));
        self::assertSame('Zoro : +1000 de puissance', self::text('fr')->text($line([])));
        self::assertSame('Zoro: +1000 power while_attacking', self::text('en')->text($line(
            ['until' => 'while_attacking'],
        )));
    }

    public function test_a_kind_of_fact_without_template_is_served_without_text(): void
    {
        $entry = new JournalEntry(40, 3, 1, 'play_card', ['subject' => 'Player 2']);

        self::assertNull(self::text('en')->line($entry)['text']);
        self::assertSame('play_card', self::text('en')->line($entry)['key']);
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
