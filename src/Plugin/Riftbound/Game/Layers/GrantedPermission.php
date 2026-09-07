<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **Le droit qu'une PASSIVE accorde** (363, 355.2.b, 144.4) — le vocabulaire fermé des permissions
 * qu'une capacité statique du corpus AJOUTE et qu'un lecteur de ce moteur sait honorer.
 *
 * ```
 * 002.       Card text supersedes rules text. Whenever a card fundamentally contradicts the rules,
 *            the card's indication is what is true.
 * 054.1.     Cards that forbid actions or effects … supersede cards that allow or permit that same
 *            action or effect.
 * 355.2.b.   Some Game Effects may grant players permission to play Units to locations that are
 *            not normally Valid. Such locations become Valid for the purposes of Playing the Unit.
 * 363.       Passive Abilities are Abilities that apply as long as their source is on the board.
 * 144.4.     The Destinations where Units can Move to with their Standard Move are restricted…
 * 810.1.c.1. [Ganking] … It does not restrict or remove options from the Unit's Standard Move.
 * ```
 *
 * <a id="le-miroir-de-la-89"></a>
 * ## Le miroir exact de {@see PassivePermission}, et pourquoi ce n'est PAS le même enum
 *
 * La task-89 lit « *can't* » ; celle-ci lit « *can* ». Ce sont deux enums et non un enum signé,
 * pour une raison de **lecteur** et non de rangement : une interdiction se pose sur une offre
 * ENTIÈRE (une candidate de ciblage, la liste du Standard Move), un accord **ajoute une entrée** à
 * une liste que la 355.2.a a déjà construite. Les fusionner aurait demandé à chaque site de lire
 * un signe avant de savoir ce qu'il fait de la valeur.
 *
 * Et la **054.1** a besoin des deux pour rester écrivable : « *Can't beats Can* » ne se dit que si
 * l'on peut distinguer ce qui interdit de ce qui permet. Le jour où une permission de Location
 * sera écrite dans les deux sens, elle aura une valeur ici et une valeur là-bas, et l'ordre de
 * lecture sera celui de la 054.1.
 *
 * <a id="rien-nest-stocke"></a>
 * ## Rien n'est stocké, donc AUCUN schéma ne monte
 *
 * À la différence de {@see RestrictedPermission}, qui est une valeur d'`ActiveEffect` (schéma
 * 1.36) relue par un `from()` qui LÈVE, un droit accordé par une passive se **relit** de
 * l'artefact à chaque question (363, la stance de `FriendlyGrant` et de `CostModifier`
 * `#derive-jamais-stocke`). Une valeur de plus ici ne rend donc aucun snapshot illisible.
 *
 * <a id="ce-quun-lecteur-promet"></a>
 * ## Une valeur n'entre QUE si un lecteur l'honore
 *
 * La borne de `GrantableKeyword` `#pas-de-predicat` et de `PassivePermission`
 * `#ce-quun-lecteur-promet`, recopiée : une permission listée ici promet qu'un site du moteur la
 * lit réellement — les trois premières dans `RiftboundPlayableCards::locationsFor()` et
 * `PlayCard::assertLocation()` (355.2.b), la quatrième dans `StandardMove::destinations()`
 * (144.4). Les **quatre** autres `permissionId` que le corpus accorde gardent leur refus nommé
 * (`static:granted_permission:{id}`), chacun disant le chantier qui l'ouvrirait :
 * `multiple_buffs` (426.1.b.2 — `CardInstance::isBuffed()` est un booléen, il n'y a pas de
 * compteur où poser un second buff), `be_empowered_again` (441.1.c.1, le même compteur),
 * `hide_additional_card_here` (811.1.c — le Hide n'a aucun handler) et `play_units_to_base`
 * (une RESTRICTION que la grammaire a rangée en accord, `Mageseeker Warden`).
 */
enum GrantedPermission: string
{
    /**
     * 355.2.b / 170.11.a / 740.2.a — « *I can be played to an occupied battlefield if an enemy unit
     * is alone there* » (`Arachnoid Horror`, unl-117-219).
     */
    case PlayToOccupiedBattlefield = 'play_to_occupied_battlefield';

    /**
     * 355.2.b / 464.2.c.1 — « *I can be played to a battlefield you're attacking* »
     * (`Rengar, Pouncing`, sfd-025-221).
     */
    case PlayToAttackingBattlefield = 'play_to_attacking_battlefield';

    /**
     * 355.2.b / 822.1.d — « *I can be played to a battlefield where there are enemy units (even if
     * you don't have units there)* » (`Rengar, Trophy Hunter`), que le règlement cite mot pour mot.
     */
    case PlayToBattlefieldWithEnemies = 'play_to_battlefield_with_enemies';

    /**
     * 144.4 — « *Units can move here from anywhere* » (`Baron Pit`, unl-t01). Le « *here* » est
     * dans l'identifiant plutôt que dans le filtre, la convention de
     * {@see PassivePermission::impliesSourceLocation()}.
     */
    case MoveHereFromAnywhere = 'move_here_from_anywhere';

    /** La règle dont le droit est accordé — celle qu'une offre ou un refus cite. */
    public function rule(): string
    {
        return match ($this) {
            self::PlayToOccupiedBattlefield, self::PlayToAttackingBattlefield,
            self::PlayToBattlefieldWithEnemies => '355.2.b',
            self::MoveHereFromAnywhere => '144.4',
        };
    }

    /**
     * **Le « *here* » que l'identifiant porte** — vrai quand l'accord ne vaut qu'à la Location de
     * sa SOURCE, ce que le `filter` de l'artefact ne dit pas.
     *
     * ⚠️ Ce n'est pas `PassiveGrant::$atSourceLocation`, qui parle de l'**objet visé** : ici la
     * Location de la source est la DESTINATION dont on demande si elle est ouverte.
     */
    public function impliesSourceLocation(): bool
    {
        return $this === self::MoveHereFromAnywhere;
    }

    /**
     * **355.2.b** — les trois droits qui ajoutent une Location de jeu, dans l'ordre du corpus.
     *
     * @return list<self>
     */
    public static function playPermissions(): array
    {
        return [
            self::PlayToOccupiedBattlefield,
            self::PlayToAttackingBattlefield,
            self::PlayToBattlefieldWithEnemies,
        ];
    }
}
