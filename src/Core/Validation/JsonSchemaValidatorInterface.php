<?php

declare(strict_types=1);

namespace App\Core\Validation;

interface JsonSchemaValidatorInterface
{
    /**
     * Validates data (decoded JSON) against the provided JSON Schema (decoded JSON).
     *
     * @param array<mixed> $data
     * @param array<mixed> $schema
     * @return list<array{path:string,schema:string,message:string,type?:string}>
     *         Empty list means valid; otherwise each entry describes a violation.
     */
    public function validate(array $data, array $schema): array;
}
