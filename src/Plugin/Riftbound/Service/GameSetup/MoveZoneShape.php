<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\LocationFilter;

/**
 * **Ce qu'un nœud de déplacement dit de ses DEUX zones** (447), lu une fois et rendu en trois
 * booléens.
 *
 * ```
 * 447. Moving is defined by the Origin and Destination of the Permanent that is changing
 *      locations.
 * ```
 *
 * <a id="pourquoi-un-objet"></a>
 * ## Pourquoi trois booléens et pas un
 *
 * `assertZoneShape()` répondait « la destination est-elle une question ? » et rien d'autre, ce qui
 * suffisait tant que `fromZone` était refusé en bloc. La 447 en nomme **deux**, et elles ne
 * décident pas de la même chose :
 *
 * | Champ | Ce qu'il décide | Où ça atterrit |
 * |---|---|---|
 * | `$choosesLocation` | la résolution s'arrête-t-elle pour demander (449.1) | `EffectStep::$choosesLocation` |
 * | `$fromBattlefield` | la cible doit-elle être à un Battlefield (355.10.b) | `TargetRequirement::$atBattlefield` |
 * | `$fromSourceLocation` | la cible doit-elle être **ici** (359.3.f.1) | `TargetRequirement::$atSourceLocation` |
 *
 * **Les deux derniers sont des restrictions de CIBLE et non de destination**, et c'est ce que la
 * 355.10.b écrit noir sur blanc pour la formulation jumelle : « *"Kill a unit at a battlefield"
 * targets a unit, but not a battlefield, because the units are targets and "at a battlefield" is a
 * restriction* ». Un `fromZone` dit donc **où l'objet déplacé doit être**, ce que
 * `TargetRequirement` sait déjà exprimer — d'où deux champs recyclés plutôt qu'un mécanisme de
 * plus.
 *
 * **Ils ne s'excluent pas au niveau du type** mais aucun nœud du corpus n'en porte deux : les
 * quatre `move:from:battlefield` mesurés écrivent l'un ou l'autre. Le cas est laissé exprimable
 * parce que les additionner est la lecture juste (deux restrictions se cumulent), pas parce qu'il
 * a un occupant.
 */
final readonly class MoveZoneShape
{
    public function __construct(
        public bool $choosesLocation = false,
        public bool $fromBattlefield = false,
        public bool $fromSourceLocation = false,
        /**
         * **359.3.f.1 — la DESTINATION est « ici », c'est-à-dire la Location de la source**
         * (task-83 T2), et c'est le seul des quatre champs qui décrive où l'objet VA plutôt que
         * d'où il vient ou s'il faut demander.
         *
         * Le pendant exact de `$fromSourceLocation` lu dans l'autre sens, et la même règle le
         * définit : « *here* » désigne la Location de la source de l'effet. Il n'atterrit donc pas
         * sur la cible mais sur le pas ({@see \App\Plugin\Riftbound\Game\Effect\EffectStep}
         * `#la-destination-se-derive`), parce que ce n'est pas une restriction — c'est où l'unité
         * finit.
         */
        public bool $toSourceLocation = false,
        /**
         * <a id="la-defense"></a>
         * **464.2.c — la DESTINATION est « *there* », c'est-à-dire le Battlefield où l'on
         * défend** (task-125).
         *
         * ```
         * 464.2.c. … units at that battlefield gain the Attacker or Defender designation …
         * ```
         *
         * `Loyal Pup` (sfd-126-221) écrit « *When you defend at a battlefield, you may move me
         * **there*** », et la grammaire range ce « *there* » en `reference.role: event_param`,
         * `eventParam: battlefield` — le lieu que le FAIT nomme. Rien ne le stocke : il se relit
         * du Showdown COURANT ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor}
         * `#la-ou-lon-defend`), qui est encore ouvert quand la capacité résout — une désignation
         * est criée par le Cleanup de la 323.2, dans le Showdown qu'elle décrit.
         *
         * **C'est un troisième champ et non une variante du précédent** : « ici » est le lieu de
         * la SOURCE (359.3.f.1) et peut être la Base, « là » est un Battlefield que le Showdown
         * nomme et que la source ne détermine pas.
         */
        public bool $toDefendedBattlefield = false,
        /**
         * <a id="les-battlefields-seulement"></a>
         * **355.10.b — la destination CHOISIE ne se prend que parmi les Battlefields** (task-125).
         *
         * `Imposing Challenger` (unl-105-219) écrit « *to a different **battlefield*** » : la
         * question de la 449.1 est posée, mais la carte en borne les réponses. La 446.1 exclut
         * déjà l'origine — c'est ce que la grammaire écrit `is_different_location` —, et ce qui
         * reste à retirer est la **Base**, que `destinationsByInstruction()` offre toujours.
         *
         * Sans ce champ, l'offre porterait une case que la carte ne nomme pas, c'est-à-dire
         * **plus** que la carte : le sens non sûr que ce dossier refuse partout.
         */
        public bool $battlefieldsOnly = false,
        /** 420.1 — « *moved with it* » : la Location de l'objet du fait (`#avec-lui`). */
        public bool $toEventObjectLocation = false,
        /** 446.1 / 355.15 — « *at its destination* » : la Location de l'objet désigné à ce rang (`#la-ou-est-le-designe`). */
        public ?int $toLocationOfStep = null,
        // 144.4.a / 144.4.b (task-160) — « *to or from its base* » (`EffectStep` `#vers-ou-depuis-sa-base`).
        public bool $toOrFromBase = false,
        /** 449.1 / 198.1 (task-168) — « *to a location where there's a unit with the same controller* » (`#la-ou-sont-les-siens`). */
        public bool $toAFellowsLocation = false,
        // 170.11.c (task-169) — « *to an open battlefield* » (`EffectStep` `#un-battlefield-open`).
        public bool $toOpenBattlefield = false,
        // 449.1 (task-169) — « *to YOUR base* » sur un objet adverse (`EffectStep` `#vers-ta-base`).
        public bool $toControllersBase = false,
        // 449.1 / 170.11.a (task-192) — « *to a battlefield you control* », « *to an occupied enemy
        // battlefield* » (`EffectStep` `#le-filtre-de-destination`).
        public ?LocationFilter $destinationFilter = null,
    ) {
    }

    /** Ce nœud restreint-il l'ORIGINE, donc la cible que l'offre doit admettre ? */
    public function restrictsOrigin(): bool
    {
        return $this->fromBattlefield || $this->fromSourceLocation;
    }
}
