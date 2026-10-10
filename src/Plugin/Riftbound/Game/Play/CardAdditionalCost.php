<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;

/**
 * **356.2 — le coût additionnel que la CARTE écrit, et ce que le payer déclenche** (task-143).
 *
 * ```
 * 355.1.a.   This includes the choice of whether or not to pay an Optional Additional Cost.
 * 356.2.a.1. Some Additional Costs specified by Passive Abilities on the card being played … are
 *            Mandatory, and must be paid to complete playing the card. They use the phrase "as an
 *            additional cost" and don't include the word "may."
 * 356.2.b.1. Some Optional Costs … are Non-Mandatory, and must be paid only if the player made the
 *            choice to pay them in step 2.
 * 356.4.f.   Discounts can reduce additional costs, including to 0.
 * 356.4.f.1. An optional additional cost was "paid" if the player made the decision to pay it. It
 *            doesn't matter how much the player actually paid.
 * 357.2.     In addition, pay any non-standard Cost summed in step 3 in any order.
 * ```
 *
 * <a id="deux-moities"></a>
 * ## Il a DEUX moitiés, et les deux peuvent bloquer
 *
 * Ce qu'il faut **payer** (356.2) et ce que payer **déclenche** (356.4.f.1, « *If you do, …* »).
 * `AdditionalCostShape` `#ce-quon-nomme` nomme les deux dans l'ordre du Process of Play, et ce type
 * les porte dans le même ordre : {@see self::$costs} est ce qu'on paie, les trois autres champs
 * sont ce que payer produit.
 *
 * <a id="pourquoi-activationcosts"></a>
 * ## Ce qu'on paie est un `ActivationCosts`, et ce n'est pas un raccourci
 *
 * La 356.7 et la 357.2 décrivent **le même vocabulaire de coût** qu'une capacité activée (404.1.a) :
 * des ressources que le Rune Pool couvre, de l'XP (730.2), une défausse (423), et des composantes
 * que la source paie avec elle-même. Ce que la carte ajoute n'est pas une sorte de coût de plus,
 * c'est un **moment** — l'étape 2 d'un Play au lieu d'une activation. Un second type de coût aurait
 * fait deux arithmétiques à tenir d'accord, et deux `paidWith` à servir au navigateur.
 *
 * <a id="le-mandatory-ne-se-declare-pas"></a>
 * ## `optional: false` ne passe JAMAIS par une déclaration
 *
 * La 356.2.a.1 dit « *must be paid to complete playing the card* » : il n'y a rien à choisir, donc
 * rien à inscrire sur l'item (355.15) et rien à offrir en seconde forme. Il entre dans le Total Cost
 * **dès l'offre**, et une carte dont la composante n'est pas payable n'est simplement pas offerte —
 * la 417.3 lue pour une carte, la stance de la 403.3.
 *
 * <a id="la-consequence-dun-permanent"></a>
 * ## « *If you do, draw 1* » s'exécute quand le PERMANENT résout (task-156, `Clockwork Keeper`)
 *
 * ```
 * 359.2.b. Execute all rules text on the card, from top to bottom.
 * 356.4.f.1. … Clockwork Keeper … "As you play me, you may pay [C] as an additional cost. If you
 *            do, draw 1." … They will draw a card, even though the optional additional cost was
 *            reduced to 0.
 * ```
 *
 * La conséquence d'un coût additionnel n'est pas une capacité déclenchée : c'est une ligne du texte
 * de la carte, exécutée quand l'item résout (359.2.b) — pour une unité, dès sa finalisation (337.2).
 * Elle voyage donc COMPILÉE avec le coût, et `PlayCard::complete()` l'exécute après l'entrée sur le
 * Board, **seulement** quand ce coût lui arrive — déclaré, ou obligatoire. **Seul un permanent la
 * porte** : la grammaire range celle d'un sort dans l'effet du sort lui-même, gardée par
 * « *paid_additional_cost* » (`PlayCostAbilityParser`), et `complete()` lève sur l'autre cas.
 */
final readonly class CardAdditionalCost
{
    /**
     * @param bool            $optional      356.2.b.1 — `false` pour un coût de la 356.2.a.1, qui ne
     *                                       se déclare pas (`#le-mandatory-ne-se-declare-pas`)
     * @param ActivationCosts $costs         356.7 / 357.2 — ce qu'il faut payer (`#pourquoi-activationcosts`)
     * @param CardCost|null   $reduction     356.4.f — la remise que payer déclenche, appliquée au
     *                                       site unique du Total Cost et bornée par la 356.6
     * @param bool            $waivesBaseCost 356.1.b — « *ignore this spell's cost* » : la composante
     *                                       de base tombe à zéro EN TÊTE de la chaîne
     * @param CompiledEffect|null $consequence 356.4.f.1 / 359.2.b — « *If you do, draw 1* » : payer
     *                                       ajoute une instruction, exécutée quand le PERMANENT résout
     *                                       (`#la-consequence-dun-permanent`)
     */
    public function __construct(
        public bool $optional,
        public ActivationCosts $costs,
        public ?CardCost $reduction = null,
        public bool $waivesBaseCost = false,
        public ?CompiledEffect $consequence = null,
        /**
         * **356.4.f — la remise vaut PAR OBJET tué** (« *for each killed this way* », task-156,
         * `Commander Ledros`) : le site du Total Cost la multiplie par le compte que l'item porte
         * ({@see \App\Plugin\Riftbound\Game\Chain\ChainItem} `#tues-pour-payer`). `false` : une fois.
         */
        public bool $reducesPerKill = false,
        /**
         * **356.4.f — la remise vaut PAR BUFF dépensé** (« *for each buff you spend* », task-160,
         * `Kraken Hunter`) : le jumeau de `$reducesPerKill`, multiplié par le compte des buffs que
         * l'item a dépensés pour payer ({@see \App\Plugin\Riftbound\Game\Chain\ChainItem}
         * `#buffs-depenses-pour-payer`). Les deux ne sont jamais vrais ensemble : un coût « *any
         * number* » est la seule part de son coût.
         */
        public bool $reducesPerSpentBuff = false,
        /**
         * <a id="entrer-pret"></a>
         * **369.3 / 805.6 — « *If you do, I enter ready* »** (task-183, `Crescent Guardian`) : un
         * Replacement Effect sur la façon dont l'unité ENTRE, armé par la décision de payer — la forme
         * d'`[Accelerate]` écrite par la carte. Ce n'est pas une instruction de plus : un « *ready* »
         * exécuté après l'entrée ferait entrer épuisé puis redresser (416), ce que la 805.6 exclut.
         */
        public bool $entersReady = false,
        /**
         * <a id="sous-condition"></a>
         * **356.2.b.1 — « *IF you've played a spell this turn, you may pay …* »** (task-183) : la
         * condition sous laquelle la passive (363) OFFRE ce coût, relue au moment de l'offre. `null` :
         * toujours offert.
         */
        public ?BoardPredicate $condition = null,
        /**
         * <a id="le-cout-de-lobjet-tue"></a>
         * **356.4.b / 206 — « *If you do, I cost [1] less for each Energy IT costs and [Order] less for
         * each Power it costs* »** (task-185, `Atakhan`) : la remise vaut `$reduction` PAR point du coût
         * IMPRIMÉ de l'objet que ce coût a tué (206 : un effet qui lit un coût lit l'imprimé) — l'Energy
         * pour la composante Energy, le Power pour la composante Power. L'objet est celui que l'item a
         * inscrit au moment de sa mort ({@see \App\Plugin\Riftbound\Game\Chain\ChainItem}
         * `#tues-pour-payer`). Sans item — l'offre chiffre une carte en main —, personne n'est mort : la
         * forme déclarée se chiffre au prix de la forme nue, moins que la carte.
         */
        public bool $reducesByKilledCost = false,
        /**
         * <a id="vers-le-lieu-du-tue"></a>
         * **355.2.b / 822.3.a — « *You may play me to its battlefield (even if you don't have other units
         * there)* »** (task-185, `Stalking Wolf`) : une permission de Location que la carte écrit, dont la
         * case est celle que l'objet TUÉ par ce coût occupait (`ChainItem` `#le-lieu-du-tue`). Elle est
         * lue À LA FINALISATION, là où la 822.3 retire la case qu'`[Ambush]` ne donne plus : la 822.3.a
         * dit que d'autres permissions la gardent valide. L'offre ne l'ÉTEND pas — la case est déjà
         * offerte par Ambush tant que l'objet désigné y est (822.1.b) ; une carte qui porterait cette
         * permission sans Ambush serait offerte moins que son texte, jamais plus.
         */
        public bool $permitsTheKilledLocation = false,
        /**
         * <a id="un-montant-choisi"></a>
         * **204.2 — « *As an additional cost to play this, pay ANY AMOUNT of Power* »** (task-220, `Chronobreak`) : le
         * coût est OBLIGATOIRE mais son montant est un choix de l'étape 2, donc `$costs` n'en porte rien — la forme
         * nue vaut X = 0, et chaque X ≥ 1 est une forme que l'offre énumère et chiffre
         * ({@see AdditionalCost} `#un-montant-choisi`).
         */
        public bool $chosenAmount = false,
    ) {
    }

    /**
     * **357.2 — le nombre de désignations que ce coût demande**, zéro quand il se paie sans rien
     * demander. C'est le `remaining` de l'arrêt que {@see PlayCard::openActivationCost()} ouvre.
     */
    public function questionCount(): int
    {
        return $this->costs->questionCount();
    }
}
