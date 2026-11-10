<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationSection;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;

/**
 * **Le retard de reconstruction adverse** (task E3/2.6) — guideline §6.2 : « *le plus petit nombre de tours tel que
 * les runes adverses disponibles couvrent le coût payé pour la puissance retirée ; classes 0 / 1 / 2 et plus ; un
 * maximum connu, tout étant public* » (`07-bilan`, Q27).
 *
 * Pur et sans dépendance : les identifiants de **carte imprimée** des permanents adverses qu'une ligne retire (donnés
 * par l'arbitre depuis l'état d'arrivée, 3.6 ; vides pour l'état courant), {@see PublicFacts}, la section
 * `classification` de l'index général et les termes déjà rendus par {@see ExpectedIncomeReader}. Il n'importe rien de
 * `Game\` hors de `Game\Decision\`, et d'`Ast\` que `Ast\Index\Classification\`.
 *
 * <a id="le-calcul"></a>
 * ## Le calcul, en mots
 *
 * - **le coût payé** `C` = la somme des `energy` des cartes retirées, lues dans la classification (recopiées de
 *   `CardRiftbound`, jamais recalculées). **Seule l'Energy compte** : en Duel, l'Energy est le coût en runes qu'un
 *   tour regagne (164.2 : une rune exhaustée donne 1 Energy) ; le Power est une contrainte de **domaine** payée en
 *   recyclant une rune (164.2.b), pas une quantité de plus à reconstruire au rythme du revenu — son effet sur le
 *   revenu futur (`R' = R − P + 2`) n'est pas un retard sur le coût, et n'est pas compté ici ;
 * - **les runes prêtes** `P` = les runes adverses prêtes maintenant (`SeatPublicFacts::readyRunes()`, 416.2) ;
 * - **le revenu** `R` = `expected_income:opponent` (2 + ramp visible, task 2.3) ;
 * - **le retard** `t` = le plus petit `t ≥ 0` tel que `P + t × R ≥ C`.
 *
 * <a id="les-classes"></a>
 * ## Les classes, comparaisons à des grandeurs lues
 *
 * Aucun littéral : `0` est « `P ≥ C` » (les runes prêtes couvrent le coût, aucun tour), `1` est « `P + R ≥ C` » (le
 * premier revenu suffit), `2_plus` le reste. Les noms des classes sont des chaînes, jamais des nombres comparés.
 *
 * <a id="le-maximum"></a>
 * ## Le maximum connu, publié
 *
 * `rebuild_delay:max` = `⌈C / R⌉` tours (`scale` `turns`) : le retard depuis aucune rune prête, au revenu public.
 * Tout étant public, c'est un **retard maximal connu** — du ramp caché ne peut que le réduire (Q27). `t` ne le dépasse
 * jamais (`P ≥ 0`), donc `2_plus` n'est jamais un nombre inventé au-delà. Avec un revenu nul, aucun nombre de tours
 * ne couvre un coût : `2_plus` si `P < C`, et le maximum est `unavailable (no_income)` — pas une division par zéro.
 *
 * <a id="les-refus"></a>
 * ## Les aveux, dans l'ordre
 *
 * 1. rien n'est retiré → `0`, maximum `0` tour (le coût vide) — quel que soit l'état des runes ;
 * 2. une carte absente de la classification, ou sans `energy` → `unavailable (cost_unknown)` ;
 * 3. l'état des runes adverses non servi (`readyRunes()` `null`) → `unavailable (rune_state_not_served)` ;
 * 4. `expected_income:opponent` absent, non mesuré, non entier ou négatif → `unavailable (income_unavailable)`.
 *
 * Les deux termes portent le même aveu. Ce que le lecteur ne lit pas, nommé : la **plage** adverse et le ramp restant
 * dans sa decklist (qui diraient si le retard peut être réduit — E5), le retard d'une **étape de ligne** (variante
 * écartée en v1), la **Might** à remplacer (le coût payé est la seule donnée publique certaine).
 */
final class RebuildDelayReader
{
    public const CLASS_NONE = '0';
    public const CLASS_ONE_TURN = '1';
    public const CLASS_TWO_PLUS = '2_plus';

    /** Le suffixe du terme compagnon, le maximum connu. */
    public const MAX = 'max';

    /** L'échelle du maximum. */
    public const MAX_SCALE = 'turns';

    public const COST_UNKNOWN = 'cost_unknown';
    public const RUNE_STATE_NOT_SERVED = 'rune_state_not_served';
    public const INCOME_UNAVAILABLE = 'income_unavailable';
    public const NO_INCOME = 'no_income';

    /**
     * `rebuild_delay` et `rebuild_delay:max` pour le siège `$opponent`, si `$removedCardIds` quittaient son plateau.
     *
     * @param list<string>        $removedCardIds les identifiants de carte imprimée retirés
     * @param array<string, Term> $terms          les termes du siège qui lit, dont `expected_income:opponent`
     *
     * @return array<string, Term>
     */
    public function read(
        array $removedCardIds,
        PublicFacts $facts,
        int $opponent,
        ClassificationSection $classification,
        array $terms,
    ): array {
        $cost = self::cost($removedCardIds, $classification);
        if ([] === $removedCardIds) {
            return self::pair(self::CLASS_NONE, Term::measured(self::maxName(), $cost, self::MAX_SCALE));
        }
        if (null === $cost) {
            return self::avowal(self::COST_UNKNOWN);
        }
        $ready = $facts->seat($opponent)->readyRunes();
        if (null === $ready) {
            return self::avowal(self::RUNE_STATE_NOT_SERVED);
        }
        $income = self::income($terms);
        if (null === $income) {
            return self::avowal(self::INCOME_UNAVAILABLE);
        }

        return self::pair(self::delayClass($cost, $ready, $income), self::max($cost, $income));
    }

    /** `#les-classes` — `0` si les prêtes couvrent, `1` si le premier revenu couvre, `2_plus` sinon. */
    private static function delayClass(int $cost, int $ready, int $income): string
    {
        return match (true) {
            $ready >= $cost => self::CLASS_NONE,
            $ready + $income >= $cost => self::CLASS_ONE_TURN,
            default => self::CLASS_TWO_PLUS,
        };
    }

    /** `#le-maximum` — `⌈C / R⌉`, ou `unavailable (no_income)` quand le revenu est nul. */
    private static function max(int $cost, int $income): Term
    {
        if (!$income) {
            return Term::unavailable(self::maxName(), self::NO_INCOME);
        }

        return Term::measured(self::maxName(), (int) ceil($cost / $income), self::MAX_SCALE);
    }

    /**
     * La somme des `energy` des cartes retirées, `null` dès qu'une carte manque à la classification ou n'a pas
     * d'`energy` — jamais une somme partielle.
     *
     * @param list<string> $removedCardIds
     */
    private static function cost(array $removedCardIds, ClassificationSection $classification): ?int
    {
        $energies = [];
        foreach ($removedCardIds as $cardId) {
            $energy = $classification->cardOf($cardId)?->energy;
            if (null === $energy) {
                return null;
            }
            $energies[] = $energy;
        }

        return array_sum($energies);
    }

    /** @param array<string, Term> $terms `expected_income:opponent` mesuré, entier et non négatif ; `null` sinon */
    private static function income(array $terms): ?int
    {
        $separator = EvaluationTerm::SUFFIX_SEPARATOR;
        $term = $terms[EvaluationTerm::ExpectedIncome->value . $separator . ExpectedIncomeReader::OPPONENT] ?? null;
        if (null === $term || TermStatus::Measured !== $term->status || !\is_int($term->value)) {
            return null;
        }

        return abs($term->value) === $term->value ? $term->value : null;
    }

    /** @return array<string, Term> les deux termes, portant le même aveu (`#les-refus`) */
    private static function avowal(string $reason): array
    {
        $name = EvaluationTerm::RebuildDelay->value;

        return [
            $name => Term::unavailable($name, $reason),
            self::maxName() => Term::unavailable(self::maxName(), $reason),
        ];
    }

    /** @return array<string, Term> */
    private static function pair(string $class, Term $max): array
    {
        $name = EvaluationTerm::RebuildDelay->value;

        return [
            $name => Term::measured($name, $class, EvaluationTerm::RebuildDelay->scale()),
            $max->name => $max,
        ];
    }

    private static function maxName(): string
    {
        return EvaluationTerm::RebuildDelay->value . EvaluationTerm::SUFFIX_SEPARATOR . self::MAX;
    }
}
