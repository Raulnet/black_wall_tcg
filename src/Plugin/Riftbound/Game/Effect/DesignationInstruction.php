<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * **Désigner un objet, et rien d'autre** (355.5) — la QUATRIÈME nature d'instruction de ce moteur,
 * après la Game Action (409-445), l'effet de couche (475-482) et le « *if* » (359.3.d).
 *
 * ```
 * 355.    2. Make relevant choices.
 * 355.5.  If a card requires you to specifically choose one or more Game Objects, that choice is
 *         made now.
 * 355.7.  When a card Chooses one or more specific Game Objects to affect, it is Targeted unless
 *         indicated otherwise by the rules in this section.
 * 355.15. These choices cannot be changed after this step.
 * ```
 *
 * <a id="elle-designe-elle-nexecute-pas"></a>
 * ## Elle est nommée par sa NATURE, et sa nature est de ne rien faire
 *
 * « *Choose a friendly unit. Give it +4 [M] this turn.* » (`Decree of Focus`) écrit **deux**
 * phrases, et la grammaire **deux** nœuds : un `choose` qui désigne, un `modifier` qui agit sur ce
 * qui a été désigné (359.3.e.14, « *linked instructions* »). Le second lit le premier par
 * {@see EffectStep::$boundToStep}, qui existe depuis la task-35 ; ce qui manquait est le **pas qui
 * pose la question sans rien exécuter**.
 *
 * D'où `needsTarget()` **vrai** et tout le reste **faux** : la 355.7 en fait un *Targeting*, donc
 * elle passe par le même {@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler}
 * `requirement()`, la même attente `target`, la même vérification d'offre et le même
 * `first_legal_target` qu'une cible d'action. Rien n'est assoupli : `exactly`, `up_to`, un filtre
 * illisible ou une cible sans type restent refusés **par leur nom**, sous `choose:…`.
 *
 * <a id="rien-a-faire-au-rang"></a>
 * ## Ce que `perform()` en fait : rien, et c'est le point
 *
 * La cible est déjà dans la table figée de la 355.15 quand la résolution commence — elle y est
 * entrée à l'étape 2 du Process of Play, avant même le Total Cost. Le pas n'a donc **aucun** travail
 * à sa position, exactement comme un {@see ConditionalInstruction} n'en a pas non plus : les deux
 * sont traités **avant** `apply()`, par leur type.
 *
 * **La 359.3.e.14.a tient par construction, sans une ligne** : si l'objet désigné a quitté le
 * plateau entre l'étape 2 et la résolution, les pas LIÉS lisent le même identifiant figé et
 * `EffectExecutor` `#ignorees` les ignore un par un. Un `Hidden Blade` dont la cible meurt en
 * réaction ne fait donc rien, et il ne fait rien **pour la raison de la règle** plutôt que par un
 * garde écrit ici.
 *
 * @see ExecutableEffect        les Game Actions (409-445)
 * @see ModifierInstruction     les effets de couche (475-482)
 * @see ConditionalInstruction  le « *if* » (359.3.d)
 */
final readonly class DesignationInstruction implements CompiledInstruction
{
    /** 355.5 — l'alinéa qui fait de la désignation un moment, et le moment est l'étape 2. */
    public function rule(): string
    {
        return '355.5';
    }

    /**
     * `choose` — le mot du CardAst, parce que c'est le nœud que le compilateur lit et le motif
     * qu'un refus porte (`choose:filter:no_type`, `choose:determiner:up_to`).
     *
     * Il ne nomme pas ce qui sera fait de l'objet : ce que les pas liés font est imprimé par eux,
     * et le recopier ici les compterait deux fois — la stance de `ConditionalInstruction::label()`.
     */
    public function label(): string
    {
        return 'choose';
    }

    /** 355.7 — désigner un objet **est** un ciblage, donc l'attente et l'offre sont les mêmes. */
    public function needsTarget(): bool
    {
        return true;
    }

    /** 423.1.a — non : ce que la 355.5 désigne est un Game Object, jamais une carte d'une main. */
    public function choosesFromHand(): bool
    {
        return false;
    }

    /**
     * 437.1 — **non** : une désignation de l'étape 2 ne regarde aucun deck. Les deux arrêts de zone
     * privée naissent d'une RÉSOLUTION (`ExecutableEffect` `#quatrieme-axe`).
     */
    public function looksAtTheTopOfTheDeck(): bool
    {
        return false;
    }

    /**
     * 827.1.b.1 — **non**, et le refus est de fond : `determiner: self` sur un `choose` dirait
     * « *choisis moi* », c'est-à-dire une désignation sans décision. La 355.10.d range ce cas
     * ailleurs (« *programmatically selected … rather than chosen* »), et un pas qui agit sur sa
     * propre source s'écrit `onSource` sur l'instruction qui **agit**, pas sur celle qui désigne.
     */
    public function mayNameItsSource(): bool
    {
        return false;
    }

    public function takesAmount(): bool
    {
        return false;
    }

    public function needsAmount(): bool
    {
        return false;
    }
}
