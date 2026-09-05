<?php

declare(strict_types=1);

namespace App\Tests\Core\Mechanics;

use App\Core\Game\Entity\Game;
use App\Core\Mechanics\MechanicsBacklogService;
use App\Tests\Support\FixedMechanicsBacklog;
use PHPUnit\Framework\TestCase;

/**
 * **« Ce jeu ne dérive rien » et « ce jeu n'a rien à dériver » sont deux réponses opposées**
 * (task-77, tranche 2) — le seul contrat que ce service porte, et le piège que
 * `CardLegalityResolver` a déjà payé une fois ailleurs dans ce dépôt.
 *
 * Aucun jeu n'est nommé ici : le service ne connaît que des fournisseurs taggés, donc le test
 * n'en instancie aucun de plugin. C'est ce qui rend le garde vrai pour le second jeu qui
 * implémentera le contrat.
 */
final class MechanicsBacklogServiceTest extends TestCase
{
    public function test_a_game_without_provider_is_not_supported_and_gets_null(): void
    {
        $service = new MechanicsBacklogService([]);
        $game = $this->game('un-jeu-sans-moteur');

        self::assertFalse($service->supports($game));
        self::assertNull(
            $service->backlog($game),
            'Un tableau vide se lirait « ce moteur ne refuse plus rien » sur un jeu qui n’a pas de moteur.',
        );
    }

    public function test_an_empty_backlog_is_not_the_same_answer_as_no_provider(): void
    {
        $game = $this->game('un-jeu-au-moteur-complet');
        $service = new MechanicsBacklogService([new FixedMechanicsBacklog([], 'un-jeu-au-moteur-complet')]);

        self::assertTrue($service->supports($game));
        self::assertSame([], $service->backlog($game));
    }

    public function test_the_first_provider_that_supports_the_game_answers(): void
    {
        $game = $this->game('deux-fournisseurs');
        $row = [
            'mechanic' => 'famille:detail',
            'family' => 'famille',
            'detail' => 'detail',
            'rule' => null,
            'cards' => ['first' => 1, 'soleObstacle' => 1, 'shared' => 0],
            'soleObstacleCards' => [['id' => 'x-1', 'name' => 'X']],
            'sharedCards' => [],
        ];

        $service = new MechanicsBacklogService([
            new FixedMechanicsBacklog([], 'un-autre'),
            new FixedMechanicsBacklog([$row], 'deux-fournisseurs'),
        ]);

        self::assertSame([$row], $service->backlog($game));
    }

    private function game(string $slug): Game
    {
        $game = new Game();
        $game->setName($slug);
        $game->setSlug($slug);

        return $game;
    }
}
