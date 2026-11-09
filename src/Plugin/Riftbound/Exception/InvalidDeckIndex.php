<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndex;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\RefusalReason;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStatus;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;
use RuntimeException;
use Throwable;

/**
 * **Un index de deck qui ne tient pas** — refusé à la construction de {@see \App\Plugin\Riftbound\Game\Decision\
 * Playbook\Index\DeckIndex} ou de l'une de ses parties (task E2/1.14), en nommant le refus.
 *
 * <a id="refus"></a>
 * ## La liste fermée des refus
 *
 * `$refusal` est l'une des constantes de cette classe, que les tests et le lecteur (task 2.9) lisent plutôt que le
 * message. Ce sont les invariants que `DeckIndex.schema.json` (task 1.13) ne sait pas dire, plus les motifs du schéma
 * que l'objet tient aussi :
 *
 * - `pattern` — un slug de deck, un identifiant de carte, de Play ou d'étape hors de son motif ;
 * - `invalid_version` — une empreinte de Playbook qui n'est pas `sha256:` suivi de 64 chiffres hexadécimaux ;
 * - `duplicate_unclassified` — une carte listée deux fois dans `unclassified` (le `uniqueItems` du schéma) ;
 * - `duplicate_usage` — une carte qui sert deux fois la même étape du même Play ;
 * - `refused_and_served` — un usage refusé pour un (Play, étape) que la même carte sert par ailleurs : un usage est
 *   compilé ou refusé, jamais les deux ;
 * - `unclassified_with_usage` — une carte de `unclassified` qui porte un usage : une carte que l'index général ne
 *   classe pas ne passe aucun `CardFilter` (task 2.8) ;
 * - `unclassified_refusal_unlisted` — un refus `card_unclassified` dont la carte n'est pas dans `unclassified` ;
 * - `refusal_shape` — la variable et la case d'un refus ne sont pas celles que son motif demande
 *   ({@see RefusalReason::carriesVariable()}, {@see RefusalReason::carriesBox()}) ;
 * - `full_state_box` — une précondition résolue contre `full_state`, la case qu'aucun siège ne coche en partie ;
 * - `duplicate_unservable` — un même Play épinglé (`id@version`) listé deux fois dans `unservable` (task 3.4) ;
 * - `served_and_unservable` — un usage qui épingle un Play que `unservable` dit non servi : un Play épinglé est
 *   servi ou non, jamais les deux (task 3.4) ;
 * - `serving_status` — un Play de `unservable` dont le statut sert (`validated`, `integrated`, task 3.4).
 *
 * <a id="refus-du-lecteur"></a>
 * ## Les refus du lecteur (task E2/2.9)
 *
 * {@see \App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndexReader} ajoute ce que seul un FICHIER peut
 * contredire, chacun avec le chemin du fichier (`$indexFile`) et le chemin dans le document (`$path`, la forme
 * `refused[1].variable` d'`InvalidPlay::$path`, `$` pour la racine) :
 *
 * - `invalid_json` — le fichier ne se lit pas, ou n'est pas un document JSON ;
 * - `format_version` — `formatVersion` absent, non entier, ou autre que `DeckIndex::FORMAT_VERSION` ;
 * - `unknown_key` / `missing_key` — une clef que `DeckIndex.schema.json` ne déclare pas, ou qu'il exige ;
 * - `type` — une valeur du mauvais type JSON ;
 * - `unknown_value` — une valeur hors de son vocabulaire fermé (variable, opérateur, case, motif, dimension) ;
 * - `out_of_range` — un entier sous le minimum du schéma (version d'un Play, réservation) ;
 * - `deck_mismatch` — `deck` n'est pas le slug du nom de fichier `{slug}.index.json` ;
 * - `compiler` — `versions.compiler` n'est pas la constante du schéma ;
 * - `invalid_classification` — `versions.classification` ne se lit pas par `ClassificationVersion::fromString()` ;
 * - `invalid_date` — `compiledAt` n'est pas une date `AAAA-MM-JJ` qui existe ;
 * - `precondition` — une précondition résolue que le vocabulaire du Play refuse (opérateur hors du type de la
 *   variable, valeur du mauvais type) : l'`InvalidPlay` levé par `Precondition` est gardé en `previous` ;
 * - `stale_classification` / `stale_playbook` — l'index est la compilation d'une autre classification, ou d'un autre
 *   Playbook, que ceux que l'appelant attend (`readFresh()`) ; le message porte les deux versions.
 *
 * Un refus que la CONSTRUCTION lève (les neuf ci-dessus) est situé par {@see self::at()} au nœud que le lecteur
 * construisait, puis enveloppé par {@see self::inFile()} avec le fichier.
 */
final class InvalidDeckIndex extends RuntimeException
{
    public const PATTERN = 'pattern';
    public const INVALID_VERSION = 'invalid_version';
    public const DUPLICATE_UNCLASSIFIED = 'duplicate_unclassified';
    public const DUPLICATE_USAGE = 'duplicate_usage';
    public const REFUSED_AND_SERVED = 'refused_and_served';
    public const UNCLASSIFIED_WITH_USAGE = 'unclassified_with_usage';
    public const UNCLASSIFIED_REFUSAL_UNLISTED = 'unclassified_refusal_unlisted';
    public const REFUSAL_SHAPE = 'refusal_shape';
    public const FULL_STATE_BOX = 'full_state_box';
    public const DUPLICATE_UNSERVABLE = 'duplicate_unservable';
    public const SERVED_AND_UNSERVABLE = 'served_and_unservable';
    public const SERVING_STATUS = 'serving_status';
    public const INVALID_JSON = 'invalid_json';
    public const FORMAT_VERSION = 'format_version';
    public const UNKNOWN_KEY = 'unknown_key';
    public const MISSING_KEY = 'missing_key';
    public const TYPE = 'type';
    public const UNKNOWN_VALUE = 'unknown_value';
    public const OUT_OF_RANGE = 'out_of_range';
    public const DECK_MISMATCH = 'deck_mismatch';
    public const COMPILER = 'compiler';
    public const INVALID_CLASSIFICATION = 'invalid_classification';
    public const INVALID_DATE = 'invalid_date';
    public const PRECONDITION = 'precondition';
    public const STALE_CLASSIFICATION = 'stale_classification';
    public const STALE_PLAYBOOK = 'stale_playbook';

    /** La racine du document, dans `$path`. */
    public const ROOT = '$';

    /**
     * @param string|null $path      le chemin dans le document ; nul pour un refus de construction pas encore situé
     * @param string|null $indexFile le fichier lu ; nul hors du lecteur (un objet construit en mémoire)
     */
    private function __construct(
        string $message,
        public readonly string $refusal,
        public readonly ?string $path = null,
        ?Throwable $previous = null,
        public readonly ?string $indexFile = null,
    ) {
        parent::__construct(match (true) {
            null !== $indexFile => sprintf('Invalid deck index file "%s" at "%s": %s', $indexFile, $path, $message),
            null !== $path => sprintf('Invalid deck index at "%s": %s', $path, $message),
            default => 'Invalid deck index: ' . $message,
        }, 0, $previous);
    }

    /**
     * Situe un refus de CONSTRUCTION (sans chemin) au nœud que le lecteur construisait ; un refus déjà situé passe
     * tel quel.
     */
    public static function at(string $path, self $refusal): self
    {
        if (null !== $refusal->path) {
            return $refusal;
        }
        $message = (string) preg_replace('/^Invalid deck index: /', '', $refusal->getMessage());

        return new self($message, $refusal->refusal, $path, $refusal);
    }

    /** Situe un refus dans un fichier, à son chemin (la racine pour un refus que rien n'a situé). */
    public static function inFile(string $file, self $refusal): self
    {
        $message = (string) preg_replace('/^Invalid deck index(?: at "[^"]*")?: /', '', $refusal->getMessage());

        return new self($message, $refusal->refusal, $refusal->path ?? self::ROOT, $refusal, $file);
    }

    public static function invalidJson(string $file, string $error): self
    {
        return new self(
            sprintf('the file is not a JSON document (%s).', $error),
            self::INVALID_JSON,
            self::ROOT,
            null,
            $file,
        );
    }

    public static function formatVersion(string $given): self
    {
        return new self(
            sprintf('format version %d is the only one read, %s given.', DeckIndex::FORMAT_VERSION, $given),
            self::FORMAT_VERSION,
            'formatVersion',
        );
    }

    public static function unknownKey(string $path): self
    {
        return new self('this key is not in DeckIndex.schema.json.', self::UNKNOWN_KEY, $path);
    }

    public static function missingKey(string $path): self
    {
        return new self('this key is required by DeckIndex.schema.json.', self::MISSING_KEY, $path);
    }

    public static function type(string $path, string $expected, string $given): self
    {
        return new self(sprintf('%s expected, %s given.', $expected, $given), self::TYPE, $path);
    }

    /** @param list<string> $allowed */
    public static function unknownValue(string $path, string $value, array $allowed): self
    {
        return new self(
            sprintf('"%s" is not one of %s.', $value, implode(', ', $allowed)),
            self::UNKNOWN_VALUE,
            $path,
        );
    }

    public static function outOfRange(string $path, int $value, int $minimum): self
    {
        return new self(sprintf('%d is below the minimum %d.', $value, $minimum), self::OUT_OF_RANGE, $path);
    }

    public static function deckMismatch(string $deck, string $fileSlug): self
    {
        return new self(
            sprintf('an index is stored under its deck, "%s" read from "%s.index.json".', $deck, $fileSlug),
            self::DECK_MISMATCH,
            'deck',
        );
    }

    public static function compiler(string $given, string $expected): self
    {
        return new self(
            sprintf('"%s" is not the compiler the schema names, "%s".', $given, $expected),
            self::COMPILER,
            'versions.compiler',
        );
    }

    public static function invalidClassification(string $given, Throwable $previous): self
    {
        return new self(
            sprintf('"%s" is not a classification version (%s)', $given, $previous->getMessage()),
            self::INVALID_CLASSIFICATION,
            'versions.classification',
            $previous,
        );
    }

    public static function invalidDate(string $path, string $value): self
    {
        return new self(sprintf('"%s" is not an ISO date YYYY-MM-DD.', $value), self::INVALID_DATE, $path);
    }

    public static function precondition(string $path, Throwable $previous): self
    {
        return new self(
            sprintf('the Play vocabulary refuses this precondition (%s)', $previous->getMessage()),
            self::PRECONDITION,
            $path,
            $previous,
        );
    }

    /**
     * Nommée d'abord quand les deux versions ont bougé : la classification invalide tous les index de deck (note du
     * 2026-10-22 §3), le Playbook seulement le sien ; `$playbook` dit alors que le Playbook a bougé aussi.
     *
     * @param array{string, string}|null $playbook la version du Playbook de l'index puis l'attendue, quand elle a bougé
     */
    public static function staleClassification(
        string $file,
        string $indexed,
        string $expected,
        ?array $playbook = null,
    ): self {
        $message = sprintf(
            'the index compiles classification "%s", the general index is at "%s": recompile it.',
            $indexed,
            $expected,
        );
        if (null !== $playbook) {
            $message .= sprintf(' The playbook moved too, "%s" to "%s".', $playbook[0], $playbook[1]);
        }

        return new self($message, self::STALE_CLASSIFICATION, 'versions.classification', null, $file);
    }

    public static function stalePlaybook(string $file, string $indexed, string $expected): self
    {
        return new self(sprintf(
            'the index compiles playbook "%s", the deck playbook is at "%s": recompile it.',
            $indexed,
            $expected,
        ), self::STALE_PLAYBOOK, 'versions.playbook', null, $file);
    }

    public static function pattern(string $what, string $value): self
    {
        return new self(sprintf('%s "%s" does not follow its pattern.', $what, $value), self::PATTERN);
    }

    public static function invalidVersion(string $playbookVersion): self
    {
        return new self(sprintf(
            'playbook version "%s" is not "sha256:" followed by 64 lowercase hex digits.',
            $playbookVersion,
        ), self::INVALID_VERSION);
    }

    public static function duplicateUnclassified(string $cardId): self
    {
        return new self(sprintf('card "%s" is listed twice as unclassified.', $cardId), self::DUPLICATE_UNCLASSIFIED);
    }

    public static function duplicateUsage(string $cardId, string $play, string $step): self
    {
        return new self(
            sprintf('card "%s" serves step "%s" of Play "%s" twice.', $cardId, $step, $play),
            self::DUPLICATE_USAGE,
        );
    }

    public static function refusedAndServed(string $cardId, string $play, string $step): self
    {
        return new self(sprintf(
            'card "%s" is both refused and served for step "%s" of Play "%s".',
            $cardId,
            $step,
            $play,
        ), self::REFUSED_AND_SERVED);
    }

    public static function unclassifiedWithUsage(string $cardId): self
    {
        return new self(
            sprintf('card "%s" is unclassified yet carries a usage.', $cardId),
            self::UNCLASSIFIED_WITH_USAGE,
        );
    }

    public static function unclassifiedRefusalUnlisted(string $cardId): self
    {
        return new self(sprintf(
            'card "%s" is refused as "%s" but is not listed as unclassified.',
            $cardId,
            RefusalReason::CardUnclassified->value,
        ), self::UNCLASSIFIED_REFUSAL_UNLISTED);
    }

    public static function refusalShape(RefusalReason $reason, string $field, bool $expected): self
    {
        return new self(sprintf(
            'a "%s" refusal %s a %s.',
            $reason->value,
            $expected ? 'must name' : 'cannot name',
            $field,
        ), self::REFUSAL_SHAPE);
    }

    public static function fullStateBox(PreconditionVariable $variable): self
    {
        return new self(sprintf(
            'precondition on "%s" is resolved against "%s", which no seat checks in a game.',
            $variable->value,
            InformationBox::FullState->value,
        ), self::FULL_STATE_BOX);
    }

    public static function duplicateUnservable(string $play, int $version): self
    {
        return new self(
            sprintf('Play "%s" version %d is listed twice as unservable.', $play, $version),
            self::DUPLICATE_UNSERVABLE,
        );
    }

    public static function servedAndUnservable(string $cardId, string $play, int $version): self
    {
        return new self(sprintf(
            'card "%s" is served by Play "%s" version %d, which the index lists as unservable.',
            $cardId,
            $play,
            $version,
        ), self::SERVED_AND_UNSERVABLE);
    }

    public static function servingStatus(string $play, int $version, PlayStatus $status): self
    {
        return new self(sprintf(
            'Play "%s" version %d is listed as unservable with status "%s", which serves.',
            $play,
            $version,
            $status->value,
        ), self::SERVING_STATUS);
    }
}
