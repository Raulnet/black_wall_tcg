<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Schema;

use App\Core\Validation\JsonSchemaValidatorInterface;

/**
 * The Core's contract `JsonSchemaValidatorInterface`, answered by this plugin's validator ({@see CyberpunkJsonSchema}).
 *
 * The Core has one implementation, which validates nothing (`NoopJsonSchemaValidator`), and no other plugin's
 * validator may be imported (ADR 0064): this one validates the keywords `CyberpunkJsonSchema` knows, and a schema
 * using another is refused by the tests of that schema (`CyberpunkJsonSchema::unsupportedKeywords()`).
 *
 * It is NOT the Core's default: `config/services.yaml` keeps the interface aliased to the Noop one, and wires this
 * implementation only where a Cyberpunk schema is read (`GameStateSchema`).
 */
final class CyberpunkJsonSchemaValidator implements JsonSchemaValidatorInterface
{
    public function validate(array $data, array $schema): array
    {
        /** @var array<string, mixed> $schema */
        $id = is_string($schema['$id'] ?? null) ? $schema['$id'] : '#';
        $violations = [];
        foreach (CyberpunkJsonSchema::validate($data, $schema) as $line) {
            [$path, $message] = array_pad(explode(' : ', $line, 2), 2, '');
            $violations[] = ['path' => $path, 'schema' => $id, 'message' => $message];
        }

        return $violations;
    }
}
