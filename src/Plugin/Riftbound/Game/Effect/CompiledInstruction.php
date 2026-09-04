<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * **Ce qu'un pas de résolution peut être** — une Game Action, ou un effet qui change une
 * caractéristique. Les deux, et pas davantage.
 *
 * <a id="pourquoi-deux"></a>
 * ## Pourquoi `ExecutableEffect` ne suffisait plus
 *
 * `ExecutableEffect` est la liste des `effectId` du **vocabulaire fermé** des effets
 * (`EffectDictionary.json`, 41 entrées), et `ExecutableEffectTest` la confronte à ce fichier :
 * chaque `case` doit y correspondre, et sa règle doit être une **Game Action** (408-444). Un
 * `modifier` n'est ni l'un ni l'autre — c'est un `kind` de nœud du CardAst, il n'a pas d'`effectId`,
 * et sa règle est la 477.3. Lui fabriquer une entrée aurait cassé les deux contrats à la fois.
 *
 * Un pas porte donc l'un **ou** l'autre, et cette interface est ce que `EffectStep` `#coherence`
 * interroge pour savoir ce qu'il a le droit de porter — le nombre, la cible, la question à poser.
 * `EffectExecutor::perform()` distingue les deux par leur type, et non par un champ nullable qui
 * aurait laissé exister un pas sans instruction.
 *
 * <a id="pas-un-handler-par-carte"></a>
 * **La décision d'architecture de la task-04 ne bouge pas** : le CardAst est la source unique, le
 * PHP est le dictionnaire d'exécution, et il n'y a **jamais un handler par carte**. Cette interface
 * est un second dictionnaire, pas une porte ouverte — ses deux implémentations sont fermées, l'une
 * par le vocabulaire d'effets, l'autre par ce que le résolveur sait appliquer.
 *
 * @see ExecutableEffect     les Game Actions (408-444)
 * @see ModifierInstruction  les effets de couche (473-480)
 */
interface CompiledInstruction
{
    /**
     * Le numéro de règle que cette instruction effectue — une Game Action pour l'une, une couche
     * pour l'autre, et c'est cette différence que le journal montre.
     */
    public function rule(): string;

    /**
     * Comment le journal, la couverture et un refus la NOMMENT — un identifiant stable, jamais une
     * phrase.
     *
     * `riftbound:effects:coverage` l'imprime dans sa colonne « instructions »,
     * `session_decisions.detail.steps` la consigne, et `RiftboundEffectCompiler::assertNoTarget()`
     * la met dans un motif de refus. Les trois lisent la même chaîne, ce qui est la discipline de
     * `RefusalCode` : un joueur qui la lit peut la chercher.
     */
    public function label(): string;

    /** 355.8 — l'instruction demande-t-elle une **cible** ? */
    public function needsTarget(): bool;

    /** 422.1.a — fait-elle choisir des cartes dans la MAIN de celui qui l'exécute ? */
    public function choosesFromHand(): bool;

    /**
     * **436.1 — fait-elle REGARDER le dessus du Main Deck pour y choisir ?**
     *
     * Le jumeau de `choosesFromHand()` et jamais son synonyme : les deux arrêtent la résolution et
     * posent une `AwaitingKind::Choice` sur une zone **privée**, mais la zone n'est pas la même
     * (108.7 pour la main, 108.2.a pour le deck), le geste de la réponse n'est pas le même
     * (défausser, 422 ; recycler, 416) et **zéro est une réponse** ici alors que la 422.4 impose
     * de défausser autant que possible. Les confondre ferait défausser une carte que personne
     * n'a tirée.
     */
    public function looksAtTheTopOfTheDeck(): bool;

    /**
     * **827.1.b.1** — l'instruction peut-elle nommer sa propre SOURCE au lieu d'une cible ?
     *
     * Le troisième axe, après `needsTarget()` (355.8) et `choosesFromHand()` (422.1.a). Il dit
     * qu'un nœud de cette instruction **a le droit** d'écrire `determiner: self` sans que ce soit
     * une cible, pas qu'il le fait — c'est le compilateur qui tranche nœud par nœud, et
     * {@see EffectStep::$onSource} qui porte la réponse.
     */
    public function mayNameItsSource(): bool;

    /** L'instruction accepte-t-elle un nombre ? */
    public function takesAmount(): bool;

    /** Le nombre est-il **obligatoire** ? */
    public function needsAmount(): bool;
}
