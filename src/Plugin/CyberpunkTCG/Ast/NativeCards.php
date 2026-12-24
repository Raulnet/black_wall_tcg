<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast;

/**
 * <a id="l-export"></a>
 * The cards the Rust engine reads — cyberpunk E11/1.4, written by `cyberpunk:cards:native` from the compiler and the
 * printed corpus alone: no class of `Game/` is read here (E12/3.5).
 *
 * {@see EXPORT} is tracked under `native/cyberpunk/`, the only directory the `cargo` container and the `engine` image
 * see: a header (the CardAst schema version and the closed vocabularies the schema declares), then one line per card,
 * `{"printed": …, "ast": …}` — the card's fields of the tracked corpus the engine reads, as the corpus writes them, and
 * its CardAst as the compiler produces it, the same document `cyberpunk:ast:generate` writes.
 *
 * Two files are derived from it and are not written here: the verdict of each printed line
 * (`make cyberpunk-rust-coverage`, E12/3.6) and the register per card and per Set (`make cyberpunk-engine-coverage`),
 * both computed by the Rust engine. What the PHP engine reads of the cards is a check apart
 * (`cyberpunk:cards:vector`).
 *
 * The CardAst is compiled in memory from the tracked corpus, as the coverage guard does, never read from the
 * gitignored artifacts: the guard sees the grammar of now. An artifact the schema refuses stops the export.
 */
final class NativeCards
{
    public const string EXPORT = 'native/cyberpunk/data/cards.json';

    /** The fields of a corpus card the engine reads. */
    public const array PRINTED = [
        'slug', 'name', 'subname', 'card_type', 'color', 'ram', 'cost', 'power', 'is_eddiable', 'classifications',
    ];

    /**
     * @param array<mixed>                                                               $corpus   `Cards/cards.json`
     * @param list<array{card: AstCard, artifact: array<string, mixed>, errors: list<string>}> $compiled
     * @param array<mixed>                                                               $schema   the CardAst schema
     *
     * @return string the content of {@see EXPORT}
     */
    public static function export(array $corpus, array $compiled, array $schema): string
    {
        $entries = [];
        foreach ((array) ($corpus['cards'] ?? []) as $entry) {
            $entries[(string) ($entry['slug'] ?? '')] = (array) $entry;
        }
        $exported = [];
        foreach (self::artifacts($compiled) as $slug => $artifact) {
            $entry = $entries[$slug] ?? throw new \RuntimeException(sprintf('No corpus card %s.', $slug));
            $printed = [];
            foreach (self::PRINTED as $key) {
                $printed[$key] = $entry[$key] ?? null;
            }
            $exported[] = ['printed' => $printed, 'ast' => $artifact];
        }

        return self::document(self::header($schema, \count($exported)), $exported);
    }

    /**
     * @param list<array{card: AstCard, artifact: array<string, mixed>, errors: list<string>}> $compiled
     *
     * @return array<string, array<string, mixed>> each CardAst by slug, in corpus order; one the schema refuses throws
     */
    public static function artifacts(array $compiled): array
    {
        $artifacts = [];
        foreach ($compiled as $one) {
            $slug = (string) ($one['artifact']['card']['slug'] ?? '');
            if ([] !== $one['errors']) {
                throw new \RuntimeException(sprintf('The schema refuses the CardAst of %s: %s', $slug, $one['errors'][0]));
            }
            $artifacts[$slug] = $one['artifact'];
        }

        return $artifacts;
    }

    /**
     * @param array<mixed> $schema
     *
     * @return array<string, mixed>
     */
    private static function header(array $schema, int $count): array
    {
        $kinds = [];
        foreach ((array) ($schema['$defs'] ?? []) as $definition) {
            $kind = $definition['properties']['kind']['const'] ?? null;
            \is_string($kind) && $kinds[$kind] = true;
        }
        ksort($kinds, \SORT_STRING);

        return [
            'schemaVersion' => $schema['properties']['schemaVersion']['const'] ?? null,
            'schema' => 'src/Plugin/CyberpunkTCG/Resources/Schema/CardAst.schema.json',
            'corpus' => 'src/Plugin/CyberpunkTCG/Cards/cards.json',
            'writtenBy' => 'php bin/console cyberpunk:cards:native',
            'count' => $count,
            'vocabulary' => [
                'genres' => $schema['$defs']['Line']['properties']['genre']['enum'] ?? [],
                'nodeKinds' => array_keys($kinds),
                'verbs' => $schema['$defs']['VerbId']['enum'] ?? [],
                'keywords' => $schema['$defs']['KeywordId']['enum'] ?? [],
            ],
        ];
    }

    /**
     * One entry per line, so that a diff names the cards that moved.
     *
     * @param array<string, mixed> $header
     * @param list<mixed>          $entries
     */
    public static function document(array $header, array $entries): string
    {
        $flags = \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE;
        $lines = array_map(static fn (mixed $entry): string => '    ' . json_encode($entry, $flags), $entries);

        return '{"header": ' . json_encode($header, $flags) . ",\n  \"cards\": [\n" . implode(",\n", $lines)
            . "\n  ]\n}\n";
    }
}
