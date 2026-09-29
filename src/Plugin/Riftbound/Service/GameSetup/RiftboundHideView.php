<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Play\Payable;

/**
 * Les **Hide** qu'un siège a sous la main (421, 811.1.b) — quelles cartes peuvent être cachées, et
 * à quel Battlefield.
 *
 * ```
 * 421.2.     Hiding is a Discretionary Action.
 * 421.2.a.   The Hidden keyword allows a player to pay a cost to Hide a card any time they have a
 *            Hidden card in their hand or Champion Zone and meet the prerequisites.
 * 811.1.b.   … While this card is in your hand or in your Champion Zone on your turn during an Open
 *            State, you may pay [A] to hide this facedown at a battlefield you control that doesn't
 *            already have a facedown card hidden there …
 * 107.3.b.   Each Facedown Zone has a maximum occupancy of one card.
 * 107.3.c.   Cards can only be placed in or occupy the Facedown Zone if the controller of the card
 *            also controls the associated Battlefield.
 * ```
 *
 * Le pendant de {@see RiftboundMoveView} pour la 421 : deux chemins posent la même question — la
 * projection, pour poser le geste sur une carte de main, et `RiftboundApplySessionAction`, pour
 * savoir ce que la Main Phase ouvre — et la réponse demande de lire le corpus (savoir qu'une carte
 * imprime `[Hidden]`, 811.5), ce qu'un navigateur ne peut pas faire.
 *
 * <a id="une-offre-doit-etre-vraie"></a>
 * ## Les cinq prérequis de la 811.1.b sont TOUS lus ici
 *
 * Le moment (son tour, un Open State), la zone d'origine (la main ou la Champion Zone), le mot-clef
 * imprimé (811.5), le lieu (contrôlé, zone libre) et le **coût** — parce qu'« une offre doit être
 * vraie » (`src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#lannulation-suit-la-ressource`) : un `hide:` énuméré sur un pool qui ne
 * couvre pas serait un `422` promis au clic. Ce qui n'est pas payable est **absent** et jamais
 * grisé, la stance d'une seconde forme de coût additionnel impayable.
 *
 * <a id="une-action-par-couple"></a>
 * **Une entrée par couple (carte, Battlefield)**, exactement comme `move:` en porte une par couple
 * (unité, destination) : la 811.1.b en offre plusieurs par construction, et ne pas les déplier
 * demanderait une attente de plus pour une question que l'énumération sait trancher.
 *
 * <a id="le-cout-est-le-meme-pour-toutes"></a>
 * **Le coût est lu UNE fois par siège et jamais par carte** : la 811.1.b l'écrit dans la RÈGLE (un
 * `[A]`) et `Swift Scout` le remplace pour **toute** carte `[Hidden]` (`#le-filtre-est-lu` de
 * {@see HideCostShape}), donc il ne dépend ni de la carte cachée ni du lieu visé. Le publier par
 * entrée en ferait N copies d'un même nombre.
 */
final readonly class RiftboundHideView
{
    public function __construct(
        private RiftboundHiddenCards $hidden,
        // 356 — le site unique du coût ({@see CostResolver} `#le-cout-dun-hide`), injecté pour la
        // raison qui l'injecte déjà dans `PlayCard` : l'offre et l'exécution doivent lire le même
        // nombre.
        private CostResolver $costs,
        // 107.3.b.1 (task-159) — le même plafond que l'exécution (`Hide`), au même site.
        private ?PermissionGrants $grants = null,
    ) {
    }

    /**
     * **811.1.b — ce que ce siège peut cacher, et où.**
     *
     * @return list<array{instanceId: string, cardId: string, battlefieldIndex: int}>
     */
    public function of(Boardgame $board, int $seatIndex): array
    {
        if (!$this->isLegallyTimed($board, $seatIndex)) {
            // Hors de son tour ou en Closed State, la 811.1.b n'offre rien. Rendre une liste vide
            // plutôt que de la construire évite d'interroger le corpus pour rien.
            return [];
        }

        $battlefields = $this->freeBattlefieldsOf($board, $seatIndex);
        if ($battlefields === []) {
            return [];
        }

        $cards = $this->hidden->of($board, $seatIndex);
        if ($cards === []) {
            return [];
        }

        if (!$this->poolCovers($board, $seatIndex)) {
            return [];
        }

        $offers = [];
        foreach ($cards as $card) {
            foreach ($battlefields as $index) {
                $offers[] = [
                    'instanceId' => $card->instanceId,
                    'cardId' => $card->cardId,
                    'battlefieldIndex' => $index,
                ];
            }
        }

        return $offers;
    }

    /**
     * **Le coût d'un Hide sur ce plateau** (`#le-cout-est-le-meme-pour-toutes`) — le `[A]` de la
     * 811.1.b, ou ce qu'une carte du Board écrit à sa place.
     *
     * Public parce que le chemin d'exécution le redemande : `Game/` ne lit aucun corpus (§7.3), donc
     * {@see \App\Plugin\Riftbound\Game\Action\Hide} le reçoit en argument — et il le reçoit **de
     * cette méthode**, pour que l'offre et le geste ne puissent pas diverger.
     */
    public function costOf(Boardgame $board, int $seatIndex): CardCost
    {
        return $this->costs->totalForHide($this->hidden->alternateCost($board, $seatIndex), $board, $seatIndex);
    }

    /**
     * **811.1.b — « *on your turn during an Open State* »**, les deux moitiés du moment.
     *
     * Le même prédicat que {@see \App\Plugin\Riftbound\Game\Action\Hide} pose à l'exécution, écrit
     * là-bas et redemandé ici : deux gardes dont une seule serait la règle laisseraient un
     * troisième appelant offrir un Hide en pleine Draw Phase — la stance de
     * `StandardMove::isLegallyTimed()` mot pour mot.
     *
     * **Ce n'est pas la Main Phase qui borne**, et c'est l'écart avec la 144.1 : la 811.1.b dit
     * « *Open State* », donc un Showdown OUVERT sur son propre tour y répondrait `true`. La Main
     * Phase est le seul moment où ce moteur offre une Discretionary Action, donc l'écart n'a
     * **aucun occupant** — la fenêtre de la 347 n'énumère que la 347.1 et la 347.2.
     */
    private function isLegallyTimed(Boardgame $board, int $seatIndex): bool
    {
        return $board->turnPlayerIndex() === $seatIndex && !$board->turnState()->isClosed();
    }

    /**
     * **107.3.c puis 107.3.b** — les Battlefields que ce siège contrôle et dont la Facedown Zone
     * est libre, dans l'ordre du plateau.
     *
     * L'ordre est stable et il compte : c'est celui dans lequel les actions seront énumérées, et
     * deux journaux d'une même partie doivent se comparer ligne à ligne.
     *
     * @return list<int>
     */
    private function freeBattlefieldsOf(Boardgame $board, int $seatIndex): array
    {
        $free = [];

        foreach ($board->battlefields() as $index => $battlefield) {
            // 190.2.b — « *Controlled by no one* » n'est pas ce siège, et la comparaison le dit
            // sans un `if` de plus.
            if ($battlefield->controllerIndex() !== $seatIndex) {
                continue;
            }

            // 107.3.b / 107.3.b.1 — l'occupation maximale DÉRIVÉE (`PermissionGrants::maximumOccupancy()`).
            if ($battlefield->facedownZone->count() < ($this->grants?->maximumOccupancy($board, $index) ?? 1)) {
                $free[] = $index;
            }
        }

        return $free;
    }

    /**
     * **444.1 — le pool couvre-t-il le coût ?** (`#une-offre-doit-etre-vraie`)
     *
     * `Payable::other()` parce que la 811.1.c.1 dit « *Hide is not a subset of Play* » : aucune
     * poche bornée par une ACTION ne paie ceci ({@see Payable} `#trois-formes`). La même
     * arithmétique que l'exécution ({@see CardCost::coveredBy()} `#un-seul-lecteur`).
     */
    private function poolCovers(Boardgame $board, int $seatIndex): bool
    {
        $for = Payable::other($board->showdown() !== null);
        $player = $board->player($seatIndex);

        return $this->costOf($board, $seatIndex)
            ->coveredBy($player->spendableEnergy($for), $player->spendablePower($for));
    }
}
