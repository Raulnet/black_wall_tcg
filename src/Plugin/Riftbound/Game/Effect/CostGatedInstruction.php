<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;

/**
 * **Le « *you may pay X. If you do, Y* » d'une carte, devenu un PAS** (383.3.a.3) — la quatrième
 * nature d'instruction de ce moteur, après la Game Action (409-445), l'effet de couche (475-482)
 * et la condition (359.3.d).
 *
 * ```
 * 383.3.a.3. If "you may" or "they may" appears in any later part of the Effect of a triggered
 *            ability, it is decided on resolution.
 * 356.7.     Costs may be Energy costs, Power costs, or non-standard costs.
 * 359.3.e.6. Instructions that can't be followed because of illegal targets … are Ignored.
 * ```
 *
 * <a id="pourquoi-un-pas"></a>
 * ## Un pas et non deux, et c'est ce qui rend « décliner » réalisable
 *
 * La forme évidente aurait été deux rangs — le coût, puis ce qu'il paie — et elle rend le
 * renoncement infaisable : décliner doit **sauter ce que le coût paie**, or `resumeResolution()`
 * repart au rang **suivant** (schéma 1.15, une suspension porte UN rang et jamais un chemin).
 * Avec deux rangs, décliner au rang N reprendrait au rang N+1, c'est-à-dire exactement
 * l'instruction qu'on vient de refuser de payer.
 *
 * Le `then` vit donc **dans** le pas, comme les branches d'un {@see ConditionalInstruction}, et les
 * deux réponses tombent d'elles-mêmes : payer exécute le `then` au même rang puis continue,
 * décliner ne fait rien et continue. C'est `ConditionalInstruction` `#un-pas-et-pas-une-structure`
 * appliqué à une question dont la réponse vient d'un joueur au lieu du plateau.
 *
 * <a id="ce-que-le-then-ne-peut-pas"></a>
 * ## Ce que le `then` ne peut pas faire, et c'est la borne d'un pas NICHÉ
 *
 * Les mêmes deux que pour une branche de condition (`ConditionalInstruction` `#pas-de-cible-a-elle`),
 * pour les mêmes raisons de structure et non de règle :
 *
 * - **une cible NEUVE** (355.8) — la table des cibles est clefée par le rang du pas, et un pas
 *   niché n'en a pas ;
 * - **un choix dans une zone privée, une prédiction ou une destination** — une suspension porte UN
 *   rang, donc un arrêt niché dans un arrêt n'a pas où s'écrire.
 *
 * `choosesFromHand()`, `looksAtTheTopOfTheDeck()` et `needsTarget()` répondent donc `false` **de
 * bonne foi**, et ce sont ces refus de compilation qui les rendent vraies.
 *
 * <a id="pas-un-cout-de-carte"></a>
 * ## Ce n'est NI la 356 NI la 383.3.b, et les trois se ressemblent assez pour être confondues
 *
 * | Ce que c'est | Quand ça se paie | Ce qu'un refus de payer produit |
 * |---|---|---|
 * | le Total Cost d'une carte (356) | à l'étape 4 du Process of Play | la reprise (445.2.a → 358.5) |
 * | le coût de base d'une déclenchée (383.3.b) | à la **finalisation** (337.1) | la capacité est retirée (383.3.a.2) |
 * | **celui-ci** (383.3.a.3) | **pendant** la résolution (340.1) | **une instruction sautée** (359.3.e.6) |
 *
 * La troisième colonne est ce qui interdit de réemployer l'un des deux autres, et
 * {@see \App\Plugin\Riftbound\Game\Play\SuspensionStage} `#pourquoi-pas-optionalcost` le dit du
 * côté de l'arrêt.
 *
 * @see ActivationCosts  les trois colonnes de la 356.7, le même type que la 383.3.a
 * @see EffectExecutor   `#suspendre`, qui s'arrête dessus et exécute son `then` quand on a payé
 */
final readonly class CostGatedInstruction implements CompiledInstruction
{
    /**
     * @param ActivationCosts|null $cost ce que le contrôleur doit payer pour que le `then`
     *                                   s'exécute, ou `null` quand le coût DÉSIGNE (`#le-cout-qui-designe`)
     * @param list<EffectStep>     $then ce que le paiement débloque — jamais vide, un coût qui ne
     *                                   paierait rien étant refusé à la compilation
     * @param ExecutableEffect|null $designates 355.12 / 429 — la Game Action que ce coût fait
     *                                          accomplir sur un objet DÉSIGNÉ, ou `null` quand la
     *                                          source paie avec elle-même ou avec des ressources
     */
    public function __construct(
        public ?ActivationCosts $cost,
        public array $then,
        public ?ExecutableEffect $designates = null,
        /**
         * <a id="un-unless-est-une-porte-inversee"></a>
         * **« *Deal 6 to it UNLESS its controller has you draw 2* »** (`Shakedown`, `Hard Bargain`,
         * task-145, ⚖️ n°2 option A) — la porte INVERSÉE : la question va au contrôleur de l'objet
         * que le rang `$payerStep` a désigné, **accepter paie le prix et SAUTE l'instruction**,
         * décliner la laisse s'exécuter. `$then` porte donc ce qui est SUBI, et `$price` ce qui est
         * fait quand le payeur accepte (« *has you draw 2* », exécuté par le contrôleur de la
         * résolution). Aucun arrêt de plus : c'est l'arrêt `ResolutionCost` de la 383.3.a.3, posé
         * à un autre siège ({@see \App\Plugin\Riftbound\Game\Play\SuspendedResolution}
         * `$seatIndex`, la stance de la défausse de la 97).
         */
        public bool $punitive = false,
        /**
         * Ce que le payeur fait faire quand il accepte (`#un-unless-est-une-porte-inversee`) — des
         * instructions, là où `$cost` porte des ressources de SON pool (445.1).
         *
         * @var list<EffectStep>
         */
        public array $price = [],
        /** 355.15 — le rang dont la cible nomme le PAYEUR (« *its controller* », 189). */
        public ?int $payerStep = null,
        /**
         * 355.5 — la porte porte elle-même la cible de ce qui est subi (`Hard Bargain` : « *Counter
         * a spell unless …* » désigne son sort à l'étape 2, au rang de la porte).
         */
        public bool $declaresTarget = false,
        /**
         * <a id="un-montant-choisi"></a>
         * **204.3.a / 445.2 — « *Pay ANY AMOUNT of [A] to deal THAT MUCH damage …* »** (`Bullet
         * Time`, task-158, ⚖️ n°1 en A) : le contrôleur choisit X en résolution — une réponse
         * `rescost:amount:{source}:{X}` par X que son Rune Pool couvre en Power de n'importe quel
         * domaine (135.2.e.5) —, paie X, et chaque pas du `$then` s'exécute avec X pour montant
         * ({@see EffectStep::withResolvedAmount()}). Décliner est l'instruction NIÉE de la 445.2.
         * `$cost` est alors `null` : le prix n'est pas écrit, il est la réponse. Rien n'est stocké,
         * le `$then` s'exécute dans le geste de la réponse.
         */
        public bool $chosenAmount = false,
        /**
         * <a id="le-cout-impose"></a>
         * **383.3.b / 355.10.a (task-198) — « *banish a card from any trash TO give a unit [Assault 2]* »**
         * (`Gust Monk`) : un coût OBLIGATOIRE qui désigne. La carte est une cible de l'item (355.10.a,
         * choisie à l'étape 2) et la porte ne pose AUCUNE question : la boucle la paie en passant, et
         * le `$then` ne suit que si l'objet a payé (359.3.e.6) — l'aveu de la 383.3.b.1, lue à la
         * résolution plutôt qu'à la finalisation ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler}
         * `#le-cout-impose-qui-designe`).
         */
        public bool $mandatory = false,
        /**
         * <a id="sinon"></a>
         * **« *You may pay [A]. If you do, … Otherwise, counter it.* »** (`Rebuttal`, task-200) : ce que la
         * résolution exécute quand le contrôleur DÉCLINE la porte (383.3.a.3) — la branche que la carte
         * écrit à la place du simple retrait. Vide pour toute autre porte ; jamais sur une porte inversée
         * (`#un-unless-est-une-porte-inversee`), dont décliner exécute déjà `$then`.
         *
         * @var list<EffectStep>
         */
        public array $otherwise = [],
        /**
         * <a id="une-porte-gardee"></a>
         * **359.3.d / 383.3.a.3 (task-201) — « *if you control 4 or fewer runes, you may pay [1] to draw 1* »**
         * (`Protective Sands`) : la condition d'un `conditional` dont la SEULE branche est cette porte. Elle
         * se relit à la résolution, au rang de la porte : fausse, l'instruction est ignorée sans question
         * (une question sans issue ne se pose pas, la stance de `#le-you-may-dune-branche`) ; vraie, la porte
         * s'arrête comme les autres. `null` partout ailleurs.
         */
        public ?BoardPredicate $guard = null,
    ) {
        if ($mandatory && ($designates === null || $punitive || $chosenAmount)) {
            throw new \LogicException('Rule 383.3.b: only a designating cost is paid without a question.');
        }

        if ($punitive) {
            if ($payerStep === null || $designates !== null || ($cost === null && $price === [])) {
                throw new \LogicException(
                    'Rule 383.3.a.3: an "unless" names its payer and asks a price, and designates nothing.',
                );
            }

            return;
        }

        if ($price !== [] || $payerStep !== null || $declaresTarget) {
            throw new \LogicException('Rule 383.3.a.3: only an "unless" carries a price and a payer.');
        }

        // <a id="les-deux-colonnes-cohabitent"></a>
        // **Les deux colonnes ne sont PLUS exclusives depuis la task-126**, et c'est la 356.7 qui
        // les réunit : « *you may pay [1] and return a unit you control here to its owner's hand* »
        // (`Emperor's Dais`) paie une Energy au Rune Pool ET désigne un objet choisi à l'étape 2
        // (355.12). Ce qui reste interdit est **ni l'une ni l'autre** : une porte qui ne coûte rien
        // ne pose pas de question, et les deux réponses de la 383.3.a.3 y seraient la même.
        // `#un-montant-choisi` — le prix est la réponse elle-même, donc aucune colonne n'est écrite.
        if ($cost === null && $designates === null && !$chosenAmount) {
            throw new \LogicException(
                'Rule 383.3.a.3: a cost gate is paid with resources, by designating, or both — never neither.',
            );
        }
    }

    public function rule(): string
    {
        return '383.3.a.3';
    }

    /** `#une-porte-gardee` — cette porte, sous la condition d'une branche. */
    public function guardedBy(BoardPredicate $guard): self
    {
        if ($this->guard !== null || $this->mandatory || $this->punitive || $this->designates !== null) {
            throw new \LogicException('Rule 359.3.d: only an unguarded question on resources is guarded by a branch.');
        }

        return new self(
            $this->cost,
            $this->then,
            chosenAmount: $this->chosenAmount,
            otherwise: $this->otherwise,
            guard: $guard,
        );
    }

    /**
     * Le nom que le journal, la couverture et un refus lisent — **le mot du texte**, jamais ce que
     * le `then` fait : ce qui s'arrête ici est un coût, et deux cartes qui paient la même chose
     * pour deux effets différents ouvrent le même chantier.
     */
    public function label(): string
    {
        return 'cost_gated';
    }

    /**
     * <a id="le-cout-qui-designe"></a>
     * **355.12 — un coût qui DÉSIGNE cible au rang de cette porte** (task-117).
     *
     * ```
     * 355.12. If a spell specifies that a player may perform a Game Action on some number of Game
     *         Objects, then all choices are considered targeted and chosen independently of the
     *         decision to perform the Game Action.
     * ```
     *
     * « *You may kill a gear. If you do, buff me* » ne pose donc PAS deux arrêts imbriqués : le
     * gear est une cible de l'item, désignée à l'étape 2 avec les autres (355.5, 355.8), et ce qui
     * reste en résolution est le seul oui/non de la 383.3.a.3. C'est mot pour mot la lecture que
     * la task-83 a faite du « *you may* » NU, appliquée à la forme qui débloque un `then`.
     *
     * **Sans coût qui désigne, la réponse reste `false`** : un `cost_gated` n'est pas une
     * instruction de la 355.8, il **entoure** des instructions. Voir `#ce-que-le-then-ne-peut-pas`
     * pour ce qui rend cette réponse vraie de ses pas nichés.
     */
    public function needsTarget(): bool
    {
        return $this->designates !== null || $this->declaresTarget;
    }

    /** `false` — voir `#ce-que-le-then-ne-peut-pas` : aucun pas niché ne suspend. */
    public function choosesFromHand(): bool
    {
        return false;
    }

    /** `false` — même raison. */
    public function looksAtTheTopOfTheDeck(): bool
    {
        return false;
    }

    /**
     * `false` — la SOURCE d'une résolution paie bien un `exhaust` ou un `kill` de la 357.2, et ce
     * prédicat ne parle pas de ça : il dit qu'un nœud a le droit d'écrire `determiner: self` pour
     * désigner **ce sur quoi il agit** (827.1.b.1). Un `cost_gated` n'agit sur rien.
     */
    /**
     * <a id="ma-propre-amelioration"></a>
     * **204.3.a / 702.2.b — « *SPEND MY BUFF to [Stun] an enemy unit* »** (`Riven, Broken Blade`, task-211) :
     * la seule porte qui nomme sa propre source — l'unité dont le buff est dépensé est celle qui porte la
     * capacité (359.3.f.1, « *my* »), jamais une cible. Toute autre porte désigne ou ne nomme rien.
     */
    public function mayNameItsSource(): bool
    {
        return $this->designates === ExecutableEffect::SpendBuff && $this->mandatory;
    }

    /** `false` — le nombre qu'un `cost_gated` porte est un MONTANT DE COÛT, pas celui d'un effet. */
    public function takesAmount(): bool
    {
        return false;
    }

    public function needsAmount(): bool
    {
        return false;
    }
}
