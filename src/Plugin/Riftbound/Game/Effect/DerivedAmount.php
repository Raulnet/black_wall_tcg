<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;

/**
 * <a id="pourquoi"></a>
 * **Un montant que la carte ne CHIFFRE pas** (359.3.f.4, 476) — la RECETTE de ce qu'il faudra lire,
 * jamais le nombre.
 *
 * ```
 * 359.3.f.4. Some references are to information that is dependent on the game state at the time the
 *            instruction is being executed. e.g., "when I attack, deal damage equal to my Might to
 *            an enemy unit here." This information is checked on execution of the referencing
 *            instruction.
 * 476.       The layers are applied repeatedly until all effects operating on objects have been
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
 * ## TROIS formes, exclusives
 *
 * | Forme | Ce que la carte écrit | Ce que le montant vaut |
 * |---|---|---|
 * | `$stat` | « *deal damage equal to my Might* » (`Yasuo, Remorseful`) | la Might COURANTE de la **source** (359.3.f.1, 710) |
 * | `$population` × `$factor` | « *draw 1 for each of your Mighty units* » (`Kadregrin the Infernal`) | le compte de la population, multiplié par le facteur imprimé |
 * | `$condition` ? `$ifTrue` : `$ifFalse` | « *Deal 2. If it's attacking, deal 4 **instead***. » (`Sudden Storm`) | l'un des **deux** nombres que la carte imprime, choisi à l'exécution |
 *
 * **Exactement une des trois est posée**, ce que le constructeur vérifie : deux ensemble
 * décriraient une somme que la grammaire n'écrit nulle part, aucune ne décrirait rien.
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
 * et les arrêts de résolution (419.3) sont tous clefés par le RANG du pas. Deux pas auraient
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
 * <a id="le-referent-doit-etre-designe"></a>
 * **La stat se lit sur la SOURCE et sur rien d'autre** (359.3.f.1, « *my* ») : un `target_binding`
 * nommerait un objet désigné à un rang antérieur, ce que la table de la 355.15 rend — mais la seule
 * carte du corpus qui l'écrive (`Get Excited!`) lie une carte **défaussée**, et une défausse ne
 * consigne rien dans cette table (`RiftboundPlayCardAction::chooseDiscard()`). Le refus porte donc
 * le nom de la référence, et ce qui le débloquerait est que le geste de la 422.1.a fige son choix
 * comme la 355.15 fige une cible.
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
        /** 359.3.e.14 — le rang dont la cible est le sujet de la condition (`#le-sujet-dune-condition`). */
        public ?int $subjectStep = null,
        /** 359.3.f.1 — la condition parle de la SOURCE (`#le-sujet-dune-condition`). */
        public bool $readsSource = false,
    ) {
        $forms = ($stat !== null ? 1 : 0) + ($population !== null ? 1 : 0) + ($condition !== null ? 1 : 0);

        if ($forms !== 1) {
            throw new \LogicException(
                'Rule 359.3.f.4: a derived amount is a stat read, a counted population or a condition — exactly one.',
            );
        }

        if (($factor === null) !== ($population === null)) {
            throw new \LogicException('Rule 359.3.f.4: a counted population carries its factor, the other forms carry none.');
        }

        if ($condition === null && ($ifTrue !== null || $ifFalse !== null || $subjectStep !== null || $readsSource)) {
            throw new \LogicException('Rule 359.3.e: only a conditional amount carries its two numbers and its subject.');
        }

        if ($condition !== null && ($ifTrue === null || $ifFalse === null)) {
            throw new \LogicException('Rule 359.3.e: a conditional amount carries BOTH numbers the card prints.');
        }

        if ($subjectStep !== null && $readsSource) {
            // 359.3.e.14 / 359.3.f.1 — « *it* » et « *this* » ne désignent pas le même objet, et
            // deux sujets ne diraient pas lequel la condition interroge.
            throw new \LogicException('Rule 359.3.f.1: a condition reads a linked target OR the source, never both.');
        }
    }

    /** 359.3.f.1 / 710 — « *equal to my Might* ». */
    public static function ofSourceStat(DerivedStat $stat): self
    {
        return new self($stat, null, null);
    }

    /** 355.9 — « *for each …* », multiplié par ce que la carte imprime. */
    public static function ofCount(int $factor, TargetRequirement $population): self
    {
        return new self(null, $factor, $population);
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

    /** Ce que la recette demande, dans une forme qu'un journal et un test peuvent lire. */
    public function describe(): string
    {
        if ($this->stat !== null) {
            return 'stat:' . $this->stat->value . ':source';
        }

        if ($this->condition !== null) {
            return 'conditional:' . $this->condition->label() . ':' . $this->ifTrue . '/' . $this->ifFalse;
        }

        return 'count:' . $this->factor . 'x';
    }
}
