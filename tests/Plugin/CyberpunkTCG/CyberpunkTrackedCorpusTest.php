<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG;

use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardRow;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCorpusBuilder;
use PHPUnit\Framework\TestCase;

/**
 * The TRACKED corpus as the harvest of 2026-12-02 wrote it (cyberpunk E1/1.1): a new harvest that moves these counts
 * is a result to publish, not a defect — the test says what it pins so the diff is read, not silenced.
 */
final class CyberpunkTrackedCorpusTest extends TestCase
{
    public function test_the_corpus_carries_every_printing_of_every_card(): void
    {
        $corpus = $this->corpus();
        $languages = [];
        $sets = [];
        foreach ($corpus['cards'] as $card) {
            self::assertNotSame([], $card['printings'], $card['external_id']);
            foreach ($card['printings'] as $printing) {
                $languages[$printing['language']] = ($languages[$printing['language']] ?? 0) + 1;
                $sets[$printing['set']['code']] = true;
                self::assertSame($printing['id'] . '.webp', $printing['image']);
            }
        }
        ksort($languages);

        self::assertSame(154, $corpus['total']);
        self::assertSame(867, $corpus['printings']);
        self::assertSame(['en' => 596, 'fr' => 271], $languages);
        self::assertCount(24, $sets);
    }

    /**
     * One default printing per card (cyberpunk E1/1.2, ADR 0509): the first of its printings, English, its number the
     * card's `print_number` — the survey found no exception on the 154 cards.
     */
    public function test_every_card_has_one_default_printing_first_and_english(): void
    {
        /** @var list<array{print_number: string, printing_id: string, printings: list<array{id: string,
         *     collector_number: string, language: string, is_default: bool}>}> $cards */
        $cards = $this->corpus()['cards'];
        $defaults = 0;
        foreach ($cards as $card) {
            $flags = array_column($card['printings'], 'is_default');
            self::assertSame(1, array_sum($flags));
            self::assertTrue($card['printings'][0]['is_default']);
            self::assertSame($card['printing_id'], $card['printings'][0]['id']);
            self::assertSame($card['print_number'], $card['printings'][0]['collector_number']);
            self::assertSame('en', $card['printings'][0]['language']);
            $defaults += array_sum($flags);
        }

        self::assertSame(154, $defaults);
    }

    /**
     * `originId` = the Set's code, `-`, the collection number (ADR 0510), as the importer composes it: unique on the
     * 867 printings, and UNAMBIGUOUS — a Set code may carry a `-` (`welcometonightcityretail-fr`), a number never
     * does, so the string splits back on its last `-` into the printing's own Set and number. The number alone is
     * not unique: 349 for 867 printings (cyberpunk E1/1.2's survey).
     */
    public function test_the_origin_id_is_unique_and_splits_back_into_its_set_and_number(): void
    {
        $origins = [];
        $numbers = [];
        foreach ($this->corpus()['cards'] as $card) {
            foreach ($card['printings'] as $printing) {
                $row = CyberpunkCardRow::from($card, $printing);
                $number = (string) $row->characteristics['collectorNumber'];
                self::assertStringNotContainsString(CyberpunkCardRow::ORIGIN_SEPARATOR, $number);
                $cut = (int) strrpos($row->originId, CyberpunkCardRow::ORIGIN_SEPARATOR);
                self::assertSame($printing['set']['code'], substr($row->originId, 0, $cut));
                self::assertSame($number, substr($row->originId, $cut + 1));
                $origins[$row->originId] = true;
                $numbers[$number] = true;
            }
        }

        self::assertCount(867, $origins);
        self::assertCount(349, $numbers);
    }

    public function test_the_corpus_holds_no_signed_url_and_is_written_as_the_builder_writes_it(): void
    {
        $raw = (string) file_get_contents($this->path());

        self::assertSame(1, substr_count($raw, 'https://'), 'only the source URL');
        self::assertStringNotContainsString('Signature', $raw);
        self::assertSame(CyberpunkCorpusBuilder::encode($this->corpus()), $raw);
    }

    /**
     * @return array{total: int, printings: int, cards: list<array{external_id: string, printings: list<array{
     *     id: string, language: string, image: string, set: array{code: string}}>}>}
     */
    private function corpus(): array
    {
        /** @var array{total: int, printings: int, cards: list<array{external_id: string, printings: list<array{
         *     id: string, language: string, image: string, set: array{code: string}}>}>} $corpus */
        $corpus = json_decode((string) file_get_contents($this->path()), true, 512, \JSON_THROW_ON_ERROR);

        return $corpus;
    }

    private function path(): string
    {
        return \dirname(__DIR__, 3) . '/' . CyberpunkGame::CORPUS_PATH;
    }
}
