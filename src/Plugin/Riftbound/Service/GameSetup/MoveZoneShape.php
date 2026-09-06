<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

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
    ) {
    }

    /** Ce nœud restreint-il l'ORIGINE, donc la cible que l'offre doit admettre ? */
    public function restrictsOrigin(): bool
    {
        return $this->fromBattlefield || $this->fromSourceLocation;
    }
}
