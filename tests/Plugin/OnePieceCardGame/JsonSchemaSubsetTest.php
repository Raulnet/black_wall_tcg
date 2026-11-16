<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame;

use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The validator the One Piece schema tests share, held keyword by keyword (one-piece E1/1.2): each assertion
 * keyword of {@see JsonSchemaSubset::ASSERTIONS} accepts one document and refuses another, and the provider is
 * checked to cover the whole subset — a keyword added to the list without its case makes a test red.
 */
final class JsonSchemaSubsetTest extends TestCase
{
    /**
     * @return array<string, array{array<mixed>, mixed, mixed}> keyword => [schema, accepted, refused]
     */
    public static function keywords(): array
    {
        $object = ['type' => 'object', 'properties' => ['a' => ['type' => 'integer']]];
        $isA = ['if' => ['required' => ['a']], 'then' => ['properties' => ['b' => ['type' => 'null']]]];

        return [
            'type' => [['type' => ['integer', 'null']], null, 'x'],
            'const' => [['const' => '1.0'], '1.0', '1.1'],
            'enum' => [['enum' => ['rouge', 'vert']], 'vert', 'rose'],
            'pattern' => [['type' => 'string', 'pattern' => '^[A-Z]+-[0-9]{3}$'], 'OP-001', 'op-001'],
            'minLength' => [['type' => 'string', 'minLength' => 2], 'ab', 'a'],
            'minimum' => [['type' => 'integer', 'minimum' => 0], 0, -1],
            'minItems' => [['type' => 'array', 'minItems' => 1], [1], []],
            'maxItems' => [['type' => 'array', 'maxItems' => 1], [1], [1, 2]],
            'uniqueItems' => [['type' => 'array', 'uniqueItems' => true], ['a', 'b'], ['a', 'a']],
            'contains' => [['type' => 'array', 'contains' => ['const' => true]], [false, true], [false]],
            'minContains' => [['type' => 'array', 'contains' => ['const' => 1], 'minContains' => 2], [1, 1], [1, 2]],
            'maxContains' => [['type' => 'array', 'contains' => ['const' => 1], 'maxContains' => 1], [1, 2], [1, 1]],
            'required' => [['type' => 'object', 'required' => ['a']], ['a' => 1], ['b' => 1]],
            'additionalProperties' => [['additionalProperties' => false] + $object, ['a' => 1], ['a' => 1, 'b' => 2]],
            'properties' => [$object, ['a' => 1], ['a' => 'x']],
            'items' => [['type' => 'array', 'items' => ['type' => 'integer']], [1, 2], [1, 'x']],
            '$ref' => [['$defs' => ['N' => ['type' => 'integer']], '$ref' => '#/$defs/N'], 3, '3'],
            'anyOf' => [['anyOf' => [['type' => 'integer'], ['type' => 'null']]], null, 'x'],
            'allOf' => [['allOf' => [['type' => 'integer'], ['minimum' => 2]]], 2, 1],
            'if' => [$isA, ['a' => 1, 'b' => null], ['a' => 1, 'b' => 2]],
            'then' => [$isA, ['b' => 2], ['a' => 1, 'b' => 'x']],
        ];
    }

    /**
     * @param array<mixed> $schema
     */
    #[DataProvider('keywords')]
    public function test_each_keyword_accepts_and_refuses(array $schema, mixed $accepted, mixed $refused): void
    {
        self::assertSame([], JsonSchemaSubset::validate($accepted, $schema));
        self::assertNotSame([], JsonSchemaSubset::validate($refused, $schema));
    }

    public function test_every_keyword_of_the_subset_has_its_case(): void
    {
        $covered = array_keys(self::keywords());
        sort($covered);
        $subset = JsonSchemaSubset::ASSERTIONS;
        sort($subset);

        self::assertSame($subset, $covered);
    }

    public function test_a_keyword_outside_the_subset_is_reported_wherever_it_hides(): void
    {
        $schema = [
            'type' => 'object',
            'properties' => ['a' => ['oneOf' => [['type' => 'integer']]]],
            '$defs' => ['B' => ['items' => ['format' => 'uri']]],
            'allOf' => [['if' => ['not' => ['required' => ['a']]], 'then' => ['description' => 'annotation']]],
        ];

        self::assertSame(
            ['#/properties/a/oneOf', '#/$defs/B/items/format', '#/allOf/0/if/not'],
            JsonSchemaSubset::unsupportedKeywords($schema),
        );
    }

    public function test_a_pattern_may_hold_slashes_and_tildes(): void
    {
        $schema = ['type' => 'string', 'pattern' => '^https://\\S+~$'];

        self::assertSame([], JsonSchemaSubset::validate('https://a/b~', $schema));
        self::assertNotSame([], JsonSchemaSubset::validate('http://a/b~', $schema));
    }

    public function test_then_does_not_apply_when_if_fails(): void
    {
        $schema = ['if' => ['properties' => ['c' => ['const' => 'leader']]], 'then' => ['required' => ['life']]];

        self::assertSame([], JsonSchemaSubset::validate(['c' => 'lieu'], $schema));
        self::assertNotSame([], JsonSchemaSubset::validate(['c' => 'leader'], $schema));
    }
}
