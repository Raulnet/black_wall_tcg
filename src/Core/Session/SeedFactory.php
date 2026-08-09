<?php

declare(strict_types=1);

namespace App\Core\Session;

/**
 * La graine d'une partie et son identifiant de manche, quand l'appelant n'en donne pas.
 *
 * **C'est le Core qui tire, pas le plugin**, et la raison est une colonne : `game_sessions.rng_seed`
 * est un entier signé sur 32 bits, donc la borne est une contrainte du schéma que le Core
 * possède, pas une règle du jeu. Un plugin qui tirerait sa propre graine pourrait produire une
 * partie que l'écriture tronque — et une partie qu'on ne peut pas rejouer ne sert à rien ici.
 *
 * Une classe pour deux méthodes de trois lignes, parce que les deux appelants (la route HTTP et
 * la commande) résolvaient la même chose et que deux façons d'accepter une graine finiraient par
 * ne pas accepter les mêmes nombres.
 */
final readonly class SeedFactory
{
    public const MAX_SEED = 2147483647;

    /** @throws \InvalidArgumentException si la graine ne tient pas dans la colonne */
    public function resolve(?int $seed): int
    {
        if ($seed === null) {
            return random_int(0, self::MAX_SEED);
        }

        if ($seed < 0 || $seed > self::MAX_SEED) {
            throw new \InvalidArgumentException(sprintf('A seed must be between 0 and %d.', self::MAX_SEED));
        }

        return $seed;
    }

    /**
     * L'identifiant de la manche voyage **dans le payload d'état**, pas seulement dans la ligne :
     * c'est ce qui permet à un état exporté (`--dry-run --output=…`) de se nommer sans base de
     * données.
     */
    public function matchId(?string $matchId): string
    {
        return ($matchId !== null && trim($matchId) !== '') ? trim($matchId) : bin2hex(random_bytes(8));
    }
}
