<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **Le mot-clef qui contraint l'ORDRE d'assignation des dégâts de Combat** — Tank (815) et, depuis
 * la task-148, Backline (826) : les deux du règlement pour cette famille, et le vocabulaire fermé
 * que `CombatProcess::assign()` applique.
 *
 * ```
 * 815.1.     Tank is a Passive Ability keyword.
 * 815.1.a.   It is present on Units.
 * 815.1.b.   It is functionally short for "I must be assigned lethal damage before any other unit
 *            with the same controller as me that does not have [Tank] during the Combat Damage
 *            step."
 * 815.1.c.   It alters how players can elect to assign combat damage during combat.
 * 815.1.c.1. Players must still assign lethal damage to a unit before moving to the next when
 *            assigning their damage.
 * 815.1.c.2. If more than one unit with Tank is present with the same controller in Combat, damage
 *            may be assigned to any of them. Units without Tank are invalid assignments until all
 *            units with Tank have lethal damage assigned to them.
 * 815.2.     Multiple instances of Tank are redundant.
 * 815.3.     Tank, and whether or not a unit has Tank, is a characteristic of the Unit and may be
 *            checked or referenced by other Game Effects.
 * ```
 *
 * <a id="troisieme-famille"></a>
 * ## Une TROISIÈME famille — Tank change l'ASSIGNATION, ni la Might ni une permission de geste
 *
 * `GrantableKeyword` `#une-interface-trois-familles` distinguait la Might (`MightKeyword`) et deux
 * permissions (`MoveKeyword`, `PlayKeyword`). Tank n'est ni l'une ni l'autre : il ne rend rien plus
 * fort et n'ouvre aucun geste — il **contraint l'ordre** dans lequel le Combat Damage Step
 * (467.2.c) répartit les dégâts entre les unités d'un même contrôleur. `MightKeyword` `#tank` le
 * nommait comme le faux frère à ne pas laisser entrer tant que rien ne l'appliquait ; ce jour est
 * arrivé, sous sa propre famille plutôt que sous celle de la Might.
 *
 * | Famille | Ce que le mot-clef change | Qui l'applique |
 * |---|---|---|
 * | `MightKeyword` (807, 814) | une **caractéristique** — la Might, donc la 142.4.b, donc qui meurt | `LayersResolver` |
 * | `MoveKeyword` (810) | une **permission de Move** — les Destinations de la 144.4 | `StandardMove` |
 * | `PlayKeyword` (822) | une **permission de pose** — les Locations de la 355.2 | `AmbushPermission` |
 * | `AssignmentKeyword` (815) | l'**ordre d'assignation** des dégâts — 467.2.c | `CombatProcess::assign()` |
 *
 * <a id="redondant-et-booleen"></a>
 * ## Un booléen et pas un compteur — 815.2 contre 807.2, le même arbitrage que Ganking
 *
 * La 815.2 dit « *redundant* », exactement comme la 810.2 pour Ganking : deux sources de Tank ne
 * contraignent pas l'ordre deux fois plus fort, elles donnent la même contrainte. `MightKeyword`
 * porte un `X` que la 807.2 fait sommer ; celui-ci n'en porte aucun. C'est la même distinction que
 * `GrantableKeyword` `#pas-de-predicat` porte par le **type** et non par un prédicat que chaque
 * lecteur devrait penser à interroger — `hasTank()` ne prend jamais de montant.
 *
 * <a id="le-predicat-lit-les-six-sources"></a>
 * ## Le prédicat lit l'imprimé ET les accords continus de la couche Ability — rien de neuf
 *
 * `815.3` en fait une caractéristique « *checked or referenced* », donc elle traverse le même
 * appareil que la Might et les deux permissions : la couche 0 (`PrintedCharacteristics::
 * hasKeyword()`), les effets à durée de la couche Ability (`Boardgame::activeEffectsOn()`) et les
 * accords continus qu'un `[Empowered] >` ou une passive amie pourraient poser
 * (`LayersResolver::continuousGrants()`). Les six cartes du corpus qui l'accordent aujourd'hui
 * (task-54) le font toutes par un `modifier` à durée `this_turn` — donc la première des trois
 * sources suffirait à les rendre lisibles — et le prédicat lit les trois quand même, parce que
 * 815.3 ne borne la caractéristique à aucune d'entre elles.
 *
 * **Ce n'est PAS `KeywordsResolver`, et c'est une décision.** `KeywordsResolver::has()` avoue
 * explicitement ne pas lire les passives amies (`#pas-la-passive-amie`), faute d'occupant pour
 * `MoveKeyword`/`PlayKeyword`. Tank a le même besoin qu'Assault et Shield — lire ce que
 * `LayersResolver::continuousGrants()` sait déjà collecter — donc le prédicat vit à côté d'`of()`,
 * sur `LayersResolver`, et non dans le lecteur qui s'en prive.
 *
 * @see LayersResolver::hasTank()   le lecteur, à côté d'`of()`
 * @see \App\Plugin\Riftbound\Game\Combat\CombatProcess::assign() le seul appelant, à la 467.2.c
 * @see GrantableKeywords           le registre des familles
 */
enum AssignmentKeyword: string implements GrantableKeyword
{
    /** 815 — « *I must be assigned lethal damage before any other unit … without [Tank]* ». */
    case Tank = 'tank';

    /**
     * <a id="backline"></a>
     * 826 — « *I must be assigned lethal damage AFTER any other unit … without [Backline]* »
     * (task-148) : le jumeau inversé de Tank, même famille, même lecteur, même site
     * (`CombatProcess` `#lordre-dassignation`). 826.5 le dit redondant, comme la 815.2.
     */
    case Backline = 'backline';

    public function rule(): string
    {
        return match ($this) {
            self::Tank => '815',
            self::Backline => '826',
        };
    }
}
