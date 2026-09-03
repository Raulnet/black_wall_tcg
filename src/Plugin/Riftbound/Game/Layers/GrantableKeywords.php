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
 * | `RiftboundEffectCompiler::abilityModifier()` | ce qu'un `grant_keyword` a le droit d'accorder (477.2) |
 * | `RiftboundEffectCompiler::assertIgnorableKeyword()` | ce qu'une carte a le droit d'**imprimer** sans être refusée |
 * | `ActiveEffect::fromArray()` | ce qu'un snapshot a le droit de **porter** (schéma 1.20) |
 *
 * Une quatrième famille s'ajoute donc **ici**, et les trois lecteurs la reçoivent sans qu'on y
 * pense — ce qui est exactement la propriété que `MightKeyword` `#pourquoi-un-enum` avait déjà
 * obtenue pour une famille, généralisée à toutes.
 *
 * **Une QUATRIÈME famille depuis la task-54 (2026-08-31)** : `AssignmentKeyword` (815, Tank),
 * qui ne pèse ni sur une caractéristique ni sur une permission de geste mais sur l'**ordre**
 * d'assignation des dégâts de Combat (465.2.c). Les trois lecteurs ci-dessus la reçoivent de la
 * même façon, sans qu'aucun n'ait eu à changer — c'est ce que le registre existe pour garantir.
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
                '"%s" is not a keyword any family of this engine grants (rule 477.2).',
                $keywordId,
            ));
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
