<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Plugin\Riftbound\Game\Decision\Chain\LineCostDimension;
use App\Plugin\Riftbound\Game\Decision\Chain\LineCostVector;
use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluationTerm;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\CostDimension;
use App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature;
use App\Plugin\Riftbound\Game\Decision\Scoring\StateReading;
use App\Tests\Plugin\Riftbound\Ast\Index\Classification\RulebookNumbers;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Task E3/1.14 — `LineCostVector` et `LineCostDimension`, les six dimensions du coût d'une ligne (`08-6-2`, `06-4-7`).
 * Aucun service : le vocabulaire fermé, ce que chaque dimension lit, les trois dérivées, la distinction d'avec la
 * réservation d'une étape (`#pas-reservation`), la forme du vecteur et ses refus. La frontière et l'absence de
 * littéral numérique du dossier sont dans {@see OptionTest}.
 */
final class LineCostVectorTest extends TestCase
{
    private const DIMENSION = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Chain/'
        . 'LineCostDimension.php';

    public function testSixDimensionsInTheirOrder(): void
    {
        self::assertSame(
            ['runes', 'cards', 'tempo', 'flexibility', 'commitment', 'lost_development'],
            array_map(
                static fn (\ReflectionEnumBackedCase $case): int|string => $case->getBackingValue(),
                (new \ReflectionEnum(LineCostDimension::class))->getCases(),
            ),
        );
    }

    public function testThreeAreDerivedAndHaveNoRuleOfTheirOwn(): void
    {
        $derived = array_filter(LineCostDimension::cases(), static fn (LineCostDimension $d): bool => $d->isDerived());
        self::assertSame(
            ['tempo', 'flexibility', 'commitment'],
            array_values(array_map(static fn (LineCostDimension $d): string => $d->value, $derived)),
        );
        foreach (LineCostDimension::cases() as $dimension) {
            self::assertSame($dimension->isDerived(), null === $dimension->rule(), $dimension->value);
        }
    }

    /** Chaque `reads()` est la valeur d'un cas existant de l'un des trois vocabulaires de lecture. */
    public function testEveryReadingExists(): void
    {
        $known = [];
        foreach ([ActionFeature::class, StateReading::class, EvaluationTerm::class] as $enum) {
            foreach ((new \ReflectionEnum($enum))->getCases() as $case) {
                $known[] = (string) $case->getBackingValue();
            }
        }
        foreach (LineCostDimension::cases() as $dimension) {
            self::assertContains($dimension->reads(), $known, $dimension->value);
        }
        self::assertSame(ActionFeature::EnergyCost->value, LineCostDimension::Runes->reads());
        self::assertSame(EvaluationTerm::PointTempo->value, LineCostDimension::Tempo->reads());
        self::assertSame(EvaluationTerm::Flexibility->value, LineCostDimension::Flexibility->reads());
    }

    /** Une dérivée lit un terme de l'évaluateur (bloc C) : son nom est un `EvaluationTerm`. */
    public function testDerivedDimensionsReadEvaluationTerms(): void
    {
        foreach (LineCostDimension::cases() as $dimension) {
            if ($dimension->isDerived()) {
                self::assertNotNull(EvaluationTerm::tryFrom($dimension->reads()), $dimension->value);
            }
        }
    }

    public function testEveryRuleIsInTheIndexOrTheRulebook(): void
    {
        $indexed = RulebookNumbers::indexed();
        foreach (LineCostDimension::cases() as $dimension) {
            $rule = $dimension->rule();
            if (null === $rule) {
                continue;
            }
            self::assertTrue(
                in_array($rule, $indexed, true) || RulebookNumbers::existsInRulebook($rule),
                $dimension->value . ' → ' . $rule,
            );
        }
    }

    /**
     * Une valeur de `CostDimension` (la réservation) reprise par nom doit être citée par `#pas-reservation`, et cette
     * section dit `runes` ≠ `energy`.
     */
    public function testNoReservationDimensionIsReusedSilently(): void
    {
        $source = (string) file_get_contents(self::DIMENSION);
        $start = strpos($source, '<a id="pas-reservation"></a>');
        self::assertNotFalse($start);
        $end = strpos($source, '*/', $start);
        self::assertNotFalse($end);
        $section = substr($source, $start, $end - $start);
        $reserved = array_map(static fn (CostDimension $d): string => $d->value, CostDimension::cases());
        foreach (LineCostDimension::cases() as $dimension) {
            if (in_array($dimension->value, $reserved, true)) {
                self::assertStringContainsString('`' . $dimension->value . '`', $section, $dimension->value);
            }
        }
        self::assertStringContainsString('`runes`', $section);
        self::assertStringContainsString('`energy`', $section);
        self::assertNotContains(LineCostDimension::Runes->value, $reserved);
    }

    public function testToArrayKeepsTheOrderAndWritesNull(): void
    {
        $vector = LineCostVector::fromArray([
            'lost_development' => null,
            'commitment' => 2,
            'flexibility' => null,
            'tempo' => -1,
            'cards' => 1,
            'runes' => 3,
        ]);
        self::assertSame([
            'runes' => 3,
            'cards' => 1,
            'tempo' => -1,
            'flexibility' => null,
            'commitment' => 2,
            'lost_development' => null,
        ], $vector->toArray());
        self::assertSame(3, $vector->at(LineCostDimension::Runes));
        self::assertNull($vector->at(LineCostDimension::Flexibility));
        self::assertSame(0, LineCostVector::fromArray(self::complete(0))->at(LineCostDimension::Cards));
    }

    /** @return iterable<string, array{array<mixed>, string}> */
    public static function refusals(): iterable
    {
        $missing = self::complete(null);
        unset($missing['commitment']);
        yield 'dimension manquante' => [$missing, 'The line cost dimension "commitment" is missing'];
        yield 'clef hors enum' => [self::complete(null) + ['energy' => 1], 'Unknown line cost dimension "energy"'];
        $float = self::complete(null);
        $float['runes'] = 1.5;
        yield 'valeur non entière' => [$float, 'The line cost "runes" must be an integer or null'];
        yield 'vecteur vide' => [[], 'The line cost dimension "runes" is missing'];
    }

    /** @param array<mixed> $data */
    #[DataProvider('refusals')]
    public function testRefusals(array $data, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        LineCostVector::fromArray($data);
    }

    /** @return array<string, int|null> */
    private static function complete(?int $value): array
    {
        $data = [];
        foreach (LineCostDimension::cases() as $dimension) {
            $data[$dimension->value] = $value;
        }

        return $data;
    }
}
