<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Replacement;

/**
 * **370 / 391.3 — ce que la passive d'une carte met à la place de la mort d'un objet, et de QUI**
 * — l'équivalent de {@see \App\Plugin\Riftbound\Game\Layers\PassiveRestriction} pour une famille
 * qui n'interdit rien et n'accorde rien.
 *
 * ```
 * 363.     Passive Abilities are Abilities that apply as long as their source is on the board.
 * 370.1.c. Replacement Effects are applied before any qualifying event has actually occurred.
 * 370.2.   A Replacement Effect can only be applied once to an event.
 * 740.1.a. A "friendly" object is an object controlled by the same player.
 * ```
 *
 * <a id="rien-nest-stocke"></a>
 * ## Rien n'est mémorisé d'un appel à l'autre
 *
 * Une passive s'applique « *as long as its source is on the board* », donc la question se repose à
 * chaque mort et une source qui meurt cesse de remplacer sans qu'aucun chemin n'ait à retirer quoi
 * que ce soit. C'est le régime de `PassiveRestriction` `#rien-nest-stocke` et de `CostModifier`
 * `#derive-jamais-stocke`, et c'est ce qui fait qu'**aucun schéma ne monte** pour la tranche 1.
 *
 * **Et c'est aussi ce qui rend le « *The next time* » de `Zhonya's Hourglass` vrai sans qu'un
 * quantificateur soit lu** : son unique Replacement se **tue lui-même** (« *kill this instead* »),
 * donc la source quitte le Board dans le geste même qui l'applique et la 363 la retire de la
 * lecture suivante. La grammaire n'enregistre aucun `first` sur un `would_instead` — le champ
 * n'existe pas —, et il se trouve que la carte n'en a pas besoin. Une carte qui écrirait « *the
 * next time* » **sans** retirer sa source appliquerait PLUS que son texte ; il n'y en a aucune au
 * corpus, et ce docblock est l'endroit où on le rouvrira s'il y en a une.
 *
 * <a id="population"></a>
 * ## La population est celle d'une passive, lue relativement à la SOURCE
 *
 * Les trois clauses sont celles de `PassiveRestriction`, au mot près et pour les mêmes raisons :
 * `friendlyOnly` est la 740.1.a lue dans les deux sens (`null` = la carte ne nomme aucun camp),
 * `excludesSource` porte le « *another* », `atSourceLocation` porte le « *here* » de la 359.3.f.1.
 * Ce qui manque à cette liste est nommé par le lecteur plutôt que porté ici : une condition
 * d'état et une circonstance (« *during combat* ») refusent la carte **par leur nom**, parce
 * qu'aucune n'a de population à décrire mais un prédicat à évaluer. La comparaison de Might à la
 * source (`#moins-de-might-que-moi`, task-169) est le seul prédicat écrit.
 *
 * **Une quatrième population, la SOURCE SEULE** (`#la-source-seule`, task-229) : « *if I would die* » ne décrit
 * aucun camp ni aucun lieu, il nomme l'objet qui porte la capacité — `reaches()` compare une instance, et les trois
 * clauses ci-dessus restent à leur valeur neutre. Sa fréquence (« *Once each turn* », `#une-fois-par-tour`) est
 * lue par le même point d'interception, au registre du tour.
 */
final readonly class DeathReplacement
{
    /**
     * @param list<ReplacementInstruction> $steps  370.1.b — ce qui arrive à la place, dans l'ordre
     *                                             du texte (359.3.d)
     * @param bool                         $unitsOnly    141.1 — « *a **unit** would die* » : le seul
     *                                                   type que le corpus écrive sur cette famille,
     *                                                   lu à la couche 0 comme `PassiveRestriction`
     *                                                   le lit. Sans lui, `Zhonya's Hourglass`
     *                                                   remplacerait sa PROPRE mort et la 370
     *                                                   boucherait sur elle-même
     * @param bool|null                    $friendlyOnly 740.1.a — `null` quand la carte ne nomme
     *                                                   aucun camp
     * @param list<\App\Plugin\Riftbound\Game\Play\TargetState> $states les états BINAIRES que
     *        l'objet doit porter (`The Boss`, « *a **buffed** unit you control* ») — le même
     *        vocabulaire fermé qu'une cible lit depuis la task-76, jamais un second
     */
    public function __construct(
        public array $steps,
        public ?bool $friendlyOnly = null,
        public bool $unitsOnly = true,
        public bool $excludesSource = false,
        public bool $atSourceLocation = false,
        public array $states = [],
        /**
         * <a id="optionnel"></a>
         * **371.2 — le coût d'un Replacement OPTIONNEL** (task-160, `The Boss`, `Unlicensed Armory`),
         * `null` pour un Replacement obligatoire. Non nul, son contrôleur DÉCIDE au moment de
         * l'événement (371.2.a) : le point d'interception s'arrête pour demander
         * ({@see ReplacementChoices} `#rejouer-le-pas`).
         */
        public ?ReplacementCost $optionalCost = null,
        /**
         * <a id="moins-de-might-que-moi"></a>
         * **370.4 / 373.2 — « *if it has LESS MIGHT THAN ME* »** (`Soraka, Wanderer`, task-169) : la
         * Might COURANTE de l'objet qui allait mourir, strictement inférieure à celle de la SOURCE,
         * lues toutes deux au moment de l'événement (370.1.c). Un prédicat et non une population,
         * donc un booléen à part plutôt qu'une borne de `$states`.
         */
        public bool $belowSourceMight = false,
        /**
         * <a id="son-controleur-choisit"></a>
         * **190.6.c / 374 — le contrôleur de l'objet qui allait mourir CHOISIT et PAIE** (task-187,
         * `Altar of Blood` : « *its controller may pay [A][A][A] …* ») : la question de la 371.2.a lui
         * est posée, et non au contrôleur de la source.
         */
        public bool $chosenByTheObjectsController = false,
        /**
         * <a id="en-combat"></a>
         * **740.2.c — « *would die DURING COMBAT* »** (task-187, `Altar of Blood`) : l'objet est EN
         * COMBAT au moment de l'événement — au Battlefield du Combat courant et désigné Attacker ou
         * Defender, la lecture d'une cible (`TargetRequirement` `#en-combat`).
         */
        public bool $inCombat = false,
        /**
         * <a id="la-source-seule"></a>
         * **370 — « *if I would die* »** (task-229, `Mordekaiser, Twice Slain`) : la population est la SOURCE
         * elle-même, et aucune autre clause ne s'y ajoute.
         */
        public bool $sourceOnly = false,
        /**
         * <a id="une-fois-par-tour"></a>
         * **371 / 371.1 — « *Once each turn* »** (task-229) : le nombre d'événements de ce tour auxquels il peut
         * s'appliquer, `null` sans limite. Relu au registre du tour (`TurnLedger::abilityUses()`, schéma 1.69)
         * sous ({@see self::$abilityIndex}) ; l'usage s'inscrit quand le Replacement S'APPLIQUE, jamais quand il
         * est décliné (371.2.b).
         */
        public ?int $usesPerTurn = null,
        /** 377.2.b — le rang de la capacité dans le Rules Text, la clef du registre de `$usesPerTurn`. */
        public int $abilityIndex = 0,
    ) {
    }
}
