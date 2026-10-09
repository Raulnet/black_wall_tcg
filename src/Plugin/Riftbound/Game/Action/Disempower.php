<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\CardInstance;

/**
 * **443 — Disempower**, la Game Action qui RETIRE le statut Empowered d'un Game Object du Board.
 *
 * ```
 * 443.1.     Disempowering is the act of removing the Empowered status from one or more Game
 *            Objects.
 * 443.1.a.   Disempowering affects only cards that are currently Empowered.
 * 443.1.a.1. Game effects that instruct a player to Disempower a card that is not currently
 *            Empowered will do nothing.
 * 443.2.     Disempowering is a Limited Action.
 * 443.2.a.   Players may only Disempower Game Objects when directed to by Game Effects.
 * ```
 *
 * <a id="la-441-a-lenvers-sauf-sur-un-point"></a>
 * ## La jumelle d'`Empower`, à UNE différence près — et c'est la seule qui compte
 *
 * Tout se lit en miroir : la 443.1.a.1 est la 442.1.c (« *will do nothing* » contre « *nothing
 * additional happens* »), la 443.2.a est la 442.3.a mot pour mot, et le booléen rendu distingue ici
 * comme là **avoir été désigné** de **avoir changé d'état**.
 *
 * **Ce qui ne se lit PAS en miroir est l'ÉVÉNEMENT** : la 442.2.a nomme explicitement « *becomes
 * Empowered* » comme un fait que les capacités peuvent citer, et **la 443 n'en nomme aucun**.
 * Vérifié au règlement — la section entière tient en cinq lignes, et pas une ne décrit un moment.
 * Cette classe ne crie donc rien, là où `Empower::perform()` émet `became_empowered` : un
 * `became_disempowered` serait un fait que ce moteur inventerait, et
 * {@see \App\Plugin\Riftbound\Game\Trigger\GameEvent} le refusait déjà en toutes lettres avant que
 * cette classe existe. **Aucune carte du corpus ne l'écoute**, ce qui est la seconde moitié de la
 * mesure : le fait n'a ni règle qui le nomme ni oreille qui l'attende.
 *
 * D'où une classe qui ne prend **ni `Boardgame` ni siège** — les deux ne servaient qu'au cri chez
 * sa jumelle. C'est la première Game Action de ce moteur dans ce cas, et c'est ce que la règle
 * décrit : un statut retiré, et rien d'autre.
 *
 * <a id="le-cout"></a>
 * ## Son premier appelant est un COÛT et non un effet
 *
 * `Empower` est arrivée par un `effectId: empower` (442.3.a) ; celle-ci arrive par la 357.2 —
 * « *Disempower me, [1], exhaust: …* » —, donc par {@see ActivationCost::Disempower} et par le
 * chemin qui paie ({@see \App\Plugin\Riftbound\Game\Play\PlayCard} `#payer-non-standard`). La
 * conséquence tient dans la garde de l'offre : la 443.1.a.1 ferait « *nothing* » sur une source non
 * Empowered, et un coût qui ne fait rien n'est pas payé (417.3 lu par analogie), donc la capacité
 * n'est **pas offerte** ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundActivations}
 * `#completable`). Le booléen rendu ici n'est donc jamais `false` sur ce chemin — il l'est pour
 * qui contournerait la liste, et pour l'`effectId` qu'aucune carte n'écrit encore.
 *
 * @see \App\Plugin\Riftbound\Game\CardInstance::disempower()  l'état, et ce que son retour dit
 * @see Empower                                               la jumelle, et son cri
 */
final readonly class Disempower
{
    /**
     * **443.1** — retirer le statut, et dire s'il y avait quelque chose à retirer.
     *
     * @return bool `true` si le statut a été retiré, `false` si l'objet ne le portait pas —
     *              l'issue que la 443.1.a.1 décrit, et qui n'annonce rien
     */
    public function perform(CardInstance $object): bool
    {
        return $object->disempower();
    }
}
