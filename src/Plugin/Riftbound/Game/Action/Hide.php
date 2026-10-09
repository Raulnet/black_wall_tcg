<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\Payable;
use App\Plugin\Riftbound\Game\Play\RunePoolPayment;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Zone;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **422 — Hide**, la Game Action qui pose une carte **face cachée** à un Battlefield qu'on contrôle.
 *
 * ```
 * 422.1.     Hiding a card is the act of placing a card facedown at a Battlefield you control.
 * 422.2.     Hiding is a Discretionary Action.
 * 422.2.a.   The Hidden keyword allows a player to pay a cost to Hide a card any time they have a
 *            Hidden card in their hand or Champion Zone and meet the prerequisites.
 * 422.4.     If a facedown card would change zones or if the game ends, its owner reveals it.
 * 107.3.b.   Each Facedown Zone has a maximum occupancy of one card.
 * 107.3.c.   Cards can only be placed in or occupy the Facedown Zone if the controller of the card
 *            also controls the associated Battlefield.
 * 811.1.b.   … While this card is in your hand or in your Champion Zone on your turn during an Open
 *            State, you may pay [A] to hide this facedown at a battlefield you control that doesn't
 *            already have a facedown card hidden there …
 * 811.1.c.1. Hide is not a subset of Play.
 * 811.1.c.2. Hiding a card does not open a chain.
 * ```
 *
 * <a id="un-pas"></a>
 * ## Un Hide est UN pas, et c'est la 811.1.c.2 qui le dit
 *
 * Le critère de l'[ADR 0008](../../../../../docs/adr/0008-le-critere-de-decoupe-d-une-tache.md) —
 * *un pas se termine là où une fenêtre d'opportunité s'ouvre* — appliqué au cas le plus net qu'il y
 * ait : « *Hiding a card does **not open a chain*** ». Aucun item n'est posé, personne ne reçoit
 * Priority, et rien ne peut y réagir. C'est le régime d'un `[Add]` (430.2) et non celui d'un
 * `play:` (353), ce que la 811.1.c.1 écrit depuis l'autre bout.
 *
 * <a id="ni-un-play"></a>
 * ## Elle n'est PAS un `PlayCard`, et les conséquences sont trois
 *
 * - **aucun `card_played` n'est crié** (420.4.a) : la carte n'est pas jouée, elle est posée. Une
 *   écoutante de « *when you play a card* » ne voit rien passer, ce qui est exactement ce que la
 *   811.1.c.1 veut ;
 * - **le paiement n'admet aucune poche fléchée d'ACTION** (377.2.b) : `Payable::other()`, parce
 *   qu'une poche « *use only to play spells* » borne un **Play** et que ceci n'en est pas un. Une
 *   borne de MOMENT peut l'admettre, d'où la troisième forme plutôt qu'un `null`
 *   ({@see Payable} `#trois-formes`) ;
 * - **la carte peut venir de la Champion Zone** (422.2.a, 108.3), zone que la 420.1.a ouvre déjà
 *   au Play mais pour une autre raison. Les deux listes de zones coïncident par accident, et
 *   celle-ci est écrite depuis la 422.2.a.
 *
 * <a id="le-tour-est-note"></a>
 * ## Le tour est noté APRÈS le déplacement, et l'ordre n'est pas libre
 *
 * `CardInstance::moveTo()` efface `hiddenAtTurn` en **quittant** une Facedown Zone
 * ({@see CardInstance} `#le-tour-ou-elle-a-ete-cachee`), et `ZoneTransfer::into()` appelle
 * `moveTo()`. Marquer avant le transfert n'effacerait rien aujourd'hui — la carte vient d'une main
 * — mais poserait la marque sur un objet qui n'est pas encore là, et la 811.1.b parle du tour où
 * elle **arrive**.
 *
 * <a id="le-cri"></a>
 * ## Le fait est crié APRÈS, la forme d'une défausse
 *
 * `GameEvent::CardHidden` (422) porte la carte cachée en **source** et le siège qui cache, comme
 * `card_discarded` porte la carte défaussée (423.1.b). `Katarina, Reckless` (unl-023-219) l'écoute
 * — « *When you hide a card, ready me* » — et c'est la seule écoutante du corpus.
 *
 * Il est crié **après** le déplacement parce que la carte est alors réellement là : un
 * déclenchement qui regarderait le plateau à cet instant doit y voir la Facedown Zone occupée.
 * C'est l'ordre de la 423.1.b (« *executed **after** discarding has occurred* ») et non celui du
 * Kill (808.1.d.2), qui annonce avant de déplacer.
 */
final readonly class Hide
{
    public function __construct(
        // 186.1 / 124.1 — le point de passage unique d'un changement de zone
        // ({@see ZoneTransfer} `#pourquoi-un-point-de-passage`). Un token ne peut pas être caché
        // (il n'est dans aucune main), mais passer par la porte reste ce qui empêche un septième
        // appelant d'oublier la 186.1.
        private ZoneTransfer $zones,
        // 445.1 — la MÊME arithmétique que le Process of Play
        // ({@see RunePoolPayment} `#un-seul-payeur`).
        private RunePoolPayment $payments,
        // 107.3.b.1 (task-159) — l'occupation maximale DÉRIVÉE (`PermissionGrants::maximumOccupancy()`).
        // `null` chez les montages à la main : la 107.3.b, une carte.
        private ?PermissionGrants $grants = null,
    ) {
    }

    /**
     * **422.1 / 811.1.b — la carte quitte sa zone pour la Facedown Zone du Battlefield nommé**,
     * le coût est payé, et le fait est crié.
     *
     * Les gardes sont **toutes** celles de la 811.1.b, et elles sont ici en plus d'être dans
     * l'offre : une liste peut être contournée, une règle non — la stance
     * d'`assertSatisfiableAbility()` (403.3) mot pour mot.
     *
     * @param CardCost $cost le coût du Hide, résolu hors de cette couche
     *                       ({@see \App\Plugin\Riftbound\Game\Play\CostResolver::totalForHide()}) :
     *                       `Game/` ne lit aucun corpus (§7.3), et `Swift Scout` écrit le sien
     *
     * @throws TurnRuleViolationException 811.1.b (le moment, la zone d'origine), 107.3.c (le lieu
     *                                    n'est pas contrôlé), 107.3.b (la zone est occupée),
     *                                    445.1 (le pool ne couvre pas)
     */
    public function perform(
        Boardgame $game,
        int $seatIndex,
        string $instanceId,
        int $battlefieldIndex,
        CardCost $cost,
    ): CardInstance {
        $this->assertLegallyTimed($game, $seatIndex);

        [$card, $origin] = $this->fromHandOrChampionZone($game, $seatIndex, $instanceId);
        $battlefield = $this->assertTargetZoneIsFree($game, $seatIndex, $battlefieldIndex);

        // 811.1.c.1 — ni un Play ni une activation : aucune poche bornée par une ACTION ne paie
        // ceci ({@see Payable} `#trois-formes`). La fenêtre, elle, n'a aucun occupant — la 811.1.b
        // exige un Open State, et un Showdown en est un Closed dès qu'une Chain existe (310).
        $for = Payable::other($game->showdown() !== null);
        $player = $game->player($seatIndex);

        if (!$cost->coveredBy($player->spendableEnergy($for), $player->spendablePower($for))) {
            // L'offre n'énumère un `hide:` que si le coût est payable (une offre doit être vraie),
            // donc y arriver quand même est un contournement de la liste.
            throw new TurnRuleViolationException(
                'Rule 445.1: the Rune Pool does not hold the cost of hiding this card.',
                '445.1',
                RefusalCode::CostNotPayable,
            );
        }

        $this->payments->spend($player, $cost, $for);

        $origin->remove($instanceId);
        $this->zones->into($game, $card, ZoneId::FacedownZone, $battlefield->facedownZone);
        // 811.1.b — « *Beginning on the next turn* » : le tour d'arrivée, noté APRÈS le transfert
        // (`#le-tour-est-note`).
        $card->markHiddenAt($game->turnNumber());

        // 422 — le fait, après le déplacement (`#le-cri`).
        $game->emit(new EmittedEvent(GameEvent::CardHidden, $seatIndex, $card->instanceId));

        return $card;
    }

    /**
     * **811.1.b — « *on your turn during an Open State* »**, les deux moitiés du moment.
     *
     * L'état Open est celui de la **310** (aucune Chain), pas celui d'une phase : la 422.2 fait du
     * Hide une Discretionary Action, et la 312.1 en réserve le droit à qui détient Priority. La
     * Main Phase est le seul moment où ce moteur en offre une, donc la borne est ici pour ce qui
     * contournerait la liste.
     *
     * @throws TurnRuleViolationException
     */
    private function assertLegallyTimed(Boardgame $game, int $seatIndex): void
    {
        if ($game->turnPlayerIndex() !== $seatIndex || $game->turnState()->isClosed()) {
            throw new TurnRuleViolationException(
                'Rule 811.1.b: a card may only be hidden on its controller\'s turn, during an Open State.',
                '811.1.b',
                RefusalCode::WrongTurnPosition,
            );
        }
    }

    /**
     * **422.2.a — « *in their hand or Champion Zone* »**, et la zone trouvée, qu'il faut vider.
     *
     * Une liste de DEUX zones et jamais un balayage, la stance de `PlayCard` `#deux-et-pas-toutes` :
     * la règle en nomme deux, et chercher partout ferait cacher une carte du Trash sans qu'aucun
     * texte ne l'autorise.
     *
     * @return array{CardInstance, Zone}
     *
     * @throws TurnRuleViolationException
     */
    private function fromHandOrChampionZone(Boardgame $game, int $seatIndex, string $instanceId): array
    {
        $player = $game->player($seatIndex);

        foreach ([$player->hand, $player->championZone] as $zone) {
            $card = $zone->find($instanceId);

            if ($card !== null) {
                return [$card, $zone];
            }
        }

        throw new TurnRuleViolationException(sprintf(
            'Rule 422.2.a: card "%s" is neither in seat %d\'s hand nor in their Champion Zone.',
            $instanceId,
            $seatIndex,
        ), '422.2.a', RefusalCode::NotInHand);
    }

    /**
     * **107.3.c puis 107.3.b** — ce siège contrôle-t-il le lieu, et sa Facedown Zone est-elle libre ?
     *
     * L'ordre est celui du règlement et il se voit : un lieu qu'on ne contrôle pas ne peut rien
     * recevoir, même vide. `null` pour le contrôleur (190.2.b, « *Controlled by no one* ») n'est
     * donc pas ce siège — c'est la comparaison qui le dit, sans un `if` de plus.
     *
     * @throws TurnRuleViolationException
     */
    private function assertTargetZoneIsFree(
        Boardgame $game,
        int $seatIndex,
        int $battlefieldIndex,
    ): Battlefield {
        $battlefield = $game->battlefieldAt($battlefieldIndex);

        if ($battlefield->controllerIndex() !== $seatIndex) {
            throw new TurnRuleViolationException(sprintf(
                'Rule 107.3.c: seat %d does not control battlefield %d, so nothing can be hidden there.',
                $seatIndex,
                $battlefieldIndex,
            ), '107.3.c', RefusalCode::IllegalLocation);
        }

        // 107.3.b — « *a maximum occupancy of one card* », que la 107.3.b.1 laisse monter
        // (`Bandle Tree`, task-159) : le plafond est DÉRIVÉ, jamais stocké.
        $maximum = $this->grants?->maximumOccupancy($game, $battlefieldIndex) ?? 1;

        if ($battlefield->facedownZone->count() >= $maximum) {
            throw new TurnRuleViolationException(sprintf(
                'Rule 107.3.b: battlefield %d already holds its maximum of %d facedown card(s).',
                $battlefieldIndex,
                $maximum,
            ), '107.3.b', RefusalCode::IllegalLocation);
        }

        return $battlefield;
    }
}
