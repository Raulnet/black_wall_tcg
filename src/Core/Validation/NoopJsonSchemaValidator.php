<?php

declare(strict_types=1);

namespace App\Core\Validation;

/**
 * Placeholder validator that forces callers to provide a real implementation or mock.
 */
final class NoopJsonSchemaValidator implements JsonSchemaValidatorInterface
{
    public function validate(array $data, array $schema): array
    {
        // Intentionally do nothing. Return empty to not block local runs.
        // Real validation should be injected in production or covered in tests by mocks.
        return [];
    }
}
