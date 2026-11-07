<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

use App\Plugin\Riftbound\Exception\InvalidScenario;
use DateTimeImmutable;

/**
 * `$defs.Revision` de `Scenario.schema.json` : quand, pourquoi, et ce qui a changé. La date est un jour, sans
 * heure : {@see self::fromIso()} lit `AAAA-MM-JJ` strictement — `2026-02-30` est refusé, jamais reporté au
 * 2 mars comme `DateTimeImmutable` le ferait seul.
 */
final readonly class ScenarioRevision
{
    private const FORMAT = 'Y-m-d';

    public function __construct(public DateTimeImmutable $date, public string $cause, public string $change)
    {
        ScenarioGuard::text($cause, 'revisions[*].cause');
        ScenarioGuard::text($change, 'revisions[*].change');
    }

    public static function fromIso(string $date, string $cause, string $change): self
    {
        $parsed = preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $date) === 1
            ? DateTimeImmutable::createFromFormat('!' . self::FORMAT, $date)
            : false;
        if ($parsed === false || $parsed->format(self::FORMAT) !== $date) {
            throw InvalidScenario::invalidDate('revisions[*].date', $date);
        }

        return new self($parsed, $cause, $change);
    }

    /** La date telle que le fichier l'écrit. */
    public function iso(): string
    {
        return $this->date->format(self::FORMAT);
    }
}
