<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Schema;

/**
 * **A validator of the Draft 2020-12 keywords the One Piece schemas use, and of nothing else** (one-piece E1/1.2,
 * promoted from `tests/` to the plugin by E4/3.2).
 *
 * No JSON Schema validator runs in the Core (`NoopJsonSchemaValidator` accepts everything), so the plugin's schemas
 * are held by this subset — in their tests, and since E4/3.2 in production by `OnePieceAstValidator`. It is CLOSED
 * on purpose: {@see self::unsupportedKeywords()} lists any schema keyword outside {@see self::ANNOTATIONS} and
 * {@see self::ASSERTIONS}, and each schema test asserts that list is empty — a keyword this class does not evaluate
 * would otherwise pass in silence. Each assertion keyword has its own accept/refuse case in `JsonSchemaSubsetTest`.
 *
 * `additionalProperties` is evaluated as `false` only, the one form the plugin's schemas write. A plugin's tool, never
 * another's (ADR 0064).
 */
final class JsonSchemaSubset
{
    /** Keywords that carry no assertion. */
    public const ANNOTATIONS = ['$schema', '$id', 'title', 'description', '$comment', '$defs'];

    /** The assertion and applicator keywords evaluated here — the closed subset. */
    public const ASSERTIONS = [
        'type', 'const', 'enum', 'pattern', 'minLength', 'minimum', 'minItems', 'maxItems', 'uniqueItems',
        'contains', 'minContains', 'maxContains', 'required', 'additionalProperties', 'properties', 'items', '$ref',
        'anyOf', 'allOf', 'if', 'then',
    ];

    private const SUBSCHEMA = ['items', 'contains', 'if', 'then'];
    private const SUBSCHEMA_LIST = ['anyOf', 'allOf'];
    private const SUBSCHEMA_MAP = ['properties', '$defs'];

    /**
     * The JSON pointer of every keyword of the schema outside the subset.
     *
     * @param array<mixed> $schema
     *
     * @return list<string>
     */
    public static function unsupportedKeywords(array $schema, string $path = '#'): array
    {
        $unknown = [];
        foreach ($schema as $key => $value) {
            if (!in_array($key, [...self::ANNOTATIONS, ...self::ASSERTIONS], true)) {
                $unknown[] = "{$path}/{$key}";
            }
            if (!is_array($value)) {
                continue;
            }
            $children = match (true) {
                in_array($key, self::SUBSCHEMA, true) => [$key => $value],
                in_array($key, self::SUBSCHEMA_LIST, true), in_array($key, self::SUBSCHEMA_MAP, true) => array_combine(
                    array_map(static fn (int|string $name): string => "{$key}/{$name}", array_keys($value)),
                    $value,
                ),
                default => [],
            };
            foreach ($children as $name => $child) {
                array_push($unknown, ...self::unsupportedKeywords((array) $child, "{$path}/{$name}"));
            }
        }

        return $unknown;
    }

    /**
     * Every error of the document against the schema, as `{path}: {message}`; an empty list means valid.
     *
     * @param array<mixed> $schema
     *
     * @return list<string>
     */
    public static function validate(mixed $data, array $schema): array
    {
        return array_map(
            static fn (array $violation): string => "{$violation['path']}: {$violation['message']}",
            self::violations($data, $schema),
        );
    }

    /**
     * The same errors, each with the JSON path of the faulty value and the schema keyword it breaks — in the order
     * the document is walked, depth first, so two runs give the same list.
     *
     * @param array<mixed> $schema
     *
     * @return list<array{path: string, keyword: string, message: string}>
     */
    public static function violations(mixed $data, array $schema): array
    {
        $errors = [];
        self::check($data, $schema, $schema, '$', $errors);

        return $errors;
    }

    /**
     * @param array<mixed> $schema
     * @param array<mixed> $root
     * @param list<array{path: string, keyword: string, message: string}> $errors
     */
    private static function check(mixed $data, array $schema, array $root, string $path, array &$errors): void
    {
        if (isset($schema['$ref'])) {
            $name = substr((string) $schema['$ref'], strlen('#/$defs/'));
            self::check($data, $root['$defs'][$name], $root, $path, $errors);
        }
        if (array_key_exists('const', $schema) && $data !== $schema['const']) {
            $errors[] = self::fault($path, 'const', 'not the constant');
        }
        if (isset($schema['enum']) && !in_array($data, $schema['enum'], true)) {
            $errors[] = self::fault($path, 'enum', 'outside the enum');
        }
        $types = (array) ($schema['type'] ?? []);
        $matchesType = static fn (string $type): bool => self::hasType($data, $type);
        if ($types !== [] && array_filter($types, $matchesType) === []) {
            $errors[] = self::fault($path, 'type', 'not of type ' . implode('|', $types));

            return;
        }
        self::checkApplicators($data, $schema, $root, $path, $errors);
        if (is_string($data)) {
            self::checkString($data, $schema, $path, $errors);
        }
        if (is_int($data) && isset($schema['minimum']) && $data < $schema['minimum']) {
            $errors[] = self::fault($path, 'minimum', 'below the minimum');
        }
        if (is_array($data) && array_is_list($data) && ($types === [] || in_array('array', $types, true))) {
            self::checkArray($data, $schema, $root, $path, $errors);
        }
        if (is_array($data) && ($data === [] || !array_is_list($data))
            && ($types === [] || in_array('object', $types, true))) {
            self::checkObject($data, $schema, $root, $path, $errors);
        }
    }

    /**
     * `allOf`, `anyOf`, and `if`/`then` — `then` applies only when the data raises no error against `if`.
     *
     * @param array<mixed> $schema
     * @param array<mixed> $root
     * @param list<array{path: string, keyword: string, message: string}> $errors
     */
    private static function checkApplicators(
        mixed $data,
        array $schema,
        array $root,
        string $path,
        array &$errors,
    ): void {
        foreach ($schema['allOf'] ?? [] as $branch) {
            self::check($data, $branch, $root, $path, $errors);
        }
        if (isset($schema['anyOf'])) {
            $passing = array_filter(
                $schema['anyOf'],
                static fn (array $branch): bool => self::errorsOf($data, $branch, $root) === [],
            );
            if ($passing === []) {
                $errors[] = self::fault($path, 'anyOf', 'no branch of anyOf');
            }
        }
        if (isset($schema['if'], $schema['then']) && self::errorsOf($data, $schema['if'], $root) === []) {
            self::check($data, $schema['then'], $root, $path, $errors);
        }
    }

    /**
     * @param array<mixed> $schema
     * @param list<array{path: string, keyword: string, message: string}> $errors
     */
    private static function checkString(string $data, array $schema, string $path, array &$errors): void
    {
        if (mb_strlen($data) < ($schema['minLength'] ?? 0)) {
            $errors[] = self::fault($path, 'minLength', 'too short');
        }
        // `~` and not `/` as delimiter: a pattern such as `^https://` holds slashes, which would end the regex.
        $pattern = isset($schema['pattern']) ? '~' . str_replace('~', '\\~', $schema['pattern']) . '~u' : null;
        if ($pattern !== null && preg_match($pattern, $data) !== 1) {
            $errors[] = self::fault($path, 'pattern', "does not match {$schema['pattern']}");
        }
    }

    /**
     * @param list<mixed> $data
     * @param array<mixed> $schema
     * @param array<mixed> $root
     * @param list<array{path: string, keyword: string, message: string}> $errors
     */
    private static function checkArray(array $data, array $schema, array $root, string $path, array &$errors): void
    {
        if (count($data) < ($schema['minItems'] ?? 0)) {
            $errors[] = self::fault($path, 'minItems', 'too few items');
        }
        if (isset($schema['maxItems']) && count($data) > $schema['maxItems']) {
            $errors[] = self::fault($path, 'maxItems', 'too many items');
        }
        $encoded = array_map(static fn (mixed $item): string => (string) json_encode($item), $data);
        if (($schema['uniqueItems'] ?? false) === true && count(array_unique($encoded)) !== count($data)) {
            $errors[] = self::fault($path, 'uniqueItems', 'duplicate items');
        }
        if (isset($schema['contains'])) {
            $matching = count(array_filter(
                $data,
                static fn (mixed $item): bool => self::errorsOf($item, $schema['contains'], $root) === [],
            ));
            if ($matching < ($schema['minContains'] ?? 1)) {
                $errors[] = self::fault($path, 'minContains', 'too few items match contains');
            }
            if (isset($schema['maxContains']) && $matching > $schema['maxContains']) {
                $errors[] = self::fault($path, 'maxContains', 'too many items match contains');
            }
        }
        foreach ($data as $index => $item) {
            if (isset($schema['items'])) {
                self::check($item, $schema['items'], $root, "{$path}[{$index}]", $errors);
            }
        }
    }

    /**
     * @param array<mixed> $data
     * @param array<mixed> $schema
     * @param array<mixed> $root
     * @param list<array{path: string, keyword: string, message: string}> $errors
     */
    private static function checkObject(array $data, array $schema, array $root, string $path, array &$errors): void
    {
        foreach ($schema['required'] ?? [] as $required) {
            if (!array_key_exists($required, $data)) {
                $errors[] = self::fault($path, 'required', "missing {$required}");
            }
        }
        $properties = $schema['properties'] ?? [];
        foreach ($data as $key => $value) {
            if (isset($properties[$key])) {
                self::check($value, $properties[$key], $root, "{$path}.{$key}", $errors);
            } elseif (($schema['additionalProperties'] ?? true) === false) {
                $errors[] = self::fault($path, 'additionalProperties', "unexpected property {$key}");
            }
        }
    }

    /**
     * @return array{path: string, keyword: string, message: string}
     */
    private static function fault(string $path, string $keyword, string $message): array
    {
        return ['path' => $path, 'keyword' => $keyword, 'message' => $message];
    }

    /**
     * @param array<mixed> $schema
     * @param array<mixed> $root
     *
     * @return list<array{path: string, keyword: string, message: string}>
     */
    private static function errorsOf(mixed $data, array $schema, array $root): array
    {
        $errors = [];
        self::check($data, $schema, $root, '$', $errors);

        return $errors;
    }

    private static function hasType(mixed $data, string $type): bool
    {
        return match ($type) {
            'object' => is_array($data) && ($data === [] || !array_is_list($data)),
            'array' => is_array($data) && array_is_list($data),
            'string' => is_string($data),
            'boolean' => is_bool($data),
            'integer' => is_int($data),
            'null' => $data === null,
            default => false,
        };
    }
}
