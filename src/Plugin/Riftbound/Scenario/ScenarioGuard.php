<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

use App\Plugin\Riftbound\Exception\InvalidScenario;

/**
 * Les trois contrôles que plusieurs parties d'un {@see Scenario} partagent — un texte non vide, un motif, une
 * liste — et les deux motifs de `Scenario.schema.json` (task 1.10) qu'ils appliquent. Les motifs sont recopiés
 * du schéma, et non l'inverse : le schéma est la source, et le test d'accord schéma / lecteur est la 2.12.
 *
 * @internal
 */
final class ScenarioGuard
{
    /** Le motif d'un `slug`, d'un `name` de ligne et de `verdict.expected_line`. */
    public const NAME_PATTERN = '/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/';

    /** `$defs.CardCode` : le préfixe du `publicCode` que `resolveByCode()` lit (⚖️ B2). */
    public const CARD_CODE_PATTERN = '/^[A-Z]{3}-[A-Z]*[0-9]{1,3}[a-z]?\*?$/';

    /** `$defs.FrozenState.source.frozen_at` : un instant ISO 8601, à la seconde, avec son décalage. */
    public const DATE_TIME_PATTERN = '/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}'
        . '(?:Z|[+-][0-9]{2}:[0-9]{2})$/';

    private function __construct()
    {
    }

    public static function text(string $value, string $path): string
    {
        if (trim($value) === '') {
            throw InvalidScenario::empty($path);
        }

        return $value;
    }

    public static function matches(string $value, string $pattern, string $path): string
    {
        if (preg_match($pattern, $value) !== 1) {
            throw InvalidScenario::pattern($path, $value, $pattern);
        }

        return $value;
    }

    /**
     * @param array<mixed> $values
     */
    public static function list(array $values, string $path): void
    {
        if (!array_is_list($values)) {
            throw InvalidScenario::notAList($path);
        }
    }

    /**
     * Un jour ISO `AAAA-MM-JJ` lu strictement — `2026-02-30` est refusé, jamais reporté au 2 mars comme
     * `DateTimeImmutable` le ferait seul (la lecture de `ScenarioRevision::fromIso()`, task E3/1.18).
     */
    public static function isoDate(string $value, string $path): \DateTimeImmutable
    {
        $parsed = preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $value) === 1
            ? \DateTimeImmutable::createFromFormat('!Y-m-d', $value)
            : false;
        if ($parsed === false || $parsed->format('Y-m-d') !== $value) {
            throw InvalidScenario::invalidDate($path, $value);
        }

        return $parsed;
    }

    /**
     * Un instant ISO 8601 avec son décalage (`2026-11-10T14:03:00+01:00`, ou `Z`), lu strictement : l'instant relu
     * se réécrit à l'identique, sinon il est refusé.
     */
    public static function isoDateTime(string $value, string $path): \DateTimeImmutable
    {
        $parsed = preg_match(self::DATE_TIME_PATTERN, $value) === 1
            ? \DateTimeImmutable::createFromFormat(\DateTimeInterface::ATOM, str_replace('Z', '+00:00', $value))
            : false;
        if ($parsed === false || $parsed->format(\DateTimeInterface::ATOM) !== str_replace('Z', '+00:00', $value)) {
            throw InvalidScenario::invalidDate($path, $value);
        }

        return $parsed;
    }
}
