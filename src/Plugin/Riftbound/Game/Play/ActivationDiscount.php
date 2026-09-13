<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Effect\DerivedStat;

/**
 * **356.4.a — la remise qu'une capacité activée imprime sur son propre coût**, sous les DEUX formes
 * que le corpus écrit, et qui ne se connaissent pas au même moment.
 *
 * ```
 * 356.4.a. Discounts may be applied by the card being played or by any other card or effect.
 * 402.     2. Make relevant choices.
 * 403.     3. Determine Total Cost.
 * 359.3.f.4. Some references are to information that is dependent on the game state…
 * ```
 *
 * <a id="deux-formes"></a>
 * ## Ce qui les sépare est L'ÉTAPE à laquelle le montant existe
 *
 * | Forme | Ce que la carte écrit | Quand le nombre est connu |
 * |---|---|---|
 * | `$modifier` | « *[1] less for each rune you control* », « *[3] less if …* » | à l'étape **3**, du seul plateau |
 * | `$stat` + `$boundToStep` | « *reduced by the Might of the unit you choose* » | à l'étape **3**, mais du choix de l'étape **2** |
 *
 * La seconde est le **patron du `[Deflect]` à l'envers** (809.1.c, task-52) : là un surcoût se lit
 * sur la cible désignée, ici une remise. Dans les deux cas le montant arrive à
 * {@see CostResolver}`::totalForAbility()` **déjà chiffré** — le résolveur de coût ne lit ni le
 * corpus (§7.3) ni les couches de la 476, et deux définitions de « la Might de cette unité »
 * cohabiteraient dans le même moteur si c'était lui qui la cherchait.
 *
 * <a id="exactement-une"></a>
 * **Exactement une des deux est posée**, ce que le constructeur vérifie : les deux ensemble
 * décriraient une somme qu'aucune carte n'écrit, aucune ne décrirait rien.
 *
 * <a id="le-rang-et-jamais-linstance"></a>
 * ## Le RANG voyage, jamais l'instance
 *
 * `$boundToStep` est l'adresse de la **question** (le rang de l'instruction qui désigne), jamais sa
 * réponse : la 355.15 fige le choix dans `ChainItem::$choices`, donc une compilation reste une
 * fonction pure de (`cardId`, section, rang, choix). C'est la stance de `EffectStep::$boundToStep`
 * mot pour mot.
 */
final readonly class ActivationDiscount
{
    private function __construct(
        /** 356.4.b — un montant que le seul plateau chiffre, prêt à s'appliquer. */
        public ?CostModifier $modifier,
        /** 359.3.f.4 / 710 — la caractéristique lue sur l'objet désigné, ou `null`. */
        public ?DerivedStat $stat,
        /** 355.15 — le rang de l'instruction qui désigne cet objet (`#le-rang-et-jamais-linstance`). */
        public ?int $boundToStep,
    ) {
        if (($modifier === null) === ($stat === null)) {
            throw new \LogicException(
                'Rule 356.4: an activation discount is either a resolved modifier or a stat read on a chosen object.',
            );
        }

        if (($stat === null) !== ($boundToStep === null)) {
            throw new \LogicException('Rule 355.15: a stat read on a chosen object carries the rank of its question.');
        }
    }

    /** 356.4.b — « *costs [N] less …* », le montant que le plateau chiffre. */
    public static function ofModifier(CostModifier $modifier): self
    {
        return new self($modifier, null, null);
    }

    /** 359.3.f.4 — « *reduced by the Might of the unit you choose* » (402.2 puis 403). */
    public static function ofChosenStat(DerivedStat $stat, int $boundToStep): self
    {
        return new self(null, $stat, $boundToStep);
    }

    /** Ce que la remise demande, dans une forme qu'un journal et un test peuvent lire. */
    public function describe(): string
    {
        return $this->stat === null ? 'modifier' : 'stat:' . $this->stat->value . ':step:' . $this->boundToStep;
    }
}
