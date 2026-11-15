<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build;

/**
 * The orders the deck builder's catalogue offers (`sort`, specification §3: « Set, mot-clé et tri en listes ») —
 * one-piece E2/3.3. Every order is closed by the card number, so two entries never swap between two pages under
 * `LIMIT`/`OFFSET`; a card without the number sorted on (a Leader has no cost, an Event no power) comes last.
 */
enum OnePieceBuildSort: string
{
    case Number = 'number';
    case Name = 'name';
    case Cost = 'cost';
    case Power = 'power';

    /** The `ORDER BY` of the page, on the base printing's columns (`c` = `card`, `op` = `card_one_piece`). */
    public function orderBy(): string
    {
        return match ($this) {
            self::Number => 'op.card_number ASC',
            self::Name => 'c.name ASC, op.card_number ASC',
            self::Cost => 'op.cost ASC NULLS LAST, op.card_number ASC',
            self::Power => 'op.power ASC NULLS LAST, op.card_number ASC',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Number => 'Numéro',
            self::Name => 'Nom',
            self::Cost => 'Coût',
            self::Power => 'Puissance',
        };
    }
}
