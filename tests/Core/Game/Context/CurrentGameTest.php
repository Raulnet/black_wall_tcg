<?php

declare(strict_types=1);

namespace App\Tests\Core\Game\Context;

use App\Core\Game\Context\CurrentGame;
use App\Core\Game\Entity\Game;
use App\Repository\GameRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

/**
 * The current game is a **session-backed default applied to every game-scoped screen**, so
 * a mistake in it is not a wrong page — it is the wrong game's cards under a url that says
 * otherwise, or a filter the reader cannot remove.
 *
 * Three rules carry the whole feature and each has a test that fails loudly if it moves:
 * an explicit url always wins and is remembered, `0` is the explicit way to say "none", and
 * an absent parameter means "apply the context".
 */
final class CurrentGameTest extends TestCase
{
    private Session $session;

    private CurrentGame $currentGame;

    /** @var array<int, Game> */
    private array $games = [];

    protected function setUp(): void
    {
        $this->games = [
            1 => $this->game(1, 'Riftbound'),
            3 => $this->game(3, 'Cyberpunk TCG'),
        ];

        $this->session = new Session(new MockArraySessionStorage());

        $requestStack = new RequestStack();
        $requestStack->push($this->requestWith($this->session));

        $repository = $this->createStub(GameRepository::class);
        $repository->method('find')->willReturnCallback(fn (mixed $id): ?Game => $this->games[$id] ?? null);

        $this->currentGame = new CurrentGame($requestStack, $repository);
    }

    public function test_a_first_visit_has_no_context(): void
    {
        self::assertNull($this->currentGame->get());
        self::assertNull($this->currentGame->apply(new Request()));
    }

    /**
     * The url is the authority. A link, a bookmark or a pasted address has to show what it
     * says — a page whose result depended on the session would not be shareable.
     */
    public function test_an_explicit_game_wins_and_is_remembered(): void
    {
        $this->currentGame->remember($this->games[3]);

        self::assertSame($this->games[1], $this->currentGame->apply(new Request(['game' => '1'])));
        self::assertSame($this->games[1], $this->currentGame->get());
    }

    public function test_an_absent_parameter_applies_the_stored_context(): void
    {
        $this->currentGame->remember($this->games[3]);

        self::assertSame($this->games[3], $this->currentGame->apply(new Request()));
    }

    /**
     * `game=0` and `game=` are the explicit "all games" — needed because an *absent*
     * parameter now means the opposite. Without them the remove-chip cross and the
     * "All games" entry would reload the very game they were meant to drop.
     */
    public function test_zero_and_empty_clear_the_context(): void
    {
        foreach (['0', ''] as $value) {
            $this->currentGame->remember($this->games[1]);

            self::assertNull($this->currentGame->apply(new Request(['game' => $value])));
            self::assertNull($this->currentGame->get());
        }
    }

    /**
     * An unknown id clears rather than falling back to the session: rendering game 1's cards
     * under an address that says game 99 is worse than rendering none.
     */
    public function test_an_unknown_game_clears_rather_than_falling_back(): void
    {
        $this->currentGame->remember($this->games[1]);

        self::assertNull($this->currentGame->apply(new Request(['game' => '99'])));
        self::assertNull($this->currentGame->get());
    }

    /**
     * `make db` renumbers the games, so a session opened before a rebuild carries an id that
     * no longer exists. Dropping the key leaves the next page merely context-less instead of
     * re-querying a dangling id on every request for the rest of the session.
     */
    public function test_a_context_pointing_at_a_deleted_game_is_dropped(): void
    {
        $this->currentGame->remember($this->games[1]);
        unset($this->games[1]);

        self::assertNull($this->currentGame->get());
        self::assertFalse($this->session->has('app.current_game'));
    }

    /**
     * The query bag a list view hands to its filter object. Going through the filter is what
     * makes a game inherited from the session produce the same removable chip and the same
     * "N of TOTAL" counter as one the reader typed.
     */
    public function test_it_injects_the_context_into_the_query_bag(): void
    {
        $this->currentGame->remember($this->games[3]);

        self::assertSame(
            ['q' => 'jinx', 'game' => 3],
            $this->currentGame->applyToQuery(new Request(['q' => 'jinx'])),
        );
    }

    public function test_the_query_bag_keeps_an_explicit_choice_over_the_context(): void
    {
        $this->currentGame->remember($this->games[3]);

        self::assertSame(
            ['game' => 1],
            $this->currentGame->applyToQuery(new Request(['game' => '1'])),
        );
    }

    private function game(int $id, string $name): Game
    {
        $game = (new Game())->setName($name)->setSlug(strtolower($name));

        // `Game::$id` is generated by Doctrine and has no setter — these tests need entities
        // that already have one, which is what the identity map would hand a controller.
        $property = new \ReflectionProperty(Game::class, 'id');
        $property->setValue($game, $id);

        return $game;
    }

    private function requestWith(Session $session): Request
    {
        $request = new Request();
        $request->setSession($session);

        return $request;
    }
}
