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
 * <a id="deux-ecritures-dun-meme-droit"></a>
 * ## Un droit y entre par DEUX grammaires, et c'est le lecteur qui les ramène à une
 *
 * Les quatre premières valeurs viennent d'un modificateur `grant_permission` qui NOMME son droit
 * (`permissionId`), lu par {@see \App\Plugin\Riftbound\Service\GameSetup\PassiveAbility::permissionGrantsIn()}.
 * Les deux de la task-122 viennent d'une tout autre forme — « *You may play me to …* », que la
 * grammaire écrit en modificateur `optional` enveloppant une action `play` vers une Location
 * DÉCRITE ({@see \App\Plugin\Riftbound\Service\GameSetup\OptionalPlayShape}). Le fait imprimé
 * est le même (355.2.b), donc l'enum ne se dédouble pas : ce qui diffère est la porte d'entrée, et
 * `PlayPermissions` ne sait pas laquelle a servi.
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
 * lit réellement — les **cinq** premières dans `RiftboundPlayableCards::locationsFor()` et
 * `PlayCard::assertLocation()` (355.2.b), la sixième dans `StandardMove::destinations()`
 * (144.4), la septième dans `Buff::place()` (427.1.b.2, task-148). Les **deux** autres
 * `permissionId` que le corpus accorde gardent leur refus nommé
 * (`static:granted_permission:{id}`), chacun disant le chantier qui l'ouvrirait :
 * `be_empowered_again` est lue depuis la task-200 (442.1.c.1, `#plusieurs-empowerments`) ; la huitième,
 * `hide_additional_card_here`, est lue depuis la task-159 (107.3.b.1, `#une-carte-cachee-de-plus`).
 * `play_units_to_base` n'en est plus un : c'est une
 * RESTRICTION que la grammaire range en accord, lue comme telle depuis la task-148
 * ({@see PassivePermission} `#play-units-only-to-base`).
 */
enum GrantedPermission: string
{
    /**
     * 355.2.b / 170.11.a / 740.2.a — « *I can be played to an occupied battlefield if an enemy unit
     * is alone there* » (`Arachnoid Horror`, unl-117-219).
     */
    case PlayToOccupiedBattlefield = 'play_to_occupied_battlefield';

    /**
     * 355.2.b / 466.2.c.1 — « *I can be played to a battlefield you're attacking* »
     * (`Rengar, Pouncing`, sfd-025-221).
     */
    case PlayToAttackingBattlefield = 'play_to_attacking_battlefield';

    /**
     * 355.2.b / 822.1.d — « *I can be played to a battlefield where there are enemy units (even if
     * you don't have units there)* » (`Rengar, Trophy Hunter`), que le règlement cite mot pour mot.
     */
    case PlayToBattlefieldWithEnemies = 'play_to_battlefield_with_enemies';

    /**
     * 355.2.b / 170.11.a / 190.2 — « *You may play me to an occupied enemy battlefield* »
     * (`Dauntless Vanguard`, sfd-093-221 ; `Deadbloom Predator`, ogn-161-298).
     *
     * Deux lectures dans un seul droit, et chacune a sa règle : « *enemy* » est le **contrôle**
     * du Battlefield (190.2, 740.1.a), « *occupied* » le fait qu'une unité y soit présente
     * (170.11.a). La seconde n'est pas impliquée par la première — la 190.4.a laisse un
     * Battlefield contrôlé sans unité le temps d'un Cleanup —, donc les deux sont vérifiées.
     */
    case PlayToOccupiedEnemyBattlefield = 'play_to_occupied_enemy_battlefield';

    /**
     * 355.2.b / 170.11.c — « *You may play me to an open battlefield* » (`Sai Scout`,
     * ogn-174-298 ; `Sneaky Deckhand`, ogn-176-298).
     *
     * « *Open* » est défini par le règlement et il tient en une phrase : « *They are unoccupied
     * and uncontrolled* » (170.11.c). Les deux moitiés sont donc lues, jamais l'une pour l'autre.
     */
    case PlayToOpenBattlefield = 'play_to_open_battlefield';

    /**
     * <a id="a-nimporte-quel-battlefield"></a>
     * 355.2.b / 391.4 — « *The next unit you play this turn (even from face down) can be played to ANY
     * battlefield* » (`Last Caress`, rad-154-167, task-218) : chaque Battlefield devient une Location
     * valide pour l'unité jouée. Accordé par une FENÊTRE (une passive retardée,
     * {@see \App\Plugin\Riftbound\Game\Effect\DelayedInstruction} `#une-permission-a-la-prochaine`) et lu par
     * {@see \App\Plugin\Riftbound\Game\Play\PlayPermissions} `#trois-origines`, consommé au jeu de l'unité.
     */
    case PlayToAnyBattlefield = 'play_to_any_battlefield';

    /**
     * 144.4 — « *Units can move here from anywhere* » (`Baron Pit`, unl-t01). Le « *here* » est
     * dans l'identifiant plutôt que dans le filtre, la convention de
     * {@see PassivePermission::impliesSourceLocation()}.
     */
    case MoveHereFromAnywhere = 'move_here_from_anywhere';

    /**
     * <a id="multiple-buffs"></a>
     * 427.1.b.2 — « *I can have any number of buffs* » (`Lee Sin, Ascetic`, ogn-078-298,
     * task-148) : la permission d'être Buffé plusieurs fois, lue par la Game Action
     * ({@see \App\Plugin\Riftbound\Game\Action\Buff} `#plusieurs`) sur un compteur devenu
     * entier (schéma 1.58).
     */
    case MultipleBuffs = 'multiple_buffs';

    /**
     * <a id="plusieurs-empowerments"></a>
     * **442.1.c.1** — « *I can be [Empowered] up to three times* » (`Kayle, Justified`, task-200) :
     * l'objet peut être Empowered plusieurs fois, jusqu'à la borne que l'accord porte
     * ({@see PassiveGrant::$times}). Lu par `Empower::perform()` et par la restriction d'usage
     * de `[Empower]` (827.1.c.1, `ActivationRestriction::NotEmpowered`), au même compte
     * ({@see PermissionGrants::empowermentBound()}).
     */
    case MultipleEmpowerments = 'be_empowered_again';

    /**
     * <a id="une-carte-cachee-de-plus"></a>
     * 107.3.b.1 — « *You may hide an additional card here* » (`Bandle Tree`, ogn-278-298, task-159) :
     * l'occupation maximale de la Facedown Zone de CE Battlefield monte d'une carte, lue par
     * {@see PermissionGrants::maximumOccupancy()} — l'offre (`RiftboundHideView`) et l'exécution
     * (`Hide`) posent la même question à ce même site. Le « *you* » est le contrôleur du Battlefield
     * (190.6.d), et c'est déjà le seul siège qui puisse y cacher quoi que ce soit (107.3.c).
     */
    case HideAdditionalCardHere = 'hide_additional_card_here';

    /**
     * <a id="accelerer-hors-de-la-main"></a>
     * 805 / 420.1.a — « *Friendly units played from anywhere other than a player's hand have
     * [Accelerate]* » (`Rek'Sai, Breacher`, sfd-029-221, task-164) : le coût additionnel optionnel de
     * la 805.1.b offert à une unité amie jouée depuis une autre zone que la main, lu par
     * {@see \App\Plugin\Riftbound\Game\Play\PlayPermissions::grantsAccelerate()}
     * (`AccelerateGrantShape` `#un-mot-clef-qui-ne-sert-quau-jeu`).
     */
    case AccelerateOutsideTheHand = 'accelerate_outside_the_hand';

    /**
     * 819 / 366.2.a — « *Each Equipment in your hand has [Quick-Draw]* » (`Jax, Unmatched`,
     * sfd-054-221, task-165) : `[Reaction]` et l'attache de la 819.1.d accordés à un Equipment joué
     * depuis la main, lus par {@see PermissionGrants::grantsQuickDraw()}
     * (`QuickDrawGrantShape` `#un-mot-clef-lu-en-main`).
     */
    case QuickDrawInHand = 'quick_draw_in_hand';

    /**
     * 806.4 — « *Your gear with [Deploy] have [Action]* » (`Jarvan IV, Martial Paragon`, rad-091-167, task-222) : le
     * timing de la 806.1 accordé à une carte amie EN MAIN que la population de l'accord décrit
     * ({@see PassiveGrant::$population}), lu par {@see PermissionGrants::grantsAction()} (`ActionGrantShape`
     * `#un-timing-lu-en-main`).
     */
    case ActionInHand = 'action_in_hand';

    /**
     * 813.4 — « *While I'm in a showdown, your spells have [Reaction]* » (`Kai'Sa, Rebel`, task-223) : le timing de la
     * 813.1.c.1 accordé à une carte amie EN MAIN, sous une condition de source relue à chaque offre, lu par
     * {@see PermissionGrants::grantsReaction()} (`ReactionGrantShape` `#une-reaction-conditionnee`).
     */
    case ReactionInHand = 'reaction_in_hand';

    /** La règle dont le droit est accordé — celle qu'une offre ou un refus cite. */
    public function rule(): string
    {
        return match ($this) {
            self::PlayToOccupiedBattlefield, self::PlayToAttackingBattlefield,
            self::PlayToBattlefieldWithEnemies, self::PlayToOccupiedEnemyBattlefield,
            self::PlayToOpenBattlefield, self::PlayToAnyBattlefield => '355.2.b',
            self::MoveHereFromAnywhere => '144.4',
            self::MultipleBuffs => '427.1.b.2',
            self::MultipleEmpowerments => '442.1.c.1',
            self::HideAdditionalCardHere => '107.3.b.1',
            self::AccelerateOutsideTheHand => '805',
            self::QuickDrawInHand => '819',
            self::ActionInHand => '806.4',
            self::ReactionInHand => '813.4',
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
        return $this === self::MoveHereFromAnywhere || $this === self::HideAdditionalCardHere;
    }

    /**
     * **355.2.b** — les SIX droits qui ajoutent une Location de jeu, dans l'ordre du corpus.
     *
     * @return list<self>
     */
    public static function playPermissions(): array
    {
        return [
            self::PlayToOccupiedBattlefield,
            self::PlayToAttackingBattlefield,
            self::PlayToBattlefieldWithEnemies,
            self::PlayToOccupiedEnemyBattlefield,
            self::PlayToOpenBattlefield,
            self::PlayToAnyBattlefield,
        ];
    }
}
