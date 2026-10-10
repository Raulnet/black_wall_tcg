<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **355.2 — CE QUE L'INSTRUCTION DIT DE LA CASE**, entre « rien » et une case dérivée.
 *
 * ```
 * 355.2.   If the card being played is a Unit, choose a Location for it.
 * 355.2.a. Valid locations are the controller's base or a Battlefield the controller controls.
 * 420.3.b. Treat all steps of Play as normal, except as noted by the game effect creating this
 *          Limited Play Effect.
 * ```
 *
 * <a id="pourquoi-un-enum"></a>
 * ## Un vocabulaire fermé plutôt qu'un booléen, parce que le corpus en écrit QUATRE
 *
 * La task-88 n'avait besoin que d'un `bool $friendlyBattlefieldOnly` : une seule carte disait où.
 * La task-94 en apporte trois de plus d'un coup, et deux d'entre elles ne posent **aucune** question
 * — les additionner en booléens aurait produit des combinaisons qu'aucune carte n'écrit.
 *
 * | Valeur | Ce que la carte écrit | Question ? |
 * |---|---|---|
 * | `Anywhere` | rien (`toZone: null`) — la 355.2 entière | oui, sauf pour un Gear (359.2.d) |
 * | `FriendlyBattlefield` | « *to a battlefield you control* », « *to any battlefield* » | oui, dès qu'on en contrôle deux |
 * | `ControllerBase` | « *to base* » | **non** — une seule case |
 * | `BoundOrigin` | « *to the same location* » | **non** — une seule case, celle d'avant le Banish |
 *
 * <a id="lecart-de-any-battlefield"></a>
 * **« *any battlefield* » est servi comme « *a battlefield you control* », et c'est un écart NOMMÉ**
 * (`Thrill of the Hunt`, unl-184-219). La 355.2.a borne les Locations valides d'un Play au Board du
 * contrôleur ; « *any* » en dirait plus, et ce moteur offre **moins** que la carte plutôt que
 * davantage — la stance de `[Hidden]` (ADR 0006). Ce qui le débloquerait est une lecture de la
 * 355.2.b, c'est-à-dire un droit ACCORDÉ (task-93), pas une valeur de plus ici.
 */
enum LimitedPlayDestination: string
{
    /** 355.2.a — la Base du contrôleur et les Battlefields qu'il contrôle. */
    case Anywhere = 'anywhere';

    /** 355.2.a — les Battlefields seuls : l'instruction retire la Base de l'offre. */
    case FriendlyBattlefield = 'friendly_battlefield';

    /** 141.1 — « *play it to base* » (`Portal Rescue`, ogn-102-298) : une case, aucune question. */
    case ControllerBase = 'controller_base';

    /**
     * 448.1 — « *to the same location* » (`Temporal Breach`, ven-066-166) : la case que la carte
     * occupait **avant** de partir au Bannissement.
     *
     * Elle se lit sur l'instance et jamais sur le Board — la 124 en a fait un nouvel objet, qui
     * n'est plus nulle part ({@see \App\Plugin\Riftbound\Game\CardInstance} `#la-case-davant`).
     */
    case BoundOrigin = 'bound_origin';

    /**
     * <a id="la-meme-case-ou-la-base"></a>
     * 448.1 / 141.1 / 355.2 — « *to the same location OR TO THEIR BASE* » (`Chronobreak`, task-220) : la case d'avant
     * le Banish ET la Base de qui joue, donc une question dès que la première n'est pas déjà la Base.
     */
    case BoundOriginOrBase = 'bound_origin_or_base';

    /**
     * 359.3.f.1 — « *you may play it **here*** » (`Rek'Sai, Swarm Queen`, sfd-170-221) : la Location
     * de la SOURCE de la capacité, relue à l'exécution comme celle d'un `move` « *to here* » ou
     * d'un token créé « *here* » ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor}
     * `#ici-est-la-case`).
     *
     * **Elle est vérifiée contre la 355.2.a comme les autres** : une source qui n'est à aucun
     * Battlefield n'ouvre aucune case, et la 420.3.c fait alors continuer la résolution.
     */
    case SourceLocation = 'source_location';
    /**
     * <a id="le-battlefield-designe"></a>
     * 355.2.b (task-208) — « *They play that unit TO THAT BATTLEFIELD* » (`Bone Skewer`) : le Battlefield qu'un
     * rang antérieur a DÉSIGNÉ ({@see LimitedPlay::$locationOfStep}), une case et aucune question. L'effet rend
     * cette Location valide pour ce jeu (« *Such locations become Valid for the purposes of Playing the Unit* »)
     * et l'impose (`PlayCard` `#la-location-imposee`), qu'elle soit contrôlée par celui qui joue ou non ; la 054.1
     * s'y applique comme ailleurs.
     */
    case DesignatedBattlefield = 'designated_battlefield';
}
