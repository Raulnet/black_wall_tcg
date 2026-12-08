<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Schema;

use App\Core\Validation\JsonSchemaValidatorInterface;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * The state contract's JSON schema (`Resources/Schema/GameState.schema.json`), read and applied through the Core's
 * contract `JsonSchemaValidatorInterface` (cyberpunk E8/1.3).
 *
 * <a id="couche"></a>
 * **It lives here and not in `Game/`**: the engine imports no Core contract (ADR 0662, `GameLayerGuardTest`), and
 * this class does — the validator it is given. The re-read that throws on an unknown version stays pure, in
 * `Game/State/GameStateVersion`; the schema is a second, separate check of the FORM, which the session layer (4.1)
 * runs on the payload it stores.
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

    /** The version the schema's `$comment` names first, which must be `GameStateVersion::CURRENT`. */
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

    /** @return list<array{path:string,schema:string,message:string,type?:string}> */
    public function violationsOf(GameState $state): array
    {
        return $this->violations($state->toArray());
    }
}
