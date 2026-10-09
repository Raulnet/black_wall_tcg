<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **419.3 — ce qu'un pas de résolution qui JOUE une carte porte**, à côté de la cible qui dit
 * laquelle.
 *
 * ```
 * 419.3.   Game effects may result in cards being played as part of their resolution.
 * 419.3.a. This treats Play as a Limited Action.
 * 419.3.b. Treat all steps of Play as normal, except as noted by the game effect creating this
 *          Limited Play Effect.
 * 419.3.c. If there are no eligible cards to Play when instructed to Play in this manner, then
 *          nothing happens and resolution continues.
 * ```
 *
 * <a id="le-perimetre"></a>
 * ## Un permanent en UN pas, un sort par une résolution PARQUÉE (task-161)
 *
 * La 337.2 fait résoudre une Unit ou un Gear **dès sa finalisation** : jouer un permanent est donc
 * un seul pas, qui tient tout entier dans la boucle de résolution extérieure sans rendre la main à
 * personne. Un **sort**, lui, « *lingers on the Chain* » (359.3) et ouvre la fenêtre de la 359.3.c :
 * il est POSÉ Pending et la résolution extérieure **parque** ({@see SuspendedResolution} `#parquee`,
 * ADR 0070) jusqu'à sa SORTIE de Chain (`PlayCard` `#un-sort-joue-en-resolution`).
 *
 * - **l'étape 2 du sort** (355.3, 355.5) passe par les énumérateurs d'une carte de la main — la
 *   frame parquée n'est pas une question ouverte (`Boardgame` `#une-question-ouverte`), donc l'item
 *   Pending a le sol ; sa satisfiabilité est vérifiée AVANT la pose ({@see LimitedSpellReader}) ;
 * - **les termes de la 419.3.b se redérivent** de la frame qui attend ce sort
 *   (`RiftboundPlayableCards` `#les-termes-dune-frame`) : rien n'est stocké, aucun schéma ne monte.
 *
 * **Et il n'y a AUCUNE carte derrière ce refus**, ce qui est le résultat de la tranche : les
 * **trois** nœuds `play` du corpus qui visent un `spell` — `Fizz, Trickster` (sfd-140-221) et
 * `Kai'Sa, Evolutionary` (ogn-112-298, ogn-112a-298) — butent **ailleurs** dès que `play:spell` est
 * levé : `delayed:scope:none` (390.2) pour la première, `optional:play:filter:statComparisons:energy_cost`
 * (un plafond de coût DÉRIVÉ du plateau) pour les deux autres. Lever le refus aujourd'hui
 * n'ouvrirait personne et laisserait un chemin qu'aucune partie ne traverse.
 *
 * <a id="deux-questions-un-rang"></a>
 * ## Le pas pose jusqu'à DEUX questions, l'une après l'autre et jamais ensemble
 *
 * Un « *you may play …* » demande d'abord un oui/non (383.3.a.3, l'arrêt de la task-83), puis une
 * **case** quand la carte acceptée en offre plusieurs (355.2.a). Les deux vivent au **même rang**,
 * et c'est licite parce qu'elles sont **séquentielles** : le plateau ne porte jamais qu'une
 * suspension à la fois, la seconde remplaçant la première une fois celle-ci répondue. C'est
 * exactement ce que le refus `optional:…:suspends` empêchait — un pas dont la question serait
 * ouverte **en même temps** que celle de l'enveloppe.
 *
 * <a id="rien-nest-stocke"></a>
 * <a id="la-quatrieme-origine"></a>
 * ## La QUATRIÈME origine (task-94), et elle est plus conditionnelle que le Trash
 *
 * ```
 * 427.4.a. Players may only Banish cards or permanents when Game Effects direct them to do so.
 * ```
 *
 * « *Banish a friendly unit, then play it, ignoring its cost* » (`Portal Rescue`, `Temporal Breach`,
 * `Thrill of the Hunt`, `Arcane Shift`) joue une carte depuis le **Bannissement** — une zone que la
 * 419.1.a n'ouvre à personne. Elle n'est donc pas une origine « ouverte par l'instruction » comme le
 * Trash d'un `[Flow]` (829.1.b) : elle est ouverte par le pas **précédent**, le `banish` auquel ce
 * `play` est LIÉ (359.3.e.14). Aucune offre ne la porte, et aucun joueur ne peut y aller de
 * lui-même.
 *
 * **Le lien est vérifié à la COMPILATION** ({@see \App\Plugin\Riftbound\Service\GameSetup\PlayEffectShape}
 * `#quelle-carte`) : un `target_binding` dont le pas lié n'est pas un `banish` est refusé par son
 * nom, sans quoi une carte liée à un `kill` se rejouerait depuis le Trash sans que rien ne l'ait dit.
 *
 * <a id="qui-joue"></a>
 * ## QUI joue — le contrôleur de la résolution, sauf quand la carte nomme le PROPRIÉTAIRE
 *
 * ```
 * 411.1. Game Actions may be the responsibility of up to one player. The player that performs the
 *        Game Action is responsible for it.
 * ```
 *
 * « *then **its owner** plays it* » (`Temporal Breach`, `Thrill of the Hunt`, `Arcane Shift`) fait
 * du **propriétaire** le responsable de l'acte, donc l'unité entre sous SON contrôle (359.2) et
 * épuisée chez lui (359.2.c) — et sur `Temporal Breach`, qui bannit « *a unit* » sans filtre de
 * camp, ce propriétaire peut être l'**adversaire** du contrôleur de la résolution.
 *
 * **Aucune question ne se pose pour autant à ce siège-là**, et c'est ce qui garde la tranche sans
 * genre d'attente de plus : la case est dérivée (446.1, `#la-quatrieme-origine`) et le coût est
 * nul (356.1.b.1), donc il n'y a rien à lui demander.
 *
 * **Rien n'est stocké et aucun schéma ne monte** : la carte choisie est un choix de la 355.15 que
 * le `ChainItem` porte déjà, la case se relit du Board à chaque question ({@see PlayDestinations}),
 * et le prix se recalcule ({@see LimitedPlayCost} `#jamais-stocke`).
 */
final readonly class LimitedPlay
{
    /**
     * @param LimitedPlayCost          $cost        419.3.b — ce que l'instruction change au prix
     * @param LimitedPlayDestination   $destination 355.2 — ce que l'instruction dit de la case, et
     *                                             `Anywhere` quand elle n'en dit rien : « toutes les
     *                                             Locations valides », jamais « à la Base »
     * @param bool                     $fromBanishment 427.2 / 419.1.a — la carte vient du
     *                                             Bannissement, parce qu'un `banish` du même texte
     *                                             vient de l'y mettre (`#la-quatrieme-origine`)
     * @param bool                     $byOwner     411.1 — « *its OWNER plays it* » : le siège
     *                                             responsable de l'acte est le propriétaire de la
     *                                             carte, et non le contrôleur de la résolution
     *                                             (`#qui-joue`)
     */
    public function __construct(
        public LimitedPlayCost $cost,
        public LimitedPlayDestination $destination = LimitedPlayDestination::Anywhere,
        public bool $fromBanishment = false,
        public bool $byOwner = false,
        /**
         * 419.1.a / 424 — la carte vient du **dessus du Main Deck**, parce qu'un regard de la même
         * résolution vient de l'y montrer ({@see \App\Plugin\Riftbound\Game\Effect\PoolSelection}).
         * C'est la SIXIÈME origine, et la plus conditionnelle après le Bannissement : aucune offre
         * ne la porte, seul le pas qui a ouvert le lot l'ouvre.
         */
        public bool $fromPool = false,
        /**
         * <a id="chaque-carte-bannie-avec"></a>
         * **419.3 / 427.3 / 397 — « *Play ALL units banished with this* »** (`The Zero Drive`,
         * task-170) : le pas joue CHAQUE carte que la source de la résolution a bannie
         * (`CardInstance` `#banni-par`), une à une et au MÊME rang, chacune avec sa case (355.2.a) —
         * la boucle de `#chaque-siege-joue` posée sur les cartes plutôt que sur les sièges
         * (`PlayCard` `#chaque-carte-bannie`). Aucune n'est une cible (355.10.d : « *all* » sélectionne,
         * ne choisit pas).
         */
        public bool $eachBanishedWithTheSource = false,
        /**
         * 355.2.b / 359.3.e.14 (task-208) — le rang qui a DÉSIGNÉ le Battlefield où la carte entre
         * ({@see LimitedPlayDestination} `#le-battlefield-designe`), `null` partout ailleurs.
         */
        public ?int $locationOfStep = null,
    ) {
        if (($destination === LimitedPlayDestination::DesignatedBattlefield) !== ($locationOfStep !== null)) {
            throw new \LogicException('Rule 355.2.b: a designated battlefield is named by exactly one step.');
        }
    }
}
