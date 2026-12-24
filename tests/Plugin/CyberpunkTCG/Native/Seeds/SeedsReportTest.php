<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Seeds;

use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityGames;
use App\Plugin\CyberpunkTCG\Native\Seeds\PhpGame;
use App\Plugin\CyberpunkTCG\Native\Seeds\SeedsFinding;
use App\Plugin\CyberpunkTCG\Native\Seeds\SeedsReport;
use App\Plugin\CyberpunkTCG\Native\Seeds\SeedsTally;
use PHPUnit\Framework\TestCase;

/** The tracked result of the seeds more (cyberpunk E12/3.1): its findings, its counts, what it never reaches. */
final class SeedsReportTest extends TestCase
{
    public function test_it_publishes_the_findings_the_gestures_and_what_no_game_reaches(): void
    {
        $game = (new ParityGames(\dirname(__DIR__, 5)))->more(CpuBehaviour::Random)->current();
        $played = PhpGame::play($game);
        $tally = new SeedsTally('random');
        $tally->add($played, null);
        $tally->add(null, new SeedsFinding(SeedsFinding::PHP_FAILS, ['a', 'b'], 82, 'random', 'x|y', 'rang 3'));

        $report = (new SeedsReport([$tally], 156))->markdown();

        self::assertStringContainsString("| Parties | 2 |\n| Identiques à l'octet | 1 |\n| Écart | 0 |", $report);
        self::assertStringContainsString('| Lève en PHP seul | 1 |', $report);
        self::assertStringContainsString('| lève en PHP seul | `a` | `b` | 82 | `random` | x\|y | rang 3 |', $report);
        $passed = $played->exercised['action']['pass_turn'];
        self::assertStringContainsString('| `pass_turn` | ' . $passed . ' |', $report);
        self::assertMatchesRegularExpression('/^- \*\*Demandes\*\* : .*`order_replacements`.*, sur 12\.$/m', $report);
    }

    public function test_the_fingerprint_of_the_lot_names_its_games_in_order(): void
    {
        $games = (new ParityGames(\dirname(__DIR__, 5)))->more(CpuBehaviour::Random);
        $first = PhpGame::play($games->current());
        $games->next();
        $second = PhpGame::play($games->current());
        $lot = static function (PhpGame ...$played): string {
            $tally = new SeedsTally('random');
            foreach ($played as $game) {
                $tally->add($game, null);
            }

            return $tally->fingerprint();
        };

        self::assertSame(
            hash('sha256', $first->replay->fingerprint() . $second->replay->fingerprint()),
            $lot($first, $second),
        );
        self::assertNotSame($lot($first, $second), $lot($second, $first));
    }
}
