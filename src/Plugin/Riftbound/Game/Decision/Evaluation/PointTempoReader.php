<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Game\Clock\ModeClock;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\ModeParameters;

/**
 * **Le tempo de points : `N(s)`, `PT`, et l'écart en overtime** (task E3/2.4) — guideline §6.2 (« *Tempo de points
 * `N(s)` : distance à la victoire, paramétrée par le mode* »), §6.3 (en overtime, « *l'objectif de position est l'écart
 * de deux points* ») et la fiche d'étude `07-5-3-tempo-et-tempo-de-points`. Les premiers termes de système : ils ne
 * lisent que le score et le mode.
 *
 * Pur et sans dépendance : {@see PublicFacts} (`SeatPublicFacts::$points`, 194, toujours servi), {@see ModeParameters}
 * et {@see ModeClock}. Il n'importe rien de `Game\` hors de `Game\Decision\`, de `ModeParameters` et de
 * `Clock\ModeClock`.
 *
 * <a id="les-quatre"></a>
 * ## Quatre termes
 *
 * | Terme | Échelle | Ce qu'il dit |
 * |---|---|---|
 * | `turns_to_victory` | `turns` | `N(moi) = ⌈(Victory Score − s) / k⌉`, et `0` quand la victoire est atteinte |
 * | `turns_to_victory:opponent` | `turns` | `N(adversaire)`, la même relation |
 * | `point_tempo` | `turns_difference` | `PT = N(adversaire) − N(moi)` : positif quand je mène d'un palier |
 * | `point_tempo:overtime_lead` | `points` | en overtime, mon écart de points moins `winningLead()` (408.2.b) |
 *
 * <a id="k"></a>
 * ## `k`, le palier : le nombre de champs de bataille du mode
 *
 * Un siège gagne un point en **tenant** un champ de bataille à sa Beginning Phase ou en le **conquérant** (194.1.a,
 * 194.1.b, 471.1, 471.2), et il ne marque, par l'une ou l'autre voie, **qu'une fois par champ et par tour** (472). Un
 * tour rapporte donc au plus autant de points que le mode a de champs : `k` = {@see ModeParameters::$battlefieldCount}
 * (487.4, 2 en Duel), lu du mode et jamais écrit. C'est la décision de `07-5-3` §4 point 2 : le « palier de deux
 * points » du livre est ce nombre, pas une constante.
 *
 * Ce que `k` ne compte pas, nommé : les points qu'un effet fait gagner (194.1.c) et celui d'un Burn Out adverse
 * (194.1.d) — aucun mode ne les borne ; la règle du **dernier point** (473.1.b), qui rend la relation optimiste en fin
 * de partie (`07-5-3` §4 point 3 : la relation du livre sert l'explication, l'horloge exacte reste une variable
 * candidate) ; un Victory Score qu'un effet altère (194.3.a) — `ModeParameters` porte celui du mode.
 *
 * <a id="overtime"></a>
 * ## L'écart en overtime, jamais omis
 *
 * Hors overtime ({@see ModeClock::isOvertime()} faux : horloge inerte, ou temps déclaré pendant un tour pas encore
 * fini), `point_tempo:overtime_lead` est `unavailable (not_overtime)`. En overtime sous une règle qui n'exige aucun écart
 * (408.4, `winningLead() === null`), il est `unavailable (no_winning_lead)`. Sinon sa valeur est mon écart moins
 * l'écart requis : positive ou nulle, l'écart est atteint ; négative, il en manque autant.
 *
 * Le nom suit `EvaluationTerm#suffixes` : un terme compagnon de `point_tempo`, comme `rebuild_delay:max`.
 */
final class PointTempoReader
{
    /** Le suffixe du terme de l'adversaire. */
    public const OPPONENT = 'opponent';

    /** Le suffixe du terme compagnon de `point_tempo` en overtime (`#overtime`). */
    public const OVERTIME_LEAD = 'overtime_lead';

    /** L'échelle de l'écart en overtime. */
    public const POINTS_SCALE = 'points';

    /** Hors overtime (`#overtime`). */
    public const NOT_OVERTIME = 'not_overtime';

    /** En overtime sous une règle qui n'exige aucun écart, 408.4 (`#overtime`). */
    public const NO_WINNING_LEAD = 'no_winning_lead';

    /**
     * Les quatre termes (`#les-quatre`) pour `$seat` contre l'autre siège du Duel.
     *
     * @return array<string, Term>
     */
    public function read(PublicFacts $facts, int $seat, ModeParameters $mode, ModeClock $clock): array
    {
        $mine = $facts->seat($seat)->points;
        $theirs = $facts->seat(self::opponentOf($facts, $seat))->points;
        $myTurns = self::turnsToVictory($mine, $mode->victoryScore, $mode->battlefieldCount);
        $theirTurns = self::turnsToVictory($theirs, $mode->victoryScore, $mode->battlefieldCount);

        $toVictory = EvaluationTerm::TurnsToVictory;
        $tempo = EvaluationTerm::PointTempo;
        $separator = EvaluationTerm::SUFFIX_SEPARATOR;
        $terms = [
            Term::measured($toVictory->value, $myTurns, $toVictory->scale()),
            Term::measured($toVictory->value . $separator . self::OPPONENT, $theirTurns, $toVictory->scale()),
            Term::measured($tempo->value, $theirTurns - $myTurns, $tempo->scale()),
            self::overtimeLead($mine - $theirs, $mode, $clock),
        ];
        $named = [];
        foreach ($terms as $term) {
            $named[$term->name] = $term;
        }

        return $named;
    }

    /**
     * `N(s) = ⌈(Victory Score − s) / k⌉` (`#k`), jamais négatif : un score qui atteint ou dépasse le Victory Score
     * rend une distance nulle. Public pour qu'un palier que le seul mode du moteur ne porte pas (`k` = 1) se vérifie.
     */
    public static function turnsToVictory(int $points, int $victoryScore, int $pointsPerTurn): int
    {
        $distance = $victoryScore - min($points, $victoryScore);

        return (int) ceil($distance / $pointsPerTurn);
    }

    private static function overtimeLead(int $lead, ModeParameters $mode, ModeClock $clock): Term
    {
        $name = EvaluationTerm::PointTempo->value . EvaluationTerm::SUFFIX_SEPARATOR . self::OVERTIME_LEAD;
        if (!$clock->isOvertime()) {
            return Term::unavailable($name, self::NOT_OVERTIME);
        }
        $required = $mode->winningLead();
        if (null === $required) {
            return Term::unavailable($name, self::NO_WINNING_LEAD);
        }

        return Term::measured($name, $lead - $required, self::POINTS_SCALE);
    }

    /** L'autre siège du Duel ; un état qui n'en porte pas exactement un autre est refusé. */
    private static function opponentOf(PublicFacts $facts, int $seat): int
    {
        $others = array_values(array_diff($facts->seatIndexes(), [$seat]));
        $opponent = array_shift($others);
        if (null === $opponent || [] !== $others) {
            throw new \InvalidArgumentException(
                sprintf('Seat %d needs exactly one opponent to read the point tempo.', $seat),
            );
        }

        return $opponent;
    }
}
