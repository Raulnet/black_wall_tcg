<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;

/**
 * **Le « *if* » d'une carte, devenu un PAS** (359.3.d, 740) — la troisième nature d'instruction de
 * ce moteur, après la Game Action (408-444) et l'effet de couche (473-480).
 *
 * <a id="un-pas-et-pas-une-structure"></a>
 * ## Pourquoi elle est un pas et non une structure de `CompiledEffect`
 *
 * `CompiledEffect` `#plat` annonçait l'inverse — « *le jour où ils entrent, ils entrent comme
 * structure ici* » — et la mesure a tranché autrement. Ce que ce docblock protégeait est nommé
 * juste : « *pas comme un champ `condition` sur `EffectStep`, qui rendrait chaque handler
 * responsable de la logique de la carte* ». Un champ de garde sur chaque pas aurait effectivement
 * dispersé la condition dans les huit handlers.
 *
 * La forme retenue ne le fait pas : la condition vit dans **une** instruction, `EffectExecutor` la
 * lit à un seul endroit, et aucun handler n'en voit la couleur. Et elle garde ce qu'une structure
 * aurait coûté — `CompiledEffect::$steps` reste une **liste plate** dont l'index est le rang que la
 * 355.8 clefe (`CompiledEffect` `#par-rang`), donc la table des cibles d'un `Icathian Rain` n'a pas
 * eu à devenir un chemin d'arbre.
 *
 * <a id="pas-de-cible-a-elle"></a>
 * ## Elle ne cible rien, et ses branches ne choisissent rien
 *
 * `needsTarget()` répond `false` : un `conditional` n'est pas une instruction de la 355.8, il
 * **entoure** des instructions. Ses branches, elles, ne peuvent porter que des pas dont la cible est
 * déjà connue — une liaison de la 359.3.e.14 (`EffectStep::$boundToStep`). Un pas de branche qui
 * demanderait une cible **neuve** est refusé à la compilation, et le motif dit pourquoi : la table
 * des cibles est clefée par le rang du pas, et un pas niché n'en a pas.
 *
 * C'est une borne **mesurée** et non une paresse — l'ouvrir demanderait de donner un rang aux pas
 * nichés, donc de rendre la clef de `CompiledEffect::targetRequirements()` composite, ce qui est un
 * chantier à part avec sa propre mesure.
 *
 * <a id="le-sujet"></a>
 * ## Le sujet du prédicat est un RANG, jamais une instance
 *
 * `$subjectStep` est le rang du pas dont la cible choisie est ce dont la condition parle
 * (359.3.e.14, « *linked instructions* »). Il vaut `null` pour une condition qui ne parle d'aucun
 * objet visé. C'est la même raison que `TargetRequirement` `#pourquoi-pas-l-instance` : une
 * compilation est une fonction pure d'un `cardId`, une instance est un fait de partie.
 *
 * @see BoardPredicate  ce que la condition sait demander au plateau
 * @see EffectExecutor  `#conditional`, qui l'évalue
 */
final readonly class ConditionalInstruction implements CompiledInstruction
{
    /**
     * @param list<EffectStep> $then  la branche prise quand le prédicat tient
     * @param list<EffectStep> $else  l'`else` de la carte, `[]` quand elle n'en écrit pas — et
     *                                l'absence est ici la même chose que « rien à faire », donc pas
     *                                de `null` à distinguer d'une liste vide
     * @param int|null $subjectStep   le rang dont la cible est le sujet de la condition (`#le-sujet`)
     * @param bool $subjectIsTopOfMainDeck 424.1.a.2 — le sujet est la carte RÉVÉLÉE, donc le dessus
     *                                     du Main Deck relu (`#le-sujet-est-le-dessus-du-deck`)
     */
    public function __construct(
        public BoardPredicate $condition,
        public array $then,
        public array $else = [],
        public ?int $subjectStep = null,
        /**
         * <a id="le-sujet-est-le-dessus-du-deck"></a>
         * **424.1.a.2 — le sujet se RELIT au dessus du Main Deck** (task-127).
         *
         * ```
         * 424.1.a.2. [Revealing] does not cause the card to leave the zone it is in.
         * 424.1.b.   Revealing does nothing else beyond … become temporarily known information.
         * ```
         *
         * « *Reveal the top card of your Main Deck. **If it's a gear**, draw it* » : le pas lié est
         * un `reveal`, qui n'inscrit RIEN dans la table de la 355.15 — il ne cible pas et ne déplace
         * rien. Ce que « elle » désigne est donc le dessus du deck **à cet instant**, relu comme
         * `EffectExecutor::recycleTheRest()` relit déjà les cartes qu'un `predict` a montrées.
         *
         * **`false` est le cas de tous les autres sujets**, et c'est ce qui rend ce champ additif :
         * une cible d'un `kill` (`Blood Money`) ou d'un `ready` (`Veiled Temple`) a bien été
         * désignée à l'étape 2 et vit dans `$targets`, donc son rang suffit.
         *
         * **Il ne remplace PAS `$subjectStep`, il le qualifie** : le rang reste celui du pas lié —
         * c'est lui qui dit *de quoi* la condition parle, et c'est ce que le compilateur relit
         * (`RiftboundEffectCompiler` `#le-sujet-revele`).
         */
        public bool $subjectIsTopOfMainDeck = false,
        /**
         * <a id="le-sujet-est-la-source"></a>
         * **359.3.f.1 — le sujet est la SOURCE de la capacité** (task-157, `Peak Guardian` : « *Then,
         * if I am at a battlefield, …* »). Un prédicat de source (`SourceConditionShape`) interroge
         * l'objet qu'on lui nomme ; sans ce champ, une branche n'en nommait aucun et la condition
         * répondait non par construction. `false` partout ailleurs.
         */
        public bool $subjectIsSource = false,
    ) {
        if ($then === [] && $else === []) {
            // Un `conditional` sans aucune branche n'est pas une instruction : il se lirait comme un
            // pas qui s'exécute et ne fait rien, ce qui est indiscernable d'un bug de compilation.
            throw new \LogicException('Rule 359.3.d: a conditional with neither branch is not an instruction.');
        }
    }

    /** 359.3.d — l'ordre du texte, qui est ce qui fait de ce « if » un pas parmi les autres. */
    public function rule(): string
    {
        return '359.3.d';
    }

    /**
     * `conditional:alone`, `conditional:is_mighty` — la condition NOMME l'instruction, parce que
     * c'est elle qui décide.
     *
     * Ce que les branches font n'y figure pas : la couverture imprime déjà les instructions dans
     * l'ordre, et les recopier ici les compterait deux fois.
     */
    public function label(): string
    {
        return 'conditional:' . $this->condition->label();
    }

    /** `#pas-de-cible-a-elle`. */
    public function needsTarget(): bool
    {
        return false;
    }

    /** 422.1.a — non : une branche qui ferait choisir dans une main est refusée à la compilation. */
    public function choosesFromHand(): bool
    {
        return false;
    }

    /**
     * 436.1 — **non**, et pour la raison de la ligne au-dessus : le compilateur refuse un pas de
     * branche qui suspendrait, donc `execute()` n'a jamais à savoir revenir au milieu d'un
     * `conditional` (`EffectExecutor::branch()`).
     */
    public function looksAtTheTopOfTheDeck(): bool
    {
        return false;
    }

    /**
     * 827.1.b.1 — **non** : seule une Game Action peut nommer sa source, et une seule le fait
     * (`ExecutableEffect` `#troisieme-axe`). Un effet de couche vise ce que la 355.8 lui a fait
     * désigner, ou la liaison d'un pas antérieur.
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
