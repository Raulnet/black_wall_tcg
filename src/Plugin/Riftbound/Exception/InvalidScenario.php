<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use RuntimeException;
use Throwable;

/**
 * **Un scénario qui ne tient pas** — refusé à la construction de
 * {@see \App\Plugin\Riftbound\Scenario\Scenario} ou de l'une de ses parties (task 1.11), en nommant le champ
 * fautif et le refus.
 *
 * `$path` est le chemin du champ dans le format de fichier (`Scenario.schema.json`, task 1.10), avec ses clefs
 * en `snake_case` : `verdict.expected_line`, `position.from_start.orders.shuffle:main_deck:2`, `lines[1].name`.
 * Une partie construite seule ne connaît pas son rang dans une liste : elle écrit `lines[*]` ou `revisions[*]`,
 * et seul {@see \App\Plugin\Riftbound\Scenario\Scenario} — qui tient la liste — écrit un index.
 *
 * `$refusal` est l'une des constantes de cette classe : un vocabulaire fermé, que les tests et le lecteur de la
 * task 2.12 lisent plutôt que le message.
 *
 * <a id="refus-du-lecteur"></a>
 * **Les sept derniers refus sont ceux du LECTEUR** ({@see \App\Plugin\Riftbound\Scenario\ScenarioReader}, task
 * 2.12) : ce que l'objet ne peut pas voir parce qu'il reçoit déjà des valeurs typées — un JSON qui ne se décode
 * pas, une `formatVersion` absente ou inconnue, une clef que le format ne déclare pas, une clef requise absente,
 * un type inattendu, une valeur hors d'une liste fermée, un `slug` qui n'est pas le nom du fichier. Une seule
 * exception de lecture, celle-ci : tout refus du lecteur porte en plus `$scenarioFile`, le fichier lu, et
 * {@see self::inFile()} y ajoute ce fichier aux refus que l'objet lève lui-même.
 *
 * <a id="refus-de-la-v2"></a>
 * **Les trois refus de la `formatVersion` 2** (task E3/1.18, ADR 0172) : une clef de la v2 dans un fichier v1
 * (`not_in_format_version` — un v1 se relit exactement, il n'en gagne aucune), un état gelé sous une autre
 * `schemaVersion` que celle du moteur (`state_schema_version` — jamais relu en silence), et un second relecteur
 * qui porte le nom du premier (`same_reader` — Q17 : la relecture différée par la même personne n'en tient pas
 * lieu).
 */
final class InvalidScenario extends RuntimeException
{
    public const EMPTY = 'empty';
    public const PATTERN = 'pattern';
    public const TOO_FEW_LINES = 'too_few_lines';
    public const DUPLICATE_LINE = 'duplicate_line';
    public const UNKNOWN_EXPECTED_LINE = 'unknown_expected_line';
    public const NO_REVISION = 'no_revision';
    public const INVALID_DATE = 'invalid_date';
    public const DECK_COUNT = 'deck_count';
    public const SEAT_INDEX = 'seat_index';
    public const UNKNOWN_OPERATION = 'unknown_operation';
    public const OUT_OF_RANGE = 'out_of_range';
    public const NOT_A_LIST = 'not_a_list';
    public const INVALID_BOXES = 'invalid_boxes';
    public const INVALID_ANSWERS = 'invalid_answers';
    public const INVALID_JSON = 'invalid_json';
    public const FORMAT_VERSION = 'format_version';
    public const UNKNOWN_KEY = 'unknown_key';
    public const MISSING_KEY = 'missing_key';
    public const TYPE = 'type';
    public const UNKNOWN_VALUE = 'unknown_value';
    public const SLUG_MISMATCH = 'slug_mismatch';
    public const NOT_IN_FORMAT_VERSION = 'not_in_format_version';
    public const STATE_SCHEMA_VERSION = 'state_schema_version';
    public const SAME_READER = 'same_reader';

    /** La racine du document, quand le refus ne porte sur aucun champ. */
    public const ROOT = '$';

    private function __construct(
        string $message,
        public readonly string $path,
        public readonly string $refusal,
        ?Throwable $previous = null,
        public readonly ?string $scenarioFile = null,
    ) {
        parent::__construct(
            $scenarioFile === null
                ? sprintf('Invalid scenario at "%s": %s', $path, $message)
                : sprintf('Invalid scenario file "%s" at "%s": %s', $scenarioFile, $path, $message),
            0,
            $previous,
        );
    }

    /** Le même refus, attaché au fichier qui le porte — chemin et refus inchangés. */
    public static function inFile(string $file, self $refusal): self
    {
        $message = (string) preg_replace('/^Invalid scenario at "[^"]*": /', '', $refusal->getMessage());

        return new self($message, $refusal->path, $refusal->refusal, $refusal, $file);
    }

    public static function invalidJson(string $file, string $error): self
    {
        $message = sprintf('the file is not valid JSON (%s).', $error);

        return new self($message, self::ROOT, self::INVALID_JSON, scenarioFile: $file);
    }

    /** @param string $given la version lue, ou ce qui en tient lieu (`absent`, `a string`) */
    public static function formatVersion(string $given): self
    {
        return new self(
            sprintf('format version %s is none of those this reader knows (1, 2), never read at best.', $given),
            'formatVersion',
            self::FORMAT_VERSION,
        );
    }

    public static function unknownKey(string $path): self
    {
        return new self('this key is not declared by Scenario.schema.json.', $path, self::UNKNOWN_KEY);
    }

    public static function missingKey(string $path): self
    {
        return new self('this key is required by Scenario.schema.json.', $path, self::MISSING_KEY);
    }

    public static function type(string $path, string $expected, string $given): self
    {
        return new self(sprintf('%s expected, %s given.', $expected, $given), $path, self::TYPE);
    }

    /** @param list<string> $allowed */
    public static function unknownValue(string $path, string $value, array $allowed): self
    {
        return new self(
            sprintf('"%s" is none of %s.', $value, implode(', ', $allowed)),
            $path,
            self::UNKNOWN_VALUE,
        );
    }

    public static function slugMismatch(string $slug, string $fileSlug): self
    {
        return new self(
            sprintf('slug "%s" is not the file name "%s.json".', $slug, $fileSlug),
            'slug',
            self::SLUG_MISMATCH,
        );
    }

    public static function empty(string $path): self
    {
        return new self('a value is required, an empty text or list is refused.', $path, self::EMPTY);
    }

    public static function pattern(string $path, string $value, string $pattern): self
    {
        return new self(sprintf('"%s" does not match %s.', $value, $pattern), $path, self::PATTERN);
    }

    public static function tooFewLines(int $count): self
    {
        return new self(
            sprintf('a scenario compares two lines at least, %d given (guideline §9.2).', $count),
            'lines',
            self::TOO_FEW_LINES,
        );
    }

    public static function duplicateLine(int $index, string $name): self
    {
        return new self(
            sprintf('line name "%s" is already used by an earlier line.', $name),
            sprintf('lines[%d].name', $index),
            self::DUPLICATE_LINE,
        );
    }

    /**
     * @param list<string> $names
     */
    public static function unknownExpectedLine(string $name, array $names): self
    {
        return new self(
            sprintf('"%s" names no line of this scenario (%s).', $name, implode(', ', $names)),
            'verdict.expected_line',
            self::UNKNOWN_EXPECTED_LINE,
        );
    }

    public static function noRevision(): self
    {
        return new self('the revision history starts with the creation, none given.', 'revisions', self::NO_REVISION);
    }

    public static function invalidDate(string $path, string $value): self
    {
        return new self(sprintf('"%s" is not an ISO date YYYY-MM-DD.', $value), $path, self::INVALID_DATE);
    }

    public static function deckCount(int $count, string $path = 'position.from_start.decks'): self
    {
        return new self(
            sprintf('a Duel takes exactly two decks, %d given.', $count),
            $path,
            self::DECK_COUNT,
        );
    }

    public static function seatIndex(int $index, string $path = 'seat_under_test.index'): self
    {
        return new self(sprintf('a Duel seat is 0 or 1, %d given.', $index), $path, self::SEAT_INDEX);
    }

    public static function unknownOperation(string $path, string $key): self
    {
        return new self(
            sprintf('"%s" is no qualified random operation this field accepts.', $key),
            $path,
            self::UNKNOWN_OPERATION,
        );
    }

    public static function outOfRange(string $path, int $value, int $minimum): self
    {
        return new self(sprintf('%d is below the minimum %d.', $value, $minimum), $path, self::OUT_OF_RANGE);
    }

    public static function notAList(string $path): self
    {
        return new self('a list is expected, keys in order from zero.', $path, self::NOT_A_LIST);
    }

    public static function invalidBoxes(Throwable $previous): self
    {
        return new self($previous->getMessage(), 'seat_under_test.boxes', self::INVALID_BOXES, $previous);
    }

    public static function invalidAnswers(Throwable $previous): self
    {
        return new self($previous->getMessage(), 'opponent_answers', self::INVALID_ANSWERS, $previous);
    }

    /** Une clef que seule la `formatVersion` 2 déclare, lue dans un fichier d'une version antérieure. */
    public static function notInFormatVersion(string $path, int $version): self
    {
        return new self(
            sprintf('this key belongs to formatVersion 2, the file declares %d and is read as it was.', $version),
            $path,
            self::NOT_IN_FORMAT_VERSION,
        );
    }

    /** Un état gelé dont le contrat n'est pas celui que le moteur lit aujourd'hui. */
    public static function stateSchemaVersion(string $given, string $expected): self
    {
        return new self(
            sprintf(
                'the state was frozen under schemaVersion %s, the engine reads %s: re-freeze it, never read at best.',
                $given,
                $expected,
            ),
            'position.from_state.state.schemaVersion',
            self::STATE_SCHEMA_VERSION,
        );
    }

    public static function sameReader(string $name): self
    {
        return new self(
            sprintf('"%s" is already the first reader: a second reading is another person\'s (Q17).', $name),
            'reference_band.second_reader.name',
            self::SAME_READER,
        );
    }
}
