<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicTurn;
use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Precondition;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionOperator;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\VariableType;

/**
 * **Une précondition de Play contre les faits publics et les termes** (task E3/2.8) — E2/2.5 : « *l'évaluation d'une
 * précondition est E3* ». `PreconditionBoxChecker` (E2) vérifie qu'une précondition est **lisible** aux cases du
 * siège ; cette classe dit si elle **tient**, sur ce que le siège voit maintenant.
 *
 * Pur et sans dépendance. Trois réponses, jamais deux : `true`, `false`, et `null` quand la variable **n'est pas
 * servie** — un fait `null` (le mulligan non servi), un terme absent ou non mesuré, une variable dont la lecture
 * n'est pas écrite ici, ou une comparaison qu'aucune définition ne fonde. `null` n'est jamais lu comme `false` : un
 * Play dont une précondition est inconnue n'est pas viable, et le dit autrement qu'un Play dont une précondition est
 * fausse (`ServedPlaysState`).
 *
 * <a id="observees"></a>
 * ## Les 35 observées : la table variable → lecture
 *
 * Une observée se lit sur la propriété que {@see PreconditionVariable::source()} nomme, de la classe que
 * {@see PreconditionVariable::sourceClass()} nomme ; `own_` lit le siège qui décide, `opponent_` l'autre siège de
 * {@see PublicFacts::seatIndexes()}.
 *
 * | Variable | Lecture | Type |
 * |---|---|---|
 * | `battlefields` | `PublicFacts::$battlefields` (les identifiants) | ensemble |
 * | `chain` | `PublicFacts::$chain` | ensemble |
 * | `battlefield_holders` | **non lue** : une table position → siège, pas un ensemble | — |
 * | `turn_number` | `PublicTurn::$number` | entier |
 * | `turn_player` | `PublicTurn::$player` | entier |
 * | `phase` | `PublicTurn::$phase`, l'ensemble à un élément | ensemble |
 * | `own_` / `opponent_hand_size` | `SeatPublicFacts::$handSize` | entier |
 * | `own_` / `opponent_main_deck_size` | `SeatPublicFacts::$mainDeckSize` | entier |
 * | `own_` / `opponent_rune_deck_size` | `SeatPublicFacts::$runeDeckSize` | entier |
 * | `own_` / `opponent_trash` | `SeatPublicFacts::$trash` | ensemble |
 * | `own_` / `opponent_banishment` | `SeatPublicFacts::$banishment` | ensemble |
 * | `own_` / `opponent_base` | `SeatPublicFacts::$base` | ensemble |
 * | `own_` / `opponent_runes` | `SeatPublicFacts::$runes` | ensemble |
 * | `own_` / `opponent_champion_zone` | `SeatPublicFacts::$championZone` | ensemble |
 * | `own_` / `opponent_legend_zone` | `SeatPublicFacts::$legendZone` | ensemble |
 * | `own_` / `opponent_units` | `SeatPublicFacts::$units`, l'union de tous les Battlefields | ensemble |
 * | `own_` / `opponent_hidden_at` | `SeatPublicFacts::$hiddenAt` (des index de Battlefield) | ensemble |
 * | `own_` / `opponent_deployed_gear` | `SeatPublicFacts::$deployedGear`, l'union de tous les Battlefields | ensemble |
 * | `own_` / `opponent_mulliganed` | `SeatPublicFacts::$mulliganed` ; `null` = non servi | entier |
 * | `own_` / `opponent_points` | `SeatPublicFacts::$points` | entier |
 * | `deck_archetype` | **non lue** : sa source est le Playbook (`DeckPlaybook::$plan`), pas un fait public | — |
 *
 * **Deux observées ne sont pas lues ici, et le disent par `null`** :
 *
 * - `battlefield_holders` est une table (une position de Battlefield → le siège qui la tient, ou personne). Son type
 *   est `set`, mais l'élément qu'un `contains` y chercherait n'est pas unique — une position ? un siège ? — et aucune
 *   précondition écrite ne le tranche. Choisir l'un serait un sens inventé ;
 * - `deck_archetype` est la déclaration du deck sur lui-même : elle ne vient pas de `PublicFacts`, que ce lecteur est
 *   seul à recevoir. Sur les 34 decks réels elle vaut l'aveu `underived` de toute façon.
 *
 * <a id="ensembles"></a>
 * ## Un ensemble se lit par appartenance
 *
 * `contains` / `not_contains` cherchent la valeur dans l'ensemble, **à l'identique** (`in_array` strict : l'index de
 * Battlefield `0` n'est pas le texte `"0"`). Un champ par Battlefield (`units`, `deployedGear`) est l'union de ses
 * listes : « *l'unité X est à un Battlefield* ». Un champ scalaire typé `set` (`phase`) est l'ensemble à un élément.
 * **`equals` / `not_equals` sur un ensemble rendent `null`** : l'enum les admet pour tout type, mais l'égalité d'un
 * ensemble à UN élément n'a pas de définition écrite (l'ensemble réduit à lui ? qui le contient ?) — c'est
 * `contains` qui dit l'appartenance.
 *
 * <a id="derivees"></a>
 * ## Les dérivées : le terme que leur `source()` nomme
 *
 * Les sept dérivées de la 1.10 se lisent dans `$terms` par le nom que {@see PreconditionVariable::source()} porte
 * (`turns_to_victory`, `point_tempo`, `position_phase`, `expected_income`, `rebuild_delay`, `flexibility`,
 * `inevitability`). Un terme absent, `unavailable` ou `refused`, ou mesuré sous une forme que le type de la variable
 * ne compare pas (un entier pour une `named_class`), rend `null`. `flexibility` n'a pas de lecteur avant la 2.14 : sans
 * son terme, elle est `null`.
 *
 * Les opérateurs s'appliquent sur le type de la variable : `equals`, `not_equals`, `at_least`, `at_most` sur un
 * entier ; `equals`, `not_equals` sur un booléen ou une classe nommée. Aucun littéral numérique.
 */
final class PreconditionEvaluator
{
    private const OPPONENT_PREFIX = 'opponent_';

    /**
     * Vrai si la précondition tient pour le siège `$seat`, faux si elle ne tient pas, `null` si sa variable n'est pas
     * servie (`#observees`, `#derivees`) ou si la comparaison n'est pas définie (`#ensembles`).
     *
     * @param array<string, Term> $terms les termes du siège, rendus par les lecteurs de la vague 2
     */
    public function holds(Precondition $precondition, PublicFacts $facts, int $seat, array $terms): ?bool
    {
        $value = $this->valueOf($precondition->variable, $facts, $seat, $terms);
        if (null === $value) {
            return null;
        }

        return self::compare($precondition->operator, $precondition->variable->type(), $value, $precondition->value);
    }

    /**
     * La valeur que la variable lit pour le siège `$seat` ; `null` quand elle n'est pas servie. Un ensemble est rendu
     * comme une liste.
     *
     * @param array<string, Term> $terms
     *
     * @return int|bool|string|list<int|string>|null
     */
    public function valueOf(PreconditionVariable $variable, PublicFacts $facts, int $seat, array $terms): mixed
    {
        if (null !== $variable->term()) {
            return self::derived($variable, $terms);
        }

        return match ($variable->sourceClass()) {
            PublicFacts::class => self::common($variable->source(), $facts),
            PublicTurn::class => self::turn($variable->source(), $facts->turn),
            SeatPublicFacts::class => self::ofSeat($variable, $facts, $seat),
            default => null,
        };
    }

    /**
     * @param array<string, Term> $terms
     */
    private static function derived(PreconditionVariable $variable, array $terms): int|bool|string|null
    {
        $term = $terms[$variable->source()] ?? null;
        if (null === $term || TermStatus::Measured !== $term->status) {
            return null;
        }
        $value = $term->value;

        return match ($variable->type()) {
            VariableType::Integer => \is_int($value) ? $value : null,
            VariableType::Boolean => \is_bool($value) ? $value : null,
            VariableType::NamedClass => \is_string($value) ? $value : null,
            VariableType::Set => null,
        };
    }

    /** @return list<int|string>|null */
    private static function common(string $field, PublicFacts $facts): ?array
    {
        return match ($field) {
            'battlefields' => $facts->battlefields,
            'chain' => $facts->chain,
            default => null,
        };
    }

    /** @return int|list<int|string>|null */
    private static function turn(string $field, PublicTurn $turn): int|array|null
    {
        return match ($field) {
            'number' => $turn->number,
            'player' => $turn->player,
            'phase' => [$turn->phase],
            default => null,
        };
    }

    /** @return int|list<int|string>|null */
    private static function ofSeat(PreconditionVariable $variable, PublicFacts $facts, int $seat): int|array|null
    {
        $index = str_starts_with($variable->value, self::OPPONENT_PREFIX) ? self::opponentOf($facts, $seat) : $seat;
        if (null === $index || !\in_array($index, $facts->seatIndexes(), true)) {
            return null;
        }

        return self::seatField($variable->source(), $facts->seat($index));
    }

    /** @return int|list<int|string>|null */
    private static function seatField(string $field, SeatPublicFacts $seat): int|array|null
    {
        return match ($field) {
            'handSize' => $seat->handSize,
            'mainDeckSize' => $seat->mainDeckSize,
            'runeDeckSize' => $seat->runeDeckSize,
            'mulliganed' => $seat->mulliganed,
            'points' => $seat->points,
            'trash' => $seat->trash,
            'banishment' => $seat->banishment,
            'base' => $seat->base,
            'runes' => $seat->runes,
            'championZone' => $seat->championZone,
            'legendZone' => $seat->legendZone,
            'hiddenAt' => $seat->hiddenAt,
            'units' => self::union($seat->units),
            'deployedGear' => self::union($seat->deployedGear),
            default => null,
        };
    }

    /**
     * @param array<int, list<string>> $byBattlefield
     *
     * @return list<string>
     */
    private static function union(array $byBattlefield): array
    {
        return array_merge(...array_values($byBattlefield));
    }

    /** L'autre siège ; `null` s'il n'y en a pas. */
    private static function opponentOf(PublicFacts $facts, int $seat): ?int
    {
        foreach ($facts->seatIndexes() as $index) {
            if ($index !== $seat) {
                return $index;
            }
        }

        return null;
    }

    /**
     * @param int|bool|string|list<int|string> $actual
     */
    private static function compare(
        PreconditionOperator $operator,
        VariableType $type,
        int|bool|string|array $actual,
        int|bool|string $expected,
    ): ?bool {
        if (\is_array($actual)) {
            return match ($operator) {
                PreconditionOperator::Contains => \in_array($expected, $actual, true),
                PreconditionOperator::NotContains => !\in_array($expected, $actual, true),
                default => null,
            };
        }
        if (VariableType::Set === $type) {
            return null;
        }

        return match ($operator) {
            PreconditionOperator::Equals => $actual === $expected,
            PreconditionOperator::NotEquals => $actual !== $expected,
            PreconditionOperator::AtLeast => \is_int($actual) && \is_int($expected) ? $actual >= $expected : null,
            PreconditionOperator::AtMost => \is_int($actual) && \is_int($expected) ? $actual <= $expected : null,
            default => null,
        };
    }
}
