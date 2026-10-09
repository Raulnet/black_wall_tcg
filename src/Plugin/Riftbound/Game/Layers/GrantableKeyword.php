<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **Ce qu'un `grant_keyword` de la couche Ability sait accorder** (479.3) — et, du même coup, ce
 * qu'une carte sait imprimer et qu'un lecteur du moteur sait appliquer.
 *
 * ```
 * 479.3.b. Effects that use the words "give", "have", or "has" to describe keywords and abilities
 *          are Ability-Altering Effects.
 * ```
 *
 * <a id="une-interface-trois-familles"></a>
 * ## Pourquoi une interface plutôt qu'une énumération de plus — ⚖️ n°1 de la task-28, option B
 *
 * La question posée était : « où vit un mot-clef accordé qui n'est **pas** de Might ? ». L'option A
 * faisait de `MightKeyword` un `Keyword` unique portant tout, départagé par un `isRedundant()`
 * contre un `isCumulative()`. L'option B — retenue (Raulnet, 2026-08-25) — garde **une énumération
 * par famille**, et c'est cette interface qui les réunit sans les mélanger :
 *
 * | Famille | Ce que le mot-clef change | Qui l'applique |
 * |---|---|---|
 * | `MightKeyword` (807, 814) | une **caractéristique** — la Might, donc la 142.4.b, donc qui meurt | `LayersResolver` |
 * | `MoveKeyword` (810) | une **permission de Move** — les Destinations de la 144.4 | `StandardMove` |
 * | `PlayKeyword` (822) | une **permission de pose** — les Locations de la 355.2 | `AmbushPermission` |
 * | `AssignmentKeyword` (815) | l'**ordre d'assignation** des dégâts de Combat — 467.2.c | `CombatProcess::assign()` |
 *
 * **La quatrième est arrivée par la task-54 (2026-08-31)**, sans qu'aucune des trois précédentes ne
 * bouge : Tank ne pèse ni sur une caractéristique ni sur une permission de geste, donc il ne pouvait
 * rejoindre aucune des trois — voir `AssignmentKeyword` `#troisieme-famille`.
 *
 * **Ce que B achète, et qui se vérifie plutôt que se promet** : `LayersResolver::abilityLayer()`
 * boucle sur `MightKeyword::cases()` et compare l'effet par `===`, donc un `MoveKeyword` accordé
 * **ne peut pas** entrer dans une somme de Might — pas par une garde, par le type. Le résolveur n'a
 * pas changé d'une ligne en gagnant une seconde famille, et c'est exactement ce que le ⚖️ visait :
 * « *`LayersResolver` n'a rien à savoir d'un Move* ».
 *
 * <a id="pas-de-predicat"></a>
 * ## `isRedundant()` n'existe pas ici, et c'est la moitié de la décision
 *
 * La 810.2 (« *Multiple instances of Ganking are redundant* ») et la 807.2 (« *the values are
 * summed* ») disent des choses opposées, et l'option A en faisait un **prédicat** que chaque
 * lecteur aurait dû penser à interroger. Sous B, **la famille EST le prédicat** : un `MightKeyword`
 * porte un X et se somme, tout le reste est redondant et n'en porte aucun. Un lecteur qui veut
 * sommer demande un `MightKeyword` dans sa signature, et le compilateur PHP fait le reste.
 *
 * C'est ce qui rend `ActiveEffect` `#coherence` écrivable en une ligne : un montant non nul sur un
 * mot-clef redondant est une incohérence de **type**, pas une valeur à valider.
 *
 * <a id="backedenum"></a>
 * ## Elle étend `\BackedEnum`, donc `->value` est la seule chose qu'elle n'a pas à déclarer
 *
 * L'identifiant d'un mot-clef est celui du corpus (`keywordId` d'un nœud `keyword`,
 * `grantedKeywordId` d'un `modifier`), et c'est le `value` de l'énumération — jamais une seconde
 * chaîne. `GrantableKeywords` est la seule à savoir dans quelle famille chercher.
 *
 * **`\BackedEnum` autorise un `value` entier**, ce qu'aucune famille ne fera jamais : l'identifiant
 * vient du corpus, où c'est une chaîne. Le `@property-read` ci-dessous le déclare, ce qui évite un
 * `(string)` inexpliqué à chaque endroit où l'identifiant sert de clef — et qui aurait fait croire
 * qu'un entier est possible.
 *
 * @property-read string $value l'identifiant du corpus, toujours une chaîne
 *
 * @see GrantableKeywords  le registre qui nomme les familles, et le seul endroit qui les liste
 * @see MightKeyword        807 / 814 — la famille cumulative
 * @see MoveKeyword         810 — la famille redondante des permissions de Move
 * @see PlayKeyword         822 — celle des permissions de pose, dont un `[Reaction]` conditionnel
 * @see AssignmentKeyword   815 — la famille redondante de l'ordre d'assignation des dégâts
 */
interface GrantableKeyword extends \BackedEnum
{
    /** La règle qui le définit — citée par un refus comme par un docblock, jamais recopiée. */
    public function rule(): string;
}
