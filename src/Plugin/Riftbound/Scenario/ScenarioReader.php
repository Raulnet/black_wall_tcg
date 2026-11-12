<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

use App\Plugin\Riftbound\Exception\InvalidScenario;
use App\Plugin\Riftbound\Game\Clock\ModeClock;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceBand;
use InvalidArgumentException;
use JsonException;
use LogicException;

/**
 * **Le lecteur d'un fichier de scénario, et la seule validation réelle de son format** (task 2.12).
 *
 * `JsonSchemaValidatorInterface` n'a qu'une implémentation qui ne valide rien (`NoopJsonSchemaValidator`), donc
 * `Resources/Schema/Scenario.schema.json` (task 1.10) ne se tient que par ce lecteur. Il refuse, dans cet ordre :
 * un JSON qui ne se décode pas, une `formatVersion` absente ou hors de {@see Scenario::FORMAT_VERSIONS}, toute
 * clef que le format ne déclare pas (avec son chemin, `lines[1].foo`), toute clef requise absente, tout type
 * inattendu, une valeur hors d'une liste fermée, un `slug` qui n'est pas le nom du fichier — puis construit les
 * objets de la task 1.11, qui lèvent leurs propres refus. Tout refus est un {@see InvalidScenario} qui porte le
 * fichier lu (`#refus-du-lecteur`).
 *
 * <a id="forme-declaree"></a>
 * **{@see self::SHAPE} et {@see self::FAMILIES} sont la forme que ce lecteur accepte**, et un test
 * (`ScenarioReaderTest`) les tient ÉGALES à celle du schéma, dans les deux sens : chaque propriété déclarée par
 * le schéma est une clef que ce lecteur lit, chaque clef qu'il lit est déclarée par le schéma. Une clef acceptée
 * sans être lue lève une `LogicException` ({@see ScenarioJsonNode} `#lu-ou-refuse`).
 *
 * <a id="behaviour-non-verifie"></a>
 * **`seat_under_test.behaviour` n'est vérifié ici que comme un texte non vide.** La liste fermée des
 * comportements est `RiftboundSessionSetup::seatBehaviours()`, et une partie en est lue en BASE
 * (`heuristic_weights`, les profils notés) : la vérifier demanderait à un lecteur de fichier une connexion qu'il
 * n'a pas. Un `behaviour` inconnu est refusé par le coureur de la task 3.10, au moment où il résout le siège —
 * là où la base existe.
 *
 * <a id="deux-versions"></a>
 * **Deux versions, un lecteur** (task E3/1.18, ADR 0172) : la forme déclarée est celle de la v2, et une clef que
 * seule la v2 déclare (`reference_band`, `clock`, `draft`, `position.from_state`) est REFUSÉE dans un fichier v1
 * (`not_in_format_version`) avant toute lecture — un v1 rend donc exactement l'objet qu'il rendait. L'état gelé
 * d'un `from_state` est une charge OPAQUE ({@see self::OPAQUE}, `ScenarioJsonNode` `#charge-opaque`) : son contrat
 * est la `schemaVersion` de `Boardgame`, tenue par `ScenarioPosition` `#etat-gele`.
 */
final class ScenarioReader
{
    /** @var array<string, list<string>> chemin de forme d'un objet => les clefs qu'il déclare */
    public const SHAPE = [
        '' => [
            'formatVersion', 'slug', 'title', 'source', 'position', 'seat_under_test', 'opponent_answers', 'lines',
            'expected_profile', 'decisive_hypothesis', 'reversal_condition', 'verdict', 'revisions',
            'reference_band', 'clock', 'draft',
        ],
        'source' => ['kind', 'reference', 'locator', 'summary'],
        'position' => ['from_start', 'from_snapshot', 'from_state'],
        'position.from_start' => ['decks', 'orders', 'picks'],
        'position.from_snapshot' => ['session', 'rank'],
        'position.from_state' => ['state', 'seat', 'source'],
        'position.from_state.source' => ['session', 'rank', 'frozen_at', 'decks'],
        'reference_band' => ['band', 'reader', 'read_at', 'second_reader'],
        'reference_band.second_reader' => ['name', 'band', 'read_at'],
        'clock' => ['time_reached_at_turn', 'acting_seat'],
        'seat_under_test' => ['index', 'behaviour', 'boxes'],
        'opponent_answers' => [
            'discretionary', 'reaction', 'pay', 'showdown', 'target', 'choice', 'order_triggers', 'mulligan',
        ],
        'lines[]' => ['name', 'actions', 'clean', 'hindered', 'punitive'],
        'lines[].clean' => self::OUTCOME,
        'lines[].hindered' => self::OUTCOME,
        'lines[].punitive' => self::OUTCOME,
        'verdict' => ['expected_line', 'confidence'],
        'revisions[]' => ['date', 'cause', 'change'],
    ];

    /** @var list<string> les objets dont les clefs sont une famille (`patternProperties`), vérifiée par l'objet */
    public const FAMILIES = ['position.from_start.orders', 'position.from_start.picks'];

    /** @var list<string> les objets dont le contenu n'est pas celui du format (`#deux-versions`) */
    public const OPAQUE = ['position.from_state.state'];

    /** @var array<string, string> les clefs que seule la v2 déclare, par l'objet qui les porte (`#deux-versions`) */
    private const V2_KEYS = [
        'reference_band' => '', 'clock' => '', 'draft' => '', 'from_state' => 'position',
    ];

    private const OUTCOME = ['text', 'condition'];

    /** @throws InvalidScenario */
    public function read(string $path): Scenario
    {
        try {
            [$root, $version] = $this->decode($path);

            return $this->build($root, $version, basename($path, '.json'));
        } catch (InvalidScenario $refusal) {
            throw $refusal->scenarioFile === null ? InvalidScenario::inFile($path, $refusal) : $refusal;
        }
    }

    /**
     * Chaque `*.json` du répertoire, dans l'ordre de leurs noms de fichier.
     *
     * @return list<Scenario>
     */
    public function readAll(string $dir): array
    {
        if (!is_dir($dir)) {
            throw new InvalidArgumentException(sprintf('Scenario directory "%s" does not exist.', $dir));
        }
        $files = glob($dir . '/*.json') ?: [];
        sort($files, SORT_STRING);

        return array_map(fn (string $file): Scenario => $this->read($file), $files);
    }

    /**
     * Les chemins de forme de toutes les clefs acceptées, une famille écrite `….*` : l'ensemble que le test
     * compare à celui du schéma.
     *
     * @return list<string>
     */
    public static function acceptedPaths(): array
    {
        $paths = array_map(static fn (string $family): string => $family . '.*', self::FAMILIES);
        foreach (self::SHAPE as $object => $keys) {
            foreach ($keys as $key) {
                $paths[] = $object === '' ? $key : $object . '.' . $key;
            }
        }
        sort($paths);

        return $paths;
    }

    /** @return array{ScenarioJsonNode, int} la racine et sa `formatVersion` */
    private function decode(string $path): array
    {
        $json = is_file($path) ? file_get_contents($path) : false;
        if ($json === false) {
            throw InvalidScenario::invalidJson($path, 'the file cannot be read');
        }
        try {
            $root = ScenarioJsonNode::root(json_decode($json, false, 512, JSON_THROW_ON_ERROR));
        } catch (JsonException $error) {
            throw InvalidScenario::invalidJson($path, $error->getMessage());
        }
        $version = $root->find('formatVersion') ?? throw InvalidScenario::formatVersion('absent');
        try {
            $number = $version->int();
        } catch (InvalidScenario) {
            throw InvalidScenario::formatVersion('not an integer');
        }
        if (!\in_array($number, Scenario::FORMAT_VERSIONS, true)) {
            throw InvalidScenario::formatVersion((string) $number);
        }

        return [$root, $number];
    }

    /** `#deux-versions` — sous la v1, une clef de la v2 est refusée avant d'être lue. */
    private function refuseV2Keys(ScenarioJsonNode $root, int $version): void
    {
        if ($version !== Scenario::FIRST_FORMAT_VERSION) {
            return;
        }
        foreach (self::V2_KEYS as $key => $parent) {
            $holder = $parent === '' ? $root : $root->find($parent);
            if ($holder !== null && $holder->has($key)) {
                throw InvalidScenario::notInFormatVersion($parent === '' ? $key : $parent . '.' . $key, $version);
            }
        }
    }

    private function build(ScenarioJsonNode $root, int $version, string $fileSlug): Scenario
    {
        $this->open($root);
        $this->refuseV2Keys($root, $version);
        $slug = $root->get('slug')->string();
        if ($slug !== $fileSlug) {
            throw InvalidScenario::slugMismatch($slug, $fileSlug);
        }
        $scenario = new Scenario(
            slug: $slug,
            title: $root->get('title')->string(),
            source: $this->source($root->get('source')),
            position: $this->position($root->get('position')),
            seatUnderTest: $this->seat($root->get('seat_under_test')),
            opponentAnswers: $this->answers($root->get('opponent_answers')),
            lines: $this->lines($root->get('lines')),
            expectedProfile: $root->get('expected_profile')->string(),
            decisiveHypothesis: $root->get('decisive_hypothesis')->string(),
            reversalCondition: $root->get('reversal_condition')->string(),
            verdict: $this->verdict($root->get('verdict')),
            revisions: $this->revisions($root->get('revisions')),
            formatVersion: $version,
            referenceBand: $this->referenceBand($root->find('reference_band')),
            clock: $this->clock($root->find('clock')),
            draft: $root->find('draft')?->bool() ?? false,
        );
        $root->done();

        return $scenario;
    }

    /** Un objet du document, ouvert sur les clefs que {@see self::SHAPE} déclare pour sa forme. */
    private function open(ScenarioJsonNode $node): ScenarioJsonNode
    {
        $keys = self::SHAPE[$node->shape] ?? throw new LogicException(sprintf('No shape for "%s".', $node->shape));

        return $node->open($keys);
    }

    private function source(ScenarioJsonNode $node): ScenarioSource
    {
        $this->open($node);
        $kind = $node->get('kind');
        $source = new ScenarioSource(
            kind: ScenarioSourceKind::tryFrom($kind->string())
                ?? throw self::unknownValue($kind, ScenarioSourceKind::cases()),
            reference: $node->get('reference')->string(),
            summary: $node->get('summary')->string(),
            locator: $node->find('locator')?->string(),
        );
        $node->done();

        return $source;
    }

    private function position(ScenarioJsonNode $node): ScenarioPosition
    {
        $this->open($node);
        $start = $node->find(ScenarioPositionKind::FromStart->value);
        $snapshot = $node->find(ScenarioPositionKind::FromSnapshot->value);
        $state = $node->find(ScenarioPositionKind::FromState->value);
        $node->done();
        if (\count(array_filter([$start, $snapshot, $state])) !== 1) {
            throw InvalidScenario::type(
                $node->path,
                'exactly one of from_start, from_snapshot, from_state',
                'several or none',
            );
        }
        if ($state !== null) {
            return $this->frozenState($state);
        }
        if ($snapshot !== null) {
            $this->open($snapshot);
            $position = ScenarioPosition::fromSnapshot($snapshot->get('session')->int(), $snapshot->get('rank')->int());
            $snapshot->done();

            return $position;
        }
        $start = $start ?? throw new LogicException('One of the two forms is present.');
        $this->open($start);
        $orders = array_map(
            static fn (ScenarioJsonNode $codes): array => $codes->strings(),
            $start->get('orders')->entries(),
        );
        $picks = array_map(static fn (ScenarioJsonNode $index): int => $index->int(), $start->get('picks')->entries());
        $position = ScenarioPosition::fromStart($start->get('decks')->strings(), $orders, $picks);
        $start->done();

        return $position;
    }

    /** `ScenarioPosition` `#etat-gele` — l'état opaque, son siège, sa provenance. */
    private function frozenState(ScenarioJsonNode $node): ScenarioPosition
    {
        $this->open($node);
        $source = $this->open($node->get('source'));
        $frozenFrom = new FrozenStateSource(
            $source->get('session')->intOrString(),
            $source->get('rank')->int(),
            ScenarioGuard::isoDateTime($source->get('frozen_at')->string(), $source->path . '.frozen_at'),
            $source->find('decks')?->strings(),
        );
        $source->done();
        $position = ScenarioPosition::fromState($node->get('state')->payload(), $node->get('seat')->int(), $frozenFrom);
        $node->done();

        return $position;
    }

    private function referenceBand(?ScenarioJsonNode $node): ?ReferenceBand
    {
        if ($node === null) {
            return null;
        }
        $this->open($node);
        $second = $node->find('second_reader');
        $secondReading = null;
        if ($second !== null) {
            $this->open($second);
            $secondReading = new SecondReading(
                $second->get('name')->string(),
                self::band($second->get('band')),
                ScenarioGuard::isoDate($second->get('read_at')->string(), $second->path . '.read_at'),
            );
            $second->done();
        }
        $band = new ReferenceBand(
            self::band($node->get('band')),
            $node->get('reader')->string(),
            ScenarioGuard::isoDate($node->get('read_at')->string(), $node->path . '.read_at'),
            $secondReading,
        );
        $node->done();

        return $band;
    }

    /** ⚖️ E3-4 — le temps atteint déclaré par le scénario, PORTÉ ici et appliqué par le moteur (task 3.3). */
    private function clock(?ScenarioJsonNode $node): ?ModeClock
    {
        if ($node === null) {
            return null;
        }
        $this->open($node);
        $turn = $node->get('time_reached_at_turn');
        if ($turn->int() < 1) {
            throw InvalidScenario::outOfRange($turn->path, $turn->int(), 1);
        }
        $seat = $node->get('acting_seat');
        if ($seat->int() < 0 || $seat->int() > 1) {
            throw InvalidScenario::seatIndex($seat->int(), $seat->path);
        }
        $node->done();

        return ModeClock::timeReachedAt($turn->int(), $seat->int());
    }

    private static function band(ScenarioJsonNode $node): PertinenceBand
    {
        return PertinenceBand::tryFrom($node->string()) ?? throw self::unknownValue($node, PertinenceBand::cases());
    }

    private function seat(ScenarioJsonNode $node): SeatUnderTest
    {
        $this->open($node);
        $seat = SeatUnderTest::fromIds(
            $node->get('index')->int(),
            $node->get('behaviour')->string(),
            $node->get('boxes')->strings(),
        );
        $node->done();

        return $seat;
    }

    /** @return array<string, list<string>> */
    private function answers(ScenarioJsonNode $node): array
    {
        $this->open($node);
        $answers = [];
        foreach (self::SHAPE['opponent_answers'] as $kind) {
            $ids = $node->find($kind);
            if ($ids !== null) {
                $answers[$kind] = $ids->strings();
            }
        }
        $node->done();

        return $answers;
    }

    /** @return list<ScenarioLine> */
    private function lines(ScenarioJsonNode $node): array
    {
        $lines = [];
        foreach ($node->items() as $item) {
            $this->open($item);
            $lines[] = new ScenarioLine(
                name: $item->get('name')->string(),
                actions: $item->get('actions')->strings(),
                clean: $this->outcome($item->get('clean')),
                hindered: $this->outcome($item->get('hindered')),
                punitive: $this->outcome($item->get('punitive')),
            );
            $item->done();
        }

        return $lines;
    }

    private function outcome(ScenarioJsonNode $node): ScenarioOutcome
    {
        $this->open($node);
        $outcome = new ScenarioOutcome($node->get('text')->string(), $node->get('condition')->string(), $node->path);
        $node->done();

        return $outcome;
    }

    private function verdict(ScenarioJsonNode $node): ScenarioVerdict
    {
        $this->open($node);
        $confidence = $node->get('confidence');
        $verdict = new ScenarioVerdict(
            $node->get('expected_line')->string(),
            ScenarioConfidence::tryFrom($confidence->string())
                ?? throw self::unknownValue($confidence, ScenarioConfidence::cases()),
        );
        $node->done();

        return $verdict;
    }

    /** @return list<ScenarioRevision> */
    private function revisions(ScenarioJsonNode $node): array
    {
        $revisions = [];
        foreach ($node->items() as $item) {
            $this->open($item);
            $revisions[] = ScenarioRevision::fromIso(
                $item->get('date')->string(),
                $item->get('cause')->string(),
                $item->get('change')->string(),
            );
            $item->done();
        }

        return $revisions;
    }

    /** @param list<\BackedEnum> $cases */
    private static function unknownValue(ScenarioJsonNode $node, array $cases): InvalidScenario
    {
        $allowed = array_map(static fn (\BackedEnum $case): string => (string) $case->value, $cases);

        return InvalidScenario::unknownValue($node->path, $node->string(), $allowed);
    }
}
