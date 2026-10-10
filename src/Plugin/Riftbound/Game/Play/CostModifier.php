<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Effect\DerivedAmount;
use App\Plugin\Riftbound\Game\Layers\AlternateCostKeyword;
use App\Plugin\Riftbound\Game\Layers\PrintedOnlyKeyword;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * **356.3 / 356.4 — un modificateur de coût, compilé depuis une passive et RELU à chaque calcul.**
 *
 * ```
 * 356.4.a. Discounts may be applied by the card being played or by any other card or effect.
 * 356.4.e. If a discount applies a minimum cost, that minimum applies only to that discount.
 * 131.4.   … re-evaluated whenever the cost is computed.
 * ```
 *
 * <a id="derive-jamais-stocke"></a>
 * ## Rien n'est posé, tout est relu
 *
 * C'est le régime de `ContinuousGrant` `#derive-jamais-stocke` appliqué au coût plutôt qu'à la
 * Might : une remise n'est **pas** un `ActiveEffect` de la 475-482 — elle n'a aucune durée, elle
 * n'expire pas à la 317.2.c, et la 131.4 la fait réévaluer *à chaque fois qu'un coût est calculé*.
 * **Zéro schéma ne monte donc avec elle** : un plateau relu redonne les mêmes remises parce qu'il
 * porte les mêmes objets, et une source qui meurt entre l'offre et le paiement fait remonter le
 * prix au lieu de laisser payer un tarif qui n'existe plus (358.2).
 *
 * <a id="deux-sources"></a>
 * ## Ce que `$appliesTo` distingue, et c'est la 356.4.a en deux moitiés
 *
 * - **`null`** — « *the card being played* » : la passive est imprimée sur la carte elle-même et ne
 *   vaut que pour elle. Elle s'applique **depuis la main**, où aucun balayage de Board ne va la
 *   chercher, d'où la lecture séparée de `CostResolver` `#deux-sources` ;
 * - **une `TargetRequirement`** — « *any other card or effect* » : la passive vit sur un objet du
 *   Board et décrit *quelles* cartes elle touche. Son `controller` se lit **relativement à la
 *   SOURCE** (740.1.a), et c'est ce qui permet à une SURTAXE d'être écrite par l'adversaire —
 *   `Helm of Suppression` taxe « *enemy spells* », donc les cartes de celui qui ne la contrôle pas.
 *
 * <a id="le-montant"></a>
 * ## Le montant est une composante, jamais un total
 *
 * Les remises du corpus portent toutes sur une **composante** nommée (356.4.c) — tant d'Energy,
 * tant de Power d'un domaine — et jamais sur « le coût total » (356.4.d), qui n'a aucun occupant.
 * `$energy` et `$power` sont donc deux nombres et pas un, et `$powerDomain` dit lequel des deux
 * sens la part de Power prend : `null` réduit le Power de la carte quel que soit son domaine,
 * un domaine nommé ne s'applique **que** si la carte le porte — sans quoi une remise « *un Power
 * Calm de moins* » rendrait gratuit un coût en Power Fury.
 *
 * `$minimumEnergy` est la 356.4.e : un plancher **propre à cette remise**, que la remise suivante
 * a le droit de franchir. Il est en Energy parce que c'est la seule composante que le corpus
 * plafonne ; un plancher sur une autre composante est refusé par son nom à la compilation.
 *
 * <a id="le-montant-derive"></a>
 * ## Un montant peut être une RECETTE, relue au calcul (359.3.f.4, task-140)
 *
 * « *This spell's Energy cost is reduced by the highest Might among units you control* » (`Sky
 * Splitter`) n'a aucun nombre à la compilation : `$derivedEnergy` porte la recette
 * ({@see DerivedAmount} `#la-plus-haute`) et `$energy` vaut alors zéro. Le site du Total Cost la
 * chiffre à chaque calcul et rend un modificateur **résolu** (`resolvedTo()`), donc l'arithmétique
 * de la 356.4 ne voit jamais qu'un nombre — et une unité qui meurt entre l'offre et le paiement fait
 * remonter le prix (358.2), comme toute remise relue.
 */
final readonly class CostModifier
{
    /**
     * @param CostDirection         $direction     356.3 ou 356.4
     * @param int                   $energy        la part en Energy, par occurrence (`$countedBy`)
     * @param int                   $power         la part en Power, par occurrence
     * @param string|null           $powerDomain   le domaine que cette part de Power nomme, ou
     *                                             `null` pour « le Power de la carte » (`#le-montant`)
     * @param int|null              $minimumEnergy 356.4.e — le plancher de CETTE remise, ou `null`
     * @param TargetRequirement|null $appliesTo    `null` = la carte qui le porte (`#deux-sources`)
     * @param TargetRequirement|null $countedBy    ce qu'on compte pour multiplier le montant, ou
     *                                             `null` pour « une fois »
     * @param BoardPredicate|null   $condition     ce que la passive exige de sa SOURCE (131.4)
     * @param PlayOriginRequirement|null $origin   420.1.a — la ZONE d'où la carte doit partir pour
     *                                             que la remise s'applique ({@see PlayOriginRequirement}
     *                                             `#pas-un-boardpredicate`), `null` quand la carte
     *                                             n'en dit rien
     * @param DerivedAmount|null    $derivedEnergy 359.3.f.4 — la part d'Energy DÉRIVÉE du plateau
     *                                             (`#le-montant-derive`), `null` quand elle est écrite
     */
    public function __construct(
        public CostDirection $direction,
        public int $energy,
        public int $power,
        public ?string $powerDomain = null,
        public ?int $minimumEnergy = null,
        public ?TargetRequirement $appliesTo = null,
        public ?TargetRequirement $countedBy = null,
        public ?BoardPredicate $condition = null,
        public ?PlayOriginRequirement $origin = null,
        public ?DerivedAmount $derivedEnergy = null,
        /**
         * <a id="un-compte-devenements"></a>
         * **356.4 / 420.4.b — « *I cost [1] less for each card you've played this turn* »**
         * (`Battering Ram`, task-164) : le multiplicateur est un nombre de FAITS du tour du
         * contrôleur de la source, lu au registre ({@see \App\Plugin\Riftbound\Game\Trigger\TurnLedger}
         * `#compter-un-fait`) à chaque calcul (358.2), et non une population du Board. Exclusif de
         * `$countedBy` : une remise compte UNE chose.
         */
        public ?GameEvent $countedEvent = null,
        /**
         * <a id="un-ou-l-autre"></a>
         * **356.4 — « *cost [1] or [A] less* »** (task-168) : `$energy` et `$power` sont les DEUX
         * branches d'un choix, jamais une somme ; le choix se fait au paiement
         * ({@see CardCost} `#un-ou-l-autre-en-moins`).
         */
        public bool $eitherEnergyOrPower = false,
        /**
         * <a id="qui-me-choisit"></a>
         * **355.6 / 383.4.b.3 — « *Your spells that CHOOSE ME* »** (`Irelia, Graceful`, task-168) :
         * la remise ne vaut que si la carte jouée a désigné la SOURCE à l'étape 2, lue sur l'item
         * (356.4.d : le Total Cost se calcule après les choix). Sans item — l'offre chiffre une
         * carte en main, rien n'est encore choisi —, elle ne s'applique pas.
         */
        public bool $onlyIfItChoosesTheSource = false,
        /**
         * <a id="les-couts-optionnels"></a>
         * **356.4.c / 356.4.f.1 — « *Optional additional costs you pay cost [1] or [A] less* »**
         * (`Ezreal, Prodigy`, task-168) : une remise de COMPOSANTE, appliquée à chaque coût
         * additionnel optionnel déclaré avant toute remise du total (`CostResolver`
         * `#les-couts-optionnels`). Elle ne porte jamais sur la carte qui l'imprime.
         */
        public bool $onOptionalAdditionalCosts = false,
        /**
         * <a id="un-seul-mot-clef"></a>
         * **356.4.c / 820.1.c.1 — « *friendly [Repeat] costs cost [1] less* »** (`Marai Spire`,
         * task-171) : la remise de COMPOSANTE de `#les-couts-optionnels` restreinte au coût
         * additionnel d'UN mot-clef. `null` partout ailleurs — Ezreal remise tous les coûts
         * optionnels. N'a de sens qu'avec `$onOptionalAdditionalCosts`.
         */
        public ?AdditionalCost $onlyOnAdditionalCost = null,
        /**
         * <a id="le-premier-du-tour"></a>
         * **420.4.b — « *the FIRST friendly non-token gear played each turn costs [1] less* »**
         * (`Ornn's Forge`, task-171) : la remise ne vaut que si aucune AUTRE carte que `$appliesTo`
         * admet n'a été finalisée par ce siège ce tour (le registre, `TurnLedger`), relu à chaque
         * calcul (358.2). Un sort contré a été finalisé, donc il a consommé le rang (420.4.b).
         */
        public bool $firstEachTurn = false,
        /** 185.1 — « *non-token* » : la carte jouée n'est pas un jeton (`CardInstance::$isToken`). */
        public bool $excludesTokens = false,
        /**
         * <a id="la-couverture-des-tags"></a>
         * **356.4.b / 133.8.a — « *Reduce my cost by [1] for each of the following tags among your units
         * — Bird, Cat, Dog, and Poro* »** (`Daisy!`, task-186) : `$countedBy` est la population, et
         * ce qui se compte est le nombre de tags de cette liste qu'elle porte À ELLE TOUTE, chacun une
         * fois — la lecture de `DerivedAmount` `#la-couverture-des-tags`. `[]` partout ailleurs.
         *
         * @var list<string>
         */
        public array $coveredTags = [],
        /**
         * <a id="le-cout-dune-activation"></a>
         * **206.1 / 356.4 / 400 — la remise porte sur le coût d'une CAPACITÉ ACTIVÉE** (`Piltovan Forge`,
         * `Risen Altar`, task-201) et jamais sur celui d'une carte jouée : `$appliesTo` décrit alors la
         * SOURCE de la capacité (« *friendly gear* », « *your units here* »), et seul
         * {@see CostResolver::totalForAbility()} la balaie. Réciproquement, une remise de carte jouée ne
         * touche plus aucune activation (356.4.a : « *the card being played* »).
         */
        public bool $onActivationCost = false,
        /**
         * **827.1.c.3 — « *[Empower] costs …* »** (`Risen Altar`) : la remise d'activation ne vaut que pour
         * la capacité d'`[Empower]` (827.1.c.1, sa restriction `not_empowered`). N'a de sens qu'avec
         * `$onActivationCost`.
         */
        public bool $onlyOnEmpower = false,
        /**
         * <a id="un-mot-clef-porte"></a>
         * **356.3 / 356.4 — « *cards with [Reaction]* », « *Spells with [Flow]* »** (`Mystic Vortex`,
         * `Stargazer`, task-201) : la carte jouée doit porter ce mot-clef. `[Reaction]` se lit IMPRIMÉ, ou
         * porté par la règle — une carte cachée jouée face cachée (811.6), `[Quick-Draw]` (819.1.b), `[Ambush]`
         * (822.1.b) — ({@see CostResolver} `#porter-un-mot-clef`) ; `[Flow]` se lit imprimé.
         */
        public PrintedOnlyKeyword|AlternateCostKeyword|null $carriesKeyword = null,
        /**
         * <a id="selon-ses-cibles"></a>
         * **355.9 / 356.4 / 359.3.f.4 — « *Each spell that chooses one or more units here that are friendly
         * to it* »** (`Sandswept Tomb`, task-201) : au moins une des cibles que l'item a choisies à l'étape 2
         * (355.5, lues avant le paiement, 357) répond à cette description — son `controller` relatif au
         * contrôleur de la CARTE JOUÉE (« *friendly to it* »), `atSourceLocation` au lieu de la source. Sans
         * item, rien n'est choisi : la remise ne s'applique pas (l'offre chiffre au plus cher).
         */
        public ?TargetRequirement $choosesOneOf = null,
        /**
         * <a id="la-cible-dun-rang"></a>
         * **356.4.b / 355.5 — « *if you choose a Bird, Cat, Dog, or Poro* »** (`Undying Loyalty`, task-205) : la
         * cible qu'une instruction PRÉCISE du sort a désignée à l'étape 2 répond à cette description
         * ({@see StepDesignation}). Lue sur l'item, `null` partout ailleurs.
         */
        public ?StepDesignation $designatedAtStep = null,
        /**
         * <a id="pour-chaque-joueur"></a>
         * **190.6.c / 356.4.a — « *For EACH PLAYER, the first unit or gear THEY play here on THEIR turn costs [1]
         * less* »** (`Hunters' Circle`, task-215) : la remise nomme chaque joueur, donc elle vaut pour le siège qui
         * PAIE et non pour le contrôleur du lieu — sa condition (« *on their turn* ») se lit sur lui, et
         * `$firstEachTurn` compte SES jeux à la Location de la source (`CostResolver` `#le-premier-ici`). Un lieu
         * non contrôlé la garde (190.6.b ne s'applique pas : la capacité indique un joueur).
         */
        public bool $forEachPlayer = false,
        /**
         * <a id="une-remise-offerte"></a>
         * **356.4.a / 383.3.e — « *Once each turn, while I'm at a battlefield, you MAY pay [1][A] less to play a
         * gear* »** (`Orianna, Mechanical Marvel`, task-219) : une remise que le joueur CHOISIT, jamais imposée.
         * Elle n'atteint aucun calcul par elle-même ; elle ouvre une seconde forme du geste de jeu
         * (`AdditionalCost::Discount`, provenance la source), et s'applique au Total Cost de la seule carte dont
         * l'étape 2 l'a déclarée depuis CETTE source ({@see CostResolver} `#la-remise-declaree`).
         */
        public bool $offered = false,
        /**
         * 383.3.e (task-219) — « *Once each turn* » sur une remise offerte : l'usage est noté au registre du tour
         * (`TurnLedger` `#les-capacites-utilisees`, clefé par la source et `$abilityIndex`) à la FINALISATION
         * (420.4.b), et la forme cesse d'être offerte. Sans « *once* », elle reste offerte à chaque carte.
         */
        public bool $oncePerTurn = false,
        /** 383.3.e (task-219) — le rang de la passive dans le texte de sa source, la clef du registre. */
        public ?int $abilityIndex = null,
        /**
         * <a id="une-remise-qui-se-paie"></a>
         * **204.2 / 356.2.b.1 — « *As an additional cost to play a spell, you may exhaust me and three friendly units
         * to reduce the cost of that spell by [2]* »** (`Starry-Eyed Songstress`, task-219) : une remise offerte dont
         * la déclaration se PAIE — combien d'unités amies prêtes le joueur désigne et épuise (357.2, l'arrêt de
         * l'`ActivationExhaust`), et si la source s'épuise elle-même (415.4). `0` / `false` pour une remise gratuite
         * (`Orianna`).
         */
        public int $paidByExhausting = 0,
        public bool $exhaustsItsSource = false,
    ) {
        if (($paidByExhausting > 0 || $exhaustsItsSource) && !$offered) {
            throw new \LogicException('Rule 356.2.b.1: only an offered discount is paid for as an additional cost.');
        }

        if ($oncePerTurn && (!$offered || $abilityIndex === null)) {
            throw new \LogicException('Rule 383.3.e: a once-per-turn discount is an offered discount keyed by its ability.');
        }

        if ($onlyOnEmpower && !$onActivationCost) {
            throw new \LogicException('Rule 827.1.c.3: an Empower cost discount is an activation cost discount.');
        }

        if ($coveredTags !== [] && $countedBy === null) {
            throw new \LogicException('Rule 356.4.b: a tag coverage counts the tags of a population.');
        }

        if ($onlyOnAdditionalCost !== null && !$onOptionalAdditionalCosts) {
            throw new \LogicException('Rule 356.4.c: a keyword component discount is an optional cost discount.');
        }

        if ($countedEvent !== null && $countedBy !== null) {
            throw new \LogicException('Rule 356.4: a discount counts one thing, events or objects.');
        }

        if ($derivedEnergy !== null && ($energy !== 0 || !$derivedEnergy->aggregatesHighest || $countedBy !== null)) {
            // `#le-montant-derive` — la recette EST la part d'Energy, et la seule qu'un coût lise
            // est la plus haute stat d'une population. Un compte par-dessus la multiplierait par
            // une population que la carte n'écrit pas.
            throw new \LogicException('Rule 359.3.f.4: a derived cost amount is the whole Energy part, read as a highest stat.');
        }

        if ($energy < 0 || $power < 0) {
            throw new \InvalidArgumentException('Rule 356: a cost modifier carries a magnitude, never a sign.');
        }

        if ($minimumEnergy !== null && $direction === CostDirection::Increase) {
            // Le schéma CardAst le dit dans les mêmes termes : « *a floor only makes sense for a
            // shrinking cost* ». Un plancher lu sur une surtaxe serait un champ qu'on applique à
            // l'envers, donc une carte moins chère parce qu'elle est taxée.
            throw new \LogicException('Rule 356.4.e: a minimum cost only bounds a discount.');
        }
    }

    /** 356.4.a — ce modificateur porte-t-il sur la carte qui l'imprime ? (`#deux-sources`) */
    public function isOwnCost(): bool
    {
        return $this->appliesTo === null && !$this->onOptionalAdditionalCosts && !$this->onActivationCost;
    }

    /** Rien à retrancher ni à ajouter : la compilation l'a lu, il ne pèse sur aucune composante. */
    public function isNeutral(): bool
    {
        return $this->energy === 0 && $this->power === 0 && $this->derivedEnergy === null;
    }

    /**
     * <a id="au-lieu-de"></a>
     * **356.5 / 369.1 — « *they cost [1][A] more INSTEAD* »** (`Helm of Suppression`, task-195) : ce
     * modificateur, désormais conditionné. Le « *instead* » d'un coût ne s'additionne pas (356.4) — un
     * seul des deux tarifs s'applique —, donc `CostModifierShape` `#au-lieu-de` le pose en DEUX
     * modificateurs aux conditions disjointes (la condition, et sa négation sur le tarif d'avant), relues
     * à chaque calcul comme toute condition (131.4). Un modificateur déjà conditionné est un appelant
     * qui s'est trompé : composer deux conditions n'a aucun occupant.
     */
    public function underCondition(BoardPredicate $condition): self
    {
        if ($this->condition !== null) {
            throw new \LogicException('Rule 356.5: an "instead" cost replaces an unconditioned one.');
        }

        return new self(
            $this->direction,
            $this->energy,
            $this->power,
            $this->powerDomain,
            $this->minimumEnergy,
            $this->appliesTo,
            $this->countedBy,
            $condition,
            $this->origin,
            $this->derivedEnergy,
            $this->countedEvent,
            eitherEnergyOrPower: $this->eitherEnergyOrPower,
            onlyIfItChoosesTheSource: $this->onlyIfItChoosesTheSource,
            onOptionalAdditionalCosts: $this->onOptionalAdditionalCosts,
            onlyOnAdditionalCost: $this->onlyOnAdditionalCost,
            firstEachTurn: $this->firstEachTurn,
            excludesTokens: $this->excludesTokens,
            coveredTags: $this->coveredTags,
            onActivationCost: $this->onActivationCost,
            onlyOnEmpower: $this->onlyOnEmpower,
            carriesKeyword: $this->carriesKeyword,
            choosesOneOf: $this->choosesOneOf,
            designatedAtStep: $this->designatedAtStep,
            forEachPlayer: $this->forEachPlayer,
        );
    }

    /**
     * `#le-montant-derive` — ce modificateur, sa recette chiffrée sur le plateau courant.
     */
    public function resolvedTo(int $energy): self
    {
        return new self(
            $this->direction,
            $energy,
            $this->power,
            $this->powerDomain,
            $this->minimumEnergy,
            $this->appliesTo,
            $this->countedBy,
            $this->condition,
            $this->origin,
            countedEvent: $this->countedEvent,
            eitherEnergyOrPower: $this->eitherEnergyOrPower,
            onlyIfItChoosesTheSource: $this->onlyIfItChoosesTheSource,
            onOptionalAdditionalCosts: $this->onOptionalAdditionalCosts,
            onlyOnAdditionalCost: $this->onlyOnAdditionalCost,
            firstEachTurn: $this->firstEachTurn,
            excludesTokens: $this->excludesTokens,
            coveredTags: $this->coveredTags,
            onActivationCost: $this->onActivationCost,
            onlyOnEmpower: $this->onlyOnEmpower,
            carriesKeyword: $this->carriesKeyword,
            choosesOneOf: $this->choosesOneOf,
            designatedAtStep: $this->designatedAtStep,
            forEachPlayer: $this->forEachPlayer,
        );
    }
}
