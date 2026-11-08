<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Belief;

use App\Plugin\Riftbound\Game\Phase;

/**
 * **Où en est le tour, tel que le masque le sert** — une ligne de {@see PublicFacts}, lue de `turn.n`,
 * `turn.player` et `turn.phase` (task E2/1.6.1).
 *
 * Trois faits que la table montre aux deux sièges : le jeu avance tour après tour (302), le tour est celui d'un
 * joueur, le **Turn Player** (304), et il traverse des phases rigides (303, 314). Rien n'est dérivé ici : le numéro
 * est celui que le moteur compte, la phase est la valeur de l'enum {@see Phase} **portée telle quelle** — une
 * chaîne, jamais réinterprétée ; une valeur que l'enum ne connaît pas est refusée, parce qu'une relecture lève sur
 * l'inconnu plutôt que de porter un fait que personne ne sait lire.
 */
final readonly class PublicTurn
{
    public function __construct(
        /** 302 — le numéro du tour, à partir de 1. */
        public int $number,
        /** 304 — l'index du siège du Turn Player. */
        public int $player,
        /** 303, 314 — la phase courante, la valeur de {@see Phase} telle que le masque la sert. */
        public string $phase,
    ) {
        if ($number < 1) {
            throw new \InvalidArgumentException(sprintf('302 counts turns from 1, not %d.', $number));
        }
        if ($player < 0) {
            throw new \InvalidArgumentException(sprintf('304 names a seat as the Turn Player, not %d.', $player));
        }
        if (null === Phase::tryFrom($phase)) {
            throw new \InvalidArgumentException(sprintf('314 names no phase "%s".', $phase));
        }
    }
}
