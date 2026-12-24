<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Schema;

use App\Core\Validation\JsonSchemaValidatorInterface;

/**
 * The state contract's JSON schema (`Resources/Schema/GameState.schema.json`), read and applied through the Core's
 * contract `JsonSchemaValidatorInterface` (cyberpunk E8/1.3).
 *
 * <a id="couche"></a>
 * **It checks the FORM of a state**, on what the engine returns, before the session layer stores it. What a state may
 * mean — its invariants, the versions the engine reads — is the Rust engine's (`native/cyberpunk/src/state/version.rs`,
 * `native/cyberpunk/src/invariants/`).
 */
final class GameStateSchema
{
    public const string PATH = __DIR__ . '/../Resources/Schema/GameState.schema.json';

    public function __construct(
        private readonly JsonSchemaValidatorInterface $validator = new CyberpunkJsonSchemaValidator(),
    ) {
    }

    /** @return array<string, mixed> the schema, decoded */
    public static function schema(): array
    {
        $schema = json_decode((string) file_get_contents(self::PATH), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($schema)) {
            throw new \UnexpectedValueException('The state contract schema is not a JSON object.');
        }

        /** @var array<string, mixed> $schema */
        return $schema;
    }

    /** The version the schema's `$comment` names first, the one the engine writes (`state/version.rs`, `CURRENT`). */
    public static function version(): string
    {
        $comment = self::schema()['$comment'] ?? null;
        if (!is_string($comment) || 1 !== preg_match('/^Version (\d+\.\d+) /', $comment, $match)) {
            throw new \UnexpectedValueException('The state contract schema names no version in its $comment.');
        }

        return $match[1];
    }

    /**
     * @param array<mixed> $payload a stored state, decoded
     *
     * @return list<array{path:string,schema:string,message:string,type?:string}> empty when the payload holds the
     *                                                                             schema
     */
    public function violations(array $payload): array
    {
        return $this->validator->validate($payload, self::schema());
    }
}
