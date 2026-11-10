<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Ast\Index\Classification\Cadence;
use App\Plugin\Riftbound\Ast\Index\Classification\EffectFamily;
use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePower;
use App\Plugin\Riftbound\Ast\Index\Classification\Side;
use App\Plugin\Riftbound\Ast\Index\Classification\Speed;
use App\Plugin\Riftbound\Exception\InvalidPlay;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\CardFilter;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\CostDimension;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\DiscoveryContext;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\DiscoveryOrigin;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\NormalLine;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Play;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayGuard;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayLink;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayLinkKind;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayOutcome;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayRevision;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayScope;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStatus;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStep;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Precondition;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionOperator;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Reservation;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Responses;
use BackedEnum;
use InvalidArgumentException;
use JsonException;
use LogicException;

/**
 * **Le lecteur d'un fichier de Play, et sa seule validation** (task E2/2.4, `docs/tasks/phase-3/E2-chaine-offline/
 * 2.4-playreader.md`). `JsonSchemaValidatorInterface` est vide (`NoopJsonSchemaValidator`) : ce qui refuse un
 * fichier qui contredit `Resources/Schema/Play.schema.json` (task 1.8), c'est ce lecteur — la règle de
 * `ScenarioReader` (E1 2.12), appliquée au magasin `Resources/Plays/` (task 1.10).
 *
 * <a id="refus"></a>
 * ## Ce qu'il refuse, et ce qu'il laisse refuser
 *
 * Lui seul voit le DOCUMENT : un fichier illisible ou qui n'est pas du JSON, une `formatVersion` hors de
 * {@see Play::FORMAT_VERSIONS}, une clef inconnue ou manquante, un type faux, un nom hors d'un enum fermé (une
 * variable hors de `PreconditionVariable::forFormat()` de la version du fichier — tasks 1.6, 1.6.2, E3/1.10 —, un
 * opérateur, un statut, une famille…), un `id`
 * autre que le nom du fichier, un objet `discovery.versions` vide (`minProperties`) et une réservation négative
 * (`Reservation::fromArray` lèverait sans chemin). Tout le reste — un horizon nul, des étapes en double, un lien
 * vers soi, un opérateur que le type de la variable n'admet pas… — est refusé par la construction de {@see Play} et
 * de ses parties (task 1.9), à qui il passe le chemin EXACT de chaque partie (`steps[1]`, `links[0]`) : il ne le
 * re-vérifie pas, il l'enveloppe du fichier ({@see InvalidPlay::inFile()}). Chaque refus est un {@see InvalidPlay}
 * qui porte le fichier (`$playFile`), le chemin dans le document (`$path`) et son code (`$refusal`,
 * `InvalidPlay#refus-du-lecteur`).
 *
 * <a id="accord"></a>
 * ## L'accord avec le schéma
 *
 * {@see self::SHAPE} déclare, pour chaque forme d'objet du document, les clefs que ce lecteur lit ; {@see
 * self::acceptedPaths()} les aplatit. `PlayReaderTest` les compare au parcours récursif du schéma (`$defs`
 * compris) : une propriété ajoutée au schéma sans être lue, ou lue sans être au schéma, le fait rougir. Une clef
 * déclarée mais oubliée par le code lève une `LogicException` à la lecture (`PlayJsonNode#lu-ou-refuse`).
 *
 * <a id="versions"></a>
 * ## Deux versions, un seul objet
 *
 * Une `formatVersion` 1 et une 2 se lisent en un même {@see Play} ; la version ne décide que des variables admises
 * (ADR 0171). Une dérivée nommée dans un fichier 1 est refusée exactement comme avant la v2 — `unknown_value`, avec
 * la liste des variables de la version 1 —, si bien qu'un fichier 1 se relit à l'identique, refus compris.
 */
final class PlayReader
{
    /** @var array<string, list<string>> forme d'un objet (chemin sans les rangs) => les clefs qu'il déclare */
    public const SHAPE = [
        '' => [
            'formatVersion', 'id', 'version', 'scope', 'deck', 'status', 'horizon', 'steps', 'normalLine',
            'responses', 'links', 'abandonWhen', 'discovery', 'revisions',
        ],
        'steps[]' => ['id', 'preconditions', 'reservation', 'cards'],
        'steps[].preconditions[]' => self::PRECONDITION,
        'steps[].reservation' => ['energy', 'power', 'cards', 'might'],
        'steps[].cards' => [
            'families', 'cadence', 'side', 'speed', 'maxEnergy', 'maxPower', 'hasResourceSource', 'replaceablePower',
            'championTag',
        ],
        'normalLine' => ['keyTurns'],
        'responses' => ['clean', 'hindered', 'punitive'],
        'responses.clean' => self::OUTCOME,
        'responses.hindered' => self::OUTCOME,
        'responses.punitive' => self::OUTCOME,
        'links[]' => ['to', 'kind'],
        'abandonWhen[]' => self::PRECONDITION,
        'discovery' => ['deck', 'matchup', 'boxes', 'versions', 'origin', 'discardReason'],
        'discovery.versions' => self::VERSIONS,
        'revisions[]' => ['number', 'date', 'cause', 'change'],
    ];

    private const PRECONDITION = ['variable', 'operator', 'value'];

    private const OUTCOME = ['text', 'condition'];

    private const VERSIONS = ['evaluator', 'belief', 'playbook', 'classification'];

    /** La `formatVersion` du fichier en cours de lecture (`#versions`), posée par {@see self::decode()}. */
    private int $formatVersion = Play::FORMAT_VERSION;

    /** @throws InvalidPlay */
    public function read(string $path): Play
    {
        try {
            return $this->build($this->decode($path), basename($path, '.json'));
        } catch (InvalidPlay $refusal) {
            throw $refusal->playFile === null ? InvalidPlay::inFile($path, $refusal) : $refusal;
        }
    }

    /**
     * Chaque `*.json` du dossier, trié par `id` ; un dossier sans fichier de Play rend `[]`, un dossier absent est
     * refusé (un magasin mal nommé ne se lit pas comme un magasin vide).
     *
     * @return list<Play>
     *
     * @throws InvalidPlay
     */
    public function readAll(string $dir): array
    {
        if (!is_dir($dir)) {
            throw new InvalidArgumentException(sprintf('Play directory "%s" does not exist.', $dir));
        }
        $plays = array_map(fn (string $file): Play => $this->read($file), glob($dir . '/*.json') ?: []);
        usort($plays, static fn (Play $a, Play $b): int => strcmp($a->id, $b->id));

        return $plays;
    }

    /** @return list<string> chaque clef lue, par son chemin de forme (`steps[].cards.families`), triées */
    public static function acceptedPaths(): array
    {
        $paths = [];
        foreach (self::SHAPE as $object => $keys) {
            foreach ($keys as $key) {
                $paths[] = $object === '' ? $key : $object . '.' . $key;
            }
        }
        sort($paths);

        return $paths;
    }

    private function decode(string $path): PlayJsonNode
    {
        $json = is_file($path) ? file_get_contents($path) : false;
        if ($json === false) {
            throw InvalidPlay::invalidJson($path, 'the file cannot be read');
        }
        try {
            $root = PlayJsonNode::root(json_decode($json, false, 512, JSON_THROW_ON_ERROR));
        } catch (JsonException $error) {
            throw InvalidPlay::invalidJson($path, $error->getMessage());
        }
        $version = $root->find('formatVersion') ?? throw InvalidPlay::formatVersion('absent');
        try {
            $number = $version->int();
        } catch (InvalidPlay) {
            throw InvalidPlay::formatVersion('not an integer');
        }
        if (!in_array($number, Play::FORMAT_VERSIONS, true)) {
            throw InvalidPlay::formatVersion((string) $number);
        }
        $this->formatVersion = $number;

        return $root;
    }

    private function build(PlayJsonNode $root, string $fileId): Play
    {
        $this->open($root);
        $id = $root->get('id')->string();
        if ($id !== $fileId) {
            throw InvalidPlay::idMismatch($id, $fileId);
        }
        $discovery = $root->find('discovery');
        $play = new Play(
            id: $id,
            version: $root->get('version')->int(),
            scope: self::enum($root->get('scope'), PlayScope::class),
            deck: $root->find('deck')?->string(),
            status: self::enum($root->get('status'), PlayStatus::class),
            horizon: $root->get('horizon')->int(),
            steps: array_map($this->step(...), $root->get('steps')->items()),
            normalLine: $this->normalLine($root->get('normalLine')),
            responses: $this->responses($root->get('responses')),
            links: array_map($this->link(...), $root->get('links')->items()),
            abandonWhen: array_map($this->precondition(...), $root->get('abandonWhen')->items()),
            discovery: $discovery === null ? null : $this->discovery($discovery),
            revisions: array_map($this->revision(...), $root->get('revisions')->items()),
        );
        $root->done();

        return $play;
    }

    /** Un objet du document, ouvert sur les clefs que {@see self::SHAPE} déclare pour sa forme. */
    private function open(PlayJsonNode $node): PlayJsonNode
    {
        $keys = self::SHAPE[$node->shape] ?? throw new LogicException(sprintf('No shape for "%s".', $node->shape));

        return $node->open($keys);
    }

    private function step(PlayJsonNode $node): PlayStep
    {
        $this->open($node);
        $step = new PlayStep(
            $node->get('id')->string(),
            array_map($this->precondition(...), $node->get('preconditions')->items()),
            $this->reservation($node->get('reservation')),
            $this->cards($node->get('cards')),
            $node->path,
        );
        $node->done();

        return $step;
    }

    private function precondition(PlayJsonNode $node): Precondition
    {
        $this->open($node);
        $precondition = new Precondition(
            $this->variable($node->get('variable')),
            self::enum($node->get('operator'), PreconditionOperator::class),
            $node->get('value')->scalar(),
            $node->path,
        );
        $node->done();

        return $precondition;
    }

    /** Une variable admise par la version du fichier (`#versions`) ; hors d'elle, le refus d'un nom inconnu. */
    private function variable(PlayJsonNode $node): PreconditionVariable
    {
        $value = $node->string();
        $admitted = PreconditionVariable::forFormat($this->formatVersion);
        $variable = PreconditionVariable::tryFrom($value);

        if ($variable !== null && in_array($variable, $admitted, true)) {
            return $variable;
        }

        throw InvalidPlay::unknownValue(
            $node->path,
            $value,
            array_map(static fn (PreconditionVariable $case): string => $case->value, $admitted),
        );
    }

    private function reservation(PlayJsonNode $node): Reservation
    {
        $this->open($node);
        $amounts = [];
        foreach (CostDimension::cases() as $dimension) {
            $amount = $node->find($dimension->value);
            if ($amount !== null) {
                $amounts[$dimension->value] = PlayGuard::atLeast($amount->int(), 0, $amount->path);
            }
        }
        $node->done();

        return Reservation::fromArray($amounts);
    }

    private function cards(PlayJsonNode $node): CardFilter
    {
        $this->open($node);
        $filter = new CardFilter(
            families: self::enums($node->find('families'), EffectFamily::class),
            cadence: self::enums($node->find('cadence'), Cadence::class),
            side: self::enums($node->find('side'), Side::class),
            speed: self::enums($node->find('speed'), Speed::class),
            maxEnergy: $node->find('maxEnergy')?->int(),
            maxPower: $node->find('maxPower')?->int(),
            hasResourceSource: $node->find('hasResourceSource')?->bool(),
            replaceablePower: self::enums($node->find('replaceablePower'), ReplaceablePower::class),
            championTag: $node->find('championTag')?->string(),
            path: $node->path,
        );
        $node->done();

        return $filter;
    }

    private function normalLine(PlayJsonNode $node): NormalLine
    {
        $this->open($node);
        $line = new NormalLine(array_map(
            static fn (PlayJsonNode $turn): int => $turn->int(),
            $node->get('keyTurns')->items(),
        ));
        $node->done();

        return $line;
    }

    private function responses(PlayJsonNode $node): Responses
    {
        $this->open($node);
        $responses = new Responses(
            $this->outcome($node->get('clean')),
            $this->outcome($node->get('hindered')),
            $this->outcome($node->get('punitive')),
        );
        $node->done();

        return $responses;
    }

    private function outcome(PlayJsonNode $node): PlayOutcome
    {
        $this->open($node);
        $outcome = new PlayOutcome($node->get('text')->string(), $node->get('condition')->string(), $node->path);
        $node->done();

        return $outcome;
    }

    private function link(PlayJsonNode $node): PlayLink
    {
        $this->open($node);
        $kind = self::enum($node->get('kind'), PlayLinkKind::class);
        $link = new PlayLink($node->get('to')->string(), $kind, $node->path);
        $node->done();

        return $link;
    }

    private function discovery(PlayJsonNode $node): DiscoveryContext
    {
        $this->open($node);
        $versions = $node->find('versions');
        $read = $versions === null ? [] : $this->versions($versions);
        $boxes = $node->find('boxes');
        $discovery = new DiscoveryContext(
            origin: self::enum($node->get('origin'), DiscoveryOrigin::class),
            deck: $node->find('deck')?->string(),
            matchup: $node->find('matchup')?->string(),
            boxes: $boxes === null ? [] : self::enums($boxes, InformationBox::class),
            evaluatorVersion: $read['evaluator'] ?? null,
            beliefVersion: $read['belief'] ?? null,
            playbookVersion: $read['playbook'] ?? null,
            classificationVersion: $read['classification'] ?? null,
            discardReason: $node->find('discardReason')?->string(),
        );
        $node->done();

        return $discovery;
    }

    /** @return array<string, string> les versions présentes, par clef ; un objet vide est refusé (`minProperties`) */
    private function versions(PlayJsonNode $node): array
    {
        $this->open($node);
        if ($node->size() === 0) {
            throw InvalidPlay::empty($node->path);
        }
        $versions = [];
        foreach (self::VERSIONS as $key) {
            $version = $node->find($key);
            if ($version !== null) {
                $versions[$key] = $version->string();
            }
        }
        $node->done();

        return $versions;
    }

    private function revision(PlayJsonNode $node): PlayRevision
    {
        $this->open($node);
        $revision = PlayRevision::fromIso(
            $node->get('number')->int(),
            $node->get('date')->string(),
            $node->get('cause')->string(),
            $node->get('change')->string(),
            $node->path,
        );
        $node->done();

        return $revision;
    }

    /**
     * @template T of BackedEnum
     *
     * @param class-string<T> $enum
     *
     * @return T
     */
    private static function enum(PlayJsonNode $node, string $enum): BackedEnum
    {
        $value = $node->string();

        return $enum::tryFrom($value) ?? throw InvalidPlay::unknownValue(
            $node->path,
            $value,
            array_map(static fn (BackedEnum $case): string => (string) $case->value, $enum::cases()),
        );
    }

    /**
     * Une liste de noms d'un enum ; `null` quand la clef est absente — « aucun filtre », pas « aucune valeur ».
     *
     * @template T of BackedEnum
     *
     * @param class-string<T> $enum
     *
     * @return ($node is null ? null : list<T>)
     */
    private static function enums(?PlayJsonNode $node, string $enum): ?array
    {
        return $node === null
            ? null
            : array_map(static fn (PlayJsonNode $item): BackedEnum => self::enum($item, $enum), $node->items());
    }
}
