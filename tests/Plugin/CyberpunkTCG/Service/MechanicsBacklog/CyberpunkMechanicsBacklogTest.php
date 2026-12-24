<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\MechanicsBacklog;

use App\Core\Game\Entity\Game;
use App\Core\Mechanics\MechanicsBacklogService;
use App\Plugin\CyberpunkTCG\Service\MechanicsBacklog\CyberpunkMechanicsBacklog;
use App\Plugin\CyberpunkTCG\Service\MechanicsBacklog\RegisterCause;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The backlog of this plugin (cyberpunk E8/4.10): on the TRACKED register an empty answer, distinct from « this game
 * cannot answer »; on a register injected from another directory, its rows.
 */
final class CyberpunkMechanicsBacklogTest extends KernelTestCase
{
    private string $dir = '';

    protected function tearDown(): void
    {
        if ('' !== $this->dir) {
            unlink($this->dir . '/' . CyberpunkMechanicsBacklog::REGISTER);
            rmdir(\dirname($this->dir . '/' . CyberpunkMechanicsBacklog::REGISTER));
            rmdir(\dirname($this->dir . '/' . CyberpunkMechanicsBacklog::REGISTER, 2));
            rmdir($this->dir);
        }
        parent::tearDown();
    }

    /**
     * The tracked register answers one row: Burn Bright's two lines, unread while `[BREACH]` and `[CHROME X]` wait for
     * their rules (ADR 0805, cyberpunk E1/1.7) — every other line of the corpus is executed.
     */
    public function test_the_core_service_resolves_this_plugin_and_its_tracked_register_answers_burn_bright(): void
    {
        self::bootKernel();
        $service = self::getContainer()->get(MechanicsBacklogService::class);
        \assert($service instanceof MechanicsBacklogService);
        $register = json_decode(
            (string) file_get_contents(self::projectDir() . '/' . CyberpunkMechanicsBacklog::REGISTER),
            true,
            flags: \JSON_THROW_ON_ERROR,
        );

        self::assertTrue($service->supports(self::game('cyberpunk_tcg')));
        self::assertSame(2, $register['total']['skipped']);
        self::assertSame(array_column(RegisterCause::cases(), 'value'), $register['causes'], 'one vocabulary');
        $rows = $service->backlog(self::game('cyberpunk_tcg'));
        self::assertNotNull($rows);
        self::assertSame([['unparsed', 'SET-EDGERUNNERS-BURN-BRIGHT']], array_map(
            static fn (array $row): array => [$row['mechanic'], $row['family']],
            $rows,
        ));
        self::assertSame(
            ['wired-reaver', 'zhuo-maine-s-answer'],
            array_column($rows[0]['soleObstacleCards'], 'id'),
        );
        self::assertNull($service->backlog(self::game('magic')));
    }

    public function test_it_answers_for_this_game_only(): void
    {
        $backlog = new CyberpunkMechanicsBacklog(self::projectDir());

        self::assertTrue($backlog->supports(self::game('cyberpunk_tcg')));
        self::assertFalse($backlog->supports(self::game('riftbound')));
        self::assertFalse($backlog->supports(self::game('one_piece')));
    }

    public function test_an_injected_register_with_a_skipped_line_gives_its_row(): void
    {
        $this->dir = sys_get_temp_dir() . '/cyberpunk-backlog-' . bin2hex(random_bytes(4));
        mkdir(\dirname($this->dir . '/' . CyberpunkMechanicsBacklog::REGISTER), 0o777, true);
        file_put_contents($this->dir . '/' . CyberpunkMechanicsBacklog::REGISTER, (string) json_encode([
            'game' => 'cyberpunk_tcg',
            'sets' => ['S1' => ['cards' => 1, 'cardsExecuted' => 0, 'cardsWithoutAbility' => 0]],
            'cards' => [['card' => 'alpha', 'sets' => ['S1'], 'lines' => [
                ['index' => 0, 'genre' => 'triggered', 'state' => 'skipped', 'cause' => 'verb', 'missing' => ['verb:steal']],
            ]]],
        ]));

        $rows = (new CyberpunkMechanicsBacklog($this->dir))->backlog(self::game('cyberpunk_tcg'));

        self::assertSame(['verb:steal'], array_column($rows, 'mechanic'));
        self::assertSame(['first' => 1, 'soleObstacle' => 1, 'shared' => 0], $rows[0]['cards']);
    }

    public function test_a_missing_register_throws_rather_than_answering_nothing(): void
    {
        $this->expectException(\RuntimeException::class);
        (new CyberpunkMechanicsBacklog(sys_get_temp_dir() . '/no-such-project'))->backlog(self::game('cyberpunk_tcg'));
    }

    private static function projectDir(): string
    {
        return \dirname(__DIR__, 5);
    }

    private static function game(string $slug): Game
    {
        $game = new Game();
        $game->setSlug($slug);

        return $game;
    }
}
