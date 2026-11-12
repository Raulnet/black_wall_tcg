<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Game\Decision\Evaluation\IncomparablePertinenceScale;
use App\Plugin\Riftbound\Game\Decision\Evaluation\Theta;

/**
 * **Le seul filtre de la chaîne : `D(S)` depuis les pertinences et `θ`** (task E3/2.14) — guideline §7.2 :
 * « *`D(S)` = les options dont la valeur atteint `θ`* » ; `07-5-1` §8 : un seul filtre, au seul endroit où un seuil
 * intervient. Pur : des options (E3/2.12), leurs pertinences (E3/2.11) et `θ` (E3/1.9, depuis le Playbook, jamais
 * depuis le code — RFT-IA-006) entrent, un {@see DecisionSpace} sort.
 *
 * <a id="regle"></a>
 * ## La règle
 *
 * - `θ` **mesuré** : une option est retenue si sa pertinence est `measured` sur l'échelle de `θ` et que son niveau
 *   est **au moins** celui de `θ` ; une pertinence `unavailable` est **retenue** — on n'écarte pas une option sur une
 *   ignorance — et {@see DecisionSpace::unrated()} la marque ;
 * - `θ` **en aveu** (les 34 Playbooks, ⚖️ E3-2) : `D(S) = A(S)`, rien n'est comparé, `thetaApplied()` est `false` et
 *   la trace recopie la raison de l'aveu. Aucune valeur de repli.
 *
 * L'ordre de `retained` est celui de `$options` (`Option.php#ordre`).
 *
 * <a id="refus"></a>
 * ## Ce qui se refuse
 *
 * - une pertinence mesurée sur une **autre échelle** que `θ` ({@see IncomparablePertinenceScale}) : deux échelles ne
 *   se comparent pas, et la convertir serait une normalisation (§6.4) ;
 * - une pertinence mesurée qui n'est pas un **entier** : un niveau l'est toujours ;
 * - une pertinence `refused` : une pertinence est mesurée ou inconnue, la 2.11 n'en refuse aucune ;
 * - une option sans pertinence, ou une pertinence d'une option non offerte : c'est {@see DecisionSpace} qui le
 *   refuse (`DecisionSpace.php#invariants`), une seule fois, au même endroit.
 */
final class DecisionSpaceBuilder
{
    /**
     * @param list<Option>        $options    `A(S)` regroupé, dans l'ordre de l'offre
     * @param array<string, Term> $pertinence le niveau de chaque option, clefé par {@see OptionGroup::id()}
     * @param array<string, int>  $excluded   ce que `A(S)` ne porte pas (`DecisionSpace#ecartees`), recopié
     *
     * @throws IncomparablePertinenceScale une pertinence sur une autre échelle que `θ`
     * @throws \InvalidArgumentException  `#refus`
     */
    public function build(array $options, array $pertinence, Theta $theta, array $excluded = []): DecisionSpace
    {
        if (!$theta->isAvailable()) {
            return new DecisionSpace($options, $options, $theta, $pertinence, $excluded);
        }
        $retained = [];
        foreach ($options as $option) {
            $level = $pertinence[$option->group->id()] ?? null;
            if (null !== $level && self::reaches($level, $theta)) {
                $retained[] = $option;
            }
        }

        return new DecisionSpace($options, $retained, $theta, $pertinence, $excluded);
    }

    /** `#regle` — inconnue, une pertinence atteint `θ` ; mesurée, si son niveau est au moins celui de `θ`. */
    private static function reaches(Term $level, Theta $theta): bool
    {
        if (TermStatus::Unavailable === $level->status) {
            return true;
        }
        if (TermStatus::Refused === $level->status) {
            throw new \InvalidArgumentException(sprintf(
                'Pertinence "%s" is refused (%s): a pertinence is measured or unavailable, never refused.',
                $level->name,
                (string) $level->reason,
            ));
        }
        if ($level->scale !== $theta->scale()) {
            throw IncomparablePertinenceScale::between($level->name, (string) $level->scale, (string) $theta->scale());
        }
        if (!\is_int($level->value)) {
            throw new \InvalidArgumentException(sprintf(
                'Pertinence "%s" is %s: a level is an integer of scale "%s".',
                $level->name,
                var_export($level->value, true),
                (string) $theta->scale(),
            ));
        }

        return $level->value >= $theta->level();
    }
}
