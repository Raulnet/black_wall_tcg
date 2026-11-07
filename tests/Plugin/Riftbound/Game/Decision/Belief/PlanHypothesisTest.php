<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Belief;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Game\Decision\Belief\OpponentPlanFamily;
use App\Plugin\Riftbound\Game\Decision\Belief\PlanHypothesis;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Les trois familles génériques du plan adverse et l'hypothèse sans preuve, contre la fiche 1.13 et son ⚖️ D1 :
 * trois familles, aucun nombre.
 */
final class PlanHypothesisTest extends TestCase
{
    /** Un enum qui grandit en silence est un vocabulaire qui change sans décision. */
    public function testThereAreExactlyThreeFamilies(): void
    {
        // Par réflexion : `cases()` est connu de PHPStan au cas près, donc un compte dessus serait « toujours vrai ».
        $cases = (new \ReflectionEnum(OpponentPlanFamily::class))->getCases();

        self::assertCount(3, $cases);
        self::assertSame(
            ['battlefield_pressure', 'long_term_resources', 'delayed_combo'],
            array_map(static fn (\ReflectionEnumBackedCase $c): int|string => $c->getBackingValue(), $cases),
        );
    }

    /** @return iterable<string, array{OpponentPlanFamily}> */
    public static function families(): iterable
    {
        foreach (OpponentPlanFamily::cases() as $family) {
            yield $family->value => [$family];
        }
    }

    #[DataProvider('families')]
    public function testAnUnsupportedHypothesisCarriesNoNumber(OpponentPlanFamily $family): void
    {
        $hypothesis = PlanHypothesis::unsupported($family);

        self::assertSame($family, $hypothesis->family);
        self::assertSame('plausibility', $hypothesis->plausibility->name);
        self::assertSame(TermStatus::Unavailable, $hypothesis->plausibility->status);
        self::assertSame('no_evidence', $hypothesis->plausibility->reason);
        self::assertNull($hypothesis->plausibility->value);
        self::assertNull($hypothesis->plausibility->scale);
        self::assertSame([], $hypothesis->evidence);
    }

    public function testAllNamesTheThreeFamiliesUnsupported(): void
    {
        $all = PlanHypothesis::all();

        self::assertSame(
            OpponentPlanFamily::cases(),
            array_map(static fn (PlanHypothesis $h): OpponentPlanFamily => $h->family, $all),
        );
        foreach ($all as $hypothesis) {
            self::assertNull($hypothesis->plausibility->value);
            self::assertSame(TermStatus::Unavailable, $hypothesis->plausibility->status);
        }
    }

    /** ⚖️ D1 : sans preuve, aucun nombre — même posé à la main. */
    public function testAMeasuredPlausibilityWithoutEvidenceIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"delayed_combo" hypothesis has no evidence');

        new PlanHypothesis(OpponentPlanFamily::DelayedCombo, Term::measured('plausibility', 'plausible', 'class'));
    }

    public function testAPlausibilityIsNamedSo(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"plausibility"');

        new PlanHypothesis(OpponentPlanFamily::BattlefieldPressure, Term::unavailable('pressure', 'no_evidence'));
    }
}
