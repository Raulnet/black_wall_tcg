<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Layers\AdditionalCostKeyword;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\PrintedOnlyKeyword;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Trigger\EventFact;

/**
 * <a id="pourquoi"></a>
 * **Un montant que la carte ne CHIFFRE pas** (359.3.f.4, 478) — la RECETTE de ce qu'il faudra lire,
 * jamais le nombre.
 *
 * ```
 * 359.3.f.4. Some references are to information that is dependent on the game state at the time the
 *            instruction is being executed. e.g., "when I attack, deal damage equal to my Might to
 *            an enemy unit here." This information is checked on execution of the referencing
 *            instruction.
 * 478.       The layers are applied repeatedly until all effects operating on objects have been
 *            applied once and no changes have been processed.
 * 710.       Units on the board are evaluated according to their CURRENT Might.
 * ```
 *
 * <a id="rien-nest-stocke"></a>
 * ## Elle est RECOMPILÉE et ne monte aucun schéma
 *
 * `EffectStep::$amount` reste un `?int` — l'imprimé, quand la carte en écrit un — et cette recette
 * vit à côté, produite par {@see \App\Plugin\Riftbound\Service\GameSetup\DerivedAmountShape} à
 * chaque compilation. Une compilation reste une fonction pure de (`cardId`, section, rang, choix
 * figés), la stance des schémas 1.31, 1.34 et 1.37 : aucun snapshot ne porte un nombre que le
 * plateau redonne, et **la 359.3.f.4 dit précisément qu'il ne faut pas le figer** — un montant
 * calculé à la pose serait celui d'un plateau qui a changé depuis.
 *
 * <a id="deux-formes"></a>
 * ## TROIS formes, exclusives — et une QUATRIÈME qui est la première lue ailleurs
 *
 * | Forme | Ce que la carte écrit | Ce que le montant vaut |
 * |---|---|---|
 * | `$stat` | « *deal damage equal to my Might* » (`Yasuo, Remorseful`) | la Might COURANTE de la **source** (359.3.f.1, 710) |
 * | `$stat` + `$subjectStep` | « *It deals damage equal to **its** Might* » (`Last Breath`) | la Might COURANTE de l'objet qu'un pas ANTÉRIEUR a désigné (`#la-might-de-celui-qui-frappe`) |
 * | `$population` × `$factor` | « *draw 1 for each of your Mighty units* » (`Kadregrin the Infernal`) | le compte de la population, multiplié par le facteur imprimé |
 * | `$condition` ? `$ifTrue` : `$ifFalse` | « *Deal 2. If it's attacking, deal 4 **instead***. » (`Sudden Storm`) | l'un des **deux** nombres que la carte imprime, choisi à l'exécution |
 *
 * **Exactement une des trois est posée**, ce que le constructeur vérifie : deux ensemble
 * décriraient une somme que la grammaire n'écrit nulle part, aucune ne décrirait rien.
 *
 * <a id="la-might-de-lobjet-modifie"></a>
 * ## `$readsModifiedObject` — le DOUBLE (433), et ce n'est pas une quatrième forme
 *
 * ```
 * 433.1.   Doubling is the act of increasing a numeric attribute by an amount equal to that
 *          attribute's current value.
 * 433.1.a. This creates an effect that modulates that attribute by that specific amount for the
 *          duration specified by the Game Effect that instructed the player to perform this action.
 * ```
 *
 * « *Double my Might this turn* » est un `+X [M] this turn` dont X est la Might **de l'objet
 * qu'on modifie**. C'est la MÊME lecture que `$stat` — la Might courante, par
 * {@see \App\Plugin\Riftbound\Game\Layers\UnitMight} — sur un AUTRE référent, donc un drapeau
 * à côté de `$stat` et non une forme de plus : les deux se lisent par le même résolveur et la
 * garde d'exclusivité n'a rien à arbitrer.
 *
 * **Ce qu'il change est le MOMENT, et il est écrit par la règle** : les trois formes ci-dessus se
 * lisent UNE fois par pas (359.3.f.4, `EffectExecutor` `#lu-une-fois`), celle-ci se lit **par
 * cible** — la 433.1 dit « *that attribute's current value* », donc un `each` doublerait chaque
 * unité de SA Might. C'est exactement l'instant du snapshot de la 479.4.b, et c'est là qu'elle est
 * lue (`EffectExecutor` `#snapshot`) : `perform()` la laisse passer sans la résoudre, parce
 * qu'aucune cible n'est encore connue à ce moment-là.
 *
 * **« *that specific amount* » est tenu par le snapshot et par rien d'autre** : ce qui est posé est
 * un entier sur {@see \App\Plugin\Riftbound\Game\Layers\ActiveEffect}, donc une unité
 * renforcée ensuite garde son +X au lieu de le voir regrandir. Un `ActiveEffect` « ×2 » relu à
 * chaque calcul aurait dit l'inverse de la règle **et** relancé le point fixe de la 478 sur
 * lui-même (⚖️ n°1 de la task-119, option A).
 *
 * <a id="le-instead-nest-pas-un-replacement"></a>
 * ## La troisième est un « *instead* » de la CARTE, jamais un Replacement de la 370
 *
 * ```
 * 359.3.e.   (une instruction se résout dans l'ordre du texte)
 * 359.3.f.4. Information referenced by an instruction is checked on execution of the referencing
 *            instruction.
 * 370.1.c.   (un Replacement intercepte un ÉVÉNEMENT avant qu'il ait lieu)
 * ```
 *
 * Un Replacement de la 370 s'écrit « *would … instead* » et demande un point d'interception : il
 * n'a aucun producteur dans ce moteur et reste refusé par son nom (`static:would_instead`). Le
 * « *instead* » que cette forme porte est celui d'une carte qui **remplace son propre nombre** —
 * la grammaire l'écrit en `conditional: {replacesPrevious: true}` juste après l'instruction
 * concernée, et le compilateur **fusionne les deux en UN pas** ({@see
 * \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler} `#replaces-previous`).
 *
 * **Un seul rang, et c'est structurel** : la table des cibles (355.15), celle des modes (355.3)
 * et les arrêts de résolution (420.3) sont tous clefés par le RANG du pas. Deux pas auraient
 * dédoublé la cible du « *it* » et fait désigner deux fois ce que la carte désigne une fois.
 *
 * <a id="le-sujet-dune-condition"></a>
 * ## Le sujet d'une condition voyage comme une cible : un RANG, ou la source
 *
 * `$subjectStep` porte le rang du pas dont la cible est ce dont la condition parle (359.3.e.14,
 * « *If **it**'s [Empowered]* ») ; `$readsSource` dit qu'elle parle de la SOURCE (359.3.f.1, « *If
 * **THIS** is [Empowered]* »). C'est le vocabulaire d'{@see
 * \App\Plugin\Riftbound\Game\Effect\EffectStep} `#deux-cibles` repris tel quel, et pour la
 * même raison : une compilation est une fonction pure d'un `cardId`, une instance est un fait de
 * partie. Les deux sont **exclusifs**, et une condition qui ne parle d'aucun objet (« *if you
 * control 7 or more runes* », « *if it's your Beginning Phase* ») n'en pose aucun.
 *
 * <a id="toujours-multiply"></a>
 * **L'opération est TOUJOURS `multiply`**, et c'est mesuré : les 15 nœuds `binary` du corpus
 * écrivent tous `{op: multiply, left: constant, right: count}`. `add` et le reste sont refusés par
 * leur nom plutôt que prévus — un `add` demanderait deux montants dérivés dans une même recette,
 * c'est-à-dire une seconde forme dont aucune carte n'a besoin.
 *
 * <a id="la-might-de-celui-qui-frappe"></a>
 * ## La stat se lit sur CELUI QUI FRAPPE, et la 359.3.f.1 nomme les deux référents
 *
 * ```
 * 359.3.f.1. Some information used by abilities is referenced from the source of those abilities,
 *            or from one or more targets of a spell or ability. This can usually be recognized by
 *            the presence of words like "here," "my," or "its."
 * 418.       Deal — Spells, Units, Abilities, and other game effects may Deal Damage to units.
 * ```
 *
 * La règle met « *my* » et « *its* » dans la MÊME phrase et leur donne **deux** référents
 * possibles : la source de la capacité, ou **une cible** du sort. « *Deal damage equal to **my**
 * Might* » (`Yasuo, Remorseful`) lit la première ; « *It deals damage equal to **its** Might* »
 * (`Last Breath`) lit la seconde — et ce qui dit laquelle est **qui inflige les dégâts**, c'est-à-dire
 * le champ `source` du nœud (418, task-121).
 *
 * **`$subjectStep` porte donc le RANG et jamais l'instance**, la stance d'`EffectStep`
 * `#deux-cibles` : une compilation est une fonction pure d'un `cardId`, une instance est un fait de
 * partie. Un `null` dit « la source de la capacité », qui est le défaut de la 359.3.f.1.
 *
 * <a id="la-plus-haute"></a>
 * ## La plus HAUTE Might d'une population — la forme qu'un COÛT lit, et lui seul (task-140)
 *
 * « *This spell's Energy cost is reduced by the highest Might among units you control* » (`Sky
 * Splitter`) lit une STAT **et** une POPULATION : la Might courante (142.4.b) de chaque membre, dont
 * on garde la plus haute. C'est la seule forme qui porte les deux champs à la fois, et
 * `$aggregatesHighest` le dit plutôt que de laisser un lecteur déduire une forme de leur présence
 * conjointe. Une population vide rend **zéro** — il n'y a aucune Might à retenir, et la remise ne
 * s'applique pas.
 *
 * **Son unique lecteur est le site du Total Cost** ({@see \App\Plugin\Riftbound\Game\Play\CostResolver}
 * `#la-plus-haute-might`), hors du point fixe de la 478 : un coût se calcule à l'annonce (356),
 * jamais pendant qu'une couche se résout, donc lire la Might courante n'y relance rien — le régime
 * de la remise que la 106 lit sur une CIBLE. `EffectExecutor` la **refuse** en levant : aucun pas
 * de résolution ne la porte, et `DerivedAmountShape` refuse l'agrégation par son nom
 * (`stat_ref:aggregation`).
 *
 * <a id="lu-une-fois-pour-un-duel"></a>
 * **Un DUEL lit les deux Might AVANT le premier coup, et rien n'a été écrit pour ça.** « *They deal
 * damage equal to their Mights to each other* » (`Challenge`) est **deux** instructions au même rang
 * de cibles (⚖️ n°1 de la task-121, option A) : A frappe B, puis B frappe A. Les deux Might sont
 * pourtant celles d'avant le duel, et c'est une conséquence de deux règles plutôt qu'un mécanisme —
 * la 418.1.b **MARQUE** les dégâts sans toucher à la Might (710), et la 321 interdit un Cleanup
 * pendant une résolution, donc B est encore sur le Board avec sa Might entière quand il riposte.
 * Pré-lire les deux nombres aurait figé ce que la 359.3.f.4 fait justement vérifier « *on execution
 * of the referencing instruction* ».
 *
 * **La carte DÉFAUSSÉE est lue depuis la task-144** : le geste de la 423.1.a fige son choix comme
 * la 355.15 fige une cible (`RiftboundPlayCardAction` `#la-defausse-est-figee`), et la 359.3.e.13
 * autorise à relire au Trash le coût qu'elle imprimait ({@see DerivedStat::EnergyCost}).
 */
final readonly class DerivedAmount
{
    private function __construct(
        /** 359.3.f.1 / 710 — la caractéristique lue sur la source, ou `null` pour les deux autres formes. */
        public ?DerivedStat $stat,
        /** Le nombre par lequel le compte est multiplié — `null` hors de la forme comptée (`#toujours-multiply`). */
        public ?int $factor,
        /** 355.9 — la population comptée, ou `null` hors de la forme comptée. */
        public ?TargetRequirement $population,
        /** 359.3.e — la condition qui choisit entre les deux nombres imprimés (`#le-instead-nest-pas-un-replacement`). */
        public ?BoardPredicate $condition = null,
        /** Le nombre que la carte écrit APRÈS le « *instead* », lu quand la condition tient. */
        public ?int $ifTrue = null,
        /** Le nombre que la carte imprime d'abord, lu quand elle ne tient pas. */
        public ?int $ifFalse = null,
        /**
         * 359.3.e.14 / 359.3.f.1 — le rang dont la cible est ce dont cette recette parle : le sujet
         * d'une CONDITION (`#le-sujet-dune-condition`), ou l'objet dont on lit la STAT
         * (`#la-might-de-celui-qui-frappe`). `null` renvoie à la source de la capacité.
         */
        public ?int $subjectStep = null,
        /** 359.3.f.1 — la condition parle de la SOURCE (`#le-sujet-dune-condition`). */
        public bool $readsSource = false,
        /** 433.1 — la stat se lit sur l'objet MODIFIÉ et non sur la source (`#la-might-de-lobjet-modifie`). */
        public bool $readsModifiedObject = false,
        /** 356.4.a — la plus HAUTE stat d'une population, lue au site du coût (`#la-plus-haute`). */
        public bool $aggregatesHighest = false,
        /** 194 — une ressource du CONTRÔLEUR, lue sur le joueur et jamais sur un objet (`#une-ressource-du-joueur`). */
        public ?PlayerStat $playerStat = null,
        /**
         * <a id="le-lot-revele"></a>
         * **425 / 811.5 — la taille du LOT qu'un pas antérieur a révélé**, quand le compte porte sur
         * lui et non sur le Board (`Teemo, Strategist`, « *for each card with [Hidden]* », task-150,
         * ⚖️ n°3 option A — le ⚖️ n°2 de la task-141). Le lot est le PRÉFIXE du Main Deck relu à
         * l'exécution ({@see PoolCandidates::lookedAt()}) : rien n'est stocké, la stance de
         * `#choisir-dans-un-lot-regarde`.
         */
        public ?int $lotSize = null,
        /** 811.5 — le mot-clef IMPRIMÉ que le compte d'un lot exige (`#le-lot-revele`). */
        public ?PrintedOnlyKeyword $lotKeyword = null,
        /**
         * <a id="la-valeur-dun-mot-clef"></a>
         * **807.1.b.2 / 807.2 / 809.2 — la VALEUR d'un mot-clef de la SOURCE** (« *deal damage equal
         * to my [Assault]* », `Lucian, Gunslinger`, task-164) : la somme de toutes ses instances,
         * imprimées et accordées, lue à l'exécution (359.3.f.4). Écrite pour X — `[Assault]`,
         * `[Shield]`, `[Deflect]` — sans cas particulier : les seules familles que la règle SOMME. 831.2 (task-223) — et
         * `[Disarm]`, le premier déclenché sommé : le « *-X* » de sa capacité synthétisée est lu ici, sur la source.
         */
        public MightKeyword|AdditionalCostKeyword|TriggeredKeyword|null $keywordValue = null,
        /**
         * <a id="le-nombre-du-fait"></a>
         * **467.2.c.4 / 383 — un NOMBRE porté par le fait qui a fait partir la capacité** (« *you may
         * deal THAT MUCH to an enemy unit* », `Sivir, Ambitious`, task-170) : l'excédent que
         * l'assignation a NOTÉ sur le Conquer (`CombatProcess` `#lexcedent-du-siege`), relu sur la
         * charge utile qui descend avec le pas (`EffectExecutor` `#la-charge-utile-descend`). Un fait
         * qui ne le porte pas ne rend rien (359.3.f.2.a) : l'instruction est ignorée.
         */
        public ?EventFact $fact = null,
        /**
         * <a id="la-couverture-des-tags"></a>
         * 355.9 / 150.2 (task-180) — « *for each of the following tags among your units — Bird, Cat,
         * Dog, and Poro* » (`Friendship`) : posée sur la forme COMPTÉE, elle change ce qui se compte —
         * non plus les membres de la population, mais les tags de cette liste que, À EUX TOUS, ils
         * portent (0 à N). `[]` partout ailleurs.
         *
         * @var list<string>
         */
        public array $coveredTags = [],
        /**
         * <a id="les-tues-dun-rang"></a>
         * **359.3.e.14 / 388.1 / 142.4.b — « *for each unit THIS KILLS* »** (`Alpha Strike`, task-186) : le
         * rang dont les désignées sont comptées quand leurs dégâts marqués sont létaux, relu à
         * l'exécution (`EffectExecutor` `#les-tues-dun-rang`). `null` partout ailleurs.
         */
        public ?int $killedAtStep = null,
        /**
         * <a id="lobjet-du-fait"></a>
         * **206 / 383.4.a — la stat se lit sur l'objet du FAIT déclencheur** (task-211, `Piltovan Guidebot`) :
         * « *equal to THAT CARD'S Energy cost* », la carte que « *When you play a card* » a jouée. Le coût lu
         * est l'IMPRIMÉ (206), relu à l'exécution sur l'instance que l'identité de l'item porte
         * ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor} `#lu-une-fois`). Exclusif de tout autre
         * sujet : le fait nomme UN objet, et c'est lui.
         */
        public bool $readsEventObject = false,
        /**
         * <a id="la-note-de-lobjet-montre"></a>
         * **832.1.d / 832.1.d.1 — la stat se lit sur la NOTE de l'objet MONTRÉ** (task-224, schéma 1.102) :
         * « *deal damage equal to THAT UNIT'S Might* » (`Primordial Roar`), « *[Predict] equal to ITS Power cost* »
         * (`The Empyrean`). Le rang de l'instance de `[Show Off]` (832.2.a) ; la stat est lue sur la note que la
         * charge utile porte (`EventFact::ShownOff`), jamais sur l'objet — « *Any later changes to the shown off
         * objects will not be considered* ». Une note absente ne rend rien : l'instruction est ignorée (359.3.e.6).
         */
        public ?int $shownOffRank = null,
    ) {
        if ($coveredTags !== [] && $population === null) {
            throw new \LogicException('Rule 355.9: a tag coverage is counted over a population.');
        }

        if (($lotSize === null) !== ($lotKeyword === null)) {
            throw new \LogicException('Rule 425: a counted lot names its size and the keyword it counts, together.');
        }

        if ($aggregatesHighest) {
            if ($stat === null || $population === null || $factor !== null || $condition !== null
                || $subjectStep !== null || $readsSource || $readsModifiedObject
            ) {
                throw new \LogicException('Rule 356.4.a: the highest stat reads a stat over a population, and nothing else.');
            }

            return;
        }

        $forms = ($stat !== null ? 1 : 0) + ($population !== null ? 1 : 0) + ($condition !== null ? 1 : 0)
            + ($playerStat !== null ? 1 : 0) + ($lotSize !== null ? 1 : 0) + ($keywordValue !== null ? 1 : 0)
            + ($fact !== null ? 1 : 0) + ($killedAtStep !== null ? 1 : 0);

        if ($forms !== 1) {
            throw new \LogicException(
                'Rule 359.3.f.4: a derived amount is a stat read, a counted population, a condition or a player stat — exactly one.',
            );
        }

        $counted = $population !== null || $lotSize !== null || $killedAtStep !== null;

        // 442.1.c.1 (task-200) — une valeur sans couche (`PlayerStat`) PEUT porter un facteur imprimé.
        if (($counted && $factor === null) || (!$counted && $playerStat === null && $factor !== null)) {
            throw new \LogicException('Rule 359.3.f.4: a counted population carries its factor, the other forms carry none.');
        }

        if ($condition === null && ($ifTrue !== null || $ifFalse !== null || $readsSource)) {
            throw new \LogicException('Rule 359.3.e: only a conditional amount carries its two numbers and its subject.');
        }

        if ($population !== null && $subjectStep !== null) {
            // 355.9 — un compte décrit une POPULATION que le Board balaie ; il n'interroge aucun
            // objet désigné, donc un rang posé là ne serait lu par personne.
            throw new \LogicException('Rule 355.9: a counted population reads no designated object.');
        }

        if ($keywordValue !== null && ($readsSource || $readsEventObject
            || ($subjectStep !== null && $readsModifiedObject))
        ) {
            // 359.3.f.1 — « *my [Assault]* » : la source ; 433.1 (task-211) — ou l'objet DOUBLÉ
            // (`#la-valeur-doublee`) ; 355.15 (task-214) — ou l'objet qu'un pas a désigné
            // (`#la-valeur-dune-liaison`), et rien d'autre n'a d'occupant.
            throw new \LogicException('Rule 807.1.b.2: a keyword value is read on the source of the ability.');
        }

        if ($shownOffRank !== null && ($stat === null || $subjectStep !== null || $readsSource || $readsModifiedObject || $readsEventObject)) {
            throw new \LogicException('Rule 832.1.d.1: a shown off object is read for a stat, and it is the only subject.');
        }

        if ($readsEventObject && ($stat === null || $subjectStep !== null || $readsSource || $readsModifiedObject)) {
            throw new \LogicException('Rule 383.4.a: the event object is read for a stat, and it is the only subject.');
        }

        if ($playerStat !== null && ($subjectStep !== null || $readsSource || $readsModifiedObject)) {
            // 740.1.a — « *your points* » : le joueur lu est le CONTRÔLEUR, jamais un objet désigné.
            throw new \LogicException('Rule 194: a player stat is read on the controller, never on an object.');
        }

        if ($condition !== null && ($ifTrue === null || $ifFalse === null)) {
            throw new \LogicException('Rule 359.3.e: a conditional amount carries BOTH numbers the card prints.');
        }

        if ($readsModifiedObject && $stat === null && $keywordValue === null) {
            // 433.1 — « *that attribute's current value* » : le drapeau n'a de sens que sur la
            // forme qui LIT une caractéristique, et le poser ailleurs ne désignerait rien.
            throw new \LogicException('Rule 433.1: only a stat read can be read on the modified object.');
        }

        if ($readsModifiedObject && ($subjectStep !== null || $readsSource)) {
            throw new \LogicException('Rule 433.1: the doubled attribute is read on the modified object alone.');
        }

        if ($subjectStep !== null && $readsSource) {
            // 359.3.e.14 / 359.3.f.1 — « *it* » et « *this* » ne désignent pas le même objet, et
            // deux sujets ne diraient pas lequel la condition interroge.
            throw new \LogicException('Rule 359.3.f.1: a condition reads a linked target OR the source, never both.');
        }
    }

    /** `#la-note-de-lobjet-montre` — la stat NOTÉE de l'objet que l'instance `$rank` de `[Show Off]` a montré. */
    public static function ofShownOffStat(int $rank, DerivedStat $stat): self
    {
        return new self($stat, null, null, shownOffRank: $rank);
    }

    /** `#le-nombre-du-fait` — « *that much* », le nombre que le fait déclencheur a noté. */
    public static function ofEventFact(EventFact $fact): self
    {
        return new self(null, null, null, fact: $fact);
    }

    /** 359.3.f.1 / 710 — « *equal to my Might* ». */
    public static function ofSourceStat(DerivedStat $stat): self
    {
        return new self($stat, null, null);
    }

    /**
     * **359.3.f.1 / 418 — « *It deals damage equal to **its** Might* »** : la Might COURANTE de
     * l'objet qu'un pas ANTÉRIEUR a désigné, c'est-à-dire de CELUI QUI FRAPPE
     * (`#la-might-de-celui-qui-frappe`).
     *
     * @param int $step le rang du pas dont la cible est cet objet (355.15)
     */
    public static function ofBoundStat(int $step, DerivedStat $stat): self
    {
        return new self($stat, null, null, subjectStep: $step);
    }

    /**
     * 433.1 — « *Double my Might* » : la Might COURANTE de l'objet que l'effet modifie
     * (`#la-might-de-lobjet-modifie`).
     */
    public static function ofModifiedStat(DerivedStat $stat): self
    {
        return new self($stat, null, null, readsModifiedObject: true);
    }

    /**
     * 356.4.a — « *reduced by the highest Might among units you control* » (`#la-plus-haute`).
     */
    public static function ofHighestStat(DerivedStat $stat, TargetRequirement $population): self
    {
        return new self($stat, null, $population, aggregatesHighest: true);
    }

    /**
     * <a id="une-ressource-du-joueur"></a>
     * **194 / 740.1.a — « *My Might is increased by your points* »** (`Draven, Showboat`) : une
     * ressource du CONTRÔLEUR de la source, la cinquième forme ({@see PlayerStat}).
     *
     * Elle se lit comme `[Level N]` lit l'XP (824.1.b) — sur le joueur, jamais sur un objet —, donc
     * une PASSIVE peut la porter sans relancer le point fixe de la 478 : ce n'est pas une Might.
     */
    public static function ofPlayerStat(PlayerStat $stat, ?int $factor = null): self
    {
        // 442.1.c.1 (task-200) — « *+2 [M] for EACH time* » : le facteur imprimé, `null` (un) sinon.
        return new self(null, $factor, null, playerStat: $stat);
    }

    /**
     * <a id="la-valeur-doublee"></a>
     * **433.1 / 814.2 — « *double the [Shield] of a unit you control here this turn* »** (`K'Sante, Dauntless`,
     * task-211) : la valeur SOMMÉE du mot-clef de l'objet MODIFIÉ, lue par cible au moment d'appliquer
     * (`#la-might-de-lobjet-modifie`) et posée comme un mot-clef accordé de ce montant (433.1.a).
     */
    public static function ofModifiedKeywordValue(MightKeyword|AdditionalCostKeyword $keyword): self
    {
        return new self(null, null, null, readsModifiedObject: true, keywordValue: $keyword);
    }

    /** `#lobjet-du-fait` — « *equal to that card's Energy cost* », sur l'objet du fait déclencheur. */
    public static function ofEventObjectStat(DerivedStat $stat): self
    {
        return new self($stat, null, null, readsEventObject: true);
    }

    /** 807.1.b.2 / 807.2 — « *equal to my [Assault]* » (`#la-valeur-dun-mot-clef`). */
    public static function ofKeywordValue(MightKeyword|AdditionalCostKeyword|TriggeredKeyword $keyword): self
    {
        return new self(null, null, null, keywordValue: $keyword);
    }

    /**
     * <a id="la-valeur-dune-liaison"></a>
     * **814.1.b.2 / 814.2 / 355.15 — « *deal damage equal to ITS [Shield]* »** (`Ntofo Strikes`, task-214) : la
     * valeur SOMMÉE du mot-clef de l'objet qu'un pas antérieur a désigné, relue à l'exécution — l'accord du pas
     * précédent compris. Un désigné qui a quitté le Board ne rend rien, et l'instruction est ignorée.
     *
     * @param int $step le rang du pas dont la cible est cet objet
     */
    public static function ofBoundKeywordValue(int $step, MightKeyword|AdditionalCostKeyword $keyword): self
    {
        return new self(null, null, null, subjectStep: $step, keywordValue: $keyword);
    }

    /** 355.9 — « *for each …* », multiplié par ce que la carte imprime. */
    public static function ofCount(int $factor, TargetRequirement $population): self
    {
        return new self(null, $factor, $population);
    }

    /**
     * `#la-couverture-des-tags` — les tags de `$tags` que la population porte à elle toute.
     *
     * @param non-empty-list<string> $tags
     */
    public static function ofTagCoverage(int $factor, array $tags, TargetRequirement $population): self
    {
        return new self(null, $factor, $population, coveredTags: $tags);
    }

    /** `#les-tues-dun-rang` — « *for each unit this kills, do this* », multiplié par ce que la carte imprime. */
    public static function ofKilledAt(int $factor, int $step): self
    {
        return new self(null, $factor, null, killedAtStep: $step);
    }

    /** 425 / 811.5 — « *for each card with [Hidden]* » parmi les N cartes révélées (`#le-lot-revele`). */
    public static function ofRevealedCount(int $factor, int $lotSize, PrintedOnlyKeyword $keyword): self
    {
        if ($lotSize < 1) {
            throw new \LogicException('Rule 425: a revealed lot holds at least one card.');
        }

        return new self(null, $factor, null, lotSize: $lotSize, lotKeyword: $keyword);
    }

    /**
     * 359.3.e — « *Deal 2. If …, deal 4 instead.* » : les DEUX nombres de la carte, et ce qui
     * choisit entre eux (`#le-instead-nest-pas-un-replacement`).
     */
    public static function ofCondition(
        BoardPredicate $condition,
        int $ifTrue,
        int $ifFalse,
        ?int $subjectStep = null,
        bool $readsSource = false,
    ): self {
        return new self(null, null, null, $condition, $ifTrue, $ifFalse, $subjectStep, $readsSource);
    }

    /**
     * 359.3.e.14 — cette recette interroge-t-elle l'objet qu'un pas ANTÉRIEUR a visé ?
     *
     * Son seul lecteur est {@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor}
     * `#le-montant-derive`, qui en tire **quand** lire : une condition qui parle d'une cible se lit
     * par cible quand l'instruction en décrit N (355.10.d), une fois par pas sinon.
     */
    public function readsItsSubject(): bool
    {
        return $this->subjectStep !== null;
    }

    /**
     * <a id="par-membre"></a>
     * **355.10.d — ce montant se lit-il une fois par MEMBRE d'un ensemble ?**
     *
     * Seule la forme CONDITIONNELLE le fait : sa question porte sur l'objet qu'elle affecte
     * (359.3.e.14, « *If **it**'s Empowered* »), donc le nombre peut différer d'un membre à l'autre.
     * Une STAT liée nomme au contraire **un** objet — celui qui frappe (418) —, qui n'est pas un
     * membre de l'ensemble visé : la lire par membre poserait la question sur la mauvaise carte.
     *
     * Les deux portent pourtant `$subjectStep`, et c'est juste : le champ dit *de quel objet on
     * parle*, jamais *combien de fois on le demande*.
     */
    public function readsEachAffectedObject(): bool
    {
        return $this->condition !== null && $this->subjectStep !== null;
    }

    /**
     * **820.2.a — la même recette, dont le rang cité est décalé d'une exécution**
     * ({@see EffectStep} `#les-rangs-dune-seconde-execution`).
     *
     * Elle rend `$this` quand rien n'est cité : une recette qui lit la source de la capacité, un
     * compte ou une condition sans sujet ne nomme aucun rang, donc il n'y a rien à décaler.
     */
    public function withShiftedSubject(int $by): self
    {
        if ($by === 0 || $this->subjectStep === null) {
            return $this;
        }

        return new self(
            $this->stat,
            $this->factor,
            $this->population,
            $this->condition,
            $this->ifTrue,
            $this->ifFalse,
            $this->subjectStep + $by,
            $this->readsSource,
            $this->readsModifiedObject,
            $this->aggregatesHighest,
            $this->playerStat,
            $this->lotSize,
            $this->lotKeyword,
            $this->keywordValue,
            $this->fact,
            $this->coveredTags,
            $this->killedAtStep === null ? null : $this->killedAtStep + $by,
            $this->readsEventObject,
            $this->shownOffRank,
        );
    }

    /** Ce que la recette demande, dans une forme qu'un journal et un test peuvent lire. */
    public function describe(): string
    {
        if ($this->aggregatesHighest && $this->stat !== null) {
            return 'highest:' . $this->stat->value;
        }

        if ($this->stat !== null) {
            if ($this->subjectStep !== null) {
                // 418 — la Might de CELUI QUI FRAPPE, nommé par le rang qui l'a désigné.
                return 'stat:' . $this->stat->value . ':bound:' . $this->subjectStep;
            }

            if ($this->readsEventObject) {
                return 'stat:' . $this->stat->value . ':event_object';
            }

            if ($this->shownOffRank !== null) {
                return 'stat:' . $this->stat->value . ':shown_off:' . $this->shownOffRank;
            }

            return 'stat:' . $this->stat->value . ':' . ($this->readsModifiedObject ? 'modified' : 'source');
        }

        if ($this->playerStat !== null) {
            return 'player:' . $this->playerStat->value;
        }

        if ($this->fact !== null) {
            return 'fact:' . $this->fact->value;
        }

        if ($this->keywordValue !== null) {
            return 'keyword_value:' . $this->keywordValue->value . match (true) {
                $this->readsModifiedObject => ':modified',
                $this->subjectStep !== null => ':bound:' . $this->subjectStep,
                default => '',
            };
        }

        if ($this->condition !== null) {
            return 'conditional:' . $this->condition->label() . ':' . $this->ifTrue . '/' . $this->ifFalse;
        }

        if ($this->lotSize !== null) {
            return 'count:lot:' . $this->lotSize . ':' . $this->factor . 'x';
        }

        if ($this->killedAtStep !== null) {
            return 'killed:' . $this->killedAtStep . ':' . $this->factor . 'x';
        }

        if ($this->coveredTags !== []) {
            return 'tag_coverage:' . implode(',', $this->coveredTags) . ':' . $this->factor . 'x';
        }

        return 'count:' . $this->factor . 'x';
    }
}
