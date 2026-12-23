<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Schema;

/**
 * The form of a replayable scenario case (`Resources/Schema/Scenario.schema.json`) and of the book of cards it names,
 * a fixture several cases share (`Resources/Schema/ScenarioBook.schema.json`) — cyberpunk E12/1.2, their document is
 * `document/engine/scenario.md`.
 *
 * Each embeds a document that already has its schema and is not described again: a state is held to
 * `GameState.schema.json`, a CardAst to `CardAst.schema.json`. This class adds the two rules no schema says here:
 * the last state a case holds is written whole, never by its digest; a book holds a card once.
 *
 * It reads the state's schema from its file and not through `GameStateSchema`, which imports the engine: a case outlives
 * the PHP engine (E12/5.3).
 */
final class ScenarioSchema
{
    public const string PATH = __DIR__ . '/../Resources/Schema/Scenario.schema.json';
    public const string BOOK_PATH = __DIR__ . '/../Resources/Schema/ScenarioBook.schema.json';
    private const string STATE = __DIR__ . '/../Resources/Schema/GameState.schema.json';
    private const string CARD_AST = __DIR__ . '/../Resources/Schema/CardAst.schema.json';

    /** @return array<string, mixed> the schema, decoded */
    public static function schema(): array
    {
        return self::read(self::PATH);
    }

    /** @return array<string, mixed> the schema of a book of cards, decoded */
    public static function bookSchema(): array
    {
        return self::read(self::BOOK_PATH);
    }

    /**
     * The violations of a case alone; the book it names is a file of its own, held by {@see bookViolations()}.
     *
     * @param array<mixed> $case a case, decoded
     *
     * @return list<string> one line per violation, its path from the root of the case; empty when the case holds
     */
    public static function violations(array $case): array
    {
        $violations = CyberpunkJsonSchema::validate($case, self::schema());
        if ([] !== $violations) {
            return $violations; // the embedded documents are read only where the case has its form
        }
        $states = self::states($case);
        $last = array_key_last($states);
        if (!isset($states[$last]['payload'])) {
            $violations[] = $last . ' : le dernier état du cas s\'écrit entier';
        }
        $stateSchema = self::read(self::STATE);
        foreach ($states as $path => $state) {
            $payload = self::embedded($path . '.payload', $state['payload'] ?? null, $stateSchema);
            $violations = [...$violations, ...$payload];
        }

        return $violations;
    }

    /**
     * @param array<mixed> $book a book of cards, decoded
     *
     * @return list<string> one line per violation, its path from the root of the book; empty when the book holds
     */
    public static function bookViolations(array $book): array
    {
        $violations = CyberpunkJsonSchema::validate($book, self::bookSchema());
        if ([] !== $violations) {
            return $violations;
        }
        $astSchema = self::read(self::CARD_AST);
        $seen = [];
        foreach ($book['cards'] as $rank => $card) {
            $path = sprintf('$.cards[%d]', $rank);
            $slug = $card['printed']['slug'];
            if (isset($seen[$slug])) {
                $violations[] = sprintf('%s.printed.slug : « %s » est deux fois dans le livre', $path, $slug);
            }
            $seen[$slug] = true;
            $violations = [...$violations, ...self::embedded($path . '.ast', $card['ast'], $astSchema)];
        }

        return $violations;
    }

    /**
     * The states of a case, the start then each state a gesture leaves, by their path.
     *
     * @param array<mixed> $case
     *
     * @return non-empty-array<string, array<string, mixed>>
     */
    private static function states(array $case): array
    {
        $states = ['$.start' => $case['start']];
        foreach ($case['gestures'] as $rank => $gesture) {
            $state = $gesture['expected']['result']['state'] ?? null;
            if (null !== $state) {
                $path = sprintf('$.gestures[%d].expected.result.state', $rank);
                $states[$path] = $state;
            }
        }

        return $states;
    }

    /**
     * @param array<mixed>|null    $document `null` when the case writes none there: a digest, a card without CardAst
     * @param array<string, mixed> $schema
     *
     * @return list<string>
     */
    private static function embedded(string $path, ?array $document, array $schema): array
    {
        return null === $document ? [] : array_map(
            static fn (string $line): string => $path . substr($line, 1), // `$.turn : …` read from the case's root
            CyberpunkJsonSchema::validate($document, $schema),
        );
    }

    /** @return array<string, mixed> */
    private static function read(string $path): array
    {
        /** @var array<string, mixed> $schema */
        $schema = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        return $schema;
    }
}
