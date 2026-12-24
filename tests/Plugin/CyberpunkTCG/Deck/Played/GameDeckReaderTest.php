<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Played;

use App\Plugin\CyberpunkTCG\Deck\Played\DeckFault;
use App\Plugin\CyberpunkTCG\Deck\Played\DeckRefused;
use App\Plugin\CyberpunkTCG\Deck\Played\GameDeckReader;
use App\Plugin\CyberpunkTCG\Deck\Played\PrintedCard;
use App\Tests\Plugin\CyberpunkTCG\Support\CyberpunkRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A deck list read for a game — cyberpunk E8/2.2: the nine lists of `Resources/Decks/` are read, and a list built to
 * break one rule of 7.3 is refused with that rule and its lines. The reference list is `gig_control_ggy.txt`: its title
 * on line 1, its Legends on lines 4 to 6, `3 Corpo Security` on line 9, 40 main-deck cards.
 */
final class GameDeckReaderTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function lists(): iterable
    {
        foreach (CyberpunkRepository::lists() as $file) {
            yield $file => [$file];
        }
    }

    #[DataProvider('lists')]
    public function test_each_list_of_the_repository_is_read_in_its_two_parts(string $file): void
    {
        $deck = (new GameDeckReader(CyberpunkRepository::tracked()))->read(CyberpunkRepository::list($file));

        self::assertCount(3, $deck->legends);
        self::assertTrue(array_reduce($deck->legends, static fn (bool $all, PrintedCard $c): bool => $all
            && $c->isLegend(), true));
        self::assertGreaterThanOrEqual(40, \count($deck->main));
        self::assertLessThanOrEqual(50, \count($deck->main));
        self::assertSame([], array_filter($deck->main, static fn (PrintedCard $c): bool => $c->isLegend()));
    }

    public function test_the_reference_deck_keeps_the_order_of_its_list_one_entry_per_copy(): void
    {
        $deck = (new GameDeckReader(CyberpunkRepository::tracked()))->read(CyberpunkRepository::list('gig_control_ggy.txt'));

        self::assertSame('gig control GGY', $deck->title);
        self::assertSame(
            [
                'hanako-arasaka-daughter-of-the-emperor',
                'kerry-eurodyne-axe-attitude-audience',
                'padre-man-of-the-cross',
            ],
            array_map(static fn (PrintedCard $c): string => $c->slug, $deck->legends),
        );
        self::assertCount(40, $deck->main);
        self::assertSame(['Corpo Security', 'Corpo Security', 'Corpo Security', 'Augmented Negotiators'], array_map(
            static fn (PrintedCard $c): string => $c->displayName(),
            \array_slice($deck->main, 0, 4),
        ));
    }

    public function test_the_sideboard_counts_its_copies_and_enters_no_game(): void
    {
        $text = CyberpunkRepository::list('gig_control_ggy.txt') . "\n// Sideboard (1)\n1 Take Control\n";
        $deck = (new GameDeckReader(CyberpunkRepository::tracked()))->read($text);

        self::assertCount(40, $deck->main, 'ADR 0664: no side deck, none of its copies is played');
    }

    public function test_three_copies_in_the_main_deck_and_one_in_the_sideboard_are_refused_by_7_3_3(): void
    {
        $text = CyberpunkRepository::list('gig_control_ggy.txt') . "\n// Sideboard (1)\n1 Corpo Security\n";
        $refused = self::refusal($text);

        self::assertSame(['7.3.3'], $refused->rules(), 'ADR 0676: the main deck and the sideboard together');
        self::assertSame([9, 30], $refused->faults[0]->lines);
    }

    public function test_three_copies_split_between_the_main_deck_and_the_sideboard_are_read(): void
    {
        $text = CyberpunkRepository::list('gig_control_ggy.txt') . "\n// Sideboard (1)\n1 Corpo Security\n";
        $text = self::replace(26, '3 Take Control', self::replace(9, '2 Corpo Security', $text));
        $deck = (new GameDeckReader(CyberpunkRepository::tracked()))->read($text);

        self::assertCount(40, $deck->main);
    }

    public function test_a_sideboard_name_no_card_carries_is_refused_with_its_line(): void
    {
        $text = CyberpunkRepository::list('gig_control_ggy.txt') . "\n// Sideboard (4)\n4 No Such Card\n";
        $refused = self::refusal($text);

        self::assertSame([], $refused->rules());
        self::assertSame('unknown_card', $refused->faults[0]->code);
        self::assertSame([30], $refused->faults[0]->lines);
    }

    public function test_two_legends_of_one_name_are_refused_by_7_3_1(): void
    {
        $text = self::replace(5, '1 V: Corporate Exile', self::replace(6, '1 V: Streetkid'));

        self::assertSame([5, 6], self::fault($text, '7.3.1')->lines);
    }

    public function test_thirty_nine_cards_are_refused_by_7_3_2(): void
    {
        $fault = self::fault(self::replace(9, '2 Corpo Security'), '7.3.2');

        self::assertSame('main_size', $fault->code);
        self::assertContains(9, $fault->lines);
    }

    public function test_four_copies_are_refused_by_7_3_3_and_by_it_alone(): void
    {
        $refused = self::refusal(self::replace(9, '4 Corpo Security'));

        self::assertSame(['7.3.3'], $refused->rules());
        self::assertSame([9], $refused->faults[0]->lines);
    }

    public function test_two_lines_of_one_card_add_up_to_four_copies(): void
    {
        $text = CyberpunkRepository::list('gig_control_ggy.txt') . "// Units\n1 Corpo Security\n";

        self::assertSame([9, 29], self::fault($text, '7.3.3')->lines);
    }

    public function test_the_two_parts_are_sorted_by_type_under_7_3(): void
    {
        $text = self::replace(6, '1 Corpo Security', self::replace(9, '3 Padre: Man of the Cross'));
        $codes = array_map(static fn (DeckFault $f): string => $f->code, self::refusal($text)->faults);

        self::assertSame(['not_a_legend', 'legend_in_main'], array_values(array_intersect($codes, [
            'legend_count', 'not_a_legend', 'legend_in_main',
        ])));
    }

    public function test_two_legends_are_refused_by_7_3(): void
    {
        $fault = self::fault(self::replace(6, ''), '7.3');

        self::assertSame(['legend_count', [4, 5]], [$fault->code, $fault->lines]);
    }

    public function test_a_card_over_the_ram_limit_of_its_colour_is_refused_by_7_3_4(): void
    {
        $refused = self::refusal(self::replace(4, '1 V: Streetkid'));

        self::assertContains('7.3.4', $refused->rules());
    }

    public function test_a_card_without_ram_is_refused_wherever_it_is(): void
    {
        $faults = self::refusal(self::replace(6, '1 Rebecca: Having a Moment'))->faults;
        $noRam = array_values(array_filter($faults, static fn (DeckFault $f): bool => 'no_ram' === $f->code));

        self::assertCount(1, $noRam);
        self::assertSame(['7.3.4', [6]], [$noRam[0]->rule, $noRam[0]->lines]);
    }

    public function test_a_name_no_card_carries_is_refused_with_its_line_and_no_rule(): void
    {
        $refused = self::refusal(self::replace(9, '3 Corpo Securities'));

        self::assertSame([], $refused->rules());
        self::assertSame(['unknown_card', [9]], [$refused->faults[0]->code, $refused->faults[0]->lines]);
        self::assertStringContainsString('Corpo Securities', $refused->getMessage());
    }

    public function test_a_line_the_parser_refuses_refuses_the_list(): void
    {
        $refused = self::refusal(self::replace(9, 'x Corpo Security'));

        self::assertSame(['missing_quantity', [9]], [$refused->faults[0]->code, $refused->faults[0]->lines]);
        self::assertNull(self::refusal("// Legends\n1 Padre: Man of the Cross\n")->title);
    }

    private static function replace(int $number, string $line, ?string $text = null): string
    {
        $lines = explode("\n", $text ?? CyberpunkRepository::list('gig_control_ggy.txt'));
        $lines[$number - 1] = $line;

        return implode("\n", $lines);
    }

    private static function refusal(string $text): DeckRefused
    {
        try {
            (new GameDeckReader(CyberpunkRepository::tracked()))->read($text);
        } catch (DeckRefused $refused) {
            return $refused;
        }
        self::fail('The list was read.');
    }

    private static function fault(string $text, string $rule): DeckFault
    {
        foreach (self::refusal($text)->faults as $fault) {
            if ($fault->rule === $rule) {
                return $fault;
            }
        }
        self::fail(sprintf('No fault cites %s.', $rule));
    }
}
