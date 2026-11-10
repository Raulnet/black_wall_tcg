<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Game\Decision\Chain\ComparisonStage;
use App\Plugin\Riftbound\Game\Decision\Chain\Dominance;
use App\Plugin\Riftbound\Game\Decision\Chain\LineCostDimension;
use App\Plugin\Riftbound\Game\Decision\Chain\LineCostVector;
use App\Plugin\Riftbound\Game\Decision\Chain\Option;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionCandidate;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionGroup;
use App\Plugin\Riftbound\Game\Decision\Chain\StageStatus;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ImportanceClass;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ImportanceClasses;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use PHPUnit\Framework\TestCase;

/**
 * E3/2.15 — l'étage 1 : `Dominance.php#regle` (gain, coût, classes, aveu) et `#narrow` (ce que l'étage retire).
 */
final class DominanceTest extends TestCase
{
    private const PURE_REASON = 'pure_dominance:importance_classes_not_derived';

    public function testADominatesB(): void
    {
        $a = self::candidate('a', ['points' => 3, 'hand' => 2]);
        $b = self::candidate('b', ['points' => 2, 'hand' => 2]);

        self::assertTrue(self::dominance()->dominates($a, $b, self::state(), DeckValues::notDerived()));
        self::assertFalse(self::dominance()->dominates($b, $a, self::state(), DeckValues::notDerived()));
    }

    public function testEqualOptionsDominateEachOther(): void
    {
        $a = self::candidate('a', ['points' => 2]);
        $b = self::candidate('b', ['points' => 2]);

        self::assertTrue(self::dominance()->dominates($a, $b, self::state(), DeckValues::notDerived()));
        self::assertTrue(self::dominance()->dominates($b, $a, self::state(), DeckValues::notDerived()));
    }

    public function testAHigherCostOnOneDimensionIsNotDominance(): void
    {
        $a = self::candidate('a', ['points' => 3], [LineCostDimension::Cards->value => 2]);
        $b = self::candidate('b', ['points' => 2], [LineCostDimension::Cards->value => 1]);

        self::assertFalse(self::dominance()->dominates($a, $b, self::state(), DeckValues::notDerived()));
    }

    /** `LineCostVector.php#non-lue` — une dimension `null` n'est jamais un zéro, d'un côté comme de l'autre. */
    public function testAnUnreadCostDimensionIsIncomparable(): void
    {
        $a = self::candidate('a', ['points' => 3], [LineCostDimension::Tempo->value => null]);
        $b = self::candidate('b', ['points' => 2], [LineCostDimension::Tempo->value => 0]);

        self::assertNull(self::dominance()->dominates($a, $b, self::state(), DeckValues::notDerived()));
        self::assertNull(self::dominance()->dominates($b, $a, self::state(), DeckValues::notDerived()));
    }

    /** `#gain` — un stock mesuré d'un côté et pas de l'autre, ou absent de l'état, rend la paire incomparable. */
    public function testAStockMeasuredOnOneSideOnlyIsIncomparable(): void
    {
        $a = self::candidate('a', ['points' => 3]);
        $b = new OptionCandidate(
            self::option('b'),
            ['points' => Term::unavailable('points', 'not_read')],
            self::cost([]),
            [],
        );
        self::assertNull(self::dominance()->dominates($a, $b, self::state(), DeckValues::notDerived()));

        $state = ['points' => Term::unavailable('points', 'not_read'), 'hand' => self::stock('hand', 2)];
        $c = self::candidate('c', ['points' => 2]);
        self::assertNull(self::dominance()->dominates($a, $c, $state, DeckValues::notDerived()));
    }

    /** `#gain` — une clef qu'aucune des deux arrivées ne porte mesurée ne sépare pas les options : non lue. */
    public function testAStockUnreadOnBothArrivalsIsNotRead(): void
    {
        $a = self::candidate('a', ['points' => 3]);
        $b = self::candidate('b', ['points' => 2]);

        self::assertArrayHasKey('hand', self::state());
        self::assertTrue(self::dominance()->dominates($a, $b, self::state(), DeckValues::notDerived()));
    }

    /** `#gain` — un suffixe `:opponent` retourne le sens du gain. */
    public function testTheOpponentSuffixReversesTheGain(): void
    {
        $state = ['points:opponent' => self::stock('points:opponent', 2)];
        $a = self::candidate('a', ['points:opponent' => 1]);
        $b = self::candidate('b', ['points:opponent' => 3]);

        self::assertTrue(self::dominance()->dominates($a, $b, $state, DeckValues::notDerived()));
        self::assertFalse(self::dominance()->dominates($b, $a, $state, DeckValues::notDerived()));
    }

    /** `#regle` point 3 — des classes déclarées en fixture (⚖️ E3-2) inversent le verdict pur. */
    public function testDeclaredClassesInvertAVerdict(): void
    {
        $a = self::candidate('a', ['points' => 3, 'hand' => 1]);
        $b = self::candidate('b', ['points' => 2, 'hand' => 2]);

        self::assertFalse(self::dominance()->dominates($a, $b, self::state(), DeckValues::notDerived()));
        $pointsFirst = self::deck(['points' => ImportanceClass::High, 'hand' => ImportanceClass::Low]);
        self::assertTrue(self::dominance()->dominates($a, $b, self::state(), $pointsFirst));
        self::assertFalse(self::dominance()->dominates($b, $a, self::state(), $pointsFirst));

        $handFirst = self::deck(['points' => ImportanceClass::Low, 'hand' => ImportanceClass::High]);
        self::assertFalse(self::dominance()->dominates($a, $b, self::state(), $handFirst));
        self::assertTrue(self::dominance()->dominates($b, $a, self::state(), $handFirst));
    }

    /** Un gain et une perte dans la classe qui décide ne dominent pas : faute de poids pour les compter. */
    public function testAMixedChangeOnTheDecidingClassDoesNotDominate(): void
    {
        $a = self::candidate('a', ['points' => 3, 'hand' => 1]);
        $b = self::candidate('b', ['points' => 2, 'hand' => 2]);
        $deck = self::deck(['points' => ImportanceClass::High, 'hand' => ImportanceClass::High]);

        self::assertFalse(self::dominance()->dominates($a, $b, self::state(), $deck));
        self::assertFalse(self::dominance()->dominates($b, $a, self::state(), $deck));
    }

    /** Un stock que le deck ne classe pas garde la règle pure : « non classé » n'est pas `low`. */
    public function testAnUnclassifiedStockStaysPure(): void
    {
        $a = self::candidate('a', ['points' => 3, 'hand' => 1]);
        $b = self::candidate('b', ['points' => 2, 'hand' => 2]);
        $deck = self::deck(['points' => ImportanceClass::High]);

        self::assertFalse(self::dominance()->dominates($a, $b, self::state(), $deck));
    }

    /** `#narrow` — trois candidates, une domine les deux autres : `decided`, et la raison dit la dominance pure. */
    public function testNarrowDecides(): void
    {
        $verdict = self::dominance()->narrow([
            self::candidate('a', ['points' => 2]),
            self::candidate('b', ['points' => 4]),
            self::candidate('c', ['points' => 3]),
        ], self::state(), DeckValues::notDerived());

        self::assertSame(ComparisonStage::Dominance, $verdict->stage);
        self::assertSame(StageStatus::Decided, $verdict->status);
        self::assertSame([self::id('b')], $verdict->remaining);
        self::assertSame(self::PURE_REASON, $verdict->reason);
    }

    /** `#narrow` — une dominée, deux incomparables : `narrowed`, dans l'ordre de l'offre. */
    public function testNarrowNarrows(): void
    {
        $verdict = self::dominance()->narrow([
            self::candidate('a', ['points' => 3], [LineCostDimension::Runes->value => 2]),
            self::candidate('b', ['points' => 2], [LineCostDimension::Runes->value => 1]),
            self::candidate('c', ['points' => 2], [LineCostDimension::Runes->value => 3]),
        ], self::state(), DeckValues::notDerived());

        self::assertSame(StageStatus::Narrowed, $verdict->status);
        self::assertSame([self::id('a'), self::id('b')], $verdict->remaining);
    }

    /** `#narrow` — des options équivalentes ou incomparables restent toutes ; l'étage n'est jamais muet. */
    public function testNarrowKeepsEquivalentAndIncomparableOptions(): void
    {
        $verdict = self::dominance()->narrow([
            self::candidate('a', ['points' => 2]),
            self::candidate('b', ['points' => 2]),
            self::candidate('c', ['points' => 5], [LineCostDimension::Flexibility->value => null]),
        ], self::state(), DeckValues::notDerived());

        self::assertSame(StageStatus::Narrowed, $verdict->status);
        self::assertSame([self::id('a'), self::id('b'), self::id('c')], $verdict->remaining);
        self::assertSame(self::PURE_REASON, $verdict->reason);
    }

    /** Avec des classes mesurées, la raison est `null` : rien n'est muet. */
    public function testNarrowWithMeasuredClassesSaysNothing(): void
    {
        $deck = self::deck(['points' => ImportanceClass::High, 'hand' => ImportanceClass::Low]);
        $verdict = self::dominance()->narrow([
            self::candidate('a', ['points' => 3, 'hand' => 1]),
            self::candidate('b', ['points' => 2, 'hand' => 2]),
        ], self::state(), $deck);

        self::assertSame(StageStatus::Decided, $verdict->status);
        self::assertSame([self::id('a')], $verdict->remaining);
        self::assertNull($verdict->reason);
    }

    public function testNarrowRefusesNoOption(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        self::dominance()->narrow([], self::state(), DeckValues::notDerived());
    }

    /**
     * `Dominance.php#aucun-poids` — RFT-IA-005 : aucun import du profil ni de l'IA du Core, et, hors commentaires,
     * ni `heuristic_weights`, ni un poids, ni les features de l'étage 4.
     */
    public function testNoWeightEntersTheDominance(): void
    {
        $source = (string) file_get_contents((string) (new \ReflectionClass(Dominance::class))->getFileName());
        preg_match_all('/^use\s+([^;]+);/m', $source, $uses);
        self::assertNotSame([], $uses[1]);
        foreach ($uses[1] as $use) {
            self::assertDoesNotMatchRegularExpression('/\\\\Scoring\\\\|\\\\Core\\\\AI\\\\|Weight|Scorer/', $use);
        }
        $code = '';
        foreach (token_get_all($source) as $token) {
            if (!\is_array($token) || !\in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                $code .= \is_array($token) ? $token[1] : $token;
            }
        }
        self::assertDoesNotMatchRegularExpression('/heuristic_weights|weight|->features|Scorer/i', $code);
    }

    private static function dominance(): Dominance
    {
        return new Dominance();
    }

    /** @return array<string, Term> */
    private static function state(): array
    {
        return ['points' => self::stock('points', 2), 'hand' => self::stock('hand', 2)];
    }

    private static function stock(string $key, int $value): Term
    {
        return Term::measured($key, $value, 'difference');
    }

    /**
     * @param array<string, int>      $arrival
     * @param array<string, int|null> $cost
     */
    private static function candidate(string $letter, array $arrival, array $cost = []): OptionCandidate
    {
        $terms = [];
        foreach ($arrival as $key => $value) {
            $terms[$key] = self::stock($key, $value);
        }

        return new OptionCandidate(self::option($letter), $terms, self::cost($cost), []);
    }

    private static function option(string $letter): Option
    {
        return new Option(OptionGroup::playStep('play_' . $letter, 'step_' . $letter), ['play:' . $letter]);
    }

    private static function id(string $letter): string
    {
        return self::option($letter)->group->id();
    }

    /** @param array<string, int|null> $overrides le reste des dimensions lu à zéro */
    private static function cost(array $overrides): LineCostVector
    {
        $data = [];
        foreach (LineCostDimension::cases() as $dimension) {
            $data[$dimension->value] = \array_key_exists($dimension->value, $overrides)
                ? $overrides[$dimension->value]
                : 0;
        }

        return LineCostVector::fromArray($data);
    }

    /**
     * Des classes DÉCLARÉES — en fixture seulement (⚖️ E3-2).
     *
     * @param array<string, ImportanceClass> $classes
     */
    private static function deck(array $classes): DeckValues
    {
        $notDerived = DeckValues::notDerived();

        return new DeckValues(
            ImportanceClasses::declared($classes)->toTerm('importanceClasses'),
            $notDerived->costPriority,
            $notDerived->rigidity,
            $notDerived->theta,
            $notDerived->epsilon,
            $notDerived->riskAttitude,
            $notDerived->planPrior,
        );
    }
}
