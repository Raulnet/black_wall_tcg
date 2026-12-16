<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Card;

use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\Characteristics;
use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;
use App\Plugin\CyberpunkTCG\Game\Card\Trigger;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeckReader;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** What a turn reads of a card, served by the tracked corpus — cyberpunk E8/2.5, without a database. */
final class CorpusCharacteristicsTest extends TestCase
{
    public function test_every_card_of_the_eight_lists_has_its_characteristics(): void
    {
        $corpus = Corpus::cards();
        $reader = new GameDeckReader($corpus->corpus());
        $seen = [];
        foreach (Corpus::lists() as $file) {
            $deck = $reader->read(Corpus::list($file));
            foreach ([...$deck->legends, ...$deck->main] as $card) {
                $read = $corpus->characteristics($card->slug);
                self::assertSame($card->type, $read->type->value, $card->slug);
                $seen[$card->slug] = true;
            }
        }

        self::assertCount(9, Corpus::lists());
        self::assertGreaterThan(50, \count($seen));
    }

    public function test_every_card_of_the_corpus_is_read_from_its_card_fields(): void
    {
        $decoded = json_decode((string) file_get_contents(Corpus::CORPUS), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        self::assertIsArray($decoded['cards']);
        $corpus = TrackedPrintedCorpus::fromArray($decoded);
        $cards = Corpus::cards();

        foreach ($decoded['cards'] as $entry) {
            self::assertIsArray($entry);
            $slug = (string) $entry['slug'];
            $printed = $corpus->printed($slug);
            self::assertSame(
                [$entry['card_type'], $entry['cost'], $entry['is_eddiable'], $entry['power']],
                [$printed->type->value, $printed->cost, $printed->sellTag, $printed->power],
                $slug,
            );
            self::assertSame([false, false, false, []], [$printed->effectText, $printed->call, $printed->play,
                $printed->triggers], 'E8/1.6: the corpus reads nothing of the text');
            $read = $cards->characteristics($slug);
            self::assertSame(
                [$printed->type, $printed->cost, $printed->sellTag, $printed->power],
                [$read->type, $read->cost, $read->sellTag, $read->power],
                $slug,
            );
            $text = '' !== trim((string) $entry['official_rules_text_en']);
            $ability = !\in_array($slug, AbilityCharacteristicsTest::WITHOUT_ABILITY, true);
            self::assertSame($text && $ability, $read->effectText, $slug);
        }
    }

    /** E8/2.7 — 11.14.1.4, 11.22.1: the 8 Legends of the corpus that print {CALL}, and none else. */
    public function test_a_call_effect_is_read_from_the_term_the_card_prints(): void
    {
        $corpus = Corpus::cards();
        $decoded = json_decode((string) file_get_contents(Corpus::CORPUS), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        $calls = [];
        foreach ((array) $decoded['cards'] as $entry) {
            $slug = (string) ((array) $entry)['slug'];
            if ($corpus->characteristics($slug)->call) {
                $calls[] = $slug;
            }
        }

        self::assertCount(8, $calls);
        self::assertContains('padre-man-of-the-cross', $calls);
        self::assertNotContains('alt-cunningham-soulkiller-architect', $calls, 'a text without {CALL}');
        foreach ($calls as $slug) {
            self::assertSame(CardType::Legend, $corpus->characteristics($slug)->type, $slug);
        }
    }

    /** E8/2.8: the {PLAY} trigger (11.24.1), read from the term — 26 Units and one Legend of the corpus. */
    public function test_a_play_trigger_is_read_from_the_term_the_card_prints(): void
    {
        $corpus = Corpus::cards();
        $decoded = json_decode((string) file_get_contents(Corpus::CORPUS), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        $types = [];
        foreach ((array) $decoded['cards'] as $entry) {
            $read = $corpus->characteristics((string) ((array) $entry)['slug']);
            if ($read->play) {
                $types[] = $read->type->value;
                self::assertTrue($read->effectText);
            }
        }

        $counts = array_count_values($types);
        ksort($counts);
        self::assertSame(['Legend' => 1, 'Unit' => 26], $counts);
        self::assertTrue($corpus->characteristics('adam-smasher-ender-of-legends')->play);
        self::assertFalse($corpus->characteristics('all-is-lost')->play, 'a Program resolves its text, not a {PLAY}');
    }

    /**
     * E8/2.9: the triggers an attack reaches — {ATTACK} 13, {DEFEATED} 7, « this Unit wins a fight » 2, « loses a
     * fight » 1, « this Unit steals » 4 —, read on what the card says of itself only.
     */
    public function test_the_triggers_of_an_attack_are_read_from_the_text_the_card_prints(): void
    {
        $corpus = Corpus::cards();
        $decoded = json_decode((string) file_get_contents(Corpus::CORPUS), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        $counts = array_fill_keys(array_map(static fn (Trigger $one): string => $one->value, Trigger::cases()), 0);
        foreach ((array) $decoded['cards'] as $entry) {
            foreach ($corpus->characteristics((string) ((array) $entry)['slug'])->triggers as $trigger) {
                ++$counts[$trigger->value];
            }
        }

        self::assertSame(
            ['attack' => 13, 'defeated' => 7, 'fight_won' => 2, 'fight_lost' => 1, 'steals' => 1, 'steals_a_gig' => 3],
            $counts,
        );
        self::assertTrue($corpus->characteristics('kiroshi-optics')->prints(Trigger::Attack), 'a Gear\'s {ATTACK}');
        self::assertSame(
            [Trigger::FightWon],
            $corpus->characteristics('johnny-silverhand-never-stop-fighting')->triggers,
            '« wins all fights » is static, not a trigger',
        );
        self::assertSame([], $corpus->characteristics('6th-street-recruits')->triggers, '« a friendly Unit steals »');
    }

    public function test_a_legend_of_null_cost_has_a_null_cost_and_no_power(): void
    {
        $alt = Corpus::cards()->characteristics('alt-cunningham-soulkiller-architect');

        self::assertSame([CardType::Legend, null, true, null, true], self::row($alt));
        self::assertSame(
            [CardType::Legend, 5, true, 6, true],
            self::row(Corpus::cards()->characteristics('v-streetkid')),
            'a Legend of numeric cost prints a power, for {Go Solo} and 4.5',
        );
    }

    public function test_a_gear_of_power_zero_and_a_program_without_power(): void
    {
        $corpus = Corpus::cards();

        self::assertSame([CardType::Gear, 1, true, 0, true], self::row($corpus->characteristics('mandibular-upgrade')));
        $program = $corpus->characteristics('all-is-lost');
        self::assertSame([CardType::Program, true, null], [$program->type, $program->sellTag, $program->power]);
    }

    public function test_a_card_without_sell_tag_and_the_one_unit_with_one(): void
    {
        $corpus = Corpus::cards();

        self::assertFalse($corpus->characteristics('6th-street-recruits')->sellTag);
        self::assertFalse($corpus->characteristics('rebecca-having-a-moment')->sellTag, '27 Legends of 29 (5.7.2.2)');
        self::assertTrue($corpus->characteristics('mt0d12-flathead')->sellTag);
    }

    public function test_a_card_that_prints_no_text_has_no_effect_to_skip(): void
    {
        $corpus = Corpus::cards();

        self::assertFalse($corpus->characteristics('guts-rebecca-s-carnage')->effectText);
        self::assertFalse($corpus->characteristics('david-martinez-built-different')->effectText);
        self::assertTrue($corpus->characteristics('gorilla-arms')->effectText);
    }

    public function test_a_legend_is_a_unit_on_the_field_only(): void
    {
        $corpus = Corpus::cards();
        $legend = $corpus->characteristics('v-streetkid');
        $gear = $corpus->characteristics('gorilla-arms');

        self::assertTrue($legend->isUnitIn(ZoneKind::Field));
        self::assertFalse($legend->isUnitIn(ZoneKind::Legends));
        self::assertTrue($corpus->characteristics('6th-street-recruits')->isUnitIn(ZoneKind::Hand));
        self::assertFalse($gear->isUnitIn(ZoneKind::Field));
    }

    public function test_an_unknown_card_throws_with_its_key(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('no-such-card');
        Corpus::cards()->characteristics('no-such-card');
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function undescribed(): iterable
    {
        yield 'a fifth type' => [['card_type' => 'Token', 'cost' => 1, 'power' => 1], '4.1'];
        yield 'a Unit of null cost' => [['card_type' => 'Unit', 'cost' => null, 'power' => 2], '3.11.2'];
        yield 'a Gear without power' => [['card_type' => 'Gear', 'cost' => 2, 'power' => null], '3.17.3.2'];
        yield 'a Unit without power' => [['card_type' => 'Unit', 'cost' => 2, 'power' => null], '3.17.2'];
        yield 'a negative cost' => [['card_type' => 'Unit', 'cost' => -1, 'power' => 2], 'not negative'];
    }

    /** @param array<string, mixed> $fields */
    #[DataProvider('undescribed')]
    public function test_a_card_the_corpus_cannot_describe_loads_and_throws_when_read(array $fields, string $why): void
    {
        $corpus = TrackedPrintedCorpus::fromArray(['cards' => [['slug' => 'odd', 'name' => 'Odd', ...$fields]]]);
        self::assertSame('Odd', $corpus->card('odd')->name);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/the card odd: .*' . preg_quote($why, '/') . '/');
        $corpus->printed('odd');
    }

    public function test_a_corpus_built_without_characteristics_names_the_card(): void
    {
        $corpus = new TrackedPrintedCorpus([]);

        $this->expectExceptionMessage('No characteristics of the card s0-m1');
        $corpus->printed('s0-m1');
    }

    /** @return array{CardType, ?int, bool, ?int, bool} */
    private static function row(Characteristics $read): array
    {
        return [$read->type, $read->cost, $read->sellTag, $read->power, $read->effectText];
    }
}
