<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

use App\Plugin\Riftbound\Exception\InvalidPlay;

/**
 * Les contrôles que plusieurs parties d'un {@see Play} partagent — un texte non vide, un identifiant, une borne
 * basse, une liste sans doublon — et le motif `$defs.Slug` de `Play.schema.json` (task 1.8), recopié du schéma et non
 * l'inverse : le schéma est la source, et le test d'accord schéma / lecteur est la 2.4.
 *
 * @internal
 */
final class PlayGuard
{
    /** `$defs.Slug` : l'`id` d'un Play, celui d'une étape, la cible d'un lien. */
    public const SLUG_PATTERN = '/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/';

    private function __construct()
    {
    }

    public static function text(string $value, string $path): string
    {
        if (trim($value) === '') {
            throw InvalidPlay::empty($path);
        }

        return $value;
    }

    public static function slug(string $value, string $path): string
    {
        if (preg_match(self::SLUG_PATTERN, $value) !== 1) {
            throw InvalidPlay::pattern($path, $value, self::SLUG_PATTERN);
        }

        return $value;
    }

    public static function atLeast(int $value, int $minimum, string $path): int
    {
        if ($value < $minimum) {
            throw InvalidPlay::outOfRange($path, $value, $minimum);
        }

        return $value;
    }

    /**
     * Une liste (clefs de zéro, dans l'ordre) ; `$distinct` refuse en plus deux valeurs égales (`uniqueItems`).
     *
     * @param array<mixed> $values
     */
    public static function list(array $values, string $path, bool $distinct = false): void
    {
        if (!array_is_list($values)) {
            throw InvalidPlay::notAList($path);
        }
        if (!$distinct) {
            return;
        }
        foreach ($values as $index => $value) {
            if (array_search($value, $values, true) !== $index) {
                throw InvalidPlay::duplicateValue(sprintf('%s[%d]', $path, $index));
            }
        }
    }
}
