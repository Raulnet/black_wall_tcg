<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Report;

use App\Plugin\OnePieceCardGame\Ast\Report\ArtifactNodes;
use PHPUnit\Framework\TestCase;

/**
 * **The reports know every node the schema can hold** (one-piece E4/3.1.1): each key of `CardAst.schema.json` that
 * holds a node — a definition with `resolved` — has a kind in {@see ArtifactNodes::KINDS}, so that the unresolved
 * report never classes a node under a raw key (`actor`, `agent`, `counted`, `of`, `any`, the options of a `choices`).
 */
final class ArtifactNodesTest extends TestCase
{
    private const SCHEMA = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame/Resources/Schema/CardAst.schema.json';

    /** The top of an artifact: a section holds effects, the walk starts there. */
    private const SECTIONS = ['text', 'trigger'];

    public function testEveryKeyThatHoldsANodeHasAKind(): void
    {
        $defs = json_decode((string) file_get_contents(self::SCHEMA), true)['$defs'];
        $nodes = array_keys(array_filter(
            $defs,
            static fn (array $def): bool => isset($def['properties']['resolved']),
        ));
        $nodes[] = 'Condition';
        $keys = [];
        foreach ($defs as $def) {
            foreach ($def['properties'] ?? [] as $key => $property) {
                if (array_intersect(self::references($property), $nodes) !== []) {
                    $keys[$key] = true;
                }
            }
        }

        self::assertContains('actor', array_keys($keys));
        self::assertSame([], array_values(array_diff(
            array_keys($keys),
            [...array_keys(ArtifactNodes::KINDS), ...self::SECTIONS],
        )));
    }

    public function testTheEffectOfACardIsItsOwnKind(): void
    {
        $artifact = ['text' => [['id' => 't0', 'resolved' => true, 'instructions' => [['id' => 't0.i0',
            'resolved' => true, 'target' => ['id' => 't0.i0.target', 'resolved' => false, 'window' => null,
                'of' => ['id' => 't0.i0.target.of', 'resolved' => true, 'refersTo' => null]]]]]]];
        $kinds = [];
        foreach ((new ArtifactNodes($artifact))->nodes as $node) {
            $kinds[(string) $node->node] = $node->kind;
        }

        self::assertSame(['t0.i0.target.of' => 'selector', 't0.i0.target' => ArtifactNodes::CARD_EFFECT,
            't0.i0' => 'instruction', 't0' => 'effect'], $kinds);
    }

    /**
     * The definitions a property refers to, through `anyOf`, `items` and nested lists.
     *
     * @return list<string>
     */
    private static function references(mixed $schema): array
    {
        if (!\is_array($schema)) {
            return [];
        }
        $found = isset($schema['$ref']) ? [substr((string) $schema['$ref'], \strlen('#/$defs/'))] : [];
        foreach (['anyOf', 'items'] as $key) {
            $value = $schema[$key] ?? null;
            foreach (\is_array($value) && array_is_list($value) ? $value : [$value] as $child) {
                array_push($found, ...self::references($child));
            }
        }

        return $found;
    }
}
