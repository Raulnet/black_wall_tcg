<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use App\Core\Rule\Import\ParsedRule;
use App\Plugin\OnePieceCardGame\Service\RuleImport\OnePieceRulebookParser;
use PHPUnit\Framework\TestCase;

/**
 * **The closed keyword dictionary of One Piece, held against the rulebook it cites** (one-piece E1/1.3).
 *
 * Every rule number, every heading and every count is read from the converted rulebook through
 * {@see OnePieceRulebookParser} — never from a list copied here. The counts asserted below are
 * MEASUREMENTS of chapter 10 (7 effect keywords, 17 keywords): a revision of the rules that adds a
 * keyword makes the reciprocal test red, and that is the result to read.
 *
 * No JSON Schema validator runs in the code (`NoopJsonSchemaValidator`): the schema is held by a
 * validator of the few Draft 2020-12 keywords it uses, and a test refuses any other keyword in
 * the schema, so that subset cannot silently stop covering it.
 */
final class KeywordDictionaryTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';
    private const DICTIONARY = '/src/Plugin/OnePieceCardGame/Resources/Dictionary/keywords.json';
    private const SCHEMA = '/src/Plugin/OnePieceCardGame/Resources/Schema/Keywords.schema.json';
    private const DOCUMENT = '/src/Plugin/OnePieceCardGame/document/';
    /** The replayed OP-16 measure of task 0.1: each bracketed form the card texts print. */
    private const CARD_FORMS = __DIR__ . '/../Fixtures/op16-bracketed-forms.json';

    private const ANNOTATIONS = ['$schema', '$id', 'title', 'description', '$comment', '$defs'];
    private const ASSERTIONS = [
        'type', 'const', 'enum', 'pattern', 'minLength', 'minItems', 'required', 'additionalProperties',
        'properties', 'items', '$ref', 'anyOf',
    ];

    /** @var array<string, ParsedRule>|null */
    private static ?array $rules = null;

    public function test_the_schema_uses_only_the_keywords_this_test_validates(): void
    {
        $unknown = [];
        self::collectKeywords(self::json(self::SCHEMA), '#', $unknown);

        self::assertSame([], $unknown);
    }

    public function test_the_dictionary_validates_its_schema(): void
    {
        $schema = self::json(self::SCHEMA);
        $errors = [];
        self::validate(self::json(self::DICTIONARY), $schema, $schema, '$', $errors);

        self::assertSame([], $errors);
        self::assertSame('1.0', self::json(self::DICTIONARY)['version']);
    }

    public function test_the_schema_rejects_what_it_closes(): void
    {
        $schema = self::json(self::SCHEMA);
        $entry = self::keywords()[0];
        $broken = [
            'extra property' => ['note' => 'x'] + $entry,
            'family outside the enum' => ['family' => 'ability'] + $entry,
            'rule with a trailing dot' => ['rule' => '10.1.1.'] + $entry,
            'id not snake_case' => ['id' => 'Rush-Character'] + $entry,
            'defined false' => ['defined' => false] + $entry,
        ];
        $missing = $entry;
        unset($missing['rule']);
        $broken['rule missing'] = $missing;

        foreach ($broken as $case => $keyword) {
            $errors = [];
            $document = ['keywords' => [$keyword]] + self::json(self::DICTIONARY);
            self::validate($document, $schema, $schema, '$', $errors);
            self::assertNotSame([], $errors, $case);
        }
    }

    public function test_the_source_is_the_tracked_rulebook_at_its_declared_revision(): void
    {
        $source = self::json(self::DICTIONARY)['source'];
        $contents = (string) file_get_contents(self::ROOT . self::DOCUMENT . $source['document']);

        self::assertStringContainsString('Version ' . $source['revision'], $contents);
        self::assertSame('10', $source['chapter']);
    }

    public function test_every_entry_cites_a_rule_of_the_rulebook_whose_text_prints_its_form(): void
    {
        $rules = self::rules();
        foreach (self::keywords() as $keyword) {
            $id = $keyword['id'];
            self::assertArrayHasKey($keyword['rule'], $rules, $id);
            self::assertStringContainsString($keyword['printed'], $rules[$keyword['rule']]->text, $id);
            self::assertSame(
                str_starts_with($keyword['rule'], '10.1.') ? 'effect_keyword' : 'keyword',
                $keyword['family'],
                $id,
            );
            self::assertSame(
                str_starts_with($keyword['printed'], '[') && str_ends_with($keyword['printed'], ']'),
                $keyword['bracketed'],
                $id,
            );
            foreach ($keyword['seeAlso'] ?? [] as $other) {
                self::assertArrayHasKey($other, $rules, "{$id} seeAlso {$other}");
            }
            if (isset($keyword['parameter'])) {
                self::assertStringContainsString($keyword['parameter']['symbol'], $keyword['printed'], $id);
            }
        }
    }

    public function test_every_variant_is_printed_where_it_says(): void
    {
        $rules = self::rules();
        $variants = 0;
        foreach (self::keywords() as $keyword) {
            foreach ($keyword['variants'] as $variant) {
                ++$variants;
                self::assertNotSame($keyword['printed'], $variant['form']);
                foreach ($variant['rules'] ?? [] as $number) {
                    self::assertArrayHasKey($number, $rules);
                    self::assertStringContainsString($variant['form'], $rules[$number]->text, $number);
                }
            }
        }

        // Measured: one variant in the whole rulebook, `[DON!! xX]` without the space of 10.2.9.
        self::assertSame(1, $variants);
    }

    public function test_every_level_three_entry_of_ten_one_and_ten_two_has_exactly_one_entry(): void
    {
        $byRule = array_count_values(array_column(self::keywords(), 'rule'));
        $headings = ['10.1' => 0, '10.2' => 0];
        foreach (self::rules() as $number => $rule) {
            if ($rule->depth !== 3 || !isset($headings[(string) $rule->parentIndex])) {
                continue;
            }
            ++$headings[(string) $rule->parentIndex];
            self::assertSame(1, $byRule[$number] ?? 0, "{$number} « {$rule->text} »");
            self::assertSame($rule->text, self::byRule()[$number]['printed'], $number);
        }

        // Measured on the « Règles complètes » 1.2.1: 7 effect keywords, 17 keywords, 24 in all.
        self::assertSame(['10.1' => 7, '10.2' => 17], $headings);
        self::assertCount(24, self::keywords());
        self::assertCount(24, $byRule);
    }

    public function test_no_id_nor_printed_form_appears_twice(): void
    {
        $keywords = self::keywords();
        $forms = array_column($keywords, 'printed');
        foreach ($keywords as $keyword) {
            foreach ($keyword['variants'] as $variant) {
                $forms[] = $variant['form'];
            }
        }

        self::assertSame(array_unique(array_column($keywords, 'id')), array_column($keywords, 'id'));
        self::assertSame(array_values(array_unique($forms)), $forms);
    }

    public function test_the_card_forms_of_the_measure_are_recognised_and_the_cited_names_are_not(): void
    {
        $measure = self::json(self::CARD_FORMS);

        foreach (array_keys($measure['keywords']) as $form) {
            self::assertNotNull(self::recognise((string) $form), (string) $form);
        }
        foreach (array_keys($measure['names']) as $form) {
            self::assertNull(self::recognise((string) $form), (string) $form);
        }

        // Measured on OP-16, replayed: 35 bracketed forms, 18 keywords and 17 cited names (2.1.2).
        self::assertCount(18, $measure['keywords']);
        self::assertCount(17, $measure['names']);
    }

    /**
     * The id of the entry whose printed form or a variant matches, the parameter read as an integer.
     */
    private static function recognise(string $form): ?string
    {
        foreach (self::keywords() as $keyword) {
            $shapes = [$keyword['printed'], ...array_column($keyword['variants'], 'form')];
            foreach ($shapes as $shape) {
                $pattern = preg_quote($shape, '/');
                if (isset($keyword['parameter'])) {
                    $pattern = str_replace($keyword['parameter']['symbol'], '[0-9]+', $pattern);
                }
                if (preg_match('/^' . $pattern . '$/u', $form) === 1) {
                    return $keyword['id'];
                }
            }
        }

        return null;
    }

    /**
     * @param array<mixed> $node
     * @param list<string> $unknown
     */
    private static function collectKeywords(array $node, string $path, array &$unknown): void
    {
        foreach ($node as $key => $value) {
            if (!in_array($key, [...self::ANNOTATIONS, ...self::ASSERTIONS], true)) {
                $unknown[] = "{$path}/{$key}";
            }
            if (in_array($key, ['properties', '$defs'], true) && is_array($value)) {
                foreach ($value as $name => $child) {
                    self::collectKeywords((array) $child, "{$path}/{$key}/{$name}", $unknown);
                }
            } elseif ($key === 'items' && is_array($value)) {
                self::collectKeywords($value, "{$path}/items", $unknown);
            } elseif ($key === 'anyOf' && is_array($value)) {
                foreach ($value as $index => $branch) {
                    self::collectKeywords((array) $branch, "{$path}/anyOf/{$index}", $unknown);
                }
            }
        }
    }

    /**
     * A validator of the Draft 2020-12 subset {@see self::ASSERTIONS}, enough for this schema.
     *
     * @param array<mixed> $schema
     * @param array<mixed> $root
     * @param list<string> $errors
     */
    private static function validate(mixed $data, array $schema, array $root, string $path, array &$errors): void
    {
        if (isset($schema['$ref'])) {
            $name = substr((string) $schema['$ref'], strlen('#/$defs/'));
            self::validate($data, $root['$defs'][$name], $root, $path, $errors);
        }
        if (array_key_exists('const', $schema) && $data !== $schema['const']) {
            $errors[] = "{$path}: not the constant";
        }
        if (isset($schema['enum']) && !in_array($data, $schema['enum'], true)) {
            $errors[] = "{$path}: outside the enum";
        }
        if (isset($schema['type']) && !self::hasType($data, $schema['type'])) {
            $errors[] = "{$path}: not of type {$schema['type']}";

            return;
        }
        if (is_string($data)) {
            self::validateString($data, $schema, $path, $errors);
        }
        if (is_array($data) && array_is_list($data) && ($schema['type'] ?? null) === 'array') {
            if (count($data) < ($schema['minItems'] ?? 0)) {
                $errors[] = "{$path}: too few items";
            }
            foreach ($data as $index => $item) {
                self::validate($item, $schema['items'] ?? [], $root, "{$path}[{$index}]", $errors);
            }
        }
        if (is_array($data) && ($schema['type'] ?? null) === 'object') {
            self::validateObject($data, $schema, $root, $path, $errors);
        }
    }

    /**
     * @param array<mixed> $schema
     * @param list<string> $errors
     */
    private static function validateString(string $data, array $schema, string $path, array &$errors): void
    {
        if (mb_strlen($data) < ($schema['minLength'] ?? 0)) {
            $errors[] = "{$path}: too short";
        }
        if (isset($schema['pattern']) && preg_match('/' . $schema['pattern'] . '/u', $data) !== 1) {
            $errors[] = "{$path}: does not match {$schema['pattern']}";
        }
    }

    /**
     * @param array<mixed> $data
     * @param array<mixed> $schema
     * @param array<mixed> $root
     * @param list<string> $errors
     */
    private static function validateObject(array $data, array $schema, array $root, string $path, array &$errors): void
    {
        foreach ($schema['required'] ?? [] as $required) {
            if (!array_key_exists($required, $data)) {
                $errors[] = "{$path}: missing {$required}";
            }
        }
        if (isset($schema['anyOf'])) {
            $satisfied = array_filter(
                $schema['anyOf'],
                static fn (array $branch): bool => array_diff($branch['required'] ?? [], array_keys($data)) === [],
            );
            if ($satisfied === []) {
                $errors[] = "{$path}: no branch of anyOf";
            }
        }
        $properties = $schema['properties'] ?? [];
        foreach ($data as $key => $value) {
            if (isset($properties[$key])) {
                self::validate($value, $properties[$key], $root, "{$path}.{$key}", $errors);
            } elseif (($schema['additionalProperties'] ?? true) === false) {
                $errors[] = "{$path}: unexpected property {$key}";
            }
        }
    }

    private static function hasType(mixed $data, string $type): bool
    {
        return match ($type) {
            'object' => is_array($data) && ($data === [] || !array_is_list($data)),
            'array' => is_array($data) && array_is_list($data),
            'string' => is_string($data),
            'boolean' => is_bool($data),
            'integer' => is_int($data),
            default => false,
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function keywords(): array
    {
        return self::json(self::DICTIONARY)['keywords'];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function byRule(): array
    {
        return array_column(self::keywords(), null, 'rule');
    }

    /**
     * @return array<string, ParsedRule> the parsed rulebook, by number
     */
    private static function rules(): array
    {
        if (self::$rules === null) {
            $source = self::json(self::DICTIONARY)['source']['document'];
            $contents = (string) file_get_contents(self::ROOT . self::DOCUMENT . $source);
            self::$rules = [];
            foreach ((new OnePieceRulebookParser())->parse($contents)->rules as $rule) {
                self::$rules[$rule->ruleIndex] = $rule;
            }
        }

        return self::$rules;
    }

    /**
     * @return array<string, mixed>
     */
    private static function json(string $file): array
    {
        $path = str_starts_with($file, '/src/') ? self::ROOT . $file : $file;
        $decoded = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }
}
