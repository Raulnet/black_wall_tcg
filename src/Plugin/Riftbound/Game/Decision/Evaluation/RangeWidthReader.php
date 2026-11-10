<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Game\Decision\Belief\Knowledge;
use App\Plugin\Riftbound\Game\Decision\Belief\PlanHypothesis;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;

/**
 * **La largeur de plage** (task E3/2.9) — guideline §6.2 : « *Largeur de plage et dégât au plan : dérivés de la
 * Connaissance* » ; `06-4-6` §4, point 3 : « *un indicateur dérivé (étroite / large)* ». Elle se lit sur les
 * hypothèses de plans adverses de la {@see Knowledge} ({@see Knowledge::opponentPlans()}), et sur rien d'autre.
 *
 * Pur et sans dépendance : il n'importe rien de `Game\` hors de `Game\Decision\`, et le Core de `Core\Evaluation\`.
 *
 * <a id="l-evidence"></a>
 * ## Ce qu'est l'évidence d'une hypothèse, en E1
 *
 * {@see PlanHypothesis} porte deux choses : `evidence`, une liste de clefs du plugin (ce qui soutient l'hypothèse), et
 * `plausibility`, un `Term` dont l'échelle n'est pas encore écrite (`PlanHypothesis.php#plausibilite`). La
 * construction couple les deux : une plausibilité mesurée sans évidence est refusée. E1 ne connaît donc que **deux
 * états** d'une hypothèse, et ce lecteur n'en invente aucun troisième :
 *
 * - **soutenue** : sa liste `evidence` n'est pas vide ;
 * - **non soutenue** : sa liste est vide — sa plausibilité est alors `unavailable (no_evidence)`.
 *
 * L'état « **écartée** » de `06-4-3` §8 (une classe de plausibilité sous la frontière `ε`) n'existe pas encore : ni
 * l'échelle de plausibilité ni `ε` ne sont écrits (E5). Une hypothèse non soutenue est le seul « autre » que la
 * règle peut compter, et c'est celui qu'elle compte.
 *
 * <a id="la-regle"></a>
 * ## La règle, en mots, sur ces deux états
 *
 * - **étroite** (`narrow`) : **une seule** hypothèse est soutenue, et **au moins une autre** ne l'est pas ;
 * - **large** (`wide`) : **plusieurs** hypothèses sont soutenues, ou **aucune** n'est non soutenue (toutes le sont).
 *
 * Aucun littéral : « une seule » est « la première soutenue est aussi la dernière » (les clefs extrêmes de la liste
 * des soutenues sont égales), « au moins une autre » est « moins de soutenues que d'hypothèses ». Les deux classes
 * sont des chaînes, jamais des nombres comparés.
 *
 * <a id="les-aveux"></a>
 * ## Les aveux, dans l'ordre
 *
 * 1. la case `opponent_decklist` n'est pas cochée → `unavailable (opponent_decklist_not_checked)`. **Ce n'est pas
 *    que les hypothèses se fondent sur la liste** : en E1 elles sont là quel que soit le niveau, derrière aucune case
 *    (`Knowledge.php#plans`), et `BeliefService` pose toujours les trois familles non soutenues. C'est que le cadrage
 *    E3 (⚖️ E3-6) met le **terme** derrière la case : l'évidence qui soutiendra une hypothèse (E5) se lira contre la
 *    liste adverse, et une largeur rendue sans elle se lirait comme une plage que le siège a les moyens de juger ;
 * 2. aucune hypothèse n'est soutenue → `unavailable (no_evidence)` ({@see PlanHypothesis::NO_EVIDENCE}). Jamais
 *    « étroite » : trois noms sans preuve ne disent rien de la plage, et c'est l'état de toute partie en E1.
 *
 * <a id="les-compagnons"></a>
 * ## Les compagnons, publiés quel que soit l'aveu
 *
 * Ce qui a été lu est publié, même quand le terme avoue — les hypothèses ne sont derrière aucune case :
 *
 * - `range_width:hypotheses:{famille}` : la plausibilité de l'hypothèse, **recopiée** sous ce nom (sa valeur, son
 *   échelle, son statut, sa raison) — c'est la seule « classe » qu'E1 lui donne ; en E1, `unavailable (no_evidence)` ;
 * - `range_width:supported` (`scale` `count`) : le nombre d'hypothèses soutenues, toujours mesuré.
 *
 * Ce que le lecteur ne lit pas, nommé : le **signe** d'une évidence (renforce / affaiblit, `06-4-6` §4, point 2) et
 * l'état « écartée » — E5, le modèle adverse ; le **dégât au plan**, l'autre dérivé de la Connaissance (E5).
 */
final class RangeWidthReader
{
    public const NARROW = 'narrow';
    public const WIDE = 'wide';

    /** Le suffixe des compagnons par hypothèse, suivi du nom de la famille. */
    public const HYPOTHESES = 'hypotheses';

    /** Le suffixe du compte des hypothèses soutenues. */
    public const SUPPORTED = 'supported';

    public const SUPPORTED_SCALE = 'count';

    public const OPPONENT_DECKLIST_NOT_CHECKED = 'opponent_decklist_not_checked';

    /** @return array<string, Term> `range_width`, `range_width:supported` et un `range_width:hypotheses:{famille}` */
    public function read(Knowledge $knowledge): array
    {
        $plans = $knowledge->opponentPlans();
        $supported = array_values(array_filter($plans, static fn (PlanHypothesis $h): bool => [] !== $h->evidence));

        return [
            EvaluationTerm::RangeWidth->value => self::width($knowledge, $supported, $plans),
            self::name(self::SUPPORTED) => Term::measured(
                self::name(self::SUPPORTED),
                \count($supported),
                self::SUPPORTED_SCALE,
            ),
            ...self::hypotheses($plans),
        ];
    }

    /**
     * `#les-aveux` puis `#la-regle`.
     *
     * @param list<PlanHypothesis> $supported
     * @param list<PlanHypothesis> $plans
     */
    private static function width(Knowledge $knowledge, array $supported, array $plans): Term
    {
        $name = EvaluationTerm::RangeWidth->value;
        if (!$knowledge->has(InformationBox::OpponentDecklist)) {
            return Term::unavailable($name, self::OPPONENT_DECKLIST_NOT_CHECKED);
        }
        if ([] === $supported) {
            return Term::unavailable($name, PlanHypothesis::NO_EVIDENCE);
        }
        $onlyOne = array_key_first($supported) === array_key_last($supported);
        $anotherUnsupported = \count($supported) < \count($plans);

        return Term::measured(
            $name,
            $onlyOne && $anotherUnsupported ? self::NARROW : self::WIDE,
            EvaluationTerm::RangeWidth->scale(),
        );
    }

    /**
     * `#les-compagnons` — la plausibilité de chaque hypothèse, recopiée sous `range_width:hypotheses:{famille}`.
     *
     * @param list<PlanHypothesis> $plans
     *
     * @return array<string, Term>
     */
    private static function hypotheses(array $plans): array
    {
        $terms = [];
        foreach ($plans as $hypothesis) {
            $name = self::name(self::HYPOTHESES . EvaluationTerm::SUFFIX_SEPARATOR . $hypothesis->family->value);
            $plausibility = $hypothesis->plausibility;
            $terms[$name] = null === $plausibility->reason
                ? Term::measured($name, $plausibility->value, (string) $plausibility->scale)
                : Term::unavailable($name, $plausibility->reason);
        }

        return $terms;
    }

    private static function name(string $suffix): string
    {
        return EvaluationTerm::RangeWidth->value . EvaluationTerm::SUFFIX_SEPARATOR . $suffix;
    }
}
