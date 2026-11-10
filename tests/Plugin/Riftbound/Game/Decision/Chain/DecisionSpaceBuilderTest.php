<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionSpaceBuilder;
use App\Plugin\Riftbound\Game\Decision\Chain\Option;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionGroup;
use App\Plugin\Riftbound\Game\Decision\Evaluation\IncomparablePertinenceScale;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceScale;
use App\Plugin\Riftbound\Game\Decision\Evaluation\Theta;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use PHPUnit\Framework\TestCase;

/**
 * Task E3/2.14 — `DecisionSpaceBuilder`, `D(S)` depuis les pertinences et `θ` (guideline §7.2, `07-5-1` §8,
 * ⚖️ E3-2). Les niveaux et `θ` sont **déclarés en fixture** : aucun Playbook réel ne porte de `θ` mesuré, et la
 * discipline des `Declared*` les réserve aux tests. La frontière du dossier et l'absence de littéral numérique sont
 * tenues par `OptionTest`, qui couvre la source de `DecisionSpaceBuilder` comme les autres fichiers de `Chain/`.
 */
final class DecisionSpaceBuilderTest extends TestCase
{
    private const BOUNDS = ['marginal' => 3, 'relevant' => 5, 'highly_relevant' => 8];
    private const OTHER_SCALE = 'pertinence_0_5';

    public function testAMeasuredThetaRetainsTheOptionsAtOrAboveItsLevel(): void
    {
        $options = self::options();
        $space = (new DecisionSpaceBuilder())->build($options, self::rate([3, 5, 8, 4]), self::theta(5));

        self::assertTrue($space->thetaApplied());
        self::assertSame([$options[1], $options[2]], $space->retained, 'au niveau de θ (5) et au-dessus (8)');
        self::assertSame($options, $space->all);
        self::assertSame([], $space->unrated());
        self::assertSame(2, $space->flexibility());
        self::assertSame(['band' => 'relevant', 'level' => 5], $space->toArray()['theta']);
    }

    public function testTheOrderOfTheOfferIsKept(): void
    {
        $options = self::options();
        $space = (new DecisionSpaceBuilder())->build($options, self::rate([9, 0, 9, 9]), self::theta(5));

        self::assertSame([$options[0], $options[2], $options[3]], $space->retained);
    }

    public function testNothingReachingThetaIsACriticalSpace(): void
    {
        $space = (new DecisionSpaceBuilder())->build(self::options(), self::rate([0, 1, 2, 4]), self::theta(5));

        self::assertTrue($space->isCritical());
    }

    public function testOneOptionReachingThetaIsAForcedTurn(): void
    {
        $options = self::options();
        $space = (new DecisionSpaceBuilder())->build($options, self::rate([10, 9, 3, 0]), self::theta(10));

        self::assertSame([$options[0]], $space->retained);
        self::assertTrue($space->isForced());
    }

    /** Une pertinence inconnue n'écarte pas : l'option est retenue et marquée (`DecisionSpace.php#non-notee`). */
    public function testAnUnavailablePertinenceIsRetainedAndMarked(): void
    {
        $options = self::options();
        $pertinence = self::rate([2, 6, 1, 1]);
        $pertinence[$options[3]->group->id()] = Term::unavailable('pertinence', 'importance_classes_not_derived');
        $space = (new DecisionSpaceBuilder())->build($options, $pertinence, self::theta(5));

        self::assertSame([$options[1], $options[3]], $space->retained);
        self::assertSame([$options[3]], $space->unrated());
        $trace = $space->toArray();
        self::assertSame([$options[3]->group->id()], $trace['retained_unrated']);
        self::assertSame('unavailable', $trace['pertinence'][$options[3]->group->id()]['status']);
    }

    /** ⚖️ E3-2 — `θ` en aveu : `D(S) = A(S)`, rien n'est comparé, et la trace recopie la raison. */
    public function testAnAvowedThetaRetainsEverythingAndSaysSo(): void
    {
        $options = self::options();
        $pertinence = self::rate([0, 1, 2, 3]);
        $pertinence[$options[0]->group->id()] = Term::unavailable('pertinence', 'importance_classes_not_derived');
        $space = (new DecisionSpaceBuilder())->build($options, $pertinence, self::avowed());

        self::assertFalse($space->thetaApplied());
        self::assertSame($options, $space->retained);
        $trace = $space->toArray();
        self::assertFalse($trace['theta_applied']);
        self::assertSame(['unavailable' => DeckValues::NOT_DERIVED], $trace['theta']);
        self::assertSame($trace['all'], $trace['retained']);
        self::assertSame([$options[0]->group->id()], $trace['retained_unrated']);
    }

    /** Sous un aveu, aucun niveau n'est comparé, donc aucune échelle : une pertinence d'une autre échelle passe. */
    public function testAnAvowedThetaComparesNoScale(): void
    {
        $options = self::options();
        $pertinence = self::rate([0, 1, 2, 3]);
        $pertinence[$options[1]->group->id()] = Term::measured('pertinence', 4, self::OTHER_SCALE);
        $space = (new DecisionSpaceBuilder())->build($options, $pertinence, self::avowed());

        self::assertSame($options, $space->retained);
    }

    public function testAPertinenceOnAnotherScaleIsRefused(): void
    {
        $options = self::options();
        $pertinence = self::rate([6, 6, 6, 6]);
        $pertinence[$options[2]->group->id()] = Term::measured('pertinence', 4, self::OTHER_SCALE);

        $this->expectException(IncomparablePertinenceScale::class);
        $this->expectExceptionMessage('"' . self::OTHER_SCALE . '", not on "' . PertinenceScale::PROVISIONAL . '"');

        (new DecisionSpaceBuilder())->build($options, $pertinence, self::theta(5));
    }

    public function testANonIntegerLevelIsRefused(): void
    {
        $options = self::options();
        $pertinence = self::rate([6, 6, 6, 6]);
        $pertinence[$options[0]->group->id()] = Term::measured('pertinence', 5.5, PertinenceScale::PROVISIONAL);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('a level is an integer');

        (new DecisionSpaceBuilder())->build($options, $pertinence, self::theta(5));
    }

    public function testARefusedPertinenceIsRefused(): void
    {
        $options = self::options();
        $pertinence = self::rate([6, 6, 6, 6]);
        $pertinence[$options[0]->group->id()] = Term::refused('pertinence', 'fixture');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('never refused');

        (new DecisionSpaceBuilder())->build($options, $pertinence, self::theta(5));
    }

    /** Une option sans pertinence se refuse là où `DecisionSpace` tient ses invariants, une seule fois. */
    public function testAMissingPertinenceIsRefusedByTheSpace(): void
    {
        $options = self::options();
        $pertinence = self::rate([6, 6, 6, 6]);
        unset($pertinence[$options[1]->group->id()]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('never omitted');

        (new DecisionSpaceBuilder())->build($options, $pertinence, self::theta(5));
    }

    public function testNothingOfferedIsNothingRetained(): void
    {
        $space = (new DecisionSpaceBuilder())->build([], [], self::theta(5));

        self::assertSame([], $space->retained);
        self::assertTrue($space->isCritical());
    }

    /** @return list<Option> passer, deux « jouer Charm » pour deux étapes, et une option non classée */
    private static function options(): array
    {
        return [
            new Option(OptionGroup::pass(), ['pass']),
            new Option(OptionGroup::playStep('attack', 'force_combat'), ['play:charm:1:a', 'play:charm:2:a']),
            new Option(OptionGroup::playStep('control', 'clear_battlefield'), ['play:charm:1:b']),
            new Option(OptionGroup::unclassified('ogn-043-298'), ['play:other:1']),
        ];
    }

    /**
     * Des niveaux déclarés, un par option dans l'ordre de {@see self::options()}.
     *
     * @param list<int> $levels
     *
     * @return array<string, Term>
     */
    private static function rate(array $levels): array
    {
        $rated = [];
        foreach (self::options() as $index => $option) {
            $rated[$option->group->id()] = Term::measured('pertinence', $levels[$index], PertinenceScale::PROVISIONAL);
        }

        return $rated;
    }

    /** Un `θ` déclaré en fixture (⚖️ E3-2 : les valeurs déclarées n'existent qu'en test). */
    private static function theta(int $level): Theta
    {
        $scale = PertinenceScale::provisional()->withBounds(self::BOUNDS);

        return Theta::fromTerm(Term::measured('theta', $level, PertinenceScale::PROVISIONAL), $scale);
    }

    private static function avowed(): Theta
    {
        return Theta::unavailable(DeckValues::NOT_DERIVED);
    }
}
