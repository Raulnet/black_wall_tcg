<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **Le niveau auquel une option regroupe des actions** — guideline §7.2 et `docs/etude/fiches/07-bilan.md` Q26 :
 * « *trois niveaux, le troisième lit l'index général* ». Un vocabulaire fermé, que {@see OptionGroup} porte avec sa
 * clef ; le regroupement lui-même est `OptionGrouper` (E3/2.12), jamais ce type.
 *
 * <a id="niveaux"></a>
 * ## Les trois niveaux de Q26, leur reste, et `pass`
 *
 * | Valeur | Ce que la clef nomme | D'où elle vient |
 * |---|---|---|
 * | `mechanical_equivalence` | la carte imprimée, les runes payées, la cible | (1) runes, cibles identiques, ordre indifférent |
 * | `play_step` | le Play et son étape | (2) l'index du deck |
 * | `classification` | la famille, la cadence, le côté | (3) l'index général |
 * | `unclassified` | la carte seule | ce que (3) ne sait pas ranger : compté, jamais écarté |
 * | `pass` | rien | 305 — finir la phase, la seule action qui ne désigne aucune carte |
 *
 * **`unclassified` est distinct de `classification`**, et c'est la réponse de Q26 : un groupe « non classé » n'est pas
 * une famille parmi d'autres, il est ce que la classification avoue ne pas savoir — il pose le marqueur de contexte
 * non anticipé (E5).
 *
 * <a id="pass"></a>
 * **`pass` est un niveau à part** parce que la fiche 2.12 en fait « *une option à part* » : il n'a ni carte, ni étape,
 * ni classification, donc aucun des quatre autres niveaux ne saurait porter sa clef sans en inventer une. L'écrire ici
 * plutôt qu'en 2.12 évite de rouvrir ce vocabulaire au premier service qui le lit.
 */
enum GroupingLevel: string
{
    /** Q26 (1) — même carte imprimée, mêmes runes payées, même cible (ou même absence de cible). */
    case MechanicalEquivalence = 'mechanical_equivalence';

    /** Q26 (2) — une action qui sert l'étape d'un Play : deux étapes, deux options. */
    case PlayStep = 'play_step';

    /** Q26 (3) — hors Play, la famille d'effet, la cadence et le côté de l'index général. */
    case Classification = 'classification';

    /** Q26 (3), son reste — une carte que l'index général ne classe pas : un groupe par carte, compté. */
    case Unclassified = 'unclassified';

    /** 305 — passer, la seule action sans carte. */
    case Pass = 'pass';
}
