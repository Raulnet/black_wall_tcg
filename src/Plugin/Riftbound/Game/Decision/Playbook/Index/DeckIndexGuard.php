<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Index;

use App\Plugin\Riftbound\Exception\InvalidDeckIndex;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayGuard;

/**
 * Les motifs de `DeckIndex.schema.json` (task E2/1.13) que les objets de l'index tiennent aussi : `$defs.Slug` (celui
 * de `Play.schema.json`, {@see PlayGuard::SLUG_PATTERN}) et `$defs.CardId`. Refuse par {@see InvalidDeckIndex::pattern()}.
 */
final class DeckIndexGuard
{
    /** `$defs.CardId` : l'identifiant d'une carte de l'index général (`ogn-001-298`). */
    public const CARD_ID_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    private function __construct()
    {
    }

    public static function slug(string $value, string $what): string
    {
        if (1 !== preg_match(PlayGuard::SLUG_PATTERN, $value)) {
            throw InvalidDeckIndex::pattern($what, $value);
        }

        return $value;
    }

    public static function cardId(string $value): string
    {
        if (1 !== preg_match(self::CARD_ID_PATTERN, $value)) {
            throw InvalidDeckIndex::pattern('card id', $value);
        }

        return $value;
    }
}
