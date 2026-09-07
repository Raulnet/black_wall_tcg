<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **Le droit qu'une PASSIVE retire** (363, 054.1) — le vocabulaire fermé des permissions qu'une
 * capacité statique du corpus sait retirer et qu'un lecteur de ce moteur sait honorer.
 *
 * ```
 * 054.1. Cards that forbid actions or effects, as a broad method of determination, supersede
 *        cards that allow or permit that same action or effect.
 * 363.   Passive Abilities are Abilities that apply as long as their source is on the board.
 * 757.   Some Game Effects declare that a Game Object can't be chosen by a certain set of spells
 *        and abilities. Those effects designate the Game Object as Untargetable.
 * 758.   Untargetable Game Objects are not legal targets for the indicated spells and abilities.
 * 144.   … the Standard Move.
 * ```
 *
 * <a id="pas-restrictedpermission"></a>
 * ## Pourquoi ce n'est PAS `RestrictedPermission`, alors que les deux disent « un droit retiré »
 *
 * {@see RestrictedPermission} est le droit qu'un **EFFET** retire — une valeur d'`ActiveEffect`,
 * donc **stockée** dans le snapshot (schéma 1.36) et relue par un `from()` qui LÈVE sur une valeur
 * inconnue. Celui-ci n'est stocké nulle part : une passive se **relit** de l'artefact à chaque
 * question (363, la stance de `FriendlyGrant` et de `CostModifier` `#derive-jamais-stocke`), donc
 * une valeur de plus ici ne fait monter **aucun** schéma et ne rend aucun snapshot illisible.
 *
 * Les fusionner aurait donc échangé une propriété contre rien : le jour où un `[Chosen]` d'effet
 * s'écrira, il ajoutera SA valeur à l'autre enum et fera monter la version, ce que ce fichier n'a
 * pas à décider.
 *
 * <a id="ce-quun-lecteur-promet"></a>
 * ## Une valeur n'entre QUE si un lecteur l'honore
 *
 * C'est la borne de `GrantableKeyword` `#pas-de-predicat` recopiée : une permission listée ici
 * promet qu'un site du moteur la lit réellement. Les **sept** autres `permissionId` que le corpus
 * écrit sur une passive gardent leur refus nommé
 * (`static:permission:{id}`) — `played_here` et
 * `play_to_battlefield_not_conquered_this_turn` (355.2.a, l'offre de destinations),
 * `deal_combat_damage` (la somme de la 465.2), `score_points` (469), `be_countered` (425),
 * `multiple_buffs` (704) et `revealed_here` (le Hide, 811, sans producteur).
 */
enum PassivePermission: string
{
    /** 757-758 — l'Untargetability : « *I can't be chosen by enemy spells and abilities* ». */
    case ChosenByEnemySpells = 'chosen_by_enemy_spells';

    /** 144.4 — « *Units can't move to base* », la Base retirée de la liste du Standard Move. */
    case MoveToBase = 'move_to_base';

    /**
     * 359.3.e.6 — « *Units can't move from here to base* » (`Vilemaw's Lair`, ogn-295-298, que le
     * règlement cite mot pour mot). La même interdiction que ci-dessus, bornée aux unités qui sont
     * **à la Location de la source** : le « *here* » est dans l'identifiant plutôt que dans le
     * filtre, ce qui est la convention du catalogue de permissions (`PermissionModifierParser`).
     */
    case MoveFromHereToBase = 'move_from_here_to_base';

    /** La règle dont le droit est retiré — celle qu'un refus ou une offre cite. */
    public function rule(): string
    {
        return match ($this) {
            self::ChosenByEnemySpells => '758',
            self::MoveToBase => '144.4',
            self::MoveFromHereToBase => '359.3.e.6',
        };
    }

    /**
     * **Le « *here* » que l'identifiant porte** — vrai quand la restriction ne vise que les objets
     * à la Location de sa source, sans que le `filter` de l'artefact le dise.
     */
    public function impliesSourceLocation(): bool
    {
        return $this === self::MoveFromHereToBase;
    }
}
