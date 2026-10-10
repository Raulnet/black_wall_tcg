<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **Les mots-clefs qui SONT une capacité déclenchée** — la CINQUIÈME famille de
 * `GrantableKeyword`, et la première dont le mot-clef ne modifie rien du tout : il **déclenche**.
 *
 * ```
 * 816.1.   Temporary is a Triggered Ability keyword.
 * 816.1.a. It is present on Permanents.
 * 816.1.b. It is functionally short for "At the start of this permanent's controller's Beginning
 *          Phase, before scoring, kill this."
 * 816.1.c. The Trigger Condition is the controller of the permanent's Beginning Phase starting.
 * 816.2.   Multiple instances of Temporary are redundant.
 * 816.3.   Temporary, and whether or not a permanent has Temporary, is a characteristic of the
 *          permanent and may be checked or referenced by other Game Effects.
 * ```
 *
 * <a id="nommee-par-sa-nature"></a>
 * ## Elle est nommée par sa NATURE et jamais par son effet — et c'est le règlement qui la nomme
 *
 * Les quatre familles précédentes portent le nom de ce que le mot-clef **change** : une Might
 * (`MightKeyword`), une permission de Move (`MoveKeyword`), une permission de pose (`PlayKeyword`),
 * un ordre d'assignation (`AssignmentKeyword`). Celle-ci ne pouvait pas suivre cette règle : ce que
 * `[Temporary]` change n'est aucun de ces axes — c'est une **capacité déclenchée** que la 816.1.b
 * écrit en toutes lettres, donc un item sur la Chain et non une caractéristique altérée.
 *
 * Le nom vient donc de la 816.1 elle-même, et il n'est pas inventé pour l'occasion : le règlement
 * range ses vingt-cinq mots-clefs en natures, et **six** portent celle-ci — Deathknell (808),
 * Temporary (816), Vision (817), Quick-Draw (819), Weaponmaster (821) et Hunt (823). Un nom tiré de
 * l'effet (`KillKeyword`, `ExpiryKeyword`) aurait été exact de Temporary et faux des cinq autres au
 * jour où elles entreront.
 *
 * | Famille | Ce que le mot-clef change | Qui l'applique |
 * |---|---|---|
 * | `MightKeyword` (807, 814) | une **caractéristique** — la Might, donc la 142.4.b, donc qui meurt | `LayersResolver` |
 * | `MoveKeyword` (810) | une **permission de Move** — les Destinations de la 144.4 | `StandardMove` |
 * | `PlayKeyword` (822) | une **permission de pose** — les Locations de la 355.2 | `AmbushPermission` |
 * | `AssignmentKeyword` (815) | l'**ordre d'assignation** des dégâts — 467.2.c | `CombatProcess::assign()` |
 * | `TriggeredKeyword` (816) | **rien** — il fait PARTIR une capacité (383) | `RiftboundTriggerDetector` |
 *
 * <a id="redondant"></a>
 * ## Redondante, donc sans montant — la 816.2 comme la 810.2 et la 815.2
 *
 * « *Multiple instances of Temporary are redundant* » : deux sources ne tuent pas deux fois, elles
 * font partir **une** capacité. La famille ne porte donc aucun `X`, et c'est le type qui l'interdit
 * plutôt qu'une garde — `GrantableKeyword` `#pas-de-predicat`. `ActiveEffect` `#coherence` en tire
 * la conséquence arithmétique : un accord de cette famille porte un `amount` de **0**, et tout
 * autre montant lève à la relecture.
 *
 * <a id="pas-lue-par-le-resolveur-de-might"></a>
 * ## Le résolveur de Might ne la voit pas, et il n'a pas eu une ligne à changer
 *
 * `LayersResolver::abilityLayer()` boucle sur `MightKeyword::cases()` et compare par `===`, donc un
 * `TriggeredKeyword` accordé **ne peut pas** entrer dans une somme de Might : c'est le type qui
 * l'interdit, pas un contrôle (⚖️ n°1 de la task-28, option B). C'est la cinquième vérification de
 * cette propriété, et la première sur une famille qui ne modifie aucune caractéristique.
 *
 * <a id="qui-la-lit"></a>
 * ## Qui la lit — `KeywordsResolver`, et lui seul
 *
 * La 816.3 en fait une **caractéristique** (« *checked or referenced by other Game Effects* »),
 * donc elle se lit sur toutes les sources d'un mot-clef : l'imprimé (`PrintedCharacteristics`), un
 * accord à durée de la couche Ability (`Boardgame::activeEffectsOn()`) et un accord continu d'un
 * `[Empowered] >` (`PrintedCharacteristics::empoweredGrants()`). C'est exactement ce que
 * `KeywordsResolver::has()` fait déjà pour les deux familles de permission, et c'est pourquoi elle
 * n'a gagné qu'un nom dans son union de types.
 *
 * **Le déclenchement, lui, est SYNTHÉTISÉ par le moteur** (⚖️ n°1 de la task-57) : un `[Temporary]`
 * accordé par `Fading Memories` ou porté par un token Sprite n'a **aucune capacité dans un
 * artefact**, donc le détecteur la fabrique depuis la caractéristique au lieu de la lire — voir
 * `RiftboundTriggerDetector` `#temporary-synthetise`.
 *
 * @see GrantableKeywords              le registre des familles
 * @see KeywordsResolver::has()        le seul lecteur de la caractéristique (816.3)
 * @see \App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector le détecteur qui la synthétise
 */
enum TriggeredKeyword: string implements GrantableKeyword
{
    /** 816 — « *At the start of … Beginning Phase, before scoring, kill this* » (816.1.b). */
    case Temporary = 'temporary';

    /** 823 — « *When I Conquer or Hold, my controller gains X XP* » (823.1.c.1). */
    case Hunt = 'hunt';

    /**
     * 819 — le seul du dossier qui soit **deux natures à la fois** : un Triggered Ability keyword
     * *et* un Permissive keyword (819.1). Ce qu'il déclenche est l'attache (819.1.c) ; ce qu'il
     * permet est la Reaction inhérente de la 819.1.b, lue par `RiftboundEffectCompiler::
     * isReaction()` et jamais ici — une permission ne se compile pas, elle se demande.
     */
    case QuickDraw = 'quick_draw';

    /**
     * 817 — « *When this is played, predict* » (817.1.b), et le SEUL de la famille dont la 817.2
     * dise que **plusieurs instances déclenchent séparément** — l'inverse de la 816.2 et de la
     * 819.2. Ce que ce moteur en fait est borné et nommé
     * (`RiftboundTriggerDetector` `#vision-synthetise`).
     */
    case Vision = 'vision';

    /**
     * 821 — un **Play Effect** (821.1.b) comme la 819, et le premier de la famille dont la
     * capacité synthétisée porte à la fois une **désignation** (821.1.c, « *choose a Card you
     * control with the Equipment tag* ») et un **coût** (821.1.c.2, celui de l'`[Equip]` désigné,
     * réduit de [A] par la 821.1.c). 821.2 : « *no function while on the board* » — rien ici n'est
     * lu par une couche, la 821 ne vit que dans le déclenchement.
     *
     * 821.1.c.7 dit que plusieurs instances déclenchent **séparément**, comme la 817.2 et à
     * l'inverse de la 816.2/819.2 : ce que ce moteur en fait est borné par `KeywordsResolver::
     * has()`, qui rend un booléen et non un compte (`RiftboundTriggerDetector`
     * `#weaponmaster-synthetise`).
     */
    case Weaponmaster = 'weaponmaster';

    /**
     * <a id="ecrite-sur-la-carte"></a>
     * 812 — le SIXIÈME de la famille, et le seul dont la capacité **ne soit pas au règlement**.
     *
     * ```
     * 812.1.b.1. Legion is functionally short for "If you have played another card this turn, this
     *            card gains [Text]."
     * 812.3.     Legion, and whether or not a card has Legion, is a characteristic of the card and
     *            may be checked or referenced by other Game Effects.
     * ```
     *
     * Les cinq autres écrivent une capacité **constante** que la règle dicte (« *kill this* »,
     * « *gain X XP* »), donc `RiftboundEffectCompiler::compileKeywordAbility()` la fabrique sans
     * ouvrir un artefact. Celui-ci est un **Dependent Keyword** : ce qu'il rend Active est le
     * `[Text]` de SA carte, que la grammaire range dans l'artefact — il n'y a donc rien à
     * fabriquer, et l'item qui en naît porte son **rang** en plus de ce mot-clef
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\LegionAbility}).
     *
     * C'est ce que `synthesizesItsAbility()` sépare, et c'est la raison pour laquelle il est
     * quand même ici : la 812.3 en fait une **caractéristique** de l'item, ce que `hunt` et
     * `vision` disent déjà des leurs, et `ChainItem::$sourceKeyword` est le champ qui la porte
     * jusqu'au navigateur (schéma de partie **1.46**).
     */
    case Legion = 'legion';

    /**
     * <a id="deploy"></a>
     * 830 — le SEPTIÈME de la famille, et le premier qui soit AUSSI une permission (task-222).
     *
     * ```
     * 830.1.   Deploy is a Passive Ability and a Triggered Ability keyword.
     * 830.1.b. Deploy is short for "This may be played or created to any battlefield," "Play or create this only
     *          to a battlefield," "If this is not a unit, it is not recalled in cleanups," and "When an opponent
     *          holds here, kill this."
     * 830.2.   Multiple instances of Deploy are redundant.
     * 830.3.   Deploy, and whether or not a card has Deploy, is a characteristic of the card …
     * ```
     *
     * **La famille est celle de sa moitié DÉCLENCHÉE** : « *When an opponent holds here, kill this* » est une
     * capacité que la règle dicte mot pour mot, donc `compileKeywordAbility()` la fabrique comme le « *kill this* »
     * de `[Temporary]` (`RiftboundTriggerDetector` `#deploy-synthetise`). Sa moitié PASSIVE n'est lue par aucune
     * couche : elle est trois questions posées au même `KeywordsResolver::has()` — la pose (`PlayCard`
     * `#le-gear-deploye`, `RiftboundPlayableCards`, `PlayDestinations`), le Cleanup (`Cleanup` `#deploy-reste`) et la
     * présence à un Battlefield qui n'occupe rien (`Battlefield` `#un-gear-n-occupe-rien`). 830.2 : redondant, sans X.
     */
    case Deploy = 'deploy';

    /**
     * <a id="disarm"></a>
     * 831 — le HUITIÈME de la famille, et le premier dont la capacité synthétisée porte une valeur SOMMÉE (task-223).
     *
     * ```
     * 831.1.b.   Disarm is an Attack Trigger.
     * 831.1.c.3. If X is omitted, it is presumed to be 1.
     * 831.1.d.   Disarm is functionally short for "When I attack, give an enemy unit here -X [M] this turn."
     * 831.1.d.1. Regardless of how many instances of the Disarm keyword a unit has, it will only trigger once using
     *            the total Disarm Value.
     * 831.2.     … the Disarm Value of all granted Disarm keywords is summed.
     * ```
     *
     * **Une capacité par UNITÉ** (831.1.d.1, `RiftboundTriggerDetector` `#disarm-synthetise`) sur la valeur TOTALE,
     * lue comme celle de `[Deflect]` (809.2) par `LayersResolver::disarmValueOf()` — la 831.2 est la 809.2 mot pour
     * mot. Le X n'est jamais posé dans l'item : « *-X* » est une information de la SOURCE, relue à l'exécution
     * (359.3.f.2), donc un `DerivedAmount` de mot-clef ({@see \App\Plugin\Riftbound\Game\Effect\DerivedAmount}
     * `#la-valeur-dun-mot-clef`).
     */
    case Disarm = 'disarm';

    public function rule(): string
    {
        return match ($this) {
            self::Temporary => '816',
            self::Hunt => '823',
            self::QuickDraw => '819',
            self::Vision => '817',
            self::Weaponmaster => '821',
            self::Legion => '812',
            self::Deploy => '830',
            self::Disarm => '831',
        };
    }

    /**
     * **Ce mot-clef ÉCRIT-il lui-même la capacité qu'il fait partir ?** — voir
     * `#ecrite-sur-la-carte`.
     *
     * `true` pour les cinq dont le règlement dicte le texte : leur item n'a ni rang ni artefact, et
     * `compileKeywordAbility()` est le seul chemin qui sache l'exécuter. `false` pour `[Legion]`,
     * dont le `[Text]` est sur la carte : son item porte un `sourceAbilityIndex` comme n'importe
     * quelle déclenchée imprimée, et c'est cette adresse qui doit le compiler.
     *
     * **C'est la question que les trois lecteurs de `sourceKeyword` posent** — le ciblage
     * (`RiftboundTargetChoice`), les modes (`RiftboundModeChoice`) et la résolution
     * (`RiftboundPlayCardAction`) —, là où ils demandaient « *ce champ est-il posé ?* ». Les deux
     * réponses coïncidaient tant que la famille ne portait que des capacités de règlement ; elles
     * divergent depuis la 812, et lire l'ancienne aurait fait résoudre un `[Legion]` comme s'il
     * était un `[Temporary]`.
     */
    public function synthesizesItsAbility(): bool
    {
        return match ($this) {
            self::Temporary, self::Hunt, self::QuickDraw, self::Vision, self::Weaponmaster, self::Deploy,
            self::Disarm => true,
            // 812.1.b.1 — le `[Text]` est celui de la carte, donc il se lit dans l'artefact.
            self::Legion => false,
        };
    }

    /**
     * <a id="le-x-de-la-famille"></a>
     * **Ce mot-clef porte-t-il un X ?** — la seule question que cette famille pose et que les
     * quatre autres n'ont pas à poser.
     *
     * ```
     * 816.2. Multiple instances of Temporary are redundant.
     * 819.2. Quick-Draw has no effect beyond the first instance.
     * 823.1.c.1. "When I Conquer or Hold, my controller gains X XP."
     * 437.3.a.   If omitted, X is presumed to be 1.
     * ```
     *
     * `GrantableKeyword` `#pas-de-predicat` dit que **la famille EST le prédicat** : un
     * `MightKeyword` porte un X et se somme, tout le reste est redondant et n'en porte aucun. Cette
     * famille est la première où le règlement lui-même coupe en deux — la 823 écrit « *gains **X**
     * XP* » et la 817 laisse `[Vision 2]` vouloir dire « regarde les deux premières » —, donc le
     * prédicat est posé **ici** et jamais sur l'interface : il ne concerne aucune autre famille, et
     * l'y monter obligerait quatre énumérations à répondre à une question qui ne se pose pas chez
     * elles.
     *
     * **Un X omis vaut 1** (437.3.a, et le rappel de `[Hunt]` dit « *gain 1 XP* ») : `false` veut
     * donc dire « ce mot-clef n'a pas de X du tout », jamais « son X vaut 1 ».
     */
    public function carriesAmount(): bool
    {
        return match ($this) {
            self::Temporary => false,
            self::Hunt => true,
            // 819.2 — « *no effect beyond the first instance* » : redondant, donc sans X.
            self::QuickDraw => false,
            // 817.1.b — `[Vision 2]` voudrait dire « regarde les DEUX premières » (437.3.a).
            self::Vision => true,
            // 821.1.c.7 — les instances déclenchent séparément, mais aucune ne porte de X : la
            // 821 ne compte rien, elle désigne un Equipment et en paie l'`[Equip]`.
            self::Weaponmaster => false,
            // 812.2 — « *All instances … are satisfied by … a single card* » : redondant, donc
            // sans X. Le mot-clef n'écrit aucun nombre, il rend un texte Actif.
            self::Legion => false,
            // 830.2 — « *Multiple instances of Deploy are redundant* ».
            self::Deploy => false,
            // 831.1.c / 831.2 — « *Disarm X* », et les valeurs de toutes les instances se SOMMENT.
            self::Disarm => true,
        };
    }

    /**
     * <a id="les-accords-sommes"></a>
     * **La règle de ce mot-clef SOMME-t-elle les valeurs de ses ACCORDS ?** (task-223) — la question que
     * `GrantableKeywords::carriesAValue()` pose au côté accordé, et que `carriesAmount()` ne tranche pas.
     *
     * ```
     * 831.2. If a Unit has Disarm, or has been granted Disarm, and is granted Disarm by an additional source, the
     *        Disarm Value of all granted Disarm keywords is summed.
     * ```
     *
     * `carriesAmount()` dit qu'une carte IMPRIME un X (823.1.c.1, 817.1.b, 831.1.c) ; celle-ci dit qu'un ACCORD en
     * porte un et qu'il entre dans une somme — ce que seule la 831.2 écrit, mot pour mot la 809.2 de `[Deflect]`.
     * `[Hunt]` et `[Vision]` impriment un X sans qu'aucune règle ne somme leurs accords, et leur accord à valeur garde
     * son refus nommé (`grant_keyword:hunt:valued`).
     */
    public function sumsItsGrants(): bool
    {
        return $this === self::Disarm;
    }
}
