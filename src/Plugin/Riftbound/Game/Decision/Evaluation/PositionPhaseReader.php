<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Game\Clock\ModeClock;
use App\Plugin\Riftbound\Game\ModeParameters;

/**
 * **La phase de position** (task E3/2.5) — guideline §6.3 : la phase « *se dérive de la position et de l'horloge,
 * jamais du numéro de tour* » ; `04-2-2` §8 : trois conditions de position et l'horloge du mode, et « *l'overtime
 * l'emporte sur les trois conditions de position* ».
 *
 * Pur et sans dépendance : il lit les termes déjà rendus par {@see PointTempoReader} et {@see ExpectedIncomeReader},
 * l'horloge, le mode et, quand il y en a un, l'état des plans ({@see PlanState}, le point d'extension de E4). **Il ne
 * reçoit pas le numéro de tour** : sa signature n'en porte aucun, et un test le tient. Il n'importe rien de `Game\`
 * hors de `Game\Decision\`, de `ModeParameters` et de `Clock\ModeClock`.
 *
 * <a id="la-regle"></a>
 * ## La règle de dérivation, en mots
 *
 * 1. **`overtime`** quand l'horloge du mode est en overtime — quoi que disent les trois autres conditions.
 * 2. Sinon **`late`** quand la victoire est à portée d'un tour pour l'un des deux sièges : la distance à la victoire
 *    (`turns_to_victory`, la mienne ou celle de l'adversaire) ne dépasse pas celle d'un siège qu'un seul palier de
 *    points sépare du Victory Score (`#un-tour`).
 * 3. Sinon **`early`** quand le revenu attendu (`expected_income`) est **sous** le premier tour clé du Play actif ;
 *    ou, sans Play actif qui déclare un tour clé, quand il n'excède pas le revenu de base du mode — c'est-à-dire
 *    qu'aucune source de ramp n'est visible (le revenu de base plus une source n'est pas atteint).
 * 4. Sinon **`mid`**.
 *
 * Une condition dont un terme d'entrée manque ou n'est pas mesuré est `unavailable (input_unavailable)`, et la phase
 * se dérive de celles qui restent. Quand aucune des trois conditions de position n'est lisible et que l'horloge ne
 * décide pas (inerte, ou temps déclaré dont le tour du déclarant n'est pas fini), `position_phase` est `unavailable
 * (no_readable_condition)`.
 *
 * <a id="un-tour"></a>
 * ## « Un tour ou moins », sans littéral
 *
 * Le seuil est la distance que {@see PointTempoReader::turnsToVictory()} rend pour un siège dont le score est le
 * Victory Score moins un palier `k` (le nombre de champs du mode, `PointTempoReader#k`) : la classe « un tour ou
 * moins » est « un palier de points ou moins ». Une victoire atteinte (distance nulle) y entre.
 *
 * <a id="les-cinq"></a>
 * ## Cinq termes : la phase et ce que chaque condition a dit
 *
 * `Term::measured()` n'admet qu'un scalaire : les quatre conditions sont donc **quatre termes compagnons**
 * `position_phase:{condition}` (`EvaluationTerm#suffixes`), chacun une classe nommée dont l'échelle est le nom de la
 * condition — jamais une somme.
 *
 * | Terme | Valeurs |
 * |---|---|
 * | `position_phase` | `early`, `mid`, `late`, `overtime` ({@see PositionPhase}), échelle `phase` |
 * | `position_phase:point_tempo_class` | `one_turn_or_less`, `beyond_one_turn` |
 * | `position_phase:income_against_key_turns` | `below_key_turn`, `key_turn_reached` ; sans tour clé : |
 * | | `no_visible_ramp`, `visible_ramp` |
 * | `position_phase:portfolio_state` | `play_served` ; `unavailable (no_play_served)` sans `PlanState` ou vide |
 * | `position_phase:mode_clock` | `inert`, `time_reached`, `overtime` — toujours mesurée |
 *
 * **En E3 le portefeuille ne décide pas seul** : il choisit la référence du revenu (le tour clé du Play actif, ou le
 * revenu de base). E4 le remplit par le portefeuille, par insertion, sans changer la forme d'un de ces termes.
 */
final class PositionPhaseReader
{
    public const ONE_TURN_OR_LESS = 'one_turn_or_less';
    public const BEYOND_ONE_TURN = 'beyond_one_turn';
    public const BELOW_KEY_TURN = 'below_key_turn';
    public const KEY_TURN_REACHED = 'key_turn_reached';
    public const NO_VISIBLE_RAMP = 'no_visible_ramp';
    public const VISIBLE_RAMP = 'visible_ramp';
    public const PLAY_SERVED = 'play_served';
    public const CLOCK_INERT = 'inert';
    public const CLOCK_TIME_REACHED = 'time_reached';
    public const CLOCK_OVERTIME = 'overtime';

    /** Un terme d'entrée absent ou non mesuré. */
    public const INPUT_UNAVAILABLE = 'input_unavailable';

    /** Aucune condition de position lisible, et une horloge qui ne décide pas. */
    public const NO_READABLE_CONDITION = 'no_readable_condition';

    /**
     * La phase et ses quatre conditions (`#les-cinq`), depuis les termes du siège et de son adversaire.
     *
     * @param array<string, Term> $terms
     *
     * @return array<string, Term>
     */
    public function read(array $terms, ModeClock $clock, ModeParameters $mode, ?PlanState $plans): array
    {
        $tempo = self::pointTempoClass($terms, $mode);
        $income = self::incomeAgainstKeyTurns($terms, $mode, $plans);
        $portfolio = self::portfolioState($plans);
        $clockClass = self::condition(PositionPhaseCondition::ModeClock, self::clockClass($clock));
        $phase = self::phase($clock, $tempo, $income, $portfolio);

        $named = [];
        foreach ([$phase, $tempo, $income, $portfolio, $clockClass] as $term) {
            $named[$term->name] = $term;
        }

        return $named;
    }

    /** `#la-regle`, dans l'ordre : l'overtime, puis `late`, `early`, et `mid`. */
    private static function phase(ModeClock $clock, Term $tempo, Term $income, Term $portfolio): Term
    {
        $name = EvaluationTerm::PositionPhase->value;
        $phase = match (true) {
            $clock->isOvertime() => PositionPhase::Overtime,
            self::ONE_TURN_OR_LESS === $tempo->value => PositionPhase::Late,
            \in_array($income->value, [self::BELOW_KEY_TURN, self::NO_VISIBLE_RAMP], true) => PositionPhase::Early,
            default => null,
        };
        if (null === $phase) {
            $readable = array_filter(
                [$tempo, $income, $portfolio],
                static fn (Term $term): bool => TermStatus::Measured === $term->status,
            );
            if ([] === $readable) {
                return Term::unavailable($name, self::NO_READABLE_CONDITION);
            }
            $phase = PositionPhase::Mid;
        }

        return Term::measured($name, $phase->value, EvaluationTerm::PositionPhase->scale());
    }

    /** @param array<string, Term> $terms */
    private static function pointTempoClass(array $terms, ModeParameters $mode): Term
    {
        $toVictory = EvaluationTerm::TurnsToVictory->value;
        $mine = self::integer($terms, $toVictory);
        $theirs = self::integer($terms, $toVictory . EvaluationTerm::SUFFIX_SEPARATOR . PointTempoReader::OPPONENT);
        if (null === $mine || null === $theirs) {
            return self::condition(PositionPhaseCondition::PointTempoClass, null);
        }
        $onePalier = PointTempoReader::turnsToVictory(
            $mode->victoryScore - $mode->battlefieldCount,
            $mode->victoryScore,
            $mode->battlefieldCount,
        );

        return self::condition(
            PositionPhaseCondition::PointTempoClass,
            min($mine, $theirs) <= $onePalier ? self::ONE_TURN_OR_LESS : self::BEYOND_ONE_TURN,
        );
    }

    /** @param array<string, Term> $terms */
    private static function incomeAgainstKeyTurns(array $terms, ModeParameters $mode, ?PlanState $plans): Term
    {
        $condition = PositionPhaseCondition::IncomeAgainstKeyTurns;
        $income = self::integer($terms, EvaluationTerm::ExpectedIncome->value);
        if (null === $income) {
            return self::condition($condition, null);
        }
        $keyTurns = self::activeKeyTurns($plans);
        if ([] !== $keyTurns) {
            return self::condition(
                $condition,
                $income < min($keyTurns) ? self::BELOW_KEY_TURN : self::KEY_TURN_REACHED,
            );
        }

        return self::condition(
            $condition,
            $income <= $mode->baseRuneIncome() ? self::NO_VISIBLE_RAMP : self::VISIBLE_RAMP,
        );
    }

    /** @return list<int> les tours clés du Play actif, vides sans Play actif */
    private static function activeKeyTurns(?PlanState $plans): array
    {
        if (null === $plans || $plans->isEmpty()) {
            return [];
        }
        $active = $plans->activePlay();

        return null === $active ? [] : $plans->keyTurnsOf($active);
    }

    private static function portfolioState(?PlanState $plans): Term
    {
        $name = self::conditionName(PositionPhaseCondition::PortfolioState);
        if (null === $plans || $plans->isEmpty()) {
            return Term::unavailable($name, $plans?->reason() ?? PlanState::NO_PLAY_SERVED);
        }

        return Term::measured($name, self::PLAY_SERVED, PositionPhaseCondition::PortfolioState->value);
    }

    private static function clockClass(ModeClock $clock): string
    {
        return match (true) {
            $clock->isOvertime() => self::CLOCK_OVERTIME,
            $clock->isInert() => self::CLOCK_INERT,
            default => self::CLOCK_TIME_REACHED,
        };
    }

    /** Une condition mesurée de classe `$class`, ou `unavailable (input_unavailable)` quand `$class` est `null`. */
    private static function condition(PositionPhaseCondition $condition, ?string $class): Term
    {
        $name = self::conditionName($condition);

        return null === $class
            ? Term::unavailable($name, self::INPUT_UNAVAILABLE)
            : Term::measured($name, $class, $condition->value);
    }

    private static function conditionName(PositionPhaseCondition $condition): string
    {
        return EvaluationTerm::PositionPhase->value . EvaluationTerm::SUFFIX_SEPARATOR . $condition->value;
    }

    /** @param array<string, Term> $terms la valeur entière d'un terme mesuré, `null` s'il manque ou ne l'est pas */
    private static function integer(array $terms, string $name): ?int
    {
        $term = $terms[$name] ?? null;
        if (null === $term || TermStatus::Measured !== $term->status || !\is_int($term->value)) {
            return null;
        }

        return $term->value;
    }
}
