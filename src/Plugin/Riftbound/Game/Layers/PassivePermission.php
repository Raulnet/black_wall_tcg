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
 * promet qu'un site du moteur la lit réellement — la task-100 en ajoute **quatre**, chacune avec
 * son lecteur : la somme de la 467.2 ({@see \App\Plugin\Riftbound\Game\Combat\CombatProcess}),
 * l'offre de Locations (355.2.a, {@see \App\Plugin\Riftbound\Game\Play\PlayPermissions}) pour
 * les deux droits de jeu, et la Game Action de la 416
 * ({@see \App\Plugin\Riftbound\Game\Action\Ready}).
 *
 * Les **deux** autres `permissionId` que le corpus écrit sur une passive gardent leur refus nommé
 * (`static:permission:{id}`) : `multiple_buffs` (704). `revealed_here` est LU depuis la task-144
 * ({@see self::RevealedHere}), `score_points` depuis la task-166 ({@see self::ScorePoints}).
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

    /**
     * 467.2.a/b — « *I don't deal combat damage* » (`Galio, Indefatigable`, unl-171-219) : la
     * contribution à la somme du Damage Step, retirée exactement là où la 424.1.b retire celle
     * d'une unité Stunned.
     */
    case DealCombatDamage = 'deal_combat_damage';

    /**
     * 355.2.a — « *Units can't be played here* » (`Rockfall Path`, sfd-216-221). Le « *here* » est
     * dans l'identifiant, comme pour `move_from_here_to_base` : la source EST le lieu.
     */
    case PlayedHere = 'played_here';

    /**
     * 416 — « *I can't be readied* » (`Maduli the Gatekeeper`, unl-144-219), lu au point de
     * passage unique du Readying et **seulement sur sa propre source** (`#seulement-sur-soi`).
     */
    case BeReadied = 'be_readied';

    /**
     * <a id="pas-pendant-lawaken"></a>
     * **315.1.b / 416.3.a — « *Units don't ready during the Awaken Phase* »** (`Firebrand Raider`, rad-019-167,
     * task-210) : une POPULATION retirée de la tâche de l'Awaken Phase, et d'elle seule — un effet qui redresse
     * (416.3.b) n'est pas concerné. Ni un Skip (444, qui remplacerait la tâche entière par rien) ni un droit
     * d'action de joueur : la tâche a lieu, et elle ne redresse pas ces objets. Lu au point de passage du Readying
     * quand il n'est PAS un effet ({@see \App\Plugin\Riftbound\Game\Action\Ready} `#pas-pendant-lawaken`).
     */
    case ReadyDuringAwakenPhase = 'ready_during_awaken_phase';

    /**
     * 054.2 — « *Play me only to a battlefield you conquered this turn* » (`Perched Grimwyrm`,
     * sfd-015-221). Le seul droit de cette énumération qui se lise sur une carte **encore en
     * main** (`#lue-depuis-la-main`), et le seul dont le « *only* » retire la Base.
     */
    case PlayToBattlefieldNotConqueredThisTurn = 'play_to_battlefield_not_conquered_this_turn';

    /**
     * <a id="revealed-here"></a>
     * **811.1.b — « *Your opponents' [Hidden] cards can't be revealed here* »** (`Noxus Saboteur`,
     * ogn-018-298, task-144).
     *
     * La règle n'écrit « *reveal* » que pour la 422.4 (le changement de zone d'une carte cachée) ;
     * ce qu'un JOUEUR fait qui révèle une carte cachée à un lieu est la JOUER depuis sa Facedown
     * Zone (811.1.b, task-135). **⚖️ n°3 de la task-144, option A** : c'est ce geste-là, et lui
     * seul, que la passive retire — la 422.4 reste obligatoire (le Cleanup révèle une carte dont
     * le lieu a changé de contrôle, 107.3.d), et l'interdire laisserait une carte cachée hors de
     * toute règle. Le « *here* » est dans l'identifiant, comme pour `played_here`.
     *
     * Lu par un FILTRE de l'offre (`RiftboundPlayableCards::fromFacedown()`), jamais par une couche :
     * la 054.1 précède l'accord de la 811.1.b.
     */
    case RevealedHere = 'revealed_here';

    /**
     * <a id="play-units-only-to-base"></a>
     * **054.2 / 355.2.a — « *While I'm at a battlefield, opponents can only play units to their
     * base* »** (`Mageseeker Warden`, ogn-070-298, task-148) : le « *only* » retire aux
     * ADVERSAIRES du contrôleur de la source toute Location d'Unit sauf leur Base.
     *
     * La grammaire l'écrit en ACCORD (`grant_permission: play_units_to_base`), et c'est
     * {@see \App\Plugin\Riftbound\Service\GameSetup\PassiveAbility} `#un-only-range-en-accord`
     * qui le ramène ici. Lu par le FILTRE des Locations de jeu
     * ({@see \App\Plugin\Riftbound\Game\Play\PlayPermissions::forbids()}), jamais par une
     * couche : la 054.1 précède tout accord.
     */
    case PlayUnitsOnlyToBase = 'play_units_only_to_base';

    /**
     * <a id="ne-pas-subir-de-degats"></a>
     * **438.1.b.1.b — « *I don't take damage* »** (`Kayn, Unleashed`, task-155) : un Prevent dont la
     * valeur est « *All* » (« *an infinite amount of damage* »), tenu par une passive tant que sa
     * condition l'est (363) — et non un `ActiveEffect` `prevent`, qui se CONSOMME (438.3) et se
     * stocke. Son lecteur est {@see \App\Plugin\Riftbound\Game\Damage\DamagePrevention}
     * (`#ne-pas-subir`), le site de tout Deal (418) et de toute assignation de combat (438.5).
     */
    case TakeDamage = 'take_damage';

    /**
     * <a id="ne-pas-marquer"></a>
     * **470 / 471 / 473.1 — « *While I'm at a battlefield, opponents can't score points* »**
     * (`Tianna Crownguard`, task-166) : un droit retiré à des JOUEURS, les adversaires du contrôleur
     * de la source (740.1.a), et non à un objet.
     *
     * « *score points* » est le Gain de la 470.2 porté par le Scoring d'un Conquer ou d'un Hold (471) :
     * depuis RUP5 (task-225) la 470.1 SÉPARE les deux — « *Scoring is a distinct process from Gaining
     * Points* » —, et un `gain_point` de sort, qui gagne sans Scoring, passe. Ce qui est retiré est le
     * Gain de la 473.1 ; le Scoring, lui — le Conquer ou le Hold — a lieu
     * (468.5), le Battlefield est scoré pour la 472, et ses capacités partent quand même
     * (383.4.c.2.c, 383.4.d.2.c : « *If the act of gaining one point … is negated … the … Effect will
     * still trigger* »). Lu par {@see PermissionRestrictions::forbidsSeat()} aux deux sites du Score
     * ({@see \App\Plugin\Riftbound\Game\Action\ScoreHolds}, `CombatProcess::conquer()`).
     */
    case ScorePoints = 'score_points';

    /**
     * <a id="ne-pas-marquer-ici"></a>
     * **470 / 471 / 472 — « *Players can't score HERE until their third turn* »** (`Forgotten
     * Monument`, task-171) : le droit de {@see self::ScorePoints} borné à la Location de la source
     * (199.1, un Battlefield est sa propre Location) et retiré à CHAQUE joueur, aucun camp n'étant
     * nommé. Lu par {@see PermissionRestrictions::forbidsSeat()} quand le Score a un lieu — le
     * Conquer et le Hold en ont toujours un. Le Conquer ou le Hold a lieu quand même (468.5), le
     * lieu est scoré pour la 472 et ses capacités partent (383.4.c.2.c, 383.4.d.2.c), exactement
     * comme sous {@see self::ScorePoints}. Sa durée « *until their third turn* » est portée par
     * {@see PassiveRestriction::$untilOwnTurn}.
     */
    case ScoreHere = 'score_here';

    /**
     * <a id="etre-jouee"></a>
     * **366.1 / 115.1.c — « *I can't be played on your first, second, or third turns* »** (`Ol' Poro`,
     * ven-029-166, task-194) : le droit d'être JOUÉE, retiré à la carte elle-même et lu depuis la main
     * (`#lue-depuis-la-main` — 366.1 : la passive s'applique d'où la carte se joue). Sa borne « *your first,
     * second, or third turns* » est portée par {@see PassiveRestriction::$untilOwnTurn} (ordinal 4).
     */
    case BePlayed = 'be_played';

    /**
     * <a id="jouer-le-sort-nomme"></a>
     * **054.1 / 762 — « *While I'm at a battlefield, opponents can't play spells with that name* »**
     * (`Fallen Feline`, task-204) : le droit de JOUER un sort, retiré aux ADVERSAIRES du contrôleur de la
     * source (740.1.a), pour le seul NOM que la source a nommé (`CardInstance` `#ce-qui-a-ete-nomme`). La
     * grammaire le porte en `permissionFilter: {hasNamedCard: true}` ; une restriction sans ce filtre
     * (« *can't play spells* » tout court) garde son refus par son nom. Lu par
     * {@see PermissionRestrictions::forbidsTheNamedSpell()} à l'offre ET au Process of Play.
     */
    case PlayNamedSpells = 'play_spells';

    /**
     * <a id="ne-pas-etre-contre"></a>
     * **426.1 / 054.1 — « *Your spells and abilities can't be countered* »** (`Mel, Newly Awakened`, task-207) :
     * le droit d'être CONTRÉ, retiré aux items de la Chain que le contrôleur de la source contrôle (740.1.a), un
     * sort (`spell`) et — quand la carte le dit — une capacité ({@see PassiveRestriction::$includesAbilities}).
     * Le droit n'est porté par aucun objet du Board : la question se pose à l'ITEM, par
     * {@see PermissionRestrictions::forbidsCountering()}, que `Counter::perform()` lit à la résolution — le
     * contre est IGNORÉ (359.3.e.6), jamais refusé à l'offre.
     */
    case BeCountered = 'be_countered';

    /** La règle dont le droit est retiré — celle qu'un refus ou une offre cite. */
    public function rule(): string
    {
        return match ($this) {
            self::ChosenByEnemySpells => '758',
            self::MoveToBase => '144.4',
            self::MoveFromHereToBase => '359.3.e.6',
            self::DealCombatDamage => '467.2.a',
            self::PlayedHere => '355.2.a',
            self::BeReadied => '416.1',
            self::ReadyDuringAwakenPhase => '315.1.b',
            self::PlayToBattlefieldNotConqueredThisTurn => '054.2',
            self::RevealedHere => '811.1.b',
            self::PlayUnitsOnlyToBase => '054.2',
            self::TakeDamage => '438.1.b.1.b',
            self::ScorePoints => '473.1',
            self::ScoreHere => '472',
            self::BePlayed => '366.1',
            self::PlayNamedSpells => '054.1',
            self::BeCountered => '426.1',
        };
    }

    /**
     * <a id="le-meme-droit-par-un-effet"></a>
     * **Le droit d'{@see RestrictedPermission} qui dit la MÊME chose**, ou `null` quand aucun effet
     * du corpus ne le retire.
     *
     * C'est ce qui permet à {@see PermissionRestrictions::forbid()} de poser **une** question pour
     * deux sources (`RestrictedPermission` `#une-question-deux-sources`) : `Ruin Runner` l'écrit en
     * passive (757) et `Twilight Shroud` en effet à durée (317.2.c), et le site qui refuse une
     * cible n'a pas à savoir laquelle des deux a parlé.
     *
     * Les deux énumérations restent séparées (`#pas-restrictedpermission`) : l'une est **stockée**
     * dans le snapshot et relue par un `from()` qui lève, l'autre se relit de l'artefact. Ce que
     * cette table dit est qu'elles se **recouvrent** sur un droit, pas qu'elles se confondent.
     */
    public function asEffect(): ?RestrictedPermission
    {
        return match ($this) {
            self::ChosenByEnemySpells => RestrictedPermission::ChosenByEnemySpells,
            default => null,
        };
    }

    /**
     * <a id="seulement-sur-soi"></a>
     * **Une POPULATION de `be_readied` ne se lit que sous un EFFET** — task-148, qui lève l'écart
     * que la task-100 avait nommé (⚖️ n°2 de la 148, option A).
     *
     * La grammaire écrit le même `permissionId` pour « *I can't be readied* » (`Maduli the
     * Gatekeeper`) et « *spells and abilities can't ready enemy units and gear* » (`Mageseeker
     * Warden`), et rien dans l'artefact ne dit « *spells and abilities* ». Ce qui porte la
     * distinction est la PORTÉE, et c'est ce que les deux cartes du corpus écrivent : une
     * restriction de SOURCE est lue à tout Readying, une POPULATION au seul Readying par un effet
     * ({@see \App\Plugin\Riftbound\Game\Action\Ready} `#un-readying-sans-effet`) — l'Awakening
     * Phase (416.3.a) redresse toujours les unités d'en face. Le jour où une carte écrira une
     * population de `be_readied` SANS « *spells and abilities* », elle sera appliquée MOINS que
     * la carte (au seul effet), jamais plus.
     */

    /**
     * <a id="lue-depuis-la-main"></a>
     * **Ce droit se lit-il sur une carte encore en MAIN ?** (002) — vrai pour la seule 054.2.
     *
     * C'est le pendant exact de `PassiveGrant` `#lobjet-peut-etre-en-MAIN` : la 363 dirait qu'une
     * passive écrite sur une carte de la main n'est pas active, et la **002** (« *Card text
     * supersedes rules text* ») tranche l'autre sens pour un texte qui parle de la façon dont la
     * carte se joue.
     *
     * Sa conséquence est un refus, et il est ici parce que c'est ici qu'il se justifie : une telle
     * restriction ne peut porter **aucune condition** — un `BoardPredicate` s'évalue sur une source
     * qui est sur le Board (`isSatisfiedBy($game, $seat, $sourceInstanceId)`), et une carte en main
     * n'en est pas une. L'ignorer offrirait une Location que la carte refuse. Zéro occupant au
     * corpus.
     */
    public function readFromHand(): bool
    {
        return $this === self::PlayToBattlefieldNotConqueredThisTurn || $this === self::BePlayed;
    }

    /**
     * **Le « *here* » que l'identifiant porte** — vrai quand la restriction ne vise que les objets
     * à la Location de sa source, sans que le `filter` de l'artefact le dise.
     */
    public function impliesSourceLocation(): bool
    {
        return $this === self::MoveFromHereToBase || $this === self::PlayedHere || $this === self::RevealedHere
            || $this === self::ScoreHere;
    }
}
