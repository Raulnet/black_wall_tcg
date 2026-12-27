<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Schema;

/**
 * The few JSON Schema (Draft 2020-12) keywords this plugin's schemas use, validated — and nothing else.
 *
 * The Core's `JsonSchemaValidatorInterface` has one implementation, which validates nothing, and no other plugin's
 * validator may be imported (ADR 0064): this one is written for Cyberpunk. {@see unsupportedKeywords()} lists every
 * keyword of a schema it does NOT validate, so that a test can refuse a schema that would silently outgrow it.
 */
final class CyberpunkJsonSchema
{
    /** Keywords that only annotate: read by a human, never validated. */
    private const ANNOTATIONS = ['$schema', '$id', 'title', 'description', '$comment', '$defs'];

    private const VALIDATED = [
        'type', 'const', 'enum', 'required', 'properties', 'additionalProperties', 'items', 'minItems', 'pattern',
        'minLength', '$ref', 'anyOf', 'minimum', 'maximum', 'maxItems', 'uniqueItems', 'multipleOf',
    ];

    /**
     * @param array<string, mixed> $schema
     *
     * @return list<string> one line per violation, `$.keywords[0].rule : …`; empty when the document validates
     */
    public static function validate(mixed $document, array $schema): array
    {
        return (new self($schema))->check($document, $schema, '$');
    }

    /**
     * @param array<string, mixed> $schema
     *
     * @return list<string> every keyword of the schema, at any depth, this class neither validates nor ignores
     */
    public static function unsupportedKeywords(array $schema): array
    {
        $unsupported = [];
        foreach ($schema as $keyword => $value) {
            if (!\in_array($keyword, [...self::ANNOTATIONS, ...self::VALIDATED], true)) {
                $unsupported[] = (string) $keyword;
            }
            foreach (self::subschemas($keyword, $value) as $subschema) {
                $unsupported = [...$unsupported, ...self::unsupportedKeywords($subschema)];
            }
        }

        return array_values(array_unique($unsupported));
    }

    /** @param array<string, mixed> $root */
    private function __construct(private readonly array $root)
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function subschemas(int|string $keyword, mixed $value): array
    {
        if (!\is_array($value)) {
            return [];
        }
        $children = match ($keyword) {
            'properties', '$defs', 'anyOf' => $value,
            'items' => [$value],
            default => [],
        };

        return array_values(array_filter($children, 'is_array'));
    }

    /**
     * @param array<string, mixed> $schema
     *
     * @return list<string>
     */
    private function check(mixed $value, array $schema, string $path): array
    {
        if (\is_string($schema['$ref'] ?? null)) {
            return $this->check($value, $this->resolve($schema['$ref']), $path);
        }
        if (\is_array($schema['anyOf'] ?? null)) {
            foreach ($schema['anyOf'] as $branch) {
                if (\is_array($branch) && $this->check($value, $branch, $path) === []) {
                    return [];
                }
            }

            return [$path.' : aucune branche de anyOf ne valide'];
        }
        $errors = $this->checkScalar($value, $schema, $path);
        if ($errors !== []) {
            return $errors;
        }
        if (\is_array($value) && array_is_list($value) && $this->allows($schema, 'array')) {
            return $this->checkList($value, $schema, $path);
        }
        if (\is_array($value)) {
            return $this->checkObject($value, $schema, $path);
        }

        return [];
    }

    /**
     * @param array<string, mixed> $schema
     *
     * @return list<string>
     */
    private function checkScalar(mixed $value, array $schema, string $path): array
    {
        if (\array_key_exists('const', $schema) && $value !== $schema['const']) {
            return [\sprintf('%s : attendu %s', $path, json_encode($schema['const']))];
        }
        if (\is_array($schema['enum'] ?? null) && !\in_array($value, $schema['enum'], true)) {
            return [\sprintf('%s : hors de l\'énumération', $path)];
        }
        if (isset($schema['type']) && !$this->hasType($value, $schema['type'])) {
            return [\sprintf('%s : type attendu %s', $path, json_encode($schema['type']))];
        }
        if (\is_int($value) || \is_float($value)) {
            return $this->checkBounds($value, $schema, $path);
        }
        if (\is_string($value)) {
            if (\is_int($schema['minLength'] ?? null) && mb_strlen($value) < $schema['minLength']) {
                return [$path.' : trop court'];
            }
            if (\is_string($schema['pattern'] ?? null) && preg_match('/'.$schema['pattern'].'/u', $value) !== 1) {
                return [\sprintf('%s : « %s » ne suit pas %s', $path, $value, $schema['pattern'])];
            }
        }

        return [];
    }

    /**
     * @param array<string, mixed> $schema
     *
     * @return list<string>
     */
    private function checkBounds(int|float $value, array $schema, string $path): array
    {
        if (\is_int($schema['minimum'] ?? null) && $value < $schema['minimum']) {
            return [\sprintf('%s : %s est sous le minimum %d', $path, $value, $schema['minimum'])];
        }
        if (\is_int($schema['maximum'] ?? null) && $value > $schema['maximum']) {
            return [\sprintf('%s : %s dépasse le maximum %d', $path, $value, $schema['maximum'])];
        }
        if (\is_int($schema['multipleOf'] ?? null) && 0.0 !== fmod((float) $value, $schema['multipleOf'])) {
            return [\sprintf('%s : %s n\'est pas un multiple de %d', $path, $value, $schema['multipleOf'])];
        }

        return [];
    }

    /**
     * @param list<mixed> $value
     * @param array<string, mixed> $schema
     *
     * @return list<string>
     */
    private function checkList(array $value, array $schema, string $path): array
    {
        if (\is_int($schema['minItems'] ?? null) && \count($value) < $schema['minItems']) {
            return [$path.' : trop peu d\'éléments'];
        }
        if (\is_int($schema['maxItems'] ?? null) && \count($value) > $schema['maxItems']) {
            return [$path.' : trop d\'éléments'];
        }
        if (true === ($schema['uniqueItems'] ?? false) && self::repeats($value)) {
            return [$path.' : un élément y est deux fois'];
        }
        $errors = [];
        if (\is_array($schema['items'] ?? null)) {
            foreach ($value as $i => $item) {
                $errors = [...$errors, ...$this->check($item, $schema['items'], \sprintf('%s[%d]', $path, $i))];
            }
        }

        return $errors;
    }

    /** @param list<mixed> $items */
    private static function repeats(array $items): bool
    {
        $written = array_map(
            static fn (mixed $item): string => json_encode(self::sorted($item), \JSON_THROW_ON_ERROR),
            $items,
        );

        return \count(array_unique($written)) < \count($written);
    }

    /** The value with the keys of every object in one order: two objects are the same whatever their key order. */
    private static function sorted(mixed $value): mixed
    {
        if (!\is_array($value)) {
            return $value;
        }
        if (!array_is_list($value)) {
            ksort($value);
        }

        return array_map(self::sorted(...), $value);
    }

    /**
     * @param array<mixed> $value
     * @param array<string, mixed> $schema
     *
     * @return list<string>
     */
    private function checkObject(array $value, array $schema, string $path): array
    {
        $errors = [];
        foreach (\is_array($schema['required'] ?? null) ? $schema['required'] : [] as $required) {
            if (!\array_key_exists($required, $value)) {
                $errors[] = \sprintf('%s.%s : requis', $path, $required);
            }
        }
        $properties = \is_array($schema['properties'] ?? null) ? $schema['properties'] : [];
        foreach ($value as $key => $item) {
            if (\is_array($properties[$key] ?? null)) {
                $errors = [...$errors, ...$this->check($item, $properties[$key], $path.'.'.$key)];
            } elseif (($schema['additionalProperties'] ?? true) === false) {
                $errors[] = \sprintf('%s.%s : propriété non déclarée', $path, $key);
            }
        }

        return $errors;
    }

    /** @param array<string, mixed> $schema */
    private function allows(array $schema, string $type): bool
    {
        return !isset($schema['type']) || \in_array($type, (array) $schema['type'], true);
    }

    private function hasType(mixed $value, mixed $types): bool
    {
        foreach ((array) $types as $type) {
            $matches = match ($type) {
                'object' => \is_array($value) && ($value === [] || !array_is_list($value)),
                'array' => \is_array($value) && array_is_list($value),
                'string' => \is_string($value),
                'boolean' => \is_bool($value),
                'integer' => \is_int($value),
                'number' => \is_int($value) || \is_float($value),
                'null' => $value === null,
                default => false,
            };
            if ($matches) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, mixed> */
    private function resolve(string $ref): array
    {
        if (!str_starts_with($ref, '#/$defs/') || !\is_array($this->root['$defs'][substr($ref, 8)] ?? null)) {
            throw new \InvalidArgumentException(\sprintf('$ref non résolu : %s', $ref));
        }

        return $this->root['$defs'][substr($ref, 8)];
    }
}
