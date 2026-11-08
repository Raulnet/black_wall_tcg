<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast\Index\Classification;

/**
 * Ce que les tests de la classification vérifient contre le règlement : les numéros de `RULES_INDEX.md` (sa
 * première colonne), et l'existence d'un numéro comme ligne de règle du document (`^310.1.a. `) — le `grep` par
 * numéro de `src/Plugin/Riftbound/CLAUDE.md`, jamais une lecture du document entier.
 */
final class RulebookNumbers
{
    private const DOCUMENT = __DIR__ . '/../../../../../../src/Plugin/Riftbound/document';

    /** @return list<string> */
    public static function indexed(): array
    {
        $index = (string) file_get_contents(self::DOCUMENT . '/RULES_INDEX.md');
        preg_match_all('/^\| (\d{3}) \|/m', $index, $matches);

        return array_values(array_unique($matches[1]));
    }

    public static function existsInRulebook(string $number): bool
    {
        $rulebook = (string) file_get_contents(self::DOCUMENT . '/RiftboundCoreRules_en_EN.md');

        return preg_match('/^' . preg_quote($number, '/') . '\. /m', $rulebook) === 1;
    }

    /**
     * Les numéros de règle cités par un docblock : trois chiffres, puis des sous-niveaux éventuels.
     *
     * @return list<string>
     */
    public static function citedIn(string $docblock): array
    {
        preg_match_all('/(?<![\d.])(\d{3}(?:\.[0-9a-z]+)*)(?![\d])/', $docblock, $matches);

        return array_values(array_unique(array_map(
            static fn (string $number): string => rtrim($number, '.'),
            $matches[1],
        )));
    }
}
