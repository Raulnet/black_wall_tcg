<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Request;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * The check that a request or an action names objects BY IDENTITY (`s0-c07`, `s1-d03`) — never by card number.
 *
 * The identities are those `NewGameState` attributes: a seat, then `c` for a card or `d` for a DON!!, then two digits.
 * A list is checked for shape and for duplicates; whether the identity exists in a given state is the producer's
 * business, and `GameStateInvariants` the verifier's.
 */
#[Draft]
final class Identities
{
    private const string PATTERN = '/^s[01]-[cd]\d{2}$/';

    /**
     * @param array<mixed> $ids
     *
     * @return list<string>
     */
    public static function check(array $ids, string $where): array
    {
        if (!array_is_list($ids)) {
            throw new \InvalidArgumentException(sprintf('%s must be a list of identities.', $where));
        }
        foreach ($ids as $id) {
            if (!is_string($id) || 1 !== preg_match(self::PATTERN, $id)) {
                throw new \InvalidArgumentException(sprintf(
                    '%s names "%s", which is not an identity.',
                    $where,
                    is_scalar($id) ? (string) $id : get_debug_type($id),
                ));
            }
        }
        if (count(array_unique($ids)) !== count($ids)) {
            throw new \InvalidArgumentException(sprintf('%s names the same identity twice.', $where));
        }

        return $ids;
    }
}
