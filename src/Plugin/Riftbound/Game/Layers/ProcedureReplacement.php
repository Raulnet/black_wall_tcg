<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;

/**
 * <a id="une-procedure-remplacee"></a>
 * **369.1 / 370.1.b — ce qu'une passive du Board fait d'une procédure du jeu** (task-195), relu à chaque fois
 * que la procédure a lieu : rien n'est stocké.
 *
 * | Procédure | `$amount` | Occupant |
 * |---|---|---|
 * | `ChannelRunes` (315.3.b) | les runes channelées à la place de 2 | `Sandstone Chimera` — « *players only channel 1 rune at the start of their Channel Phase* » |
 * | `ScoreFromConquerOrHold` (468.1) | les cartes piochées à la place du point | `Otterpus` — « *they draw 1 instead* » |
 *
 * **Elle vise CHAQUE joueur** — les deux occupants écrivent « *players* » / « *a player* » : la procédure est
 * remplacée pour qui l'accomplit, quel que soit le contrôleur de la source. `$condition` porte le « *While I'm
 * at a battlefield* » de la source (relu sur elle) ; `$untilOwnTurn` le « *during their first or second turn* »
 * (115.1.c, `Boardgame::turnsStartedBy()` du joueur qui accomplit, sur SON tour — `PassiveRestriction`
 * `#jusqua-son-tour` en est le modèle).
 */
final readonly class ProcedureReplacement
{
    public function __construct(
        public ReplacedProcedure $procedure,
        public int $amount,
        public ?BoardPredicate $condition = null,
        public ?int $untilOwnTurn = null,
    ) {
        if ($amount < 0) {
            throw new \InvalidArgumentException('Rule 370.1.b: a replaced procedure carries a count, never a sign.');
        }
    }
}
