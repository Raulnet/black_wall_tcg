<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Layers\AdditionalCostKeyword;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\GrantableKeyword;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\RestrictedPermission;

/**
 * **« Une unité gagne +2 [M] ce tour »** — l'instruction qui pose un effet de couche, par
 * opposition à celles qui effectuent une Game Action.
 *
 * ```
 * 479.4.a. This layer deals with the mathematics of increasing and decreasing the numeric values
 *          of the traits of Game Objects.
 * 710.     Units on the board are evaluated according to their current Might. Example: A unit with
 *          a base Might of 3 is targeted by a spell that reads "A unit gets +3 [M] this turn." As
 *          that spell resolves, its Might changes from 3 to 6…
 * ```
 *
 * <a id="pas-un-effet"></a>
 * ## Elle n'exécute rien, elle POSE quelque chose
 *
 * C'est ce qui la sépare des sept autres instructions de ce moteur, et la distinction est celle du
 * principe qui découpe la task-23 : une Game Action change le plateau une fois et n'a rien à
 * laisser derrière elle (une carte piochée est dans une main, des dégâts sont marqués), un
 * `modifier` ajoute un **effet actif** qui devra encore s'appliquer à chaque lecture suivante.
 * L'exécution d'un `modifier` est donc l'écriture d'un `ActiveEffect` sur le plateau, et rien
 * d'autre — le calcul, lui, appartient au `LayersResolver`.
 *
 * <a id="ferme"></a>
 * ## Ce qu'elle peut être est fermé par ses quatre énumérations
 *
 * Couche, opération, durée et mot-clef accordé sont des `enum` à cases comptées, chacun refusant ce
 * qu'il ne sait pas porter, et le compilateur nomme le refus (`modifier:layer:trait`,
 * `modifier:duration:while_condition`, `grant_keyword:ganking`). L'attribut, lui, n'est **pas** un
 * champ : `might` est le seul que le résolveur sache lire sur la couche Arithmetic, tout autre fait
 * refuser la carte par son nom (`modifier:attribute:bonus_damage`), donc chaque instruction
 * arithmétique construite ici en est une de Might par construction — voir `ActiveEffect`
 * `#pas-d-attribut`, qui tient la même absence pour la même raison.
 *
 * <a id="deux-couches"></a>
 * ## Deux couches, une classe — et ce n'est pas un fourre-tout
 *
 * « *Give a unit +2 [M] this turn* » (479.4) et « *give a unit [Assault 2] this turn* » (479.3)
 * sont **le même pas** vu du Process of Play : une cible unique (355.8), un nombre, une durée, une
 * inscription sur le plateau. Ce qui les sépare vit dans le résolveur, pas dans l'instruction — et
 * en faire deux classes aurait dupliqué le contrôle de cible, le contrôle de durée et le passage
 * par `EffectStep`, pour distinguer deux choses que `layer` distingue déjà.
 *
 * @see \App\Plugin\Riftbound\Game\Layers\ActiveEffect ce que son exécution laisse sur le plateau
 * @see EffectExecutor                                 `#modifier`, qui l'exécute
 */
final readonly class ModifierInstruction implements CompiledInstruction
{
    /**
     * @param GrantableKeyword|null $keyword 479.3 — le mot-clef **accordé**, `null` sur la couche
     *                                   Arithmetic. La cohérence des trois est vérifiée par
     *                                   `ActiveEffect` `#coherence`, qui est ce que l'exécution
     *                                   construit ; la répéter ici doublerait la même garde
     */
    public function __construct(
        public EffectLayer $layer,
        public ModifierOperation $operation,
        public EffectDuration $duration,
        public ?GrantableKeyword $keyword = null,
        /** 144 — le droit RETIRÉ, `null` partout ailleurs ({@see RestrictedPermission}). */
        public ?RestrictedPermission $permission = null,
        /**
         * <a id="la-limitation"></a>
         * **479.4.b — la LIMITATION (« *to a minimum of 1* »), `null` quand la carte n'en écrit
         * aucune.**
         *
         * ```
         * 479.4.b. When an arithmetic effect from a source that is not a passive ability has a
         *          limitation that applies, it is limited at the time of its application, and is
         *          "remembered" at that limited level for the duration of its effect.
         * ```
         *
         * Elle est **ici** et pas dans le montant, parce que ce sont deux nombres de natures
         * différentes : `EffectStep::$amount` porte le X que la carte imprime, ce champ porte la
         * borne sous laquelle la Might ne doit pas descendre, et **ce que l'effet posera est ni
         * l'un ni l'autre** — c'est `min(X, Might − minimum)`, lu au moment d'appliquer
         * (`EffectExecutor` `#snapshot`).
         *
         * Elle n'est **pas** sur {@see \App\Plugin\Riftbound\Game\Layers\ActiveEffect} : ce qui est
         * « *remembered* » est le montant **déjà limité**, donc l'effet posé est un effet ordinaire
         * et aucun schéma ne monte (⚖️ n°1 de la task-92, option A). Le porter jusque-là aurait
         * demandé de re-limiter à chaque lecture, ce qui est l'inverse d'un snapshot : une unité
         * renforcée après coup verrait la baisse regrandir.
         */
        public ?int $minimum = null,
        /**
         * <a id="les-mots-clefs-de-la-source"></a>
         * **479.3.a — « *give a friendly unit MY keywords* »** (`Kato the Arm`, task-167) : le mot-clef
         * accordé n'est pas écrit sur la carte, il est LU sur la source à l'application — chacun de
         * ceux qu'elle a alors devient un `ActiveEffect` `grant_keyword` ordinaire
         * (`KeywordsResolver` `#tous-ses-mots-clefs`). `$keyword` est alors `null`.
         */
        public bool $keywordsOfSource = false,
        /**
         * <a id="echanger"></a>
         * **434 — l'ÉCHANGE de la Might des DEUX objets désignés à ce rang** (`Switcheroo`,
         * task-168) : la différence est arrêtée à l'application, un Increase va à la plus basse et
         * un Decrease à la plus haute (434.1.b), deux `ActiveEffect` ordinaires
         * (`EffectExecutor` `#echanger`). `$operation` vaut alors `Increase` par convention.
         */
        public bool $swapsTheTwo = false,
        /**
         * <a id="la-capacite-accordee"></a>
         * **479.3.a — le nœud `triggered` qu'une couche Ability ACCORDE** (`Relentless Pursuit`,
         * task-169), `null` partout ailleurs. Il est porté jusqu'ici pour que la RECOMPILATION de
         * l'effet le retrouve à son rang ({@see \App\Plugin\Riftbound\Game\Chain\AbilitySection}
         * `#accordee`) : l'effet actif n'en garde que l'adresse.
         *
         * @var array<string, mixed>|null
         */
        public ?array $grantedAbility = null,
        /**
         * **479.3.b — « *I have [Assault] equal to my [Shield]* »** (task-214) : le X de l'accord est la valeur
         * de CE mot-clef sur la cible, relue à chaque lecture ({@see \App\Plugin\Riftbound\Game\Layers\ActiveEffect}
         * `#la-valeur-dun-autre-mot-clef`) ; `null` partout ailleurs.
         */
        public MightKeyword|AdditionalCostKeyword|null $valueOf = null,
        /**
         * <a id="un-type-pose"></a>
         * **479.2.a / 148 — « *It becomes a unit gear with Might equal to its Energy cost* »** (task-220, `Lady of
         * Clockwork`) : les types que la pose REMPLACE, `[]` partout ailleurs. Seule une `set_trait` en porte ; le
         * nombre du pas est alors la Base Might, et l'effet ne va pas dans la liste des effets actifs mais sur
         * l'objet ({@see \App\Plugin\Riftbound\Game\Layers\BecameType} `#sur-lobjet`). `$duration` y vaut
         * `Permanent` : rien ne l'expire à la 3d, ce qui le termine est la pose suivante de la même source
         * (`#la-pose-suivante`) ou la 124.1.
         *
         * @var list<string>
         */
        public array $cardTypes = [],
    ) {
        if ($cardTypes !== [] && $operation !== ModifierOperation::SetTrait) {
            throw new \LogicException('Rule 479.2.a: posed card types are the payload of set_trait alone.');
        }

        if (($operation === ModifierOperation::GrantAbility) !== ($grantedAbility !== null)) {
            throw new \LogicException('Rule 479.3.a: a granted ability is the payload of grant_ability alone.');
        }

        if ($swapsTheTwo && ($layer !== EffectLayer::Arithmetic || $operation !== ModifierOperation::Increase)) {
            throw new \LogicException('Rule 434.1.a: a swap is two arithmetic effects.');
        }

        if ($keywordsOfSource && ($operation !== ModifierOperation::GrantKeyword || $keyword !== null)) {
            throw new \LogicException('Rule 479.3.a: the keywords of the source are granted, never a named one.');
        }
    }

    /** La couche, et non une Game Action — c'est ce que `#pas-un-effet` dit en un numéro. */
    public function rule(): string
    {
        return $this->layer->rule();
    }

    /**
     * `modifier:might:increase:this_turn`, `modifier:grant_keyword:assault:this_turn` — ce qui est
     * modifié, comment, et pour combien de temps.
     *
     * Le montant n'est pas ici : il vit sur `EffectStep::$amount` comme celui d'un `Draw`, et cette
     * classe décrit ce qui ne varie pas d'un pas à l'autre. La colonne « instructions » de
     * `riftbound:effects:coverage` compose donc le libellé complet à partir des deux, comme elle le
     * fait déjà pour tout le reste.
     *
     * **Le mot-clef prend la place de l'attribut** sur la couche Ability, et c'est ce que les deux
     * couches ont à dire de différent : la 479.4 modifie **une caractéristique nommée** (`might`),
     * la 479.3 en accorde **une nommée autrement** (`assault`). Écrire `might` dans les deux
     * ferait lire un `[Assault 2]` accordé comme un `+2` inconditionnel.
     */
    public function label(): string
    {
        return sprintf(
            'modifier:%s:%s',
            match (true) {
                $this->keywordsOfSource => $this->operation->value . ':of_source',
                $this->cardTypes !== [] => 'type:' . implode('+', $this->cardTypes),
                $this->swapsTheTwo => 'might:swap',
                $this->grantedAbility !== null => $this->operation->value,
                $this->keyword === null => 'might:' . $this->operation->value,
                $this->valueOf !== null => $this->operation->value . ':' . $this->keyword->value . ':of:' . $this->valueOf->value,
                default => $this->operation->value . ':' . $this->keyword->value,
            },
            $this->duration->value,
        );
    }

    /**
     * 355.8 — oui, et c'est ce qui la rend jouable : le producteur de cible existe depuis la
     * task-16, donc « *a unit* » est une question que ce moteur sait poser.
     */
    public function needsTarget(): bool
    {
        return true;
    }

    /** 423.1.a — non : rien ne se désigne dans une main ici. */
    public function choosesFromHand(): bool
    {
        return false;
    }

    /** 437.1 — non : un effet de couche ne regarde aucun deck (`ExecutableEffect` `#quatrieme-axe`). */
    public function looksAtTheTopOfTheDeck(): bool
    {
        return false;
    }

    /**
     * <a id="sa-propre-source"></a>
     * **355.10.d — OUI depuis la task-56**, et ce docblock disait le contraire.
     *
     * ```
     * 355.10.d.   It is programmatically selected based on its characteristics rather than chosen
     *             by the spell or ability's controller.
     * 355.10.d.1. This exception applies solely to objects for which no choice is ever possible.
     * ```
     *
     * Il disait « *seule une Game Action peut nommer sa source, et une seule le fait* », ce qui
     * décrivait le **corpus atteignable** de la task-41 et jamais une règle : la 827.1.b.1 est une
     * clause du mot-clef `[Empower]`, et la règle générale est la 355.10.d — « *I get +2 [M] this
     * turn* » n'offre **aucun** choix, donc son sujet n'est pas une cible. C'est la même règle qui
     * a fait entrer `Return` et `Move` à la task-53.
     *
     * **Mesuré sur le corpus** : 103 nœuds `modifier:increase` et 49 `modifier:grant_keyword`
     * écrivent `determiner: self` avec `reference.role: self` — la forme que
     * `RiftboundEffectCompiler::namesItsSource()` accepte, et la seule.
     *
     * **Ce n'est PAS la portée `self` d'une PASSIVE**, et les confondre rouvrirait un refus daté :
     * une passive (363) ne s'exécute jamais, elle se relit — elle passe par `PassiveAbility` et non
     * par ce pas-ci —, et la task-43 l'a refusée sur une mesure (`.agent/moteur.md
     * #pas-la-portee-self`). Ce prédicat ne parle que de l'instruction **exécutée**.
     */
    public function mayNameItsSource(): bool
    {
        return true;
    }

    /**
     * Le montant de la 479.4, ou le **X** du mot-clef de la 807.1.a — toujours présent, toujours
     * constant.
     *
     * Un `[Assault]` nu vaut 1 (807.1.b.3) et non « pas de montant » : l'implicite est résolu par
     * le compilateur, à la même place que celui d'un mot-clef **imprimé**
     * (`RiftboundPrintedCharacteristics` `#mots-clefs`), pour que le résolveur ne connaisse que
     * des entiers.
     */
    public function takesAmount(): bool
    {
        return true;
    }

    public function needsAmount(): bool
    {
        return true;
    }
}
