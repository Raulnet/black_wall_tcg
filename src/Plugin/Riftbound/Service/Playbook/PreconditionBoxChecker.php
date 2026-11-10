<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Precondition;

/**
 * **Une précondition contre des cases d'information** (task E2/2.5) — guideline §5.3 : les préconditions sont
 * « *validées à la compilation contre les cases d'information (un usage qui lirait une information cachée est refusé
 * à la compilation)* », et la règle 3 de `docs/etude/variables.md` donne à chaque variable la case qui la rend
 * lisible. Le compilateur (task 2.8) appelle ce service pour chaque précondition ; il n'évalue rien (E3).
 *
 * Pur et sans état : aucune dépendance, le verdict ne dépend que de la case requise par la variable
 * (`PreconditionVariable::box()`, task 1.6) et de l'ensemble coché.
 *
 * <a id="ordre"></a>
 * ## L'ordre des questions
 *
 * 1. aucune case requise → lisible, case `null` ;
 * 2. la case requise est `full_state` → `never_readable`, **même si l'ensemble la coche** (un ensemble d'analyse le
 *    peut) : un Play se joue, et l'état complet n'existe que pour l'analyse (règle 2 du catalogue) ;
 * 3. la case est cochée → lisible, avec elle ; sinon → `hidden_at_level`, avec elle.
 *
 * <a id="etat-e2"></a>
 * ## Ce que le vocabulaire en fait aujourd'hui
 *
 * Les observées ne requièrent aucune case (`PreconditionVariable.php#cases`) ; deux dérivées de E3, `flexibility` et
 * `rebuild_delay`, requièrent `own_hand` (`PreconditionVariable.php#derivees`, ADR 0171) : `hidden_at_level` est
 * atteint par elles sous des cases qui ne cochent pas la main, jamais au niveau 1. Aucune variable ne requiert
 * encore une case du niveau 2 ni `full_state` : ces deux décisions se testent par {@see self::checkBox()}.
 */
final readonly class PreconditionBoxChecker
{
    public function check(Precondition $precondition, InformationBoxes $boxes): BoxCheck
    {
        return $this->checkBox($precondition->variable->box(), $boxes);
    }

    /** La décision de {@see self::check()} sur la case requise elle-même (`#ordre`). */
    public function checkBox(?InformationBox $required, InformationBoxes $boxes): BoxCheck
    {
        if (null === $required) {
            return BoxCheck::readable(null);
        }
        if (InformationBox::FullState === $required) {
            return BoxCheck::refused(BoxRefusal::NeverReadable, $required);
        }

        return $boxes->has($required)
            ? BoxCheck::readable($required)
            : BoxCheck::refused(BoxRefusal::HiddenAtLevel, $required);
    }
}
