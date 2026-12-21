<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\Native;

use App\Plugin\CyberpunkTCG\Ast\AstCard;
use App\Plugin\CyberpunkTCG\Game\Ability\ArtifactAbilities;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Card\Characteristics;
use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;
use App\Plugin\CyberpunkTCG\Game\Card\Trigger;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCapabilities;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCoverage;

/**
 * <a id="l-export"></a>
 * The cards the Rust engine reads, and what the PHP engine reads of them — cyberpunk E11/1.4, written by
 * `cyberpunk:cards:native`.
 *
 * Two tracked files under `native/cyberpunk/`, the only directory the `cargo` container and the `engine` image see:
 *
 * - {@see EXPORT} — **the cards the Rust engine reads**: a header (the CardAst schema version and the closed
 *   vocabularies the schema declares), then one line per card, `{"printed": …, "ast": …}` — the card's fields of the
 *   tracked corpus the engine reads (`TrackedPrintedCorpus`, `CorpusCharacteristics`), as the corpus writes them, and
 *   its CardAst as the compiler produces it, the same document `cyberpunk:ast:generate` writes;
 * - {@see VECTOR} — **what the PHP engine reads of them**, the expected answer of the Rust test: the blind census of
 *   the artifacts ({@see CardAstCensus}) and, per card, the displayed name, the RAM and the {@see Characteristics} a
 *   game reads (`AbilityCharacteristics`), or the message the PHP engine throws for a card it cannot describe.
 * - {@see COVERAGE} — **the verdict of each printed line**, what `Effect\Triggered` reads to decide a line executed
 *   or skipped (`EngineCoverage::verdict()`, the raw verdict, before the `choice_options` adjustment the register
 *   applies): one entry per card, one per line, its state and its cause. Written since E11/3.29, which pends the
 *   lines a trigger meets.
 *
 * The CardAst is compiled in memory from the tracked corpus, as the coverage guard does, never read from the
 * gitignored artifacts: the guard sees the grammar of now. An artifact the schema refuses stops the export.
 */
final class NativeCards
{
    public const string EXPORT = 'native/cyberpunk/data/cards.json';
    public const string VECTOR = 'native/cyberpunk/tests/cards-vector.json';
    public const string COVERAGE = 'native/cyberpunk/data/coverage.json';

    /** The fields of a corpus card the engine reads (`TrackedPrintedCorpus::entry()`, `CorpusCharacteristics`). */
    public const array PRINTED = [
        'slug', 'name', 'subname', 'card_type', 'color', 'ram', 'cost', 'power', 'is_eddiable', 'classifications',
    ];

    /**
     * @param array<mixed>                                                               $corpus   `Cards/cards.json`
     * @param list<array{card: AstCard, artifact: array<string, mixed>, errors: list<string>}> $compiled
     * @param array<mixed>                                                               $schema   the CardAst schema
     *
     * @return array{export: string, vector: string, coverage: string, cards: int, census: array<string, mixed>}
     */
    public static function write(array $corpus, array $compiled, array $schema): array
    {
        $artifacts = [];
        foreach ($compiled as $one) {
            $slug = (string) ($one['artifact']['card']['slug'] ?? '');
            if ([] !== $one['errors']) {
                throw new \RuntimeException(sprintf('The schema refuses the CardAst of %s: %s', $slug, $one['errors'][0]));
            }
            $artifacts[$slug] = $one['artifact'];
        }
        $entries = [];
        foreach ((array) ($corpus['cards'] ?? []) as $entry) {
            $entries[(string) ($entry['slug'] ?? '')] = (array) $entry;
        }
        $abilities = new ArtifactAbilities($artifacts);
        $characteristics = new AbilityCharacteristics(
            TrackedPrintedCorpus::fromArray($corpus),
            $abilities,
        );
        $census = CardAstCensus::count(array_values($artifacts));
        $coverage = new EngineCoverage(EngineCapabilities::declared());
        $exported = [];
        $read = [];
        $verdicts = [];
        foreach ($artifacts as $slug => $artifact) {
            $entry = $entries[$slug] ?? throw new \RuntimeException(sprintf('No corpus card %s.', $slug));
            $printed = [];
            foreach (self::PRINTED as $key) {
                $printed[$key] = $entry[$key] ?? null;
            }
            $exported[] = ['printed' => $printed, 'ast' => $artifact];
            $read[] = self::read($characteristics, $slug);
            $lines = [];
            foreach ($abilities->abilities($slug)->lines as $line) {
                $lines[] = $coverage->verdict($line)->toArray();
            }
            $verdicts[] = ['card' => $slug, 'lines' => $lines];
        }

        return [
            'export' => self::document(self::header($schema, \count($exported)), 'cards', $exported),
            'vector' => self::document(['writtenBy' => 'php bin/console cyberpunk:cards:native',
                'export' => self::EXPORT, 'count' => \count($read), 'census' => $census], 'cards', $read),
            'coverage' => self::document(['writtenBy' => 'php bin/console cyberpunk:cards:native',
                'export' => self::COVERAGE, 'count' => \count($verdicts),
                'read' => 'EngineCoverage::verdict(), the raw verdict Effect\\Triggered reads'], 'cards', $verdicts),
            'cards' => \count($exported),
            'census' => $census,
        ];
    }

    /** @return array<string, mixed> what the PHP engine reads of one card */
    private static function read(AbilityCharacteristics $characteristics, string $slug): array
    {
        $card = $characteristics->corpus()->card($slug);
        $ram = $card->ram();
        $read = [
            'slug' => $slug,
            'displayName' => $card->displayName(),
            'isLegend' => $card->isLegend(),
            'ram' => null === $ram ? null : ['color' => $ram->color->value, 'amount' => $ram->amount],
        ];
        try {
            $one = $characteristics->characteristics($slug);
        } catch (\InvalidArgumentException $refused) {
            return $read + ['refused' => $refused->getMessage()];
        }

        return $read + ['characteristics' => [
            'type' => $one->type->value, 'cost' => $one->cost, 'sellTag' => $one->sellTag, 'power' => $one->power,
            'effectText' => $one->effectText, 'call' => $one->call, 'play' => $one->play,
            'triggers' => array_map(static fn (Trigger $trigger): string => $trigger->value, $one->triggers),
            'tags' => $one->tags, 'name' => $one->name, 'color' => $one->color,
        ]];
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
    private static function document(array $header, string $key, array $entries): string
    {
        $flags = \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE;
        $lines = array_map(static fn (mixed $entry): string => '    ' . json_encode($entry, $flags), $entries);

        return '{"header": ' . json_encode($header, $flags) . ",\n  \"" . $key . "\": [\n" . implode(",\n", $lines)
            . "\n  ]\n}\n";
    }
}
