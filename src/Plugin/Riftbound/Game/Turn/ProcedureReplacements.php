<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Turn;

use App\Plugin\Riftbound\Game\Action\Draw;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\ProcedureReplacement;
use App\Plugin\Riftbound\Game\Layers\ReplacedProcedure;

/**
 * **369.1 / 370.1.b — le site unique où une procédure du jeu se voit remplacée par une passive du Board**
 * (task-195, `ProcedureReplacement` `#une-procedure-remplacee`).
 *
 * Il lit les passives des objets du Board des DEUX joueurs (107 — « *players* », « *a player* ») au moment de la
 * procédure, et applique la valeur : `Game/` applique, il ne lit jamais le corpus (ADR 0065). Les quatre sites
 * qui l'appellent — la Channel Phase, la Draw Phase, le Hold, le Conquer — ne savent rien d'une carte.
 */
final class ProcedureReplacements
{
    public function __construct(
        private readonly PrintedCharacteristics $printed,
        private readonly Draw $draw,
    ) {
    }

    /**
     * <a id="channeler-moins"></a>
     * **315.3.b remplacée — combien de runes ce siège channele** à la place de `$perTurn`. Deux passives qui
     * remplacent la même tâche donnent le plus petit nombre (aucune carte n'en monte deux : la plus restrictive
     * est le côté sûr). Le surplus de la 487.7 n'est pas ici : il s'ajoute APRÈS, au site (`Boardgame::
     * runesToChannel()`), parce que la 487.7 nomme une rune « *extra* » et non la tâche.
     */
    public function channelCount(Boardgame $game, int $seatIndex, int $perTurn): int
    {
        $count = $perTurn;

        foreach ($this->active($game, ReplacedProcedure::ChannelRunes, $seatIndex) as $replacement) {
            $count = min($count, $replacement->amount);
        }

        return $count;
    }

    /**
     * <a id="channeler-plus"></a>
     * **431 / 370.1.b remplacée — combien de runes ÉPUISÉES s'ajoutent à un Channel de ce siège** (task-232, `Seraphic
     * Wyvern` : « *If you would channel runes, channel that many runes plus 1 exhausted rune instead* »), `0` sans
     * Replacement. TOUT Channel du contrôleur de la source — la Channel Phase (431.4.a) comme un effet (431.4.b), ⚖️ n°3
     * en A —, jamais celui d'un adversaire (« *you* », `controllerOnly`). Lu par le point d'interception unique du
     * Channel (`Channel` `#le-point-dinterception`), APRÈS `#channeler-moins` à la Channel Phase : un Replacement qui
     * retranche (`Sandstone Chimera`) et un qui ajoute s'appliquent chacun une fois (370.2), dans cet ordre-là — un
     * ordre que la 372.1 laisse au joueur et que ce moteur fixe, nommé (Chimera puis Wyvern : 2 → 1 → 1 + 1 épuisée).
     * Deux sources s'additionnent : chacune remplace l'événement que l'autre a déjà remplacé, et « *that many* »
     * compte alors les runes de l'autre — deux `Seraphic Wyvern` donnent N + 2, une lecture nommée et non mesurée
     * (aucun deck n'en joue deux).
     */
    public function channelExtraExhausted(Boardgame $game, int $seatIndex): int
    {
        $extra = 0;

        foreach ($this->active($game, ReplacedProcedure::Channel, $seatIndex) as $replacement) {
            $extra += $replacement->amount;
        }

        return $extra;
    }

    /**
     * <a id="piocher-au-lieu-de-scorer"></a>
     * **473.1 remplacé — « *If a player would score 1 point from conquering or holding …, they draw 1
     * instead* »** (« *score 1 point* » est le Gain de la 470.2, pas le Scoring : celui-ci a lieu, 470.1) :
     * `true` quand le point de ce Score devient une pioche, que cette méthode ACCOMPLIT (414) ;
     * `false` quand rien ne le remplace et que l'appelant ajoute le point. L'appelant ne la pose qu'à un point
     * qui serait réellement scoré — un Score interdit (054.1) ou un Final Point refusé (473.1.b) ne scorerait
     * rien, donc rien ne se remplace.
     */
    public function drawsInsteadOfScoring(Boardgame $game, int $seatIndex): bool
    {
        $draws = null;

        foreach ($this->active($game, ReplacedProcedure::ScoreFromConquerOrHold, $seatIndex) as $replacement) {
            $draws = max($draws ?? 0, $replacement->amount);
        }

        if ($draws === null) {
            return false;
        }

        $this->draw->fromMainDeck($game, $game->player($seatIndex), $draws);

        return true;
    }

    /**
     * <a id="sauter-la-pioche"></a>
     * **315.4 / 444.2 remplacée — « *Skip your Draw Phase* »** (task-202) : `true` quand la Draw Phase de ce siège
     * est remplacée par rien. L'appelant n'accomplit alors pas la tâche 315.4.b, et rien n'est crié (444.2.a).
     */
    public function skipsDrawPhase(Boardgame $game, int $seatIndex): bool
    {
        return $this->active($game, ReplacedProcedure::DrawPhase, $seatIndex) !== [];
    }

    /**
     * Les remplacements de cette procédure qui valent pour ce siège, maintenant.
     *
     * @return list<ProcedureReplacement>
     */
    private function active(Boardgame $game, ReplacedProcedure $procedure, int $seatIndex): array
    {
        $active = [];

        foreach ($this->boardObjects($game) as $source) {
            foreach ($this->printed->procedureReplacements($source->cardId) as $replacement) {
                if ($replacement->procedure !== $procedure) {
                    continue;
                }

                // 444.1 (task-202) — « *YOUR Draw Phase* » : la procédure du seul contrôleur de la source.
                if ($replacement->controllerOnly && $source->controllerIndex() !== $seatIndex) {
                    continue;
                }

                // 131.4 — « *While I'm at a battlefield* » : relu sur la SOURCE.
                if ($replacement->condition !== null
                    && !$replacement->condition->isSatisfiedBy($game, $source->controllerIndex(), $source->instanceId)
                ) {
                    continue;
                }

                // 115.1.c — « *during THEIR first or second turn* » : le tour du joueur qui accomplit.
                if ($replacement->untilOwnTurn !== null && ($game->turnPlayerIndex() !== $seatIndex
                    || $game->turnsStartedBy($seatIndex) >= $replacement->untilOwnTurn)
                ) {
                    continue;
                }

                $active[] = $replacement;
            }
        }

        return $active;
    }

    /**
     * 107 — les objets du Board : les deux Bases, les Legends, les cartons de Battlefield et leurs unités.
     *
     * @return list<CardInstance>
     */
    private function boardObjects(Boardgame $game): array
    {
        $objects = [];

        foreach ($game->players() as $player) {
            $objects = [...$objects, ...$player->base->cards(), ...$player->legendZone->cards()];
        }

        foreach ($game->battlefields() as $battlefield) {
            $objects = [...$objects, $battlefield->card, ...$battlefield->units->cards()];
        }

        return $objects;
    }
}
