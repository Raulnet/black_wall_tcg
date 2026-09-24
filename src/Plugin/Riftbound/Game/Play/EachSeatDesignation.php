<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;

/**
 * **411.1 / 355.10.e — « *Each player kills one of THEIR units* »** (`Cull the Weak`, `Acceptable
 * Losses`, task-154) : ce que CHAQUE siège a le droit de désigner, et le lecteur UNIQUE de cette
 * population.
 *
 * ```
 * 411.1.    Game Actions may be the responsibility of up to one player. The player that performs
 *           the Game Action is responsible for it. Example: Cull the Weak is a spell that reads
 *           "Each player kills one of their units." When the spell resolves, each player chooses
 *           a unit they control and kills it. …
 * 355.10.e. It is part of a set of objects chosen in whole or in part by other players. e.g., "Each
 *           player kills a unit they control" does not target. Each player, including the one who
 *           played the spell, chooses a unit to kill as the spell or ability resolves.
 * ```
 *
 * <a id="pas-une-cible"></a>
 * ## Ce n'est PAS une cible, et c'est ce qui décide du moment
 *
 * La 355.10.e range l'ensemble hors du ciblage : rien n'est désigné à l'étape 2, chaque siège
 * choisit **en résolution** ({@see SuspensionStage::EachSeatChoice}), dans l'ordre du tour à partir
 * du Turn Player (303.2.a), la forme de `Promising Future` (`PlayCard` `#chaque-siege-regarde`).
 * Un siège sans objet éligible ne répond rien (359.3.e.11), et les objets désignés meurent ENSEMBLE
 * une fois le dernier siège passé — une instruction, un instant.
 *
 * **Trois lecteurs, une population** : la boucle qui décide s'il faut demander (`PlayCard`),
 * l'énumérateur qui sert l'offre (`RiftboundEachSeatChoice`) et la garde de la réponse passent tous
 * par {@see self::candidates()} — `#jamais-deux-listes`.
 */
final readonly class EachSeatDesignation
{
    public function __construct(
        // §7.3 — la seule porte que `Game/` ait vers le corpus, celle de `PoolCandidates`.
        private PrintedCharacteristics $printed,
    ) {
    }

    /**
     * **Les objets du Board que ce siège peut désigner** (107.1.c, 189) — ceux qu'il CONTRÔLE quand la
     * clause le dit —, les Bases d'abord puis les Battlefields dans leur ordre.
     *
     * @return list<CardInstance>
     */
    public function candidates(Boardgame $game, int $seatIndex, TargetRequirement $requirement): array
    {
        $board = [];

        foreach ($game->players() as $player) {
            $board = [...$board, ...$player->base->cards()];
        }

        foreach ($game->battlefields() as $battlefield) {
            $board = [...$board, ...$battlefield->units->cards()];
        }

        // 740.1.a — « *one of THEIR units* » borne aux siens, « *a unit* » (`Whirlwind`, task-155) ne
        // borne rien : le contrôleur se lit relativement au siège qui désigne.
        return array_values(array_filter(
            $board,
            fn (CardInstance $card): bool => ($requirement->controller?->admits($seatIndex, $card->controllerIndex()) ?? true)
                && array_filter(
                    $this->printed->cardTypesOf($card),
                    static fn (string $type): bool => $requirement->admitsType($type),
                ) !== [],
        ));
    }

    /**
     * **355.15 — la clef sous laquelle un siège a désigné son objet.** Une chaîne vide dit « rien à
     * désigner » (359.3.e.11) : le siège a répondu, et rien ne mourra pour lui.
     */
    public static function key(int $rank, int $seatIndex): string
    {
        return sprintf('designated:%d:%d', $rank, $seatIndex);
    }
}
