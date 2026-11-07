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
}
