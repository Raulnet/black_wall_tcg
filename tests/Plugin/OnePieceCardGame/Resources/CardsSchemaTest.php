<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Tests\Plugin\OnePieceCardGame\CorpusInvariants;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The schema of the normalized One Piece corpus, held against six real cards and refusal by refusal**
 * (one-piece E1/1.2).
 *
 * The fixture is six cards of OP-16 (`622116`) copied from the official French list (ADR 0182), one fetch. What the
 * schema cannot hold alone — a number or a printing id met twice, a printing that does not start with its card's
 * number, a Set cited and not listed, a base printing outside the card's Set, a keyword missing from the dictionary
 * or carrying a value it does not declare — is held by {@see CorpusInvariants::violations()}: the normalizer
 * (2.1) owes both.
 */
final class CardsSchemaTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';
    private const SCHEMA = '/src/Plugin/OnePieceCardGame/Resources/Schema/Cards.schema.json';
    private const FIXTURE = __DIR__ . '/../Fixtures/cards.normalized.sample.json';

    public function test_the_schema_uses_only_the_keywords_the_subset_validates(): void
    {
        self::assertSame([], JsonSchemaSubset::unsupportedKeywords(self::json(self::ROOT . self::SCHEMA)));
    }

    public function test_the_fixture_validates_the_schema_and_the_corpus_invariants(): void
    {
        $fixture = self::json(self::FIXTURE);

        self::assertSame([], JsonSchemaSubset::validate($fixture, self::schema()));
        self::assertSame([], CorpusInvariants::violations($fixture));
        self::assertSame('1.6', $fixture['version']);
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
     * Schema 1.4 (ADR 0200): the language of a card and the source of a Set are values of `OnePieceCardLanguage`, in
     * the normalized schema and in the raw one alike.
     */
    public function test_the_language_is_the_enum_of_the_plugin_in_both_schemas(): void
    {
        $values = array_map(
            static fn (OnePieceCardLanguage $case): string => $case->value,
            OnePieceCardLanguage::cases(),
        );
        $raw = self::json(self::ROOT . '/src/Plugin/OnePieceCardGame/Resources/Schema/CardsRaw.schema.json');
        $fixture = self::json(self::FIXTURE);

        self::assertSame($values, self::schema()['$defs']['Language']['enum']);
        self::assertSame($values, $raw['$defs']['Language']['enum']);
        self::assertSame(['fr'], array_values(array_unique(array_column($fixture['cards'], 'language'))));
        self::assertSame(['fr'], array_values(array_unique(array_column($fixture['sets'], 'source'))));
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
            'a power on an Event (2.6.2)' => [$card(1, ['power' => 1000])],
            'a Life on a Character (2.9.3)' => [$card(5, ['life' => 1])],
            'a Counter on a Leader (2.10.2)' => [$card(0, ['counter' => 1000])],
            'a cost on a Leader (2.7.5)' => [$card(0, ['cost' => 3])],
            'a printed « - » kept as the cost of a Stage' => [$card(2, ['cost' => '-'])],
            'an attribute on an Event (2.5.5)' => [$card(1, ['attributes' => ['frappe']])],
            'a Leader without Life (2.9.3)' => [$card(0, ['life' => null])],
            'a number without its dash' => [$card(0, ['number' => 'OP16001'])],
            'a number with a printing suffix' => [$card(0, ['number' => 'OP16-001_p1'])],
            'an unknown category' => [$card(0, ['category' => 'don!!'])],
            'a property too many on a card' => [$card(0, ['price' => 3])],
            'a property too many on the document' => [static fn (array $doc): array => ['legality' => []] + $doc],
            'a trigger text without its heading' => [$card(1, ['triggerText' => 'Votre Leader gagne +1000.'])],
            'no base printing' => [$printings(0, static fn (array $list): array => [$list[1]])],
            'two base printings' => [$printings(0, $twoBases)],
            'a base printing with a suffix' => [$printings(5, $suffixedBase)],
            'a card in a language that is not one of the list (1.4)' => [$card(0, ['language' => 'ja'])],
            'a card without its language (1.4)' => [static function (array $doc): array {
                unset($doc['cards'][0]['language']);

                return $doc;
            }],
            'a card without its English face (1.6)' => [static function (array $doc): array {
                unset($doc['cards'][0]['english']);

                return $doc;
            }],
            'an English face without its name (1.6)' => [$card(0, ['english' => ['types' => [], 'text' => null,
                'triggerText' => null]])],
            'an English trigger under the French heading (1.6)' => [$card(0, ['english' => ['name' => 'Ace',
                'types' => [], 'text' => null, 'triggerText' => '[Déclenchement] Piochez 1 carte.']])],
            'an English face as a string (1.6)' => [$card(0, ['english' => 'Portgas.D.Ace'])],
            'a Set without its source (1.4)' => [static function (array $doc): array {
                unset($doc['sets'][0]['source']);

                return $doc;
            }],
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
     * Schema 1.1 (ADR 0186): a card of a category that CAN carry a cost (2.7.5) and prints `-` — `OP16-020`, an
     * Event — has a `null` cost; 1.0 refused it. A Leader still has none (2.7.5), and a cost kept as `-` is refused.
     */
    public function test_a_category_that_can_carry_a_cost_may_print_none(): void
    {
        foreach ([4, 1, 2] as $index) {
            $document = self::json(self::FIXTURE);
            $document['cards'][$index]['cost'] = null;
            $category = $document['cards'][$index]['category'];

            self::assertSame([], JsonSchemaSubset::validate($document, self::schema()), $category);
        }
    }

    /**
     * @return array<string, array{\Closure(array<string, mixed>): array<string, mixed>, string}>
     */
    public static function corpusRefusals(): array
    {
        $keywords = static fn (array $list): \Closure => static function (array $doc) use ($list) {
            $doc['cards'][4]['keywords'] = $list;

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
        self::assertStringContainsString($named, implode("\n", CorpusInvariants::violations($document)));
    }

    /**
     * SYNTHETIC — no DON!! card is listed in OP-16, so this one is written from the rules alone (2.2.2: the fifth
     * category; 2.5.5, 2.6.2, 2.7.5, 2.9.3, 2.10.2: none of attributes, power, cost, Life, Counter). It is not a
     * card of the corpus and never enters the fixture.
     */
    public function test_a_synthetic_don_card_validates_and_refuses_what_its_category_does_not_carry(): void
    {
        $don = [
            'number' => 'P-000', 'set' => '622116', 'language' => 'fr', 'name' => 'DON!! (synthétique)',
            'category' => 'don',
            'colors' => ['rouge'], 'types' => [], 'attributes' => [], 'power' => null, 'cost' => null,
            'life' => null, 'counter' => null, 'text' => null, 'triggerText' => null, 'block' => null,
            'english' => null, 'keywords' => [],
            'printings' => [[
                'id' => 'P-000', 'base' => true, 'set' => '622116', 'extension' => 'Carte promo', 'rarity' => 'DON',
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
