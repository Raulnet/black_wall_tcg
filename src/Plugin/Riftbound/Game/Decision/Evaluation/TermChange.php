<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use InvalidArgumentException;

/**
 * **Le sens du changement d'un terme** (task E3/2.11), lu par {@see OptionPertinence} : un terme de l'état courant et
 * le même terme dans l'état d'arrivée → {@see ChangeDirection}, ou `null` quand ce terme n'a pas de sens écrit.
 *
 * <a id="les-sens"></a>
 * ## Les sens écrits, terme par terme
 *
 * Un sens n'existe que sur l'**échelle native** du terme ({@see EvaluationTerm::scale()}) ; une clef compagnon sur une
 * autre échelle (`rune_income:one_turn:delta`, `rebuild_delay:max`, `inevitability:readable`…) n'en a pas ici.
 *
 * | Échelle native | Termes | Meilleur pour le siège |
 * |---|---|---|
 * | `difference` (moi moins lui) | les huit stocks | la différence **monte** |
 * | `turns_difference` | `point_tempo` (ses tours moins les miens) | la différence **monte** |
 * | `runes` | `expected_income` | le revenu **monte** |
 * | `turns` | `turns_to_victory` (`N(s)`) | le nombre de tours **descend** |
 * | `flow_class` | les quatre flux | *ralentit* → *stable* → *accélère* |
 * | `rebuild_class` | `rebuild_delay` (le retard **adverse**) | `0` → `1` → `2_plus` |
 * | `inevitability_class` | `inevitability` | *le favorise* → *neutre* → *me favorise* |
 * | `hand_quality_class` | `hand_quality` | *basse* → *moyenne* → *haute* |
 * | `pressure_class` | `pressure` | *faible* → *moyenne* → *forte* |
 *
 * **Les autres termes ne comptent pas**, et c'est une réponse : `position_phase` (une phase n'est ni meilleure ni
 * pire), `card_status` (une clef par carte, qui ne se retrouve pas d'un état à l'autre), `range_width` (étroite ou
 * large n'est pas un bien), `flexibility` (`|D(S)|` se lit **depuis** la pertinence : le compter ici bouclerait),
 * `alignment` et les trois différés (jamais mesurés en E3). Un deck qui les classe les classe pour la dominance
 * (2.15), pas pour ce niveau.
 *
 * <a id="adversaire"></a>
 * ## Le suffixe `:opponent` retourne le sens
 *
 * Un terme suffixé `:opponent` est le même terme lu pour **l'autre** siège (`EvaluationTerm#suffixes`) : son flux qui
 * accélère, ses tours jusqu'à la victoire qui descendent dégradent ma position. Le lieu (`battlefield_might:0`) et la
 * fenêtre (`rune_income:one_turn`) ne changent rien au sens.
 *
 * Une valeur hors de l'ordre écrit de son échelle n'est pas devinée : elle est refusée.
 */
final class TermChange
{
    public const OPPONENT = 'opponent';

    /** Les sens écrits sur une échelle de classes, de la pire à la meilleure pour le siège (`#les-sens`). */
    private const CLASS_ORDERS = [
        'flow_class' => ['slowing', 'stable', 'accelerating'],
        'rebuild_class' => [
            RebuildDelayReader::CLASS_NONE, RebuildDelayReader::CLASS_ONE_TURN, RebuildDelayReader::CLASS_TWO_PLUS,
        ],
        'inevitability_class' => [
            InevitabilityReader::FAVOURS_OPPONENT, InevitabilityReader::NEUTRAL, InevitabilityReader::FAVOURS_ME,
        ],
        'hand_quality_class' => [HandQualityReader::LOW, HandQualityReader::MEDIUM, HandQualityReader::HIGH],
        'pressure_class' => [StateEvaluator::WEAK, StateEvaluator::MEDIUM, StateEvaluator::STRONG],
    ];

    /** Les échelles exactes où **plus** est meilleur pour le siège. */
    private const RISING = ['difference', 'turns_difference', 'runes'];

    /** Les échelles exactes où **moins** est meilleur pour le siège. */
    private const FALLING = ['turns'];

    /** Le terme de base d'une clef (`battlefield_might:0` → `battlefield_might`), `null` hors du vocabulaire fermé. */
    public static function termOf(string $key): ?EvaluationTerm
    {
        $base = strstr($key, EvaluationTerm::SUFFIX_SEPARATOR, true);

        return EvaluationTerm::tryFrom(false === $base ? $key : $base);
    }

    /**
     * Le sens du changement de `$key` de `$state` à `$arrival` ; `null` si l'un des deux n'est pas mesuré, si le
     * terme n'a pas de sens écrit, ou si l'une des deux valeurs n'est pas sur son échelle native (`#les-sens`).
     */
    public static function between(string $key, Term $state, Term $arrival): ?ChangeDirection
    {
        $term = self::termOf($key);
        if (null === $term || TermStatus::Measured !== $state->status || TermStatus::Measured !== $arrival->status) {
            return null;
        }
        $scale = $term->scale();
        if ($state->scale !== $scale || $arrival->scale !== $scale) {
            return null;
        }
        $direction = self::rise($key, $scale, $state->value, $arrival->value);
        $suffixes = explode(EvaluationTerm::SUFFIX_SEPARATOR, $key);

        return self::OPPONENT === end($suffixes) ? $direction?->reversed() : $direction;
    }

    /** `Improved` quand la valeur va dans le sens meilleur de l'échelle, avant le retournement `:opponent`. */
    private static function rise(string $key, string $scale, mixed $before, mixed $after): ?ChangeDirection
    {
        if (isset(self::CLASS_ORDERS[$scale])) {
            return self::compare(self::rank($key, $scale, $before), self::rank($key, $scale, $after));
        }
        if (!\in_array($scale, [...self::RISING, ...self::FALLING], true)) {
            return null;
        }
        if (!(\is_int($before) || \is_float($before)) || !(\is_int($after) || \is_float($after))) {
            throw new InvalidArgumentException(sprintf('Term "%s" on scale "%s" is not a number.', $key, $scale));
        }
        $direction = self::compare($before, $after);

        return \in_array($scale, self::FALLING, true) ? $direction->reversed() : $direction;
    }

    private static function rank(string $key, string $scale, mixed $value): int
    {
        $rank = array_search($value, self::CLASS_ORDERS[$scale], true);
        if (false === $rank) {
            throw new InvalidArgumentException(sprintf(
                'Term "%s" carries %s, outside the written order of scale "%s": %s.',
                $key,
                var_export($value, true),
                $scale,
                implode(' < ', self::CLASS_ORDERS[$scale]),
            ));
        }

        return $rank;
    }

    private static function compare(int|float $before, int|float $after): ChangeDirection
    {
        return match (true) {
            $after > $before => ChangeDirection::Improved,
            $after < $before => ChangeDirection::Degraded,
            default => ChangeDirection::Unchanged,
        };
    }
}
