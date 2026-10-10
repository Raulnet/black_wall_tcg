<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **Le registre des familles de mots-clefs accordables** — le seul endroit du dépôt qui les liste,
 * et la contrepartie du ⚖️ n°1 de la task-28 (option B, Raulnet 2026-08-25).
 *
 * <a id="une-seule-liste"></a>
 * ## Pourquoi un registre, alors que B voulait justement des énumérations séparées
 *
 * Parce que les deux moitiés de la décision ne portent pas sur la même question. **Appliquer** un
 * mot-clef est le travail d'un lecteur qui n'en connaît qu'une famille — le `LayersResolver` boucle
 * sur `MightKeyword::cases()`, `StandardMove` demande `MoveKeyword::Ganking` — et c'est ce que B
 * protège. **Reconnaître** un identifiant venu du corpus (`grantedKeywordId`) ou d'un snapshot
 * (`activeEffects[].keyword`) est l'inverse : à cet instant on ne sait pas encore de quelle famille
 * il est, et il faut bien que quelqu'un le sache.
 *
 * Ce quelqu'un est ici, et une seule fois. Trois lecteurs l'interrogent, et c'est ce qui les
 * empêche de diverger :
 *
 * | Lecteur | Ce qu'il en fait |
 * |---|---|
 * | `RiftboundEffectCompiler::abilityModifier()` | ce qu'un `grant_keyword` a le droit d'accorder (479.3) |
 * | `RiftboundEffectCompiler::assertIgnorableKeyword()` | ce qu'une carte a le droit d'**imprimer** sans être refusée |
 * | `ActiveEffect::fromArray()` | ce qu'un snapshot a le droit de **porter** (schéma 1.20) |
 *
 * Une quatrième famille s'ajoute donc **ici**, et les trois lecteurs la reçoivent sans qu'on y
 * pense — ce qui est exactement la propriété que `MightKeyword` `#pourquoi-un-enum` avait déjà
 * obtenue pour une famille, généralisée à toutes.
 *
 * **Une QUATRIÈME famille depuis la task-54 (2026-08-31)** : `AssignmentKeyword` (815, Tank),
 * qui ne pèse ni sur une caractéristique ni sur une permission de geste mais sur l'**ordre**
 * d'assignation des dégâts de Combat (467.2.c). Les trois lecteurs ci-dessus la reçoivent de la
 * même façon, sans qu'aucun n'ait eu à changer — c'est ce que le registre existe pour garantir.
 *
 * **Et une SIXIÈME depuis la task-91 (2026-09-07)** : `AdditionalCostKeyword` (809, Deflect), la
 * première dont le lecteur ne soit ni une caractéristique ni un geste mais le **Total Cost**
 * (356.2.a.2) — et la première depuis `MightKeyword` à porter un **X** (809.2 somme là où la 810.2
 * dit « *redundant* »). Les trois lecteurs du tableau ci-dessus l'ont reçue sans qu'aucun ne bouge
 * d'une ligne ; ce qui a dû apprendre quelque chose est la question de `#un-x-ou-pas`, qui n'avait
 * jusque-là qu'une seule réponse possible.
 *
 * **Et une CINQUIÈME depuis la task-57 (2026-09-03)** : `TriggeredKeyword` (816, Temporary), la
 * première qui ne modifie **rien** — elle fait PARTIR une capacité (383). Les trois lecteurs
 * l'ont reçue sans qu'aucun ne bouge d'une ligne, pour la seconde fois consécutive, et c'est la
 * propriété que ce registre existe pour rendre vraie plutôt que promise.
 *
 * <a id="pas-de-collision"></a>
 * ## Les identifiants ne se recouvrent pas, et c'est vérifié plutôt que supposé
 *
 * Les familles partagent l'espace de noms du corpus (`assault`, `shield`, `ganking`…), donc deux
 * familles qui déclareraient la même chaîne rendraient `tryFrom()` dépendant de l'ordre de la
 * boucle — c'est-à-dire d'un détail de rédaction. `GrantableKeywordsTest` `#pas-de-collision`
 * l'interdit sur les cas réels des énumérations, et non sur une promesse.
 */
final class GrantableKeywords
{
    /**
     * Les familles, dans l'ordre où elles sont apparues.
     *
     * L'ordre n'a **aucune conséquence** (`#pas-de-collision` interdit les doublons) et il est
     * stable quand même : c'est celui dans lequel `all()` énumère, donc celui d'un message d'erreur
     * et d'un test qui compare des listes.
     *
     * @var list<class-string<GrantableKeyword>>
     */
    private const FAMILIES = [
        MightKeyword::class,
        MoveKeyword::class,
        PlayKeyword::class,
        AssignmentKeyword::class,
        TriggeredKeyword::class,
        AdditionalCostKeyword::class,
        // 829 (task-198) — `[Flow]` accordé à une carte du Trash (`AlternateCostKeyword` `#la-septieme-famille`).
        AlternateCostKeyword::class,
    ];

    /**
     * L'identifiant du corpus, rendu à sa famille — `null` quand aucune ne le connaît.
     *
     * `null` veut dire « ce moteur n'accorde pas ce mot-clef », jamais « il n'existe pas » : le
     * corpus en porte vingt-cinq (800-829) et chacun de ceux qui manquent ici est refusé sous son
     * propre nom par le compilateur, avec la task qui l'ouvrira.
     */
    public static function tryFrom(string $keywordId): ?GrantableKeyword
    {
        foreach (self::FAMILIES as $family) {
            $keyword = $family::tryFrom($keywordId);
            if ($keyword instanceof GrantableKeyword) {
                return $keyword;
            }
        }

        return null;
    }

    /**
     * Le même, mais pour un payload qu'on **relit** : un identifiant inconnu est un snapshot que ce
     * moteur ne sait pas lire, donc une erreur bruyante et jamais un `null` silencieux.
     *
     * C'est la stance de `MightKeyword::from()` qu'il remplace dans `ActiveEffect::fromArray()`, et
     * elle ne bouge pas : lire un effet à moitié le ferait ignorer par toutes les boucles, sans
     * erreur et sans trace (`ActiveEffect` `#coherence`).
     */
    public static function from(string $keywordId): GrantableKeyword
    {
        return self::tryFrom($keywordId)
            ?? throw new \ValueError(sprintf(
                '"%s" is not a keyword any family of this engine grants (rule 479.3).',
                $keywordId,
            ));
    }

    /**
     * <a id="un-x-ou-pas"></a>
     * **Ce mot-clef accordé porte-t-il un X ?** — 807.2 et 809.2 (« *summed* ») contre 810.2, 815.2,
     * 816.2 et 822.2 (« *redundant* »).
     *
     * `GrantableKeyword` `#pas-de-predicat` refuse un prédicat **sur l'interface**, et ce refus
     * tient : ce n'est pas une question qu'un mot-clef se pose à lui-même, c'est le **type** qu'on
     * lit — exactement ce que `tryFrom()` fait déjà pour la famille. Elle vit donc ici, au seul
     * endroit du dépôt qui liste les familles (`#une-seule-liste`), et pas ailleurs :
     * `ActiveEffect` `#coherence`, `ContinuousGrant` `#coherence`, `ContinuousGrantShape` et
     * `RiftboundEffectCompiler::grantedKeywordValue()` posaient tous les quatre la même question
     * sous la forme `!$keyword instanceof MightKeyword`, c'est-à-dire quatre copies d'une réponse
     * qui n'en avait qu'une jusqu'à la 809.
     *
     * ⚠️ **Elle parle de ce qu'un ACCORD porte, jamais de ce qu'une carte IMPRIME.**
     * `TriggeredKeyword` `#le-x-de-la-famille` répond à l'autre question — `[Hunt 2]` et
     * `[Vision 2]` impriment bien un X (823.1.c.1, 437.3.a) —, et les deux ne se rejoignent pas :
     * aucun nœud du corpus n'**accorde** un `[Hunt X]` ni un `[Vision X]`, donc le côté accordé
     * garde son refus nommé (`grant_keyword:hunt:valued`) plutôt qu'un chemin qu'aucune carte
     * n'exerce.
     */
    public static function carriesAValue(GrantableKeyword $keyword): bool
    {
        // 807.2 — « *the values are summed* » ; 809.2 — « *the Deflect Value … is summed* ». Les
        // quatre autres familles disent « *redundant* », donc leur accord porte un `0`.
        // 831.2 (task-223) — « *the Disarm Value of all granted Disarm keywords is summed* » : le premier déclenché
        // dont la règle somme les ACCORDS. La question est posée au mot-clef et jamais à sa famille
        // (`TriggeredKeyword` `#les-accords-sommes`) : `[Hunt]` et `[Vision]` impriment un X, et aucune règle ne
        // somme leurs accords.
        return $keyword instanceof MightKeyword || $keyword instanceof AdditionalCostKeyword
            || ($keyword instanceof TriggeredKeyword && $keyword->sumsItsGrants());
    }

    /**
     * <a id="lu-depuis-un-accord-continu"></a>
     * **Ce mot-clef est-il LU quand une passive amie (363) l'accorde ?**
     *
     * ```
     * 363. Passive Abilities are Abilities that apply as long as their source is on the board.
     * ```
     *
     * La question n'est **pas** « ce moteur applique-t-il ce mot-clef », à laquelle `tryFrom()`
     * répond déjà : c'est « par quel chemin ». Un mot-clef accordé arrive par trois routes et
     * elles n'ont pas les mêmes lecteurs :
     *
     * | Route | Qui la lit |
     * |---|---|
     * | un effet à durée (`activeEffects[]`, 479.3) | `LayersResolver::abilityLayer()` **et** `KeywordsResolver::has()` |
     * | un `[Empowered] >` (828) ou un `[Level N]` (824) | les deux, `has()` par `grantedByAContinuousAbility()` |
     * | une passive AMIE (363, `friendlyGrants()`) | `LayersResolver` **seul** — `KeywordsResolver` `#pas-la-passive-amie` |
     *
     * Les trois lecteurs continus du `LayersResolver` sont `abilityLayer()` (479.3, qui boucle sur
     * `MightKeyword::cases()`), `hasTank()` (815.3) et `deflectValueOf()` (809.2). Tout le reste —
     * une permission de Move (810), de pose (822) ou une capacité synthétisée (816, 817, 819, 821,
     * 823) — passe par `KeywordsResolver::has()`, qui ne relit **pas** les accords amis.
     *
     * **Un accord qu'aucun lecteur ne lit ne se laisse pas passer en silence** : la carte serait
     * jouable en promettant un mot qui ne fait rien, ce que `PassiveAbility` `#un-accord-sans-lecteur`
     * refuse par son nom. Ce qui retirerait la ligne est la boucle manquante de
     * `KeywordsResolver` `#pas-la-passive-amie`, nommée là-bas depuis la task-43 — pas un
     * élargissement ici.
     */
    public static function isReadFromAFriendlyGrant(GrantableKeyword $keyword): bool
    {
        return $keyword instanceof MightKeyword
            || $keyword instanceof AssignmentKeyword
            || $keyword instanceof AdditionalCostKeyword;
    }

    /**
     * **Ce mot-clef est-il lu par `KeywordsResolver::has()` ?** (810.2, 822.2, 816 — un booléen)
     *
     * Les trois familles que cette méthode accepte sont exactement le type de son argument ; le
     * lecteur d'une passive de SOI s'y fie (`PassiveAbility` `#une-passive-de-soi`, task-144).
     */
    public static function isReadAsAPermission(GrantableKeyword $keyword): bool
    {
        return $keyword instanceof MoveKeyword
            || $keyword instanceof PlayKeyword
            || $keyword instanceof TriggeredKeyword;
    }

    /**
     * Tous les mots-clefs accordables, familles confondues — la liste qu'un test balaie.
     *
     * @return list<GrantableKeyword>
     */
    public static function all(): array
    {
        $all = [];

        foreach (self::FAMILIES as $family) {
            foreach ($family::cases() as $keyword) {
                $all[] = $keyword;
            }
        }

        return $all;
    }
}
