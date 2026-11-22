<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\Faq;

use App\Plugin\OnePieceCardGame\Service\Faq\FaqEntry;
use App\Plugin\OnePieceCardGame\Service\Faq\FaqTableUnreadable;
use App\Plugin\OnePieceCardGame\Service\Faq\OnePieceFaqTableReader;
use PHPUnit\Framework\TestCase;

/**
 * one-piece E4/5.4 — the FAQ table read off `pdftotext -bbox-layout` EXCERPTS of the official PDFs (no PDF, no
 * network): a row with one card, a card with several questions, a hyphen the table wraps on, the rules table and its
 * literal `<br>`, a cell that fills its row, a card name running past its column, an entry cut by a page break (its
 * label after the break, or its text), a row the PDF prints empty set aside by name, and a PDF refused by name for a
 * question without its answer.
 */
final class OnePieceFaqTableReaderTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../Fixtures/faq/';

    public function test_a_row_holds_one_card_its_name_its_question_and_its_answer_word_for_word(): void
    {
        $table = $this->read('qa_op06-cards.xhtml');

        self::assertSame('cards', $table['kind']);
        self::assertCount(8, $table['entries']);
        self::assertSame([
            'card' => 'OP06-002',
            'name' => 'Inazuma',
            'question' => 'If I use this Character with 7000 power to attack, and this Character\'s power is reduced '
                . 'to 6000 or less by the [Counter] effect of my opponent\'s Event, what happens to this Character\'s '
                . '[Banish]?',
            'answer' => 'The battle is processed without your Character having [Banish].',
            'page' => 1,
        ], $table['entries'][0]->toArray());
    }

    public function test_a_card_with_three_questions_has_three_entries_in_the_document_order(): void
    {
        $entries = array_values(array_filter(
            $this->read('qa_op06-cards.xhtml')['entries'],
            static fn (FaqEntry $entry): bool => $entry->card === 'OP06-009',
        ));

        self::assertCount(3, $entries);
        self::assertSame(['Shuraiya'], array_values(array_unique(array_map(
            static fn (FaqEntry $entry): ?string => $entry->name,
            $entries,
        ))));
        self::assertStringStartsWith('If this Character has 1 DON!! card given to it', $entries[0]->question);
        self::assertSame(
            'Yes, it does. (Please see the official website for this card\'s updated text.)',
            $entries[0]->answer,
        );
        self::assertStringEndsWith(
            'Can I then use a Counter to further increase this Character\'s power?',
            $entries[1]->question,
        );
        self::assertSame(
            'No, it does not. This Character\'s [When Attacking] effect makes its base power the same as your '
            . 'opponent\'s Leader at the time of activation (Please see the official website for this card\'s updated '
            . 'text.)',
            $entries[2]->answer,
        );
    }

    public function test_a_line_ending_on_a_hyphen_joins_the_next_without_a_space(): void
    {
        $gion = $this->read('qa_op06-cards.xhtml')['entries'][7];

        self::assertSame('OP06-044', $gion->card);
        self::assertSame(2, $gion->page);
        self::assertStringContainsString(
            'they activated "ST03-017 Love-Love Mellow" from their hand.',
            $gion->question,
        );
        self::assertStringStartsWith(
            'A card is drawn according to the effect of "ST03-017 Love-Love Mellow"',
            $gion->answer,
        );
    }

    public function test_the_rules_table_gives_a_category_and_its_literal_br_becomes_a_space(): void
    {
        $table = $this->read('qa_rules-categories.xhtml');

        self::assertSame('rules', $table['kind']);
        self::assertSame([
            [
                'category' => 'Basic Rules',
                'question' => 'Can I place my deck and reveal my Leader card in any order?',
                'answer' => 'No. After you and your opponent place your decks, you will then reveal your Leader cards '
                    . 'to each other.',
                'page' => 1,
            ],
            [
                'category' => 'Basic Rules',
                'question' => 'Are there any rules regarding the order in which Life cards are placed?',
                'answer' => 'Yes, there are. Place the card at the top of your deck so that it is at the bottom of '
                    . 'your Life cards.',
                'page' => 1,
            ],
        ], array_map(static fn (FaqEntry $entry): array => $entry->toArray(), $table['entries']));
    }

    public function test_a_cell_that_fills_its_row_is_cut_from_the_next_row_by_the_geometry_of_the_row(): void
    {
        $entries = $this->read('qa_st-01-st-04-full-row.xhtml')['entries'];

        self::assertCount(7, $entries);
        self::assertStringEndsWith('In this case, will my Character become active?', $entries[5]->question);
        self::assertStringEndsWith('so your Character cannot be set to active.', $entries[5]->answer);
        self::assertStringStartsWith(
            'My opponent\'s Character battling this Character left the field',
            $entries[6]->question,
        );
        self::assertStringEndsWith('because the Damage Step has not been resolved.', $entries[6]->answer);
        self::assertSame(['ST02-010', 'ST02-010'], [$entries[5]->card, $entries[6]->card]);
    }

    public function test_a_card_name_running_past_its_column_stays_in_the_label(): void
    {
        $entries = $this->read('qa_op01-long-name.xhtml')['entries'];

        self::assertCount(4, $entries);
        self::assertSame('Gum-Gum Fire-Fist Pistol Red Hawk', $entries[1]->name);
        self::assertSame(
            'What happens to a battle if the attacking Character is K.O.\'d by this [Counter] effect?',
            $entries[1]->question,
        );
        self::assertSame('In Two Years!! At the Sabaody Archipelago!!', $entries[3]->name);
    }

    public function test_an_entry_whose_label_falls_after_the_page_break_is_one_entry(): void
    {
        $entries = $this->read('across-pages-label-after.xhtml')['entries'];

        self::assertCount(4, $entries);
        self::assertSame(['OP06-006', 'Saga', 1], [$entries[1]->card, $entries[1]->name, $entries[1]->page]);
        self::assertStringEndsWith('at the end of that turn?', $entries[1]->question);
        self::assertSame(
            'Yes. If you have other {FILM} type Characters on your field, you must trash 1 of them.',
            $entries[1]->answer,
        );
    }

    public function test_an_entry_whose_text_runs_on_after_the_page_break_is_one_entry_in_reading_order(): void
    {
        $entries = $this->read('across-pages-text-after.xhtml')['entries'];

        self::assertCount(4, $entries);
        self::assertSame('OP06-006', $entries[1]->card);
        self::assertSame(
            'If, after activating this [When Attacking] effect, this Character leaves the field during that turn, do I '
            . 'still trash 1 of my {FILM} type Characters at the end of that turn?',
            $entries[1]->question,
        );
        self::assertSame('OP06-009', $entries[2]->card);
    }

    public function test_a_row_the_pdf_prints_empty_is_set_aside_by_name_and_its_neighbours_keep_their_text(): void
    {
        $table = $this->read('qa_op14_eb04-empty-row.xhtml');

        self::assertSame([['card' => 'EB04-038', 'name' => 'Rosinante & Law', 'page' => 2]], $table['emptyRows']);
        $cards = array_map(static fn (FaqEntry $entry): ?string => $entry->card, $table['entries']);
        self::assertNotContains('EB04-038', $cards);
        $before = $table['entries'][(int) array_search('EB04-034', $cards, true)];
        $after = $table['entries'][(int) array_search('EB04-040', $cards, true)];
        self::assertSame(['EB04-034', 'EB04-040'], [$before->card, $after->card]);
        self::assertStringEndsWith('Leader or Character cards +2000 power for this battle?', $before->question);
        self::assertSame('Yes, you can.', $before->answer);
        self::assertSame(
            'If none of my Kaido cards are on the field, can I still use this card\'s [Main] effect to rest 6 of my '
            . 'DON!! cards and 1 of my opponent\'s Characters?',
            $after->question,
        );
        self::assertSame('Yes, you can.', $after->answer);
    }

    public function test_a_question_without_its_answer_still_refuses_the_whole_pdf_by_its_page(): void
    {
        $xhtml = (string) preg_replace(
            '#<word xMin="(3[7-9]|4[0-9]|5[0-9])[0-9]\.[0-9]+" yMin="1(03\.5|15\.0)[0-9]*"[^>]*>[^<]*</word>#',
            '',
            (string) file_get_contents(self::FIXTURES . 'qa_op06-cards.xhtml'),
        );

        $this->expectException(FaqTableUnreadable::class);
        $this->expectExceptionMessage('qa_op06.pdf, page 1 : la ligne « OP06-002 Inazuma » n\'a pas de réponse');

        (new OnePieceFaqTableReader())->read($xhtml, 'qa_op06.pdf');
    }

    public function test_a_table_without_its_header_is_refused(): void
    {
        $this->expectException(FaqTableUnreadable::class);
        $this->expectExceptionMessage('aucun en-tête « Question / Answer »');

        (new OnePieceFaqTableReader())->read(
            '<doc><page width="595" height="842"><word xMin="10.0" yMin="10.0" xMax="20.0" yMax="18.0">Hello</word>'
            . '</page></doc>',
            'x.pdf',
        );
    }

    /**
     * @return array{kind: string, entries: list<FaqEntry>, emptyRows: list<array<string, string|int>>}
     */
    private function read(string $fixture): array
    {
        return (new OnePieceFaqTableReader())->read((string) file_get_contents(self::FIXTURES . $fixture), $fixture);
    }
}
