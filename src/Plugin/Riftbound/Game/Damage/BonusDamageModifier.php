<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Damage;

/**
 * **713 — ce qu'une passive AJOUTE à une action de Deal**, et à laquelle.
 *
 * ```
 * 713.     Bonus Damage is an intrinsic property that can be granted to Deal actions that
 *          influence the amount of Damage that the action is distributing.
 * 714.1.   Bonus Damage can only be a positive value …
 * 363.     Passive Abilities are Abilities that apply as long as their source is on the board.
 * 740.1.a. A "friendly" object is an object controlled by the same player.
 * ```
 *
 * L'équivalent de {@see \App\Plugin\Riftbound\Game\Layers\PassiveRestriction} et de
 * {@see \App\Plugin\Riftbound\Game\Replacement\DeathReplacement} pour une famille qui n'interdit
 * rien, n'accorde rien et ne remplace rien : elle **augmente un nombre**, au seul instant où ce
 * nombre existe.
 *
 * <a id="deux-camps-deux-questions"></a>
 * ## TROIS clauses, et elles ne portent pas sur le même objet
 *
 * | Ce que la carte écrit | Champ | Sur quoi il se lit |
 * |---|---|---|
 * | « ***Your** spells and abilities* » (`Annie, Fiery`) | `$friendlySource` | le CONTRÔLEUR de l'item qui résout (740.1.a) |
 * | « *affecting units **here*** » (`Void Gate`) | `$atSourceLocation` | la Location de la **CIBLE** au moment du Deal (359.3.f.1) |
 * | « ***Abilities** of friendly gear* » (`Ziggs, Short-Fused`) | `$abilitySourceType` | la **SOURCE** de l'item : une capacité, son objet d'un type, ami (`#la-source-de-litem`) |
 *
 * La seconde est ce qui interdit de ranger cette famille avec les accords de
 * `LayersResolver::friendlyGrants()` : un Bonus de lieu s'applique aux sorts des **deux** camps,
 * et son balayage est celui de {@see \App\Plugin\Riftbound\Game\Layers\PermissionRestrictions}
 * `#les-deux-boards`.
 *
 * <a id="rien-nest-stocke"></a>
 * ## Rien n'est mémorisé d'un Deal à l'autre
 *
 * Une passive s'applique « *as long as its source is on the board* », donc la question se repose à
 * chaque Deal et une source qui meurt cesse d'ajouter sans qu'aucun chemin n'ait à retirer quoi
 * que ce soit. **Aucun schéma ne monte**, et ce n'est surtout pas un
 * {@see \App\Plugin\Riftbound\Game\Layers\ActiveEffect} : la 479 range des couches sur un OBJET,
 * et le Bonus d'`Annie, Fiery` est une propriété du **joueur** qui joue le sort.
 */
final readonly class BonusDamageModifier
{
    public function __construct(
        /** 714.1 — un entier strictement positif ; le lecteur refuse tout autre nombre par son nom. */
        public int $amount,
        /**
         * 740.1.a — « *Your* spells and abilities » : le Deal doit venir du contrôleur de la
         * source. `false` quand la carte ne nomme aucun camp (`Void Gate`, qui s'applique aux
         * deux) — jamais un `null` de plus, la clause n'ayant que ces deux lectures au corpus.
         */
        public bool $friendlySource = false,
        /**
         * 359.3.f.1 — « *affecting units **here*** » : l'objet BLESSÉ doit être à la Location de la
         * source. C'est le seul critère de cette classe qui se lise sur la cible et non sur l'item.
         */
        public bool $atSourceLocation = false,
        /**
         * <a id="la-source-de-litem"></a>
         * **713 / 740.1.a / 808.1.d.3 (task-228) — « *ABILITIES of friendly **gear*** »** : le type que la SOURCE
         * de l'item doit porter, `null` quand la carte nomme aussi les sorts. L'item est alors une capacité —
         * jamais un sort — et sa source est un objet de ce type contrôlé par le contrôleur de la passive. Un
         * objet MORT se lit par ses dernières caractéristiques (808.1.d.3 « *note its attributes* » ; un token
         * par `ceasedTokens`, 186.1) : le `[Deathknell]` d'un Bomb ami est la capacité d'un gear ami (⚖️ n°1 de
         * la task-228, option A).
         */
        public ?string $abilitySourceType = null,
    ) {
        if ($amount < 1) {
            // 714.1 — « *can only be a positive value* ». Un zéro n'ajouterait rien et un négatif
            // est ce que la 714.2 annule : les deux sont refusés à la lecture, et cette garde est
            // l'invariant de l'objet.
            throw new \LogicException('Rule 714.1: Bonus Damage is a positive value.');
        }
    }
}
