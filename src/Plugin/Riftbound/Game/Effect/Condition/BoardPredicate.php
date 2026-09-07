<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **Le « *if* » d'une carte, lu comme une question posée au PLATEAU** (740, 359.3.d).
 *
 * <a id="pourquoi-une-interface"></a>
 * ## Pourquoi ce n'est ni une `ExecutableEffect` ni une `CompiledInstruction`
 *
 * Une instruction **fait** quelque chose ; un prédicat ne fait rien du tout — il répond `true` ou
 * `false` et n'a le droit de rien toucher. C'est ce que la signature dit : un `Boardgame` entre, un
 * booléen sort, et la méthode ne rend pas le plateau. Un prédicat qui muterait serait un effet, et
 * la 359.3.d exécuterait alors deux fois ce que la carte demande une fois.
 *
 * <a id="quand"></a>
 * ## Il est évalué AU RANG de l'instruction, jamais à l'annonce
 *
 * 359.3.d : « *execute the game effect of the spell, from top to bottom of the rules text* ». Un
 * `conditional` est un pas comme un autre, donc sa condition se lit **quand la résolution
 * l'atteint** — pas à l'étape 2 du Process of Play, où la 355.8 ne demande qu'une cible légale.
 * L'écart est observable : une Reaction jouée dans la fenêtre de la 359.3.c peut déplacer une
 * unité entre les deux moments, et c'est l'état d'après qui décide.
 *
 * <a id="ferme"></a>
 * ## Ses implémentations sont FERMÉES, comme les deux dictionnaires d'instructions
 *
 * `CompiledInstruction` `#pas-un-handler-par-carte` vaut mot pour mot ici : le CardAst est la
 * source unique, le PHP est le dictionnaire, et il n'y a **jamais un prédicat par carte**. Chaque
 * implémentation porte une forme de condition que le **corpus** écrit et que le règlement nomme ;
 * `RiftboundEffectCompiler` refuse les autres **par leur nom** (`conditional:{kind}`,
 * `conditional:named:{id}`…), comptées par `riftbound:effects:coverage`.
 *
 * <a id="pas-seulement-le-plateau"></a>
 * ## Depuis la task-98, un prédicat peut aussi interroger le FAIT
 *
 * {@see EventFactIs} est le premier à ne poser **aucune** question au plateau : « *if you assigned
 * 3 or more excess damage* » parle du fait qui a fait partir la capacité (383), que rien ne relit à
 * la résolution. Le titre de ce docblock reste juste pour les quinze autres, et la quatrième
 * signature dit l'exception plutôt que de la cacher.
 *
 * <a id="le-sujet"></a>
 * ## Le sujet est une cible DÉJÀ choisie, et il peut manquer
 *
 * La plupart des conditions du corpus parlent de l'objet qu'une instruction précédente a visé —
 * « *then an additional +1 [M] this turn if **it** is the only unit you control there* ». C'est la
 * 359.3.e.14 (« *linked instructions* »), et le sujet arrive donc en argument : l'`instanceId` que
 * le `ChainItem` a figé à l'étape 2 (355.15).
 *
 * Il vaut `null` quand la liaison n'a rien donné — une cible qui a quitté le plateau entre le choix
 * et la résolution (359.3.e.2). La 359.3.e.14.a en tire la conséquence : « *If the earlier linked
 * instruction is ignored for any reason, the later linked instruction will also be ignored* », donc
 * un prédicat qui a besoin d'un sujet et n'en a pas répond **`false`** — jamais une exception, et
 * jamais `true`.
 */
interface BoardPredicate
{
    /**
     * Le numéro de règle qui définit ce terme — 740.2.a pour « *alone* », 708 pour « *is Mighty* ».
     *
     * Il est cité par le journal et par la couverture, comme celui d'une instruction : un joueur qui
     * lit un libellé doit pouvoir remonter à la phrase qui le fonde.
     */
    public function rule(): string;

    /**
     * Comment la couverture, le journal et un refus la NOMMENT — un identifiant stable, jamais une
     * phrase, la discipline de `CompiledInstruction::label()`.
     */
    public function label(): string;

    /**
     * @param int         $seatIndex le **contrôleur** de l'item qui résout — c'est lui que
     *                               « *friendly* » désigne (740.1.a), pas le joueur du tour
     * @param string|null $subject   l'objet qu'une instruction précédente a visé (`#le-sujet`),
     *                               `null` quand la liaison n'a rien donné
     * @param EventFacts  $facts     la CHARGE UTILE du fait qui a fait partir la capacité (task-98)
     *                               — l'Energy payée (444.1), l'excédent assigné (465.2.c.4). Seul
     *                               {@see EventFactIs} la lit ; **son défaut VIDE est la réponse
     *                               sûre**, un fait non mesuré ne satisfaisant aucune comparaison
     *                               ({@see EventFactIs} `#absente-repond-non`). Les appelants hors
     *                               résolution (les couches, le prix, l'état d'entrée) passent
     *                               `EventFacts::none()` en toutes lettres plutôt que de l'omettre
     */
    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool;
}
