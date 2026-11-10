<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Game\Clock\ModeClock;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicTurn;
use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PointTempoReader;
use App\Plugin\Riftbound\Game\GameMode;
use App\Plugin\Riftbound\Game\ModeParameters;
use App\Plugin\Riftbound\Game\OvertimeRule;
use PHPUnit\Framework\TestCase;

/**
 * **`PointTempoReader`** (task E3/2.4) — `N(s) = ⌈(Victory − s) / k⌉`, `PT = N(adv) − N(moi)`, et l'écart en
 * overtime. Le Duel (`GameMode::Duel1v1`) porte Victory 8 et deux champs : `k` = 2 se lit de lui ; `k` = 1, qu'aucun
 * mode du moteur ne porte, se vérifie sur `turnsToVictory()`.
 */
final class PointTempoReaderTest extends TestCase
{
    private const SOURCE = __DIR__
        . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Evaluation/PointTempoReader.php';

    public function testTheDuelReadsVictoryEightAndTwoBattlefields(): void
    {
        $mode = ModeParameters::of(GameMode::Duel1v1);

        self::assertSame(8, $mode->victoryScore);
        self::assertSame(2, $mode->battlefieldCount);
    }

    /** Victory 8, `k` = 2 : 0, 7, 8 points → 4, 1, 0 ; au-delà de la victoire, 0 et jamais un négatif. */
    public function testTurnsToVictoryWithTwoPointsPerTurn(): void
    {
        $mode = ModeParameters::of(GameMode::Duel1v1);
        $read = fn (int $mine): mixed => $this->read($mine, 0, $mode)['turns_to_victory']->value;

        self::assertSame(4, $read(0));
        self::assertSame(1, $read(7));
        self::assertSame(0, $read(8));
        self::assertSame(0, $read(9));
        self::assertSame(
            [4, 4, 3, 3, 2, 2, 1, 1, 0],
            array_map(static fn (int $s): int => PointTempoReader::turnsToVictory($s, 8, 2), range(0, 8)),
            'la table d\'illustration de 07-5-3 §4',
        );
    }

    /** Victory 8, `k` = 1 : 0, 7, 8 points → 8, 1, 0. */
    public function testTurnsToVictoryWithOnePointPerTurn(): void
    {
        self::assertSame(8, PointTempoReader::turnsToVictory(0, 8, 1));
        self::assertSame(1, PointTempoReader::turnsToVictory(7, 8, 1));
        self::assertSame(0, PointTempoReader::turnsToVictory(8, 8, 1));
        self::assertSame(0, PointTempoReader::turnsToVictory(10, 8, 1));
    }

    /** `PT` est signé : positif quand je mène d'un palier, négatif quand je suis mené, nul à 5 contre 4. */
    public function testPointTempoIsSigned(): void
    {
        $mode = ModeParameters::of(GameMode::Duel1v1);

        self::assertSame(1, $this->read(4, 3, $mode)['point_tempo']->value);
        self::assertSame(-1, $this->read(3, 4, $mode)['point_tempo']->value);
        self::assertSame(0, $this->read(5, 4, $mode)['point_tempo']->value);
        self::assertSame(-4, $this->read(0, 8, $mode)['point_tempo']->value);

        $terms = $this->read(4, 3, $mode);
        self::assertSame(2, $terms['turns_to_victory']->value);
        self::assertSame(3, $terms['turns_to_victory:opponent']->value);
        self::assertSame('turns', $terms['turns_to_victory']->scale);
        self::assertSame('turns', $terms['turns_to_victory:opponent']->scale);
        self::assertSame('turns_difference', $terms['point_tempo']->scale);
    }

    /** Les quatre termes, toujours rendus ; hors overtime l'écart est `unavailable (not_overtime)`. */
    public function testOutsideOvertimeTheLeadIsUnavailableNeverOmitted(): void
    {
        $mode = ModeParameters::of(GameMode::Duel1v1);
        $declaredNotFinished = ModeClock::timeReachedAt(5, 0);

        foreach ([ModeClock::inert(), $declaredNotFinished] as $clock) {
            $terms = $this->read(6, 3, $mode, $clock);

            self::assertSame(
                ['turns_to_victory', 'turns_to_victory:opponent', 'point_tempo', 'point_tempo:overtime_lead'],
                array_keys($terms),
            );
            $lead = $terms['point_tempo:overtime_lead'];
            self::assertSame(TermStatus::Unavailable, $lead->status);
            self::assertSame(PointTempoReader::NOT_OVERTIME, $lead->reason);
            self::assertNull($lead->value);
        }
    }

    /** En overtime 408.2 : mon écart moins l'écart requis — atteint (≥ 0) ou non (< 0). */
    public function testInOvertimeTheLeadIsMyGapMinusTheWinningLead(): void
    {
        $mode = ModeParameters::of(GameMode::Duel1v1);
        $clock = ModeClock::timeReachedAt(5, 0)->afterTurnEnded($mode);
        self::assertTrue($clock->isOvertime());
        $required = $mode->winningLead();
        self::assertNotNull($required);

        $reached = $this->read(6, 4, $mode, $clock)['point_tempo:overtime_lead'];
        self::assertSame(TermStatus::Measured, $reached->status);
        self::assertSame(6 - 4 - $required, $reached->value);
        self::assertGreaterThanOrEqual(0, $reached->value);
        self::assertSame('points', $reached->scale);

        $notReached = $this->read(5, 4, $mode, $clock)['point_tempo:overtime_lead'];
        self::assertSame(5 - 4 - $required, $notReached->value);
        self::assertLessThan(0, $notReached->value);

        $behind = $this->read(3, 4, $mode, $clock)['point_tempo:overtime_lead'];
        self::assertSame(3 - 4 - $required, $behind->value);
    }

    /** Sous 408.4, aucun écart n'est exigé : `unavailable (no_winning_lead)`. */
    public function testWithoutAWinningLeadTheOvertimeLeadIsUnavailable(): void
    {
        $mode = ModeParameters::of(GameMode::Duel1v1, OvertimeRule::SingleElimination408_4);
        self::assertNull($mode->winningLead());
        $clock = ModeClock::timeReachedAt(5, 1)->afterTurnEnded($mode);

        $lead = $this->read(6, 4, $mode, $clock)['point_tempo:overtime_lead'];
        self::assertSame(TermStatus::Unavailable, $lead->status);
        self::assertSame(PointTempoReader::NO_WINNING_LEAD, $lead->reason);

        $outside = $this->read(6, 4, $mode, ModeClock::inert())['point_tempo:overtime_lead'];
        self::assertSame(PointTempoReader::NOT_OVERTIME, $outside->reason);
    }

    public function testAStateWithoutExactlyOneOpponentIsRefused(): void
    {
        $alone = new PublicFacts([0 => $this->seat(3)], [], [], new PublicTurn(1, 0, 'main'), []);

        $this->expectException(\InvalidArgumentException::class);
        (new PointTempoReader())->read($alone, 0, ModeParameters::of(GameMode::Duel1v1), ModeClock::inert());
    }

    /**
     * Rien de `Game\` hors `Game\Decision\`, `ModeParameters` et `Clock\ModeClock` (les types de la signature) ; rien
     * d'autre que le Core de l'évaluation.
     */
    public function testItImportsOnlyTheDecisionTheModeTheClockAndTheEvaluationCore(): void
    {
        $source = (string) file_get_contents(self::SOURCE);
        preg_match_all('/^use ([^;]+);/m', $source, $uses);

        self::assertNotEmpty($uses[1]);
        foreach ($uses[1] as $use) {
            self::assertMatchesRegularExpression(
                '/^App\\\\(Plugin\\\\Riftbound\\\\Game\\\\Decision\\\\|Plugin\\\\Riftbound\\\\Game\\\\ModeParameters$'
                . '|Plugin\\\\Riftbound\\\\Game\\\\Clock\\\\ModeClock$|Core\\\\Evaluation\\\\)/',
                $use,
            );
        }
        self::assertStringNotContainsString('function __construct', $source);
    }

    /** Victory Score, `k` et écart requis viennent du mode : aucun littéral numérique hors `declare(strict_types=1)`. */
    public function testNoNumericLiteral(): void
    {
        $source = str_replace('declare(strict_types=1);', '', (string) file_get_contents(self::SOURCE));
        $literals = [];
        foreach (token_get_all($source) as $token) {
            if (\is_array($token) && \in_array($token[0], [T_LNUMBER, T_DNUMBER], true)) {
                $literals[] = $token[1];
            }
        }

        self::assertSame([], $literals);
    }

    /** @return array<string, Term> */
    private function read(int $mine, int $theirs, ModeParameters $mode, ?ModeClock $clock = null): array
    {
        $facts = new PublicFacts(
            [0 => $this->seat($mine), 1 => $this->seat($theirs)],
            [],
            [],
            new PublicTurn(3, 0, 'main'),
            [],
        );

        return (new PointTempoReader())->read($facts, 0, $mode, $clock ?? ModeClock::inert());
    }

    private function seat(int $points): SeatPublicFacts
    {
        return new SeatPublicFacts(4, 30, 8, [], [], [], [], [], [], [], [], [], 0, $points, [], [], []);
    }
}
