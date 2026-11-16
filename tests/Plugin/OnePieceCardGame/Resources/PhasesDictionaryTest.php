<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Plugin\OnePieceCardGame\Service\RuleImport\OnePieceRulebookParser;
use PHPUnit\Framework\TestCase;

/**
 * **`phases.json`, the phases of the turn that card text names** (one-piece E4/1.2).
 *
 * A window (« at the start of their next Main Phase »), a duration (« until the end of your opponent's next End
 * Phase ») and a moment (« in your next Refresh Phase ») name a phase, and no dictionary of the 1.3 held one. The five
 * entries are the five phases of 6.1.1, in that order, each citing its rule (6.2 to 6.6), each with a card that
 * prints it. Same form as the other compiler dictionaries (ADR 0209): no printed form, identifiers unique across all
 * of them.
 */
final class PhasesDictionaryTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';
    private const DICTIONARIES = '/src/Plugin/OnePieceCardGame/Resources/Dictionary/';
    private const SCHEMA = '/src/Plugin/OnePieceCardGame/Resources/Schema/Phases.schema.json';
    private const RULEBOOK = '/src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR.md';

    public function test_the_dictionary_validates_its_schema(): void
    {
        $schema = self::json(self::SCHEMA);
        $document = self::json(self::DICTIONARIES . 'phases.json');

        self::assertSame([], JsonSchemaSubset::unsupportedKeywords($schema));
        self::assertSame([], JsonSchemaSubset::validate($document, $schema));
        self::assertSame(['document' => 'OnePiece_Regles_completes_fr_FR.md', 'revision' => '1.2.1'], $document['source']);
    }

    public function test_the_schema_rejects_an_entry_with_a_printed_form_or_no_evidence(): void
    {
        $schema = self::json(self::SCHEMA);
        $document = self::json(self::DICTIONARIES . 'phases.json');
        $entry = $document['phases'][0];
        $broken = [['english' => 'Refresh Phase'] + $entry, ['evidence' => []] + $entry, ['rule' => '6.2.'] + $entry];
        foreach ($broken as $bad) {
            $copy = $document;
            $copy['phases'] = [$bad];
            self::assertNotSame([], JsonSchemaSubset::validate($copy, $schema));
        }
    }

    public function test_the_five_phases_are_those_of_the_turn_in_order_with_their_rule(): void
    {
        $phases = self::json(self::DICTIONARIES . 'phases.json')['phases'];
        $rules = [];
        $rulebook = (string) file_get_contents(self::ROOT . self::RULEBOOK);
        foreach ((new OnePieceRulebookParser())->parse($rulebook)->rules as $rule) {
            $rules[$rule->ruleIndex] = true;
        }

        self::assertSame(
            ['refresh_phase' => '6.2', 'draw_phase' => '6.3', 'don_phase' => '6.4', 'main_phase' => '6.5',
                'end_phase' => '6.6'],
            array_column($phases, 'rule', 'id'),
        );
        foreach ($phases as $phase) {
            self::assertArrayHasKey($phase['rule'], $rules, $phase['id']);
        }
    }

    public function test_no_phase_identifier_is_defined_elsewhere(): void
    {
        $others = array_column(self::json(self::DICTIONARIES . 'keywords.json')['keywords'], 'id');
        foreach (glob(self::ROOT . self::DICTIONARIES . '*.json') ?: [] as $file) {
            // A lexicon NAMES entries by their identifier (E4/1.4); it defines none.
            $name = basename($file);
            if (in_array($name, ['phases.json', 'keywords.json'], true) || str_starts_with($name, 'lexicon.')) {
                continue;
            }
            foreach (self::json(self::DICTIONARIES . basename($file)) as $list) {
                if (is_array($list) && array_is_list($list)) {
                    array_push($others, ...array_filter(array_column($list, 'id'), 'is_string'));
                }
            }
        }
        $phases = array_column(self::json(self::DICTIONARIES . 'phases.json')['phases'], 'id');

        self::assertSame([], array_values(array_intersect($phases, $others)));
    }

    /**
     * @return array<string, mixed>
     */
    private static function json(string $file): array
    {
        $decoded = json_decode((string) file_get_contents(self::ROOT . $file), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }
}
