<?php
declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound;

use PHPUnit\Framework\TestCase;

final class OpenAiSchemaCompatibilityTest extends TestCase
{
    private const SCHEMA_PATH = __DIR__ . '/../../../src/Plugin/Riftbound/Resources/Schema/CardAst.schema.json';

    public function test_schema_is_compatible_with_openai_structured_outputs(): void
    {
        $json = file_get_contents(self::SCHEMA_PATH);
        $this->assertIsString($json, 'Schema file must be readable');
        $schema = json_decode($json, true);
        $this->assertIsArray($schema, 'Schema must be valid JSON');

        // Draft 2020-12 declaration present
        $this->assertSame('https://json-schema.org/draft/2020-12/schema', $schema['$schema'] ?? null, 'Schema must declare Draft 2020-12');

        // Global bans
        $all = json_encode($schema, JSON_UNESCAPED_SLASHES);
        $this->assertIsString($all);
        $this->assertStringNotContainsString('"const"', $all, 'Schema must not contain const');
        $this->assertStringNotContainsString('"oneOf"', $all, 'Schema must not contain oneOf');

        $this->walk($schema, [], function (array $node, array $path): void {
            // Enforce object rules
            if (($node['type'] ?? null) === 'object') {
                TestCase::assertArrayHasKey('additionalProperties', $node, 'Object schemas must declare additionalProperties: false at ' . self::path($path));
                TestCase::assertFalse($node['additionalProperties'], 'Object schemas must set additionalProperties to false at ' . self::path($path));

                $props = $node['properties'] ?? [];
                if (is_array($props) && $props !== []) {
                    TestCase::assertArrayHasKey('required', $node, 'Objects with properties must declare required at ' . self::path($path));
                    $required = $node['required'];
                    TestCase::assertIsArray($required, 'required must be an array at ' . self::path($path));
                    foreach (array_keys($props) as $propName) {
                        TestCase::assertContains($propName, $required, sprintf('Property "%s" must be listed in required at %s', $propName, self::path($path)));
                    }
                }
            }

            // If normal property schema (not pure $ref or anyOf), enforce explicit type
            if (self::looksLikePropertySchema($node)) {
                TestCase::assertArrayHasKey('type', $node, 'Property schema must declare an explicit type at ' . self::path($path));
            }
        });
    }

    /**
     * Depth-first walk through schema-relevant keys.
     * @param array<mixed> $node
     * @param list<string|int> $path
     * @param callable(array,mixed):void $visitor
     */
    private function walk(array $node, array $path, callable $visitor): void
    {
        $visitor($node, $path);

        // Dive into known containers
        if (isset($node['$defs']) && is_array($node['$defs'])) {
            foreach ($node['$defs'] as $key => $child) {
                if (is_array($child)) {
                    $this->walk($child, array_merge($path, ['$defs', (string)$key]), $visitor);
                }
            }
        }

        if (isset($node['properties']) && is_array($node['properties'])) {
            foreach ($node['properties'] as $key => $child) {
                if (is_array($child)) {
                    $this->walk($child, array_merge($path, ['properties', (string)$key]), $visitor);
                }
            }
        }

        if (isset($node['items'])) {
            $child = $node['items'];
            if (is_array($child)) {
                $this->walk($child, array_merge($path, ['items']), $visitor);
            } elseif (is_array($child = $child ?? null)) {
                // noop: handled
            }
        }

        if (isset($node['anyOf']) && is_array($node['anyOf'])) {
            foreach ($node['anyOf'] as $idx => $child) {
                if (is_array($child)) {
                    $this->walk($child, array_merge($path, ['anyOf', (string)$idx]), $visitor);
                }
            }
        }
    }

    /**
     * @param array<mixed> $schema
     */
    private static function looksLikePropertySchema(array $schema): bool
    {
        if (array_key_exists('$ref', $schema)) {
            return false; // pure $ref is fine
        }
        if (array_key_exists('anyOf', $schema)) {
            return false; // unions ok
        }
        // If it declares constraints typical to a schema, require explicit type
        foreach (['enum','const','minimum','maximum','pattern','properties','items','format','minLength','maxLength','type'] as $k) {
            if (array_key_exists($k, $schema)) {
                return !array_key_exists('type', $schema) || $k === 'type';
            }
        }
        // Default: when in doubt, not a property schema
        return false;
    }

    /**
     * @param list<string|int> $path
     */
    private static function path(array $path): string
    {
        return '$' . implode('.', array_map(static fn($p) => (string)$p, $path));
    }
}
