<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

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
 * ## DEUX formes, exclusives, et le corpus n'en écrit pas de troisième
 *
 * | Forme | Ce que la carte écrit | Ce que le montant vaut |
 * |---|---|---|
 * | `$stat` | « *deal damage equal to my Might* » (`Yasuo, Remorseful`) | la Might COURANTE de la **source** (359.3.f.1, 710) |
 * | `$population` × `$factor` | « *draw 1 for each of your Mighty units* » (`Kadregrin the Infernal`) | le compte de la population, multiplié par le facteur imprimé |
 *
 * **Exactement une des deux est posée**, ce que le constructeur vérifie : les deux ensemble
 * décriraient une somme que la grammaire n'écrit nulle part, aucune ne décrirait rien.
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
        /** 359.3.f.1 / 710 — la caractéristique lue sur la source, ou `null` pour un compte. */
        public ?DerivedStat $stat,
        /** Le nombre par lequel le compte est multiplié — `null` pour une stat (`#toujours-multiply`). */
        public ?int $factor,
        /** 355.9 — la population comptée, ou `null` pour une stat. */
        public ?TargetRequirement $population,
    ) {
        if (($stat === null) === ($population === null)) {
            throw new \LogicException(
                'Rule 359.3.f.4: a derived amount is either a stat read or a counted population, never both nor neither.',
            );
        }

        if (($factor === null) !== ($population === null)) {
            throw new \LogicException('Rule 359.3.f.4: a counted population carries its factor, a stat read carries none.');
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

    /** Ce que la recette demande, dans une forme qu'un journal et un test peuvent lire. */
    public function describe(): string
    {
        if ($this->stat !== null) {
            return 'stat:' . $this->stat->value . ':source';
        }

        return 'count:' . $this->factor . 'x';
    }
}
