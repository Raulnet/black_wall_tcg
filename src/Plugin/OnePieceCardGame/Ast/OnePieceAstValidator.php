<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast;

use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * **Whether a compiled artifact is what `CardAst.schema.json` 1.0 describes** (one-piece E4/3.2) — pure, no database,
 * and it corrects nothing.
 *
 * Two passes, in this order: the schema, by the plugin's closed subset ({@see JsonSchemaSubset} — the schema uses no
 * keyword outside it, `CardAstSchemaTest` holds that), then the three checks a JSON Schema cannot hold
 * ({@see OnePieceAstIntegrity}): each `source` is the fragment of its section at its positions, each node identifier
 * is unique, each anaphora names an EARLIER selector. The second pass therefore needs the two sections of the card's
 * English face, `english.text` and `english.triggerText` (ADR 0208).
 *
 * The schema is read once, on the first call, from `Resources/Schema/`.
 */
final class OnePieceAstValidator
{
    /** @var array<mixed>|null */
    private ?array $schema = null;

    public function __construct(
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Resources/Schema/CardAst.schema.json')]
        private readonly string $schemaFile,
    ) {
    }

    /**
     * @param array<mixed> $artifact    the decoded artifact of one card number
     * @param string|null  $text        the English `text` of that number, `null` when it has none
     * @param string|null  $triggerText its English `[Trigger]`, `null` when it has none
     */
    public function validate(array $artifact, ?string $text, ?string $triggerText): OnePieceAstValidation
    {
        $violations = array_map(
            static fn (array $fault): OnePieceAstViolation => new OnePieceAstViolation(
                $fault['path'],
                $fault['keyword'],
                $fault['message'],
            ),
            JsonSchemaSubset::violations($artifact, $this->schema()),
        );
        $sections = ['text' => (string) $text, 'trigger' => (string) $triggerText];
        array_push(
            $violations,
            ...OnePieceAstIntegrity::misplacedSources($artifact, $sections),
            ...OnePieceAstIntegrity::brokenIdentifiers($artifact),
        );

        return new OnePieceAstValidation($violations);
    }

    /**
     * @return array<mixed>
     */
    private function schema(): array
    {
        if ($this->schema === null) {
            $decoded = json_decode((string) file_get_contents($this->schemaFile), true, 512, \JSON_THROW_ON_ERROR);
            if (!is_array($decoded)) {
                throw new \UnexpectedValueException("{$this->schemaFile} is not a JSON Schema");
            }
            $this->schema = $decoded;
        }

        return $this->schema;
    }
}
