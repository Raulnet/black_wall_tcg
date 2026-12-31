<?php

declare(strict_types=1);

namespace App\Tests\Core\Deck\Service;

use App\Core\Contract\PlaybookInterface;
use App\Core\Deck\Service\PlaybookService;
use App\Core\Game\Entity\Game;
use PHPUnit\Framework\TestCase;

/** « Ce jeu ne sert pas de livre » est `null`, jamais un livre vide ; aucun jeu du dépôt n'est nommé. */
final class PlaybookServiceTest extends TestCase
{
    public function test_a_game_finds_its_own_provider_and_no_other(): void
    {
        $one = self::provider('un-jeu');
        $other = self::provider('un-autre');
        $service = new PlaybookService([$one, $other]);

        self::assertSame($one, $service->provider((new Game())->setSlug('un-jeu')));
        self::assertSame($other, $service->provider((new Game())->setSlug('un-autre')));
        self::assertNull($service->provider((new Game())->setSlug('un-jeu-sans-livre')));
    }

    private static function provider(string $slug): PlaybookInterface
    {
        return new class ($slug) implements PlaybookInterface {
            public function __construct(private readonly string $slug)
            {
            }

            public function supports(Game $game): bool
            {
                return $this->slug === $game->getSlug();
            }

            public function playbook(string $list, array $question): array
            {
                return [];
            }

            public function play(string $play): array
            {
                return [];
            }

            public function plans(string $list, array $question): ?array
            {
                return null;
            }

            public function hand(string $list, array $question): ?array
            {
                return null;
            }

            public function plays(array $question): ?array
            {
                return null;
            }
        };
    }
}
