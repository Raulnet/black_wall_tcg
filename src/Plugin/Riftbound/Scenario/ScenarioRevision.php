<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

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
        $parsed = ScenarioGuard::isoDate($date, 'revisions[*].date');

        return new self($parsed, $cause, $change);
    }

    /** La date telle que le fichier l'écrit. */
    public function iso(): string
    {
        return $this->date->format(self::FORMAT);
    }
}
