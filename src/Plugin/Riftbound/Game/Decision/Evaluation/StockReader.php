<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;
use App\Plugin\Riftbound\Game\Decision\Scoring\BattlefieldReadings;
use App\Plugin\Riftbound\Game\Decision\Scoring\StateReading;

/**
 * **Les stocks d'un état, lus dans ce qu'un siège a le droit de voir** (task E3/2.1) — guideline §6.1 : des
 * « *lectures d'état fondées sur une règle, en différence « moi moins lui »* », la présence « *par lieu* ».
 *
 * L'arbitre lit le plateau d'une copie (`RiftboundLookahead::readings()`) ; ce lecteur-ci ne lit que
 * {@see PublicFacts}, ce que la projection masquée sert au siège (ADR 0166). Il n'importe rien de `Game\` hors de
 * `Game\Decision\`, et n'a aucune dépendance : il s'appelle sans conteneur.
 *
 * <a id="les-huit"></a>
 * ## Les huit stocks, chacun en différence moi moins lui
 *
 * | Terme rendu | Règle | Ce qui est lu, pour chaque siège |
 * |---|---|---|
 * | `points` | 194 | `points` |
 * | `hand` | 108.7.e | `handSize` — la **taille**, la seule chose publique de la main (108.7.c) |
 * | `might` | 143.2 | la somme de `unitMight`, Base et Battlefields confondus |
 * | `base_units` | 106, 109 | les unités de `unitMight` qui n'ont pas d'entrée dans `unitBattlefields` |
 * | `battlefield_units:{i}` | 109 | les unités dont `unitBattlefields` vaut `i` |
 * | `battlefield_might:{i}` | 143.2, 109.2 | `mightAt(i)` |
 * | `battlefield_hidden:{i}` | 811.1.b | `1` si `i` est dans `hiddenAt` (au plus une carte par siège et par lieu) |
 * | `battlefield_deployed_gear:{i}` | 830.1.b | les Gear de `deployedGear[i]` |
 *
 * Le nom est le cas d'{@see EvaluationTerm}, suivi pour un stock par lieu de {@see EvaluationTerm::SUFFIX_SEPARATOR}
 * et de l'index du champ ; l'échelle est {@see EvaluationTerm::scale()}, `difference`. Les lieux lus sont **tous les
 * Battlefields en jeu** (`PublicFacts::$battlefields`), y compris ceux où personne n'est : un lieu vide est un fait
 * (`0`), et c'est le grain de `BattlefieldReadings::at()` côté copie.
 *
 * <a id="non-servi"></a>
 * ## Une Might non servie n'est jamais un zéro
 *
 * La seule valeur que `PublicFacts` peut ne pas servir parmi celles-ci est la Might d'une unité (`null`,
 * `SeatPublicFacts.php#might-et-runes`). Dès qu'une manque d'un côté, `might` — et `battlefield_might:{i}` au lieu
 * où elle manque — rendent `unavailable` avec la raison {@see self::MIGHT_NOT_SERVED} : une somme dont un terme
 * manque est une somme inconnue, pas une somme plus petite. Les autres stocks restent mesurés.
 *
 * <a id="flat"></a>
 * ## `flat()` : l'agrégat recalculé, jamais un zéro à la place d'une lecture absente
 *
 * ⚖️ E3-3 : le vecteur de l'étage 4 reçoit **une entrée par nature**, la somme des différences sur les lieux — les
 * cinq clefs de `BattlefieldReadings::flat()` (`base_units` et les quatre natures par lieu), le même nombre sur le
 * même plateau. `points`, `hand` et `might` ne sont pas par lieu : leur terme est déjà plat, `flat()` ne les recopie
 * pas. Un terme d'un autre lecteur est ignoré ; un nom qui n'est pas un cas d'{@see EvaluationTerm} est refusé.
 *
 * Une clef dont **un seul** terme n'est pas mesuré n'est **pas écrite** : elle est absente du vecteur, et
 * {@see self::notAggregated()} la nomme. Une clef qu'aucun terme ne porte est absente et nommée de même — y compris
 * une nature par lieu sur un état sans Battlefield, là où `BattlefieldReadings::flat()` écrirait la somme vide.
 */
final class StockReader
{
    /** La raison d'un terme de Might qu'un siège ne peut pas sommer (`#non-servi`). */
    public const MIGHT_NOT_SERVED = 'might_not_served';

    /**
     * Les huit stocks de `$seat` contre son adversaire, clefés par le nom rendu (`#les-huit`).
     *
     * @return array<string, Term>
     */
    public function read(PublicFacts $facts, int $seat): array
    {
        $me = $facts->seat($seat);
        $him = $facts->seat(self::opponentOf($facts, $seat));

        $terms = [
            self::measured(EvaluationTerm::Points, '', $me->points - $him->points),
            self::measured(EvaluationTerm::Hand, '', $me->handSize - $him->handSize),
            self::difference(EvaluationTerm::Might, '', self::totalMight($me), self::totalMight($him)),
            self::measured(EvaluationTerm::BaseUnits, '', self::baseUnits($me) - self::baseUnits($him)),
        ];
        foreach (array_keys($facts->battlefields) as $battlefield) {
            array_push($terms, ...self::atPlace($me, $him, $battlefield));
        }

        $named = [];
        foreach ($terms as $term) {
            $named[$term->name] = $term;
        }

        return $named;
    }

    /**
     * Les cinq clefs du vecteur plat, chacune la somme des différences sur les lieux ; une clef dont un terme n'est
     * pas mesuré est absente, jamais `0` (`#flat`).
     *
     * @param array<array-key, Term> $terms
     *
     * @return array<string, float>
     */
    public function flat(array $terms): array
    {
        $flat = [];
        foreach (self::grouped($terms) as $key => $values) {
            if ([] !== $values && !\in_array(null, $values, true)) {
                $flat[$key] = (float) array_sum($values);
            }
        }

        return $flat;
    }

    /**
     * Les clefs du vecteur plat que {@see self::flat()} n'a pas écrites : un terme non mesuré, ou aucun terme.
     *
     * @param array<array-key, Term> $terms
     *
     * @return list<string>
     */
    public function notAggregated(array $terms): array
    {
        return array_keys(array_diff_key(self::grouped($terms), $this->flat($terms)));
    }

    /**
     * Par clef du vecteur plat, la valeur de chaque terme qui la porte — `null` pour un terme non mesuré.
     *
     * @param array<array-key, Term> $terms
     *
     * @return array<string, list<int|float|null>>
     */
    private static function grouped(array $terms): array
    {
        $grouped = array_fill_keys(self::flatKeys(), []);
        foreach ($terms as $term) {
            $prefix = strstr($term->name, EvaluationTerm::SUFFIX_SEPARATOR, true);
            $case = EvaluationTerm::tryFrom(false === $prefix ? $term->name : $prefix)
                ?? throw new \InvalidArgumentException(sprintf('"%s" is not an evaluation term.', $term->name));
            if (!\array_key_exists($case->value, $grouped)) {
                continue;
            }
            $grouped[$case->value][] = self::valueOf($term);
        }

        return $grouped;
    }

    private static function valueOf(Term $term): int|float|null
    {
        if (TermStatus::Measured !== $term->status) {
            return null;
        }
        if (!\is_int($term->value) && !\is_float($term->value)) {
            throw new \InvalidArgumentException(sprintf('A stock is a number: "%s".', $term->name));
        }

        return $term->value;
    }

    /** @return list<string> `base_units`, puis les quatre natures par lieu, dans l'ordre de `BattlefieldReadings` */
    private static function flatKeys(): array
    {
        return [
            StateReading::BaseUnits->value,
            ...array_map(
                static fn (StateReading $reading): string => $reading->value,
                BattlefieldReadings::AT_A_BATTLEFIELD,
            ),
        ];
    }

    /** @return list<Term> les quatre stocks d'un lieu, suffixés de son index */
    private static function atPlace(SeatPublicFacts $me, SeatPublicFacts $him, int $battlefield): array
    {
        $suffix = EvaluationTerm::SUFFIX_SEPARATOR . $battlefield;

        return [
            self::measured(
                EvaluationTerm::BattlefieldUnits,
                $suffix,
                self::unitsAt($me, $battlefield) - self::unitsAt($him, $battlefield),
            ),
            self::difference(
                EvaluationTerm::BattlefieldMight,
                $suffix,
                $me->mightAt($battlefield),
                $him->mightAt($battlefield),
            ),
            self::measured(
                EvaluationTerm::BattlefieldHidden,
                $suffix,
                self::hiddenAt($me, $battlefield) - self::hiddenAt($him, $battlefield),
            ),
            self::measured(
                EvaluationTerm::BattlefieldDeployedGear,
                $suffix,
                \count($me->deployedGear[$battlefield] ?? []) - \count($him->deployedGear[$battlefield] ?? []),
            ),
        ];
    }

    /** L'autre siège du Duel ; un état qui n'en porte pas exactement un autre est refusé. */
    private static function opponentOf(PublicFacts $facts, int $seat): int
    {
        $others = array_values(array_diff($facts->seatIndexes(), [$seat]));
        $opponent = array_shift($others);
        if (null === $opponent || [] !== $others) {
            throw new \InvalidArgumentException(sprintf('Seat %d needs exactly one opponent to read stocks.', $seat));
        }

        return $opponent;
    }

    /** Un stock mesuré : le nom du cas suivi de son suffixe de lieu (vide hors lieu), l'échelle du cas. */
    private static function measured(EvaluationTerm $stock, string $suffix, int $difference): Term
    {
        return Term::measured($stock->value . $suffix, $difference, $stock->scale());
    }

    /** Une Might en différence, `unavailable` dès qu'un des deux côtés n'est pas servi (`#non-servi`). */
    private static function difference(EvaluationTerm $stock, string $suffix, ?int $mine, ?int $his): Term
    {
        if (null === $mine || null === $his) {
            return Term::unavailable($stock->value . $suffix, self::MIGHT_NOT_SERVED);
        }

        return self::measured($stock, $suffix, $mine - $his);
    }

    /** 811.1.b — au plus une carte cachée par siège et par lieu : la présence se compte, l'identité jamais. */
    private static function hiddenAt(SeatPublicFacts $seat, int $battlefield): int
    {
        return (int) \in_array($battlefield, $seat->hiddenAt, true);
    }

    /** 143.2 — la somme des Might courantes du siège, `null` dès qu'une n'est pas servie (`#non-servi`). */
    private static function totalMight(SeatPublicFacts $seat): ?int
    {
        return \in_array(null, $seat->unitMight, true) ? null : (int) array_sum($seat->unitMight);
    }

    /** 106, 109 — les unités du siège qui ne sont à aucun Battlefield. */
    private static function baseUnits(SeatPublicFacts $seat): int
    {
        return \count(array_diff_key($seat->unitMight, $seat->unitBattlefields));
    }

    private static function unitsAt(SeatPublicFacts $seat, int $battlefield): int
    {
        return \count(array_filter($seat->unitBattlefields, static fn (int $at): bool => $at === $battlefield));
    }
}
