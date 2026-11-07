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

    private function __construct(
        string $message,
        public readonly string $path,
        public readonly string $refusal,
        ?Throwable $previous = null,
    ) {
        parent::__construct(sprintf('Invalid scenario at "%s": %s', $path, $message), 0, $previous);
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

    public static function deckCount(int $count): self
    {
        return new self(
            sprintf('a Duel takes exactly two decks, %d given.', $count),
            'position.from_start.decks',
            self::DECK_COUNT,
        );
    }

    public static function seatIndex(int $index): self
    {
        return new self(sprintf('a Duel seat is 0 or 1, %d given.', $index), 'seat_under_test.index', self::SEAT_INDEX);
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
}
