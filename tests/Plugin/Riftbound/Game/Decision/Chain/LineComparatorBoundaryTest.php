<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Plugin\Riftbound\Game\Decision\Chain\AlignmentStage;
use App\Plugin\Riftbound\Game\Decision\Chain\ChainView;
use App\Plugin\Riftbound\Game\Decision\Chain\CostPriorityStage;
use App\Plugin\Riftbound\Game\Decision\Chain\Dominance;
use App\Plugin\Riftbound\Game\Decision\Chain\Narrowing;
use App\Plugin\Riftbound\Game\Decision\Chain\ProfileStage;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;
use PHPUnit\Framework\TestCase;

/**
 * E3/2.16 — RFT-IA-005, « *le deck filtre, le profil départage, et aucun nombre ne traverse la frontière* »
 * (`LineComparator.php#frontiere`), lu deux fois : dans les IMPORTS des classes d'étage et dans les SIGNATURES de
 * leurs méthodes. Les étages 1 à 3 ne reçoivent jamais les poids ; l'étage 4 ne reçoit jamais les valeurs du deck ; ni
 * l'un ni l'autre ne reçoit la vue entière, qui porte les deux.
 */
final class LineComparatorBoundaryTest extends TestCase
{
    /** Les étages 1 à 3, et la forme commune des verdicts qu'ils partagent avec l'étage 4. */
    private const DECK_SIDE = [Dominance::class, AlignmentStage::class, CostPriorityStage::class, Narrowing::class];

    private const NOT_ON_THE_DECK_SIDE = ['\\Scoring\\', 'Core\\AI\\', 'SeatWeights', 'LinearFeatureScorer', 'Weight'];

    private const NOT_ON_THE_PROFILE_SIDE = ['\\Playbook\\', 'DeckValues', 'Dominance', 'Importance'];

    public function testTheDeckStagesImportNoWeight(): void
    {
        foreach (self::DECK_SIDE as $class) {
            foreach (self::imports($class) as $use) {
                foreach (self::NOT_ON_THE_DECK_SIDE as $forbidden) {
                    self::assertStringNotContainsString($forbidden, $use, $class);
                }
            }
        }
    }

    public function testTheProfileStageImportsNoDeckValue(): void
    {
        $imports = self::imports(ProfileStage::class);
        self::assertContains('App\\Core\\AI\\Scoring\\LinearFeatureScorer', $imports, 'the stage 4 calls the scorer');
        foreach ($imports as $use) {
            foreach (self::NOT_ON_THE_PROFILE_SIDE as $forbidden) {
                self::assertStringNotContainsString($forbidden, $use);
            }
        }
    }

    public function testTheDeckStagesReceiveNoWeight(): void
    {
        foreach (self::DECK_SIDE as $class) {
            self::assertNoParameterOfType($class, [SeatWeights::class, ChainView::class]);
        }
    }

    public function testTheProfileStageReceivesNoDeckValue(): void
    {
        self::assertNoParameterOfType(ProfileStage::class, [DeckValues::class, ChainView::class]);
    }

    /**
     * @param class-string       $class
     * @param list<class-string> $forbidden
     */
    private static function assertNoParameterOfType(string $class, array $forbidden): void
    {
        $seen = 0;
        foreach ((new \ReflectionClass($class))->getMethods() as $method) {
            foreach ($method->getParameters() as $parameter) {
                ++$seen;
                $type = (string) $parameter->getType();
                foreach ($forbidden as $type_) {
                    self::assertStringNotContainsString(
                        $type_,
                        $type,
                        sprintf('%s::%s($%s)', $class, $method->getName(), $parameter->getName()),
                    );
                }
            }
        }
        self::assertGreaterThan(0, $seen, $class);
    }

    /**
     * @param class-string $class
     *
     * @return list<string>
     */
    private static function imports(string $class): array
    {
        $file = (string) (new \ReflectionClass($class))->getFileName();
        preg_match_all('/^use\s+([^;]+);/m', (string) file_get_contents($file), $uses);

        return $uses[1];
    }
}
