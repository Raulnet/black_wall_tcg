<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **Où une instruction ENVOIE une carte** — le vocabulaire FERMÉ des zones qu'un changement de zone
 * par instruction sait atteindre (108, 124, task-129).
 *
 * ```
 * 108.2.   A player's Main Deck … is an ordered zone.
 * 108.2.a. The order of a Main Deck is Private Information …
 * 108.2.d. A player's Trash is Public Information.
 * 108.7.   A player's hand is Private Information.
 * 124.     A Game Object that changes zones to or from a Non-Board Zone becomes a new object …
 * ```
 *
 * <a id="quatre-valeurs-et-pas-trois"></a>
 * ## Le Main Deck en vaut DEUX, parce qu'il est ORDONNÉ
 *
 * La main et le Trash sont des zones dont l'ordre ne veut rien dire : y poser une carte est un
 * geste et un seul. Le Main Deck non — la 108.2 en fait une zone **ordonnée** dont le dessus est ce
 * qu'on pioche (414.1) et le fond ce qu'un recyclage atteint (417.1) —, donc « *put it on the top
 * or bottom of your Main Deck* » ne nomme pas une zone mais **deux destinations**. Les fondre en
 * une `main_deck` aurait demandé au handler de décider laquelle, c'est-à-dire de choisir à la place
 * du contrôleur (355.3, {@see \App\Plugin\Riftbound\Service\GameSetup\PlacementShape}
 * `#le-dessus-ou-le-dessous-est-un-mode`).
 *
 * <a id="ce-nest-pas-zoneid"></a>
 * ## Ce n'est PAS {@see ZoneId}, et les deux ne fusionnent pas
 *
 * `ZoneId` est le vocabulaire de **toutes** les zones d'une partie, celle de la Chain et celles du
 * Board comprises, et c'est lui qu'un snapshot porte. Celui-ci est le vocabulaire de ce qu'une
 * INSTRUCTION du corpus sait demander — quatre destinations, dont deux nomment la même `ZoneId`.
 * Un `place_in_zone` vers un Battlefield n'existe pas : une carte qui arrive sur le Board est un
 * `play` (420.3) ou un `create_object` (440), jamais un déplacement de zone.
 *
 * **Une valeur inconnue LÈVE** (`from()` et non `tryFrom()`), la discipline de
 * {@see \App\Plugin\Riftbound\Game\ZoneId} : ce vocabulaire est fermé, et un identifiant qu'il ne
 * porte pas est une carte que le compilateur doit refuser par son nom plutôt qu'un silence.
 */
enum PlacementDestination: string
{
    /** 108.7 — la main de son PROPRIÉTAIRE (127.1), jamais celle du contrôleur de la résolution. */
    case Hand = 'hand';

    /** 108.2.d — le Trash de son propriétaire. Ce n'est PAS une défausse (423.1, « *from their hand* »). */
    case Trash = 'trash';

    /** 108.2.a — le DESSUS du Main Deck de son propriétaire, c'est-à-dire ce qui sera pioché. */
    case DeckTop = 'deck_top';

    /** 108.2.a / 417.1 — le FOND, la même place qu'un recyclage atteint. */
    case DeckBottom = 'deck_bottom';

    /**
     * 108.3.c.1 — la Champion Zone de son PROPRIÉTAIRE (`Hallowed Tomb`, task-159), où un Chosen
     * Champion ne revient que si la zone est vide : l'exécution le vérifie à chaque carte, donc une
     * seconde copie reste où elle est.
     */
    case ChampionZone = 'champion_zone';

    /** La zone d'arrivée, dans le vocabulaire que le plateau porte (`#ce-nest-pas-zoneid`). */
    public function zone(): ZoneId
    {
        return match ($this) {
            self::Hand => ZoneId::Hand,
            self::Trash => ZoneId::Trash,
            self::DeckTop, self::DeckBottom => ZoneId::MainDeck,
            self::ChampionZone => ZoneId::ChampionZone,
        };
    }

    /**
     * **108.2 — la carte va-t-elle SOUS la pile ?**
     *
     * Le seul axe par lequel les quatre valeurs se distinguent à l'exécution : `Zone::add()` pose
     * au bout — c'est-à-dire au **dessus** d'un deck, la place que
     * {@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor} lit pour le dessus — et
     * `Zone::insertAt(0)` pose dessous, ce que {@see \App\Plugin\Riftbound\Game\Action\Recycle}
     * fait déjà pour la 417.1.
     */
    public function underneath(): bool
    {
        return $this === self::DeckBottom;
    }
}
