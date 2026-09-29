<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Effect\Condition\UnitIsAlone;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **808.1.d.3 — la NOTE prise sur une unité AVANT qu'elle ne quitte le Board** (task-165, schéma
 * 1.69, [ADR 0100](../../../../../docs/adr/0100-schema-1-69-la-note-prise-au-depart.md)).
 *
 * ```
 * 808.1.d.3. Before the card is moved to the Trash, note its location, its attributes, and any
 *            other details related to the effect of its triggered ability to process the trigger
 *            after it has been Finalized.
 * 710.       Units on the board are evaluated according to their current Might.
 * 740.2.a.   A unit is alone when there are no other friendly units at the same location.
 * ```
 *
 * <a id="une-note-deux-departs"></a>
 * ## Une note, écrite une fois, pour DEUX départs
 *
 * Deux textes du corpus relisent une unité qui n'est plus sur le Board : un Deathknell qui demande
 * ce qu'était la carte morte (« *If I died alone* », `Lonely Poro` ; « *If I was [Mighty]* »,
 * `Unsung Hero`), et une remise égale à la Might de l'unité recyclée pour payer
 * (« *Reduce its Energy cost by the Might of the unit you recycled* », `Rumble, Hotheaded`). Dans
 * les deux cas l'objet a quitté le Board au moment où l'on relit, donc sa Might ne vaut plus que
 * l'imprimée (711) et sa Location n'existe plus (141.1.a.1). La règle a prévu ce décalage, et elle
 * le règle par une NOTE prise avant le départ — cette classe est son seul rédacteur.
 *
 * **Ce qu'elle note est ce que le corpus relit, et rien d'autre** : la Might courante (710) et la
 * solitude (740.2.a). Une Location noted n'aurait aucun lecteur — un « *here* » de Deathknell se lit
 * déjà par le look-back du détecteur. **Le support diffère, pas la note** : sur la mort, elle
 * voyage dans la charge utile du fait (`EventFact` `#la-note-de-depart`) jusqu'à l'item du
 * Deathknell ; sur le recyclage payé en résolution, elle s'inscrit sur l'item qui résout
 * (`ChainItem` `#la-might-notee`), parce que c'est lui que le jeu en résolution relit.
 */
final readonly class DepartureNote
{
    public function __construct(private UnitMight $might)
    {
    }

    /**
     * **710 — la Might courante de cette carte, ou `null` si ce n'est pas une Unit** (`UnitMight`
     * `#null`). À demander AVANT le déplacement.
     */
    public function mightOf(Boardgame $game, CardInstance $card): ?int
    {
        return $this->might->of($game, $card);
    }

    /**
     * La charge utile d'un fait, augmentée de la note : `might` sur toute unité, `alone` quand elle
     * l'était. Une carte qui n'est pas une unité ne reçoit rien — sa Might ne veut rien dire.
     */
    public function onto(Boardgame $game, CardInstance $card, EventFacts $facts): EventFacts
    {
        $might = $this->mightOf($game, $card);

        if ($might === null) {
            return $facts;
        }

        $facts = $facts->with(EventFact::Might, $might);

        return (new UnitIsAlone($this->might))->isSatisfiedBy($game, $card->controllerIndex(), $card->instanceId)
            ? $facts->with(EventFact::Alone, true)
            : $facts;
    }
}
