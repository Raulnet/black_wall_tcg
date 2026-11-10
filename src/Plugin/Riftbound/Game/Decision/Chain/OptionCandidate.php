<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluationTerm;
use App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature;
use App\Plugin\Riftbound\Game\Decision\Scoring\StateReading;

/**
 * **Une option telle que la politique de la chaîne la lit** — cadrage E3, bloc E (« *par option : son groupe, les
 * termes de son état d'arrivée (joué sur une copie, ADR 0103), son vecteur de coût* »), et le vecteur de l'étage 4.
 *
 * <a id="porte"></a>
 * ## Il porte, il ne calcule pas
 *
 * L'arbitre (`ChainViewFactory`, E3/3.6) joue l'option sur une copie, lit les termes de l'état d'arrivée, son vecteur
 * de coût et son vecteur de features ; ce type les **porte** et refuse ce qui sortirait d'un vocabulaire. Aucune
 * lecture, aucune comparaison ici : la comparaison est `LineComparator` (2.16), lue par la politique (2.18).
 *
 * <a id="arrivee"></a>
 * ## Les termes d'arrivée, clefés comme l'évaluateur les rend
 *
 * `arrival` est clefé par le nom d'un {@see EvaluationTerm}, suivi s'il y a lieu de son qualificatif
 * ({@see EvaluationTerm::SUFFIX_SEPARATOR}, `EvaluationTerm.php#suffixes` : `battlefield_might:0`). Une clef dont le
 * nom n'est pas un terme du vocabulaire se refuse — elle nommerait une lecture que `StateEvaluator` (2.10) ne rend
 * pas. Le qualificatif n'est pas vérifié : il n'est pas un vocabulaire de `EvaluationTerm`.
 *
 * <a id="etage-4"></a>
 * ## Le vecteur de l'étage 4 — deux vocabulaires, et seulement eux
 *
 * `features` est le vecteur que `LinearFeatureScorer` lit à l'étage 4 (§7.3, « *conservé tel quel* ») : les clefs
 * d'{@see ActionFeature} (l'objet de l'action) et de {@see StateReading} (l'état d'arrivée, `BattlefieldReadings::flat()`
 * compris). Une clef hors de ces deux vocabulaires se refuse : aucun poids de `heuristic_weights` ne la lirait, et
 * le score la tairait en silence. Une feature absente reste absente (`ActionFeature.php#absente`).
 */
final readonly class OptionCandidate
{
    /**
     * @param array<string, Term>  $arrival  `#arrivee`
     * @param array<string, float> $features `#etage-4`
     *
     * @throws \InvalidArgumentException une clef d'arrivée hors de `EvaluationTerm`, une feature hors vocabulaire
     */
    public function __construct(
        public Option $option,
        public array $arrival,
        public LineCostVector $cost,
        public array $features,
    ) {
        self::assertTerms($arrival, 'arrival');
        $known = array_merge(
            array_map(static fn (ActionFeature $feature): string => $feature->value, ActionFeature::cases()),
            array_map(static fn (StateReading $reading): string => $reading->value, StateReading::cases()),
        );
        $unknown = array_diff(array_keys($features), $known);
        if ([] !== $unknown) {
            throw new \InvalidArgumentException(sprintf(
                'A stage-4 feature is an ActionFeature or a StateReading: %s is neither.',
                implode(', ', $unknown),
            ));
        }
    }

    /** L'identifiant du groupe de l'option, celui que `DecisionSpace` indexe. */
    public function id(): string
    {
        return $this->option->group->id();
    }

    /**
     * `#arrivee` — chaque clef nomme un {@see EvaluationTerm}, suivi s'il y a lieu de son qualificatif. Partagé avec
     * {@see ChainView} pour les termes de l'état courant.
     *
     * @param array<mixed> $terms
     *
     * @throws \InvalidArgumentException une clef hors vocabulaire, une valeur qui n'est pas un `Term`
     */
    public static function assertTerms(array $terms, string $where): void
    {
        foreach ($terms as $key => $term) {
            $name = current(explode(EvaluationTerm::SUFFIX_SEPARATOR, (string) $key));
            if (null === EvaluationTerm::tryFrom($name)) {
                throw new \InvalidArgumentException(sprintf(
                    'An %s term is keyed by an EvaluationTerm, with its qualifier if any: "%s" is not one.',
                    $where,
                    $key,
                ));
            }
            if (!$term instanceof Term) {
                throw new \InvalidArgumentException(sprintf('The %s term "%s" is not a Term.', $where, $key));
            }
        }
    }
}
