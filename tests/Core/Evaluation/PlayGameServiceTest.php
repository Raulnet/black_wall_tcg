<?php

declare(strict_types=1);

namespace App\Tests\Core\Evaluation;

use App\Core\Contract\PlayGameInterface;
use App\Core\Evaluation\PlayGameService;
use App\Core\Evaluation\Term;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use PHPUnit\Framework\TestCase;

/**
 * **« Ce jeu n'a pas de contexte de jeu » et « ce contexte n'a aucun terme » sont deux réponses
 * opposées** — le seul contrat que ce service porte, celui de `MechanicsBacklogServiceTest`.
 *
 * Aucun jeu n'est nommé ici : le service ne connaît que des fournisseurs taggés, donc le test
 * n'instancie aucun plugin, seulement des fournisseurs factices.
 */
final class PlayGameServiceTest extends TestCase
{
    public function test_a_supported_game_gets_what_its_provider_answers(): void
    {
        $terms = ['un-terme' => Term::measured('un-terme', 3, 'une-echelle')];
        $service = new PlayGameService([$this->provider('un-jeu', $terms)]);

        self::assertTrue($service->supports($this->game('un-jeu')));
        self::assertSame($terms, $service->playGame($this->session('un-jeu'), new GameSnapshot(), 0, ['une-case']));
    }

    public function test_a_game_without_provider_is_not_supported_and_gets_null(): void
    {
        $service = new PlayGameService([]);

        self::assertFalse($service->supports($this->game('un-jeu-sans-contexte')));
        self::assertNull(
            $service->playGame($this->session('un-jeu-sans-contexte'), new GameSnapshot(), 0, []),
            'Un tableau vide se lirait « aucun terme » sur un jeu qui n’a pas de contexte de jeu.',
        );
    }

    public function test_an_empty_answer_is_passed_through_and_not_confused_with_null(): void
    {
        $service = new PlayGameService([$this->provider('un-jeu-sans-terme', [])]);

        self::assertTrue($service->supports($this->game('un-jeu-sans-terme')));
        self::assertSame([], $service->playGame($this->session('un-jeu-sans-terme'), new GameSnapshot(), 1, []));
    }

    public function test_the_first_provider_that_supports_the_game_answers(): void
    {
        $first = ['premier' => Term::unavailable('premier', 'une-raison')];
        $second = ['second' => Term::refused('second', 'une-autre-raison')];
        $service = new PlayGameService([
            $this->provider('un-autre', []),
            $this->provider('deux-fournisseurs', $first),
            $this->provider('deux-fournisseurs', $second),
        ]);

        self::assertSame($first, $service->playGame($this->session('deux-fournisseurs'), new GameSnapshot(), 0, []));
    }

    public function test_a_session_without_game_gets_null(): void
    {
        $service = new PlayGameService([$this->provider('un-jeu', [])]);

        self::assertNull($service->playGame(new GameSession(), new GameSnapshot(), 0, []));
    }

    /**
     * @param array<string, Term> $terms
     */
    private function provider(string $slug, array $terms): PlayGameInterface
    {
        return new class ($slug, $terms) implements PlayGameInterface {
            /** @param array<string, Term> $terms */
            public function __construct(private readonly string $slug, private readonly array $terms)
            {
            }

            public function supports(Game $game): bool
            {
                return $game->getSlug() === $this->slug;
            }

            public function playGame(GameSession $session, GameSnapshot $snapshot, int $seat, array $boxes): array
            {
                return $this->terms;
            }
        };
    }

    private function session(string $slug): GameSession
    {
        $session = new GameSession();
        $session->setGame($this->game($slug));

        return $session;
    }

    private function game(string $slug): Game
    {
        $game = new Game();
        $game->setName($slug);
        $game->setSlug($slug);

        return $game;
    }
}
