<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

use App\Plugin\Riftbound\Exception\InvalidPlay;
use DateTimeImmutable;

/**
 * **Une révision d'un Play** — `$defs.Revision` de `Play.schema.json` (task 1.8) : son numéro, quand, pourquoi, et ce
 * qui a changé. La date est un jour : {@see self::fromIso()} lit `AAAA-MM-JJ` strictement (`2026-02-30` est refusé,
 * jamais reporté). Que les numéros partent de 1 et croissent de un en un est tenu par {@see Play}.
 */
final readonly class PlayRevision
{
    private const FORMAT = 'Y-m-d';

    public function __construct(
        public int $number,
        public DateTimeImmutable $date,
        public string $cause,
        public string $change,
        string $path = 'revisions[*]',
    ) {
        PlayGuard::atLeast($number, 1, $path . '.number');
        PlayGuard::text($cause, $path . '.cause');
        PlayGuard::text($change, $path . '.change');
    }

    /** `$path` : la révision dans le fichier, que le lecteur (task 2.4) écrit exacte, `revisions[2]`. */
    public static function fromIso(
        int $number,
        string $date,
        string $cause,
        string $change,
        string $path = 'revisions[*]',
    ): self {
        $parsed = preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $date) === 1
            ? DateTimeImmutable::createFromFormat('!' . self::FORMAT, $date)
            : false;
        if ($parsed === false || $parsed->format(self::FORMAT) !== $date) {
            throw InvalidPlay::invalidDate($path . '.date', $date);
        }

        return new self($number, $parsed, $cause, $change, $path);
    }

    /** La date telle que le fichier l'écrit. */
    public function iso(): string
    {
        return $this->date->format(self::FORMAT);
    }
}
