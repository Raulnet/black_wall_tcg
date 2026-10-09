<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Zone;

/**
 * Rule 416 — Readying, and rule 315.1.b's use of it: "The Turn Player readies all Game Objects
 * they control that are able to be readied."
 *
 * **"On the board" is the whole difficulty of this class, and the rules do not spell it out per
 * zone.** 416.1 says Readying marks a non-spell Game Object *on the board*; a card in a hand, a
 * deck or a trash has no orientation to rotate, so it is not a candidate — not because it is
 * "excluded", but because the state does not exist for it. The on-board zones a player owns are
 * therefore the three this class walks (Base, Legend Zone, Champion Zone), plus the Battlefields
 * they Control, which are Game Objects too (a Battlefield IS a card, per GameStructure.json).
 * Hand/Main Deck/Rune Deck/Trash/Banishment are left alone deliberately.
 *
 * **416.1.c makes this idempotent by rule**: "If a Unit is instructed to be Readied while it is
 * already Ready, nothing additional happens." So the filter on `isExhausted()` is not an
 * optimisation — it is what makes the returned list mean "what this actually changed", which is
 * what a snapshot's reader and the turn's narration both need. Readying everything blindly would
 * report a full board every turn and say nothing.
 *
 * <a id="les-unites-manquaient"></a>
 * ## ⚠️ Les unités À un Battlefield manquaient à cette liste — défaut trouvé le 2026-08-25
 *
 * ```
 * 416.3.a. A player Readies all non-spell Game Objects they Control during the Awakening Phase on
 *          their turn.
 * ```
 *
 * Le paragraphe ci-dessus énumérait « les zones **du joueur** plus les Battlefields qu'il
 * contrôle », et cette énumération est **incomplète depuis la task-06** : une unité qui marche sur
 * un Battlefield quitte la Base (141.1.a.1, `Battlefield::$units`), donc elle sortait de la seule
 * boucle qui l'aurait redressée. Le Battlefield **card** se redressait, sa garnison non.
 *
 * **La conséquence était totale et invisible : une unité qui atteignait un Battlefield restait
 * épuisée pour le reste de la partie.** Elle ne pouvait plus jamais bouger (144.2 n'a plus de coût
 * à payer, donc `StandardMove::destinations()` rend `[]`), ni servir de coût à quoi que ce soit.
 *
 * **Pourquoi personne ne l'avait vu, et c'est le renseignement** : rien n'avait besoin qu'une unité
 * bouge **deux fois**. La 144.4 n'offrait qu'un aller (Base → Battlefield) et un retour, et un
 * retour n'a jamais eu d'intérêt pour une politique CPU qui vient de conquérir. Ganking (810,
 * task-28) est le premier mécanisme qui rende un **second** Move utile, et c'est en écrivant son
 * scénario que le refus est apparu — sur un déplacement vers la Base, c'est-à-dire sur la 144.4.b
 * et pas sur la permission qu'on ajoutait.
 *
 * **Le correctif est dans la tranche qui l'a trouvé**, et pas repoussé : sans lui, Ganking serait
 * écrit et inatteignable en partie réelle — une unité à un Battlefield n'ayant aucune destination,
 * la 144.4.c.1 n'aurait jamais eu de sujet. Ce que ça déplace est mesuré à part
 * (`.agent/mesures.md#duree-cpu-28-1`) : **aucun des deux decks de la paire de référence ne porte
 * Ganking**, donc tout écart y est imputable à cette correction seule.
 */
final class ReadyAll
{
    public function __construct(private readonly Ready $ready)
    {
    }

    /**
     * @return list<string> the instanceIds actually readied, in zone order — empty is the normal
     *                      answer on a board where nothing was exhausted
     */
    public function controlledBy(Boardgame $game, int $playerIndex): array
    {
        $player = $game->player($playerIndex);
        $readied = [];

        foreach ([$player->base, $player->legendZone, $player->championZone] as $zone) {
            /* @var Zone $zone */
            foreach ($zone->cards() as $card) {
                $readied = [...$readied, ...$this->ready($game, $card, $playerIndex)];
            }
        }

        // Rule 188/190: Control, not ownership — a Battlefield readies for whoever controls it
        // now, which combat will change and ownership never does.
        foreach ($game->battlefields() as $battlefield) {
            if ($battlefield->controllerIndex() === $playerIndex) {
                $readied = [...$readied, ...$this->ready($game, $battlefield->card, $playerIndex)];
            }

            // 416.3.a — « *A player Readies **all non-spell Game Objects they Control*** ». Une
            // unité **à** un Battlefield en est un (141.1.a.1, 107.1.d), et c'est le CONTRÔLE qui
            // décide et non le lieu : elle se redresse même sur un Battlefield que l'adversaire
            // tient, ce qui est le cas normal d'un attaquant repoussé. Voir `#les-unites-manquaient`.
            foreach ($battlefield->unitsOf($playerIndex) as $unit) {
                $readied = [...$readied, ...$this->ready($game, $unit, $playerIndex)];
            }
        }

        return $readied;
    }

    /**
     * 416.1.c et le cri de la 416 vivent tous deux dans {@see Ready} — le point de passage unique
     * que le handler d'effet `ready` emprunte aussi (`Ready` `#un-seul-point-de-passage`). Cette
     * méthode ne fait plus que traduire son booléen en la liste que l'appelant attend.
     *
     * @return list<string>
     */
    private function ready(Boardgame $game, CardInstance $card, int $playerIndex): array
    {
        return $this->ready->apply($game, $card, $playerIndex) ? [$card->instanceId] : [];
    }
}
