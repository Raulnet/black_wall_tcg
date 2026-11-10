<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Game\Decision\Evaluation\IncomparablePertinenceScale;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceBand;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceScale;
use App\Plugin\Riftbound\Game\Decision\Evaluation\Theta;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;

/**
 * `θ` comme frontière de bande (task E3/1.9, `07-5-1` §3) : un `θ` mesuré l'est sur l'échelle de pertinence, un
 * aveu reste un aveu (⚖️ E3-2). Toute valeur de `θ` ci-dessous est une FIXTURE.
 */
final class ThetaTest extends TestCase
{
    private const DECKS = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Resources/Decks';

    /** Des bornes de fixture, jamais celles du jeu. */
    private const FIXTURE_BOUNDS = ['marginal' => 3, 'relevant' => 5, 'highly_relevant' => 8];

    public function testAMeasuredThetaGivesItsLevelAndNoBandWithoutBounds(): void
    {
        $theta = Theta::fromTerm(
            Term::measured('theta', 5, PertinenceScale::PROVISIONAL),
            PertinenceScale::provisional(),
        );

        self::assertTrue($theta->isAvailable());
        self::assertSame(5, $theta->level());
        self::assertNull($theta->band());
        self::assertNull($theta->reason());
    }

    public function testAMeasuredThetaBoundsTheBandOfItsLevel(): void
    {
        $scale = PertinenceScale::provisional()->withBounds(self::FIXTURE_BOUNDS);

        $relevant = Theta::fromTerm(Term::measured('theta', 5, PertinenceScale::PROVISIONAL), $scale);
        $marginal = Theta::fromTerm(Term::measured('theta', 3, PertinenceScale::PROVISIONAL), $scale);

        self::assertSame(PertinenceBand::Relevant, $relevant->band());
        self::assertSame(PertinenceBand::Marginal, $marginal->band());
    }

    public function testAThetaOnAnotherScaleIsRefused(): void
    {
        $this->expectException(IncomparablePertinenceScale::class);
        $this->expectExceptionMessage('two scales do not compare');

        Theta::fromTerm(Term::measured('theta', 3, 'pertinence_0_5'), PertinenceScale::provisional());
    }

    public function testAThetaOutsideTheScaleIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('a level is an integer of scale');

        Theta::fromTerm(Term::measured('theta', 11, PertinenceScale::PROVISIONAL), PertinenceScale::provisional());
    }

    public function testANonIntegerThetaIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('a level is an integer of scale');

        Theta::fromTerm(Term::measured('theta', 5.5, PertinenceScale::PROVISIONAL), PertinenceScale::provisional());
    }

    public function testARefusedThetaIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('never refused');

        Theta::fromTerm(Term::refused('theta', 'whatever'), PertinenceScale::provisional());
    }

    public function testAnAvowedThetaKeepsItsReason(): void
    {
        $theta = Theta::fromTerm(Term::unavailable('theta', 'format_v1'), PertinenceScale::provisional());

        self::assertFalse($theta->isAvailable());
        self::assertSame('format_v1', $theta->reason());
        self::assertNull($theta->band());
    }

    public function testAnUnavailableThetaHasNoLevel(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('not_derived');

        Theta::unavailable(DeckValues::NOT_DERIVED)->level();
    }

    public function testAnUnavailableThetaNeedsAReason(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Theta::unavailable(' ');
    }

    /**
     * Le `θ` d'un des 34 Playbooks suivis, lu tel quel : un aveu `not_derived` (⚖️ E2-7), que `fromTerm()` garde
     * comme `θ` indisponible — la 2.14 en fera `D(S) = A(S)`.
     */
    public function testTheThetaOfEveryTrackedPlaybookIsAnUnavailableTheta(): void
    {
        $loader = new DeckPlaybookLoader(self::DECKS);
        $slugs = $loader->declaredSlugs();
        self::assertCount(34, $slugs);

        foreach ($slugs as $slug) {
            $playbook = $loader->load($slug);
            self::assertNotNull($playbook, $slug);

            $theta = Theta::fromTerm($playbook->values->theta, PertinenceScale::provisional());

            self::assertFalse($theta->isAvailable(), $slug);
            self::assertSame(DeckValues::NOT_DERIVED, $theta->reason(), $slug);
        }
    }
}
