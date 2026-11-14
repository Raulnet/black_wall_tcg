<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Tests\Plugin\OnePieceCardGame\JsonSchemaSubset;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The schema of the normalized One Piece corpus, held against six real cards and refusal by refusal**
 * (one-piece E1/1.2).
 *
 * The fixture is six cards of OP-16 (`622116`) copied from the official French list (ADR 0182), one fetch. What the
 * schema cannot hold alone — a number or a printing id met twice, a printing that does not start with its card's
 * number, a Set cited and not listed, a base printing outside the card's Set, a keyword missing from the dictionary
 * or carrying a value it does not declare — is held here by {@see self::corpusViolations()}: the normalizer (2.1)
 * owes both.
 */
final class CardsSchemaTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';
    private const SCHEMA = '/src/Plugin/OnePieceCardGame/Resources/Schema/Cards.schema.json';
    private const DICTIONARY = '/src/Plugin/OnePieceCardGame/Resources/Dictionary/keywords.json';
    private const FIXTURE = __DIR__ . '/../Fixtures/cards.normalized.sample.json';

    public function test_the_schema_uses_only_the_keywords_the_subset_validates(): void
    {
        self::assertSame([], JsonSchemaSubset::unsupportedKeywords(self::json(self::ROOT . self::SCHEMA)));
    }

    public function test_the_fixture_validates_the_schema_and_the_corpus_invariants(): void
    {
        $fixture = self::json(self::FIXTURE);

        self::assertSame([], JsonSchemaSubset::validate($fixture, self::schema()));
        self::assertSame([], self::corpusViolations($fixture));
        self::assertSame('1.0', $fixture['version']);
    }

    public function test_the_fixture_holds_what_it_promises(): void
    {
        $cards = self::json(self::FIXTURE)['cards'];
        $categories = array_column($cards, 'category');
        $printings = array_merge(...array_column($cards, 'printings'));

        self::assertCount(6, $cards);
        self::assertSame(
            ['evenement', 'leader', 'lieu', 'personnage'],
            array_values(array_unique(self::sorted($categories))),
        );
        self::assertNotSame([], array_filter($cards, static fn (array $card): bool => count($card['colors']) === 2));
        self::assertNotSame([], array_filter($cards, static fn (array $card): bool => $card['triggerText'] !== null));
        self::assertNotSame([], array_filter($printings, static fn (array $printing): bool => !$printing['base']));
    }

    public function test_the_closed_vocabularies_are_the_enums_of_the_entity(): void
    {
        $card = self::schema()['$defs']['Card']['properties'];
        $values = static fn (array $cases): array => array_map(static fn (\BackedEnum $case) => $case->value, $cases);

        self::assertSame($values(OnePieceCardCategory::cases()), $card['category']['enum']);
        self::assertSame($values(OnePieceColor::cases()), $card['colors']['items']['enum']);
        self::assertSame($values(OnePieceAttribute::cases()), $card['attributes']['items']['enum']);
    }

    /**
     * @return array<string, array{\Closure(array<string, mixed>): array<string, mixed>}>
     */
    public static function refusals(): array
    {
        $card = static fn (int $index, array $changes): \Closure => static function (array $doc) use (
            $index,
            $changes,
        ) {
            $doc['cards'][$index] = $changes + $doc['cards'][$index];

            return $doc;
        };
        $printings = static fn (int $index, \Closure $edit): \Closure => static function (array $doc) use (
            $index,
            $edit,
        ) {
            $doc['cards'][$index]['printings'] = $edit($doc['cards'][$index]['printings']);

            return $doc;
        };
        $twoBases = static fn (array $list): array => [$list[0], ['base' => true] + $list[1]];
        $suffixedBase = static fn (array $list): array => [['id' => 'OP16-051_p1'] + $list[0]];

        return [
            'an unknown colour' => [$card(0, ['colors' => ['rose']])],
            'three colours' => [$card(0, ['colors' => ['rouge', 'vert', 'bleu']])],
            'a power on an Event (2.6.2)' => [$card(4, ['power' => 1000])],
            'a Life on a Character (2.9.3)' => [$card(3, ['life' => 1])],
            'a Counter on a Leader (2.10.2)' => [$card(0, ['counter' => 1000])],
            'a cost on a Leader (2.7.5)' => [$card(0, ['cost' => 3])],
            'no cost on a Stage (2.7.5)' => [$card(5, ['cost' => null])],
            'an attribute on an Event (2.5.5)' => [$card(4, ['attributes' => ['frappe']])],
            'a Leader without Life (2.9.3)' => [$card(0, ['life' => null])],
            'a number without its dash' => [$card(0, ['number' => 'OP16001'])],
            'a number with a printing suffix' => [$card(0, ['number' => 'OP16-001_p1'])],
            'an unknown category' => [$card(0, ['category' => 'don!!'])],
            'a property too many on a card' => [$card(0, ['price' => 3])],
            'a property too many on the document' => [static fn (array $doc): array => ['legality' => []] + $doc],
            'a trigger text without its heading' => [$card(4, ['triggerText' => 'Votre Leader gagne +1000.'])],
            'no base printing' => [$printings(0, static fn (array $list): array => [$list[1]])],
            'two base printings' => [$printings(0, $twoBases)],
            'a base printing with a suffix' => [$printings(3, $suffixedBase)],
        ];
    }

    /**
     * @param \Closure(array<string, mixed>): array<string, mixed> $break
     */
    #[DataProvider('refusals')]
    public function test_the_schema_refuses(\Closure $break): void
    {
        self::assertNotSame([], JsonSchemaSubset::validate($break(self::json(self::FIXTURE)), self::schema()));
    }

    /**
     * @return array<string, array{\Closure(array<string, mixed>): array<string, mixed>, string}>
     */
    public static function corpusRefusals(): array
    {
        $keywords = static fn (array $list): \Closure => static function (array $doc) use ($list) {
            $doc['cards'][2]['keywords'] = $list;

            return $doc;
        };
        $printing = static fn (array $changes): \Closure => static function (array $doc) use ($changes) {
            $doc['cards'][0]['printings'][1] = $changes + $doc['cards'][0]['printings'][1];

            return $doc;
        };

        return [
            'a keyword outside the dictionary' => [$keywords([['id' => 'haki']]), 'haki'],
            'a parameter keyword without its value' => [$keywords([['id' => 'don_x']]), 'don_x'],
            'a value on a keyword without parameter' => [$keywords([['id' => 'on_play', 'value' => 1]]), 'on_play'],
            'a number met twice' => [static function (array $doc): array {
                $doc['cards'][] = $doc['cards'][0];

                return $doc;
            }, 'OP16-001'],
            'a printing of another card' => [$printing(['id' => 'OP16-002_p1']), 'OP16-002_p1'],
            'a printing in a Set not listed' => [$printing(['set' => '622115']), '622115'],
            'a base printing outside the card Set' => [static function (array $doc): array {
                $doc['cards'][0]['set'] = '622115';

                return $doc;
            }, '622115'],
        ];
    }

    /**
     * @param \Closure(array<string, mixed>): array<string, mixed> $break
     */
    #[DataProvider('corpusRefusals')]
    public function test_the_corpus_invariants_refuse(\Closure $break, string $named): void
    {
        $document = $break(self::json(self::FIXTURE));

        self::assertSame([], JsonSchemaSubset::validate($document, self::schema()), 'the schema alone accepts it');
        self::assertStringContainsString($named, implode("\n", self::corpusViolations($document)));
    }

    /**
     * SYNTHETIC — no DON!! card is listed in OP-16, so this one is written from the rules alone (2.2.2: the fifth
     * category; 2.5.5, 2.6.2, 2.7.5, 2.9.3, 2.10.2: none of attributes, power, cost, Life, Counter). It is not a
     * card of the corpus and never enters the fixture.
     */
    public function test_a_synthetic_don_card_validates_and_refuses_what_its_category_does_not_carry(): void
    {
        $don = [
            'number' => 'P-000', 'set' => '622116', 'name' => 'DON!! (synthétique)', 'category' => 'don',
            'colors' => ['rouge'], 'types' => [], 'attributes' => [], 'power' => null, 'cost' => null,
            'life' => null, 'counter' => null, 'text' => null, 'triggerText' => null, 'block' => null,
            'keywords' => [],
            'printings' => [[
                'id' => 'P-000', 'base' => true, 'set' => '622116', 'rarity' => 'DON',
                'image' => 'https://example.invalid/don.webp',
            ]],
        ];
        $document = ['cards' => [$don]] + self::json(self::FIXTURE);

        self::assertSame([], JsonSchemaSubset::validate($document, self::schema()));
        $forbidden = ['power' => 1000, 'cost' => 0, 'life' => 1, 'counter' => 1000, 'attributes' => ['special']];
        foreach ($forbidden as $key => $value) {
            $broken = ['cards' => [[$key => $value] + $don]] + $document;
            self::assertNotSame([], JsonSchemaSubset::validate($broken, self::schema()), $key);
        }
    }

    /**
     * What the schema cannot say, over the whole document.
     *
     * @param array<string, mixed> $document
     *
     * @return list<string>
     */
    private static function corpusViolations(array $document): array
    {
        $violations = [];
        $sets = array_column($document['sets'], 'seriesId');
        $numbers = array_column($document['cards'], 'number');
        foreach (array_diff_assoc($numbers, array_unique($numbers)) as $number) {
            $violations[] = "number {$number} met twice";
        }
        $printingIds = [];
        foreach ($document['cards'] as $card) {
            if (!in_array($card['set'], $sets, true)) {
                $violations[] = "{$card['number']}: Set {$card['set']} not listed";
            }
            foreach ($card['printings'] as $printing) {
                $printingIds[] = $printing['id'];
                if (!str_starts_with($printing['id'], $card['number'])) {
                    $violations[] = "{$card['number']}: printing {$printing['id']} is another card's";
                }
                if (!in_array($printing['set'], $sets, true)) {
                    $violations[] = "{$printing['id']}: Set {$printing['set']} not listed";
                }
                if ($printing['base'] && $printing['set'] !== $card['set']) {
                    $violations[] = "{$card['number']}: base printing in {$printing['set']}, card in {$card['set']}";
                }
            }
            array_push($violations, ...self::keywordViolations($card));
        }
        foreach (array_diff_assoc($printingIds, array_unique($printingIds)) as $id) {
            $violations[] = "printing {$id} met twice";
        }

        return $violations;
    }

    /**
     * @param array<string, mixed> $card
     *
     * @return list<string>
     */
    private static function keywordViolations(array $card): array
    {
        $dictionary = array_column(self::json(self::ROOT . self::DICTIONARY)['keywords'], null, 'id');
        $violations = [];
        foreach ($card['keywords'] as $keyword) {
            $entry = $dictionary[$keyword['id']] ?? null;
            if ($entry === null) {
                $violations[] = "{$card['number']}: keyword {$keyword['id']} is not in the dictionary";
            } elseif (isset($entry['parameter']) !== isset($keyword['value'])) {
                $violations[] = "{$card['number']}: keyword {$keyword['id']} value does not match its parameter";
            }
        }

        return $violations;
    }

    /**
     * @param list<string> $values
     *
     * @return list<string>
     */
    private static function sorted(array $values): array
    {
        sort($values);

        return $values;
    }

    /**
     * @return array<string, mixed>
     */
    private static function schema(): array
    {
        return self::json(self::ROOT . self::SCHEMA);
    }

    /**
     * @return array<string, mixed>
     */
    private static function json(string $path): array
    {
        $decoded = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }
}
