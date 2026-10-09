<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;

/**
 * **L'ÉTAT D'ENTRÉE qu'une carte écrit sur elle-même** (359.2.c / 359.2.d remplacées par son
 * texte) — « *I enter ready* », « *This enters exhausted* ».
 *
 * ```
 * 359.2.c. If it is a Unit, it enters the Board exhausted at the Location that was chosen.
 * 359.2.d. If it is a Non-Unit Gear, it enters the Board Ready at the player's Base.
 * 805.6.   [Accelerate] … does not enter exhausted and then become ready.
 * ```
 *
 * <a id="trois-sources"></a>
 * ## L'état d'entrée a TROIS sources, et celle-ci est la troisième
 *
 * | Source | Ce qui décide | Où c'est écrit |
 * |---|---|---|
 * | un **coût payé** à l'annonce | le joueur, en payant (805) | `AdditionalCost::entersReady()` (task-42) |
 * | l'**instruction qui joue l'objet** | l'effet, sur son descripteur (184.1) | `CreatedToken::$entersReady` (task-55) |
 * | le **texte de la carte qui entre** | la carte elle-même | **cette classe** |
 *
 * Les trois disent la même chose à la même seconde et se lisent au **même site**
 * (`PlayCard` `#etat-dentree`), où un SEUL `setExhausted()` les résume — la 805.6 écrit en toutes
 * lettres « *does not enter exhausted **and then** become ready* », donc entrer puis se redresser
 * n'est pas la même chose qu'entrer prêt, et deux appels successifs feraient partir un
 * déclenchement de redressement que personne n'a écrit.
 *
 * <a id="pourquoi-une-classe"></a>
 * ## Pourquoi un objet, et pas un `?bool` sur la couche 0
 *
 * Parce que la question a deux moitiés et que le booléen n'en porte qu'une : « *quel état* » et
 * « *sous quelle condition* » (« *I enter ready **if you control another Dragon*** »). Un `?bool`
 * aurait obligé la seconde à voyager à côté, dans une seconde lecture que rien n'obligerait à
 * rester d'accord avec la première.
 *
 * **L'ABSENCE reste le `null` de la couche 0** : une carte qui n'écrit rien n'a pas d'`EntryState`,
 * et c'est le défaut de la 359.2.c/d qui s'applique — jamais un `EntryState` « neutre », qui
 * affirmerait un état que la carte n'écrit pas.
 *
 * @see \App\Plugin\Riftbound\Service\GameSetup\EntryStateShape ce qui le lit dans l'artefact
 * @see PrintedCharacteristics                                 la couche 0 qui le sert
 */
final readonly class EntryState
{
    public function __construct(
        /**
         * `true` — « *I enter ready* » (la 359.2.c remplacée) ; `false` — « *This enters
         * exhausted* » (la 359.2.d remplacée, un Gear).
         *
         * Les deux sont des **faits** de la carte et non un défaut : c'est l'objet lui-même qui est
         * absent quand la carte n'écrit rien (`#pourquoi-une-classe`).
         */
        public bool $entersReady,
        /**
         * <a id="la-condition"></a>
         * **« *I enter ready IF …* »** — la condition que la carte pose sur son propre état
         * d'entrée, ou `null` quand elle n'en pose aucune.
         *
         * `null` veut dire « la carte ne conditionne rien », jamais « la condition est vraie » —
         * la stance de tous les champs optionnels de ce dossier.
         *
         * **Elle est RELUE à l'entrée et jamais stockée**, ce qui est plus simple ici que partout
         * ailleurs : la question ne se pose qu'une fois (`PlayCard` `#etat-dentree`), donc il n'y a
         * même pas de « à chaque calcul » à tenir. Ce que ça garantit est qu'un plateau qui bouge
         * entre l'annonce (355) et l'entrée (359.2) décide sur l'état d'après.
         *
         * Les trois lecteurs de condition de la task-84 la produisent
         * ({@see \App\Plugin\Riftbound\Service\GameSetup\ExistenceConditionShape} et ses voisins),
         * donc « ce que le Board sait trancher » est la MÊME liste ici et pour une passive.
         */
        public ?BoardPredicate $condition = null,
        /**
         * <a id="optionnel"></a>
         * **371.2 — « *You MAY have me enter ready* »** (`Entrenched Boar`, task-210) : le Replacement d'entrée est
         * un CHOIX de son contrôleur, posé au site d'entrée (`ReplacementSite::BoardEntry`, schéma 1.95). `false`
         * partout ailleurs : l'état s'applique sans question.
         */
        public bool $optional = false,
        /**
         * <a id="si-vous-le-faites"></a>
         * **« *If you do, I can't move this turn* »** (421.1 / 447, task-210) : le droit que l'objet perd pour le
         * tour QUAND le Replacement optionnel s'applique — un effet actif `restrict_permission` posé à l'entrée
         * (317.2.c le retire). `null` partout ailleurs.
         */
        public ?RestrictedPermission $thenRestrictsThisTurn = null,
    ) {
    }
}
