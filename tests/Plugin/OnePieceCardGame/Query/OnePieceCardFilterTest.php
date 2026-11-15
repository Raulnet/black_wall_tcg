<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Query;

use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Query\OnePieceCardFilter;
use App\Plugin\OnePieceCardGame\Query\OnePieceKeywordDictionary;
use App\Plugin\OnePieceCardGame\Query\OnePieceQueryReader;
use App\Plugin\OnePieceCardGame\Query\OnePieceRange;
use PHPUnit\Framework\TestCase;

/**
 * The card browser's filter (one-piece E1/2.4): every criterion read, unknown values set aside and said, the
 * `toQuery()` round trip, and no vocabulary written in the code. Pure — the dictionary is the tracked file.
 */
final class OnePieceCardFilterTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';
    private const DICTIONARY = '/src/Plugin/OnePieceCardGame/Resources/Dictionary/keywords.json';

    /** @var list<string> */
    private static array $keywordIds;

    public static function setUpBeforeClass(): void
    {
        self::$keywordIds = (new OnePieceKeywordDictionary(self::ROOT . self::DICTIONARY))->ids();
    }

    public function testEachCriterionIsRead(): void
    {
        $filter = $this->filter([
            'game' => '7', 'q' => '  Luffy ', 'category' => 'personnage', 'color' => ['rouge'],
            'attribute' => ['frappe'], 'cost_min' => '2', 'cost_max' => '5', 'power_min' => '3000',
            'power_max' => '6000', 'counter_value' => ['1000'], 'keyword' => ['blocker'], 'has_trigger' => '1',
            'set' => '622116', 'block' => ['x'], 'rarity' => ['sp card'],
        ]);

        self::assertSame(7, $filter->gameId);
        self::assertSame('Luffy', $filter->search);
        self::assertSame([OnePieceCardCategory::Character], $filter->categories);
        self::assertSame([OnePieceColor::Red], $filter->colors);
        self::assertSame([OnePieceAttribute::Strike], $filter->attributes);
        self::assertSame([2, 5], [$filter->cost->min, $filter->cost->max]);
        self::assertSame([3000, 6000], [$filter->power->min, $filter->power->max]);
        self::assertSame([1000], $filter->counterValues);
        self::assertSame(['blocker'], $filter->keywords);
        self::assertTrue($filter->hasTrigger);
        self::assertSame('622116', $filter->setId);
        self::assertSame(['X'], $filter->blocks);
        self::assertSame(['SP CARD'], $filter->rarities);
        self::assertSame([], $filter->discarded());
    }

    public function testSeveralValuesAreDeduplicatedAndOrderedWhateverTheClickOrder(): void
    {
        $filter = $this->filter([
            'color' => ['jaune', 'rouge', 'jaune'], 'category' => ['lieu', 'leader'],
            'counter_value' => ['2000', '1000'], 'keyword' => ['on_play', 'blocker', 'on_play'],
            'block' => ['5', '3'], 'rarity' => ['SR', 'C'], 'has_trigger' => '0',
        ]);

        self::assertSame([OnePieceColor::Red, OnePieceColor::Yellow], $filter->colors);
        self::assertSame([OnePieceCardCategory::Leader, OnePieceCardCategory::Stage], $filter->categories);
        self::assertSame([1000, 2000], $filter->counterValues);
        self::assertSame(['blocker', 'on_play'], $filter->keywords);
        self::assertSame(['3', '5'], $filter->blocks);
        self::assertSame(['C', 'SR'], $filter->rarities);
        self::assertFalse($filter->hasTrigger);
    }

    public function testAnUnknownValueIsDiscardedAndSaidTheOthersKept(): void
    {
        $filter = $this->filter([
            'color' => ['rouge', 'orange'], 'keyword' => ['blocker', 'flying'], 'category' => 'dragon',
            'cost_min' => '-1', 'cost_max' => 'abc', 'power_min' => '1.5', 'counter_value' => ['1000', '1e3'],
            'has_trigger' => 'yes', 'set' => 'OP-16', 'block' => ['12345'], 'rarity' => ['SP  CARD', 'R'],
            'attribute' => ['?'],
        ]);

        self::assertSame([OnePieceColor::Red], $filter->colors);
        self::assertSame(['blocker'], $filter->keywords);
        self::assertSame([1000], $filter->counterValues);
        self::assertSame(['R'], $filter->rarities);
        self::assertFalse($filter->cost->isSet());
        self::assertNull($filter->hasTrigger);
        self::assertNull($filter->setId);
        self::assertSame([
            'category' => ['dragon'],
            'color' => ['orange'],
            'attribute' => ['?'],
            'cost_min' => ['-1'],
            'cost_max' => ['abc'],
            'power_min' => ['1.5'],
            'counter_value' => ['1e3'],
            'keyword' => ['flying'],
            'has_trigger' => ['yes'],
            'set' => ['OP-16'],
            'block' => ['12345'],
            'rarity' => ['SP  CARD'],
        ], $filter->discarded());
    }

    public function testAnEmptyFieldIsNoFilterAndNotADiscard(): void
    {
        $filter = $this->filter(['game' => '3', 'q' => '  ', 'cost_min' => '', 'color' => [''], 'set' => '']);

        self::assertSame(['game' => 3], $filter->toQuery());
        self::assertSame([], $filter->discarded());
        self::assertFalse($filter->isActive());
    }

    public function testAnInvertedRangeIsPutBackInOrder(): void
    {
        $filter = $this->filter(['cost_min' => '7', 'cost_max' => '3', 'power_max' => '0']);

        self::assertSame([3, 7], [$filter->cost->min, $filter->cost->max]);
        self::assertSame(['cost_min' => 3, 'cost_max' => 7, 'power_max' => 0], $filter->toQuery());
        self::assertSame([], $filter->discarded());
        self::assertEquals(new OnePieceRange(3, 7), new OnePieceRange(7, 3));
    }

    public function testARichFilterRoundTripsThroughToQueryInAStableOrder(): void
    {
        $filter = $this->filter([
            'language' => ['en', 'fr'],
            'rarity' => ['SR'], 'block' => ['4'], 'set' => '622118', 'has_trigger' => '0', 'keyword' => ['rush'],
            'counter_value' => '2000', 'power_max' => '9000', 'power_min' => '1000', 'cost_max' => '10',
            'cost_min' => '0', 'attribute' => ['interrogation', 'tranche'], 'color' => ['noir', 'vert'],
            'category' => ['evenement'], 'q' => 'Zoro', 'game' => '2', 'page' => '4', 'sort' => 'name',
        ]);

        $query = $filter->toQuery();

        self::assertSame([
            'game', 'q', 'category', 'color', 'attribute', 'cost_min', 'cost_max', 'power_min', 'power_max',
            'counter_value', 'keyword', 'has_trigger', 'set', 'block', 'rarity', 'language',
        ], array_keys($query));
        self::assertSame(['fr', 'en'], $query['language'], 'In the order of the enum, not of the url.');
        self::assertSame(['vert', 'noir'], $query['color']);
        self::assertSame(['tranche', 'interrogation'], $query['attribute']);
        self::assertSame(0, $query['has_trigger']);
        self::assertEquals($filter, $this->filter($query));
        self::assertSame($query, $this->filter($query)->toQuery());
    }

    public function testPageIsNeverReplayedAndAnEmptyFilterGivesOnlyTheGame(): void
    {
        self::assertSame(['game' => 5], $this->filter(['game' => 5, 'page' => '3'])->toQuery());
        self::assertSame([], $this->filter(['page' => '3', 'game' => '0'])->toQuery());
        self::assertArrayNotHasKey('page', $this->filter(['page' => '2', 'q' => 'Nami'])->toQuery());
    }

    public function testIsActiveCountsEveryGameCriterionAndTheFreeTextButNotTheGame(): void
    {
        self::assertFalse($this->filter([])->isActive());
        self::assertFalse($this->filter(['game' => '1'])->isActive());
        self::assertFalse($this->filter(['game' => '1', 'color' => 'orange'])->isActive());
        self::assertTrue($this->filter(['q' => 'Ace'])->isActive());

        $criteria = [
            'category' => 'leader', 'color' => 'bleu', 'attribute' => 'sagesse', 'cost_min' => '1',
            'cost_max' => '1', 'power_min' => '1000', 'power_max' => '1000', 'counter_value' => '1000',
            'keyword' => 'rush', 'has_trigger' => '0', 'set' => '622116', 'block' => '3', 'rarity' => 'L',
        ];
        foreach ($criteria as $parameter => $value) {
            self::assertTrue($this->filter(['game' => '1', $parameter => $value])->isActive(), $parameter);
        }
    }

    public function testAHostileQueryStringNeverThrows(): void
    {
        $long = str_repeat('a', 100_000);
        $filter = $this->filter([
            'game' => ['1'], 'q' => "Luffy\0", 'color' => [['rouge'], 'bleu', ['x' => ['y' => 'z']]],
            'category' => ['nested' => ['leader']], 'cost_min' => [$long], 'power_min' => str_repeat('9', 40),
            'keyword' => array_fill(0, OnePieceQueryReader::MAX_VALUES + 1, 'rush'), 'set' => "\xff\xfe",
            'rarity' => $long, 'block' => true, 'has_trigger' => 1.0,
        ]);

        self::assertNull($filter->gameId);
        self::assertNull($filter->search);
        self::assertSame([OnePieceColor::Blue], $filter->colors);
        self::assertSame([], $filter->keywords);
        self::assertSame(['Luffy?'], $filter->discarded()['q']);
        self::assertSame(['[…]', '[…]'], $filter->discarded()['color']);
        self::assertSame(['[…]'], $filter->discarded()['keyword']);
        self::assertSame(65, mb_strlen($filter->discarded()['rarity'][0]));
        self::assertTrue(mb_check_encoding($filter->discarded()['set'][0], 'UTF-8'));
        self::assertArrayHasKey('block', $filter->discarded());
        self::assertArrayHasKey('has_trigger', $filter->discarded());
        self::assertJson(json_encode($filter->discarded(), \JSON_THROW_ON_ERROR));
        self::assertNull($this->filter(['q' => str_repeat('é', OnePieceCardFilter::SEARCH_LENGTH + 1)])->search);
        self::assertNotNull($this->filter(['q' => str_repeat('é', OnePieceCardFilter::SEARCH_LENGTH)])->search);
    }

    /** The language (5.1.3) is a closed vocabulary like the others: a value is case-folded, an unknown one said. */
    public function testALanguageIsReadAndAnUnknownOneIsSaid(): void
    {
        $filter = $this->filter(['language' => ['EN', 'de', 'en']]);

        self::assertSame([OnePieceCardLanguage::English], $filter->languages);
        self::assertSame(['language' => ['de']], $filter->discarded());
        self::assertSame(['language' => ['en']], $filter->toQuery());
        self::assertTrue($filter->isActive());
    }

    /** The vocabularies come from their sources: every enum case and every dictionary id is accepted as is. */
    public function testTheClosedVocabulariesAreTheEnumsAndTheDictionary(): void
    {
        $values = static fn (array $cases): array => array_column($cases, 'value');
        $filter = $this->filter([
            'category' => $values(OnePieceCardCategory::cases()),
            'color' => $values(OnePieceColor::cases()),
            'attribute' => $values(OnePieceAttribute::cases()),
            'keyword' => self::$keywordIds,
            'language' => $values(OnePieceCardLanguage::cases()),
        ]);

        self::assertSame(OnePieceCardCategory::cases(), $filter->categories);
        self::assertSame(OnePieceColor::cases(), $filter->colors);
        self::assertSame(OnePieceAttribute::cases(), $filter->attributes);
        self::assertSame(OnePieceCardLanguage::cases(), $filter->languages);
        $sorted = self::$keywordIds;
        sort($sorted);
        self::assertSame($sorted, $filter->keywords);
        self::assertSame([], $filter->discarded());

        $dictionary = json_decode((string) file_get_contents(self::ROOT . self::DICTIONARY), true);
        self::assertSame(array_column($dictionary['keywords'], 'id'), self::$keywordIds);
    }

    /** No value of an enum, no id or printed form of the dictionary, is a string literal of the Query code. */
    public function testNoVocabularyIsCopiedIntoTheCode(): void
    {
        $dictionary = (new OnePieceKeywordDictionary(self::ROOT . self::DICTIONARY))->entries();
        $vocabulary = [...array_keys($dictionary), ...array_column($dictionary, 'printed')];
        $enums = [
            OnePieceCardCategory::cases(), OnePieceColor::cases(), OnePieceAttribute::cases(),
            OnePieceCardLanguage::cases(),
        ];
        foreach ($enums as $cases) {
            foreach ($cases as $case) {
                $vocabulary[] = $case->value;
            }
        }

        $files = glob(self::ROOT . '/src/Plugin/OnePieceCardGame/Query/*.php') ?: [];
        self::assertNotEmpty($files);
        foreach ($files as $file) {
            foreach (token_get_all((string) file_get_contents($file)) as $token) {
                if (\is_array($token) && $token[0] === \T_CONSTANT_ENCAPSED_STRING) {
                    $literal = substr($token[1], 1, -1);
                    self::assertNotContains($literal, $vocabulary, basename($file) . ' writes ' . $token[1]);
                }
            }
        }
    }

    /** @param array<string, mixed> $query */
    private function filter(array $query): OnePieceCardFilter
    {
        return OnePieceCardFilter::fromQuery($query, self::$keywordIds);
    }
}
