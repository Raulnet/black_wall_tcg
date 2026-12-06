<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Repository\GameRepository;
use App\Repository\UserRepository;
use App\User\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * The deck builders and deck pages of Riftbound and One Piece render the SAME HTML as before the Cyberpunk builder
 * (cyberpunk E4/5.2, ADR 0564: « le constructeur de Riftbound et celui de One Piece ne bougent pas »).
 *
 * Each page is rendered for an empty deck of its owner, written in a transaction rolled back after the test — One
 * Piece's game written by {@see CardListOnePieceFixture}, as `DeckBuilderDelegationTest` does —; the
 * values a run cannot hold still — the deck's and the games' ids, a CSRF token — are replaced by a placeholder, and
 * the SHA-256 of what remains is compared to the one measured on `main` at `c96bf60b8`, before the task. A page that
 * moves by one byte fails here; the hash to write is printed in the failure.
 */
final class DeckBuilderHtmlUnchangedTest extends WebTestCase
{
    use CardListOnePieceFixture;

    /** Measured on `c96bf60b8` (the base of cyberpunk E4/5.2), the normalised page of an empty owned deck. */
    private const array EXPECTED = [
        'riftbound build' => '8f202ba2411076b9933c6cb37f2ae13fcd3a2f96c87ac1b784b7486ac729b09a',
        // Re-measured by ecrans E2/5.1 (ADR 0623): the page of a deck gained its « Edit » button
        // (`f8b0bac1…` on `66a98979d`, before that task); the builder did not move.
        'riftbound show' => '21e29fd943d278e956be52d8e3113bee56dcff2f9931eb822bca01628db56d0c',
        // Re-measured at the merge: one-piece E2/5.4, merged in between, gave this page its analysis drawer; then
        // one-piece E8/5.1 its tab bar and its panels (`d3cd6d11…` on `fe22c35f5`, before that task).
        'one_piece build' => '2d2291a413a872df0b470cf16cdce51f548c633875e66d6815ce58afc353466a',
        // Re-measured by ecrans E2/5.1: the same « Edit » button (`7b998037…` on `66a98979d`, before that task).
        'one_piece show' => '5a96197132a0b97c106bdc1863924cb99d3bbff20e3a0cf57157823f763eb095',
    ];

    private User $user;

    private Game $onePiece;

    protected function setUp(): void
    {
        $this->startOnePiece();
        $this->onePiece = $this->onePieceGame(false);
        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);
        $user = $users->findOneBy(['username' => 'player']);
        if ($user === null) {
            self::markTestSkipped('Fixtures absentes — lancer `make db-test`.');
        }
        $this->user = $user;
        $this->client->loginUser($user);
    }

    protected function tearDown(): void
    {
        $this->rollBackOnePiece();

        parent::tearDown();
    }

    public function test_the_pages_of_riftbound_and_one_piece_render_the_same_html_as_before(): void
    {
        $measured = [];
        foreach (['riftbound', 'one_piece'] as $slug) {
            $game = 'one_piece' === $slug ? $this->onePiece : $this->game($slug);
            $deck = $this->persistDeck($game);
            $measured[$slug.' build'] = $this->hash(sprintf('/decks/%d/build', $deck), $deck, $game);
            $measured[$slug.' show'] = $this->hash(sprintf('/decks/%d', $deck), $deck, $game);
        }

        self::assertSame(self::EXPECTED, $measured);
    }

    private function hash(string $url, int $deck, Game $game): string
    {
        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful($url);
        $html = (string) $this->client->getResponse()->getContent();
        $html = (string) preg_replace('#(/decks/)'.$deck.'\b#', '$1DECK', $html);
        $html = (string) preg_replace('#(data-deck-id=")'.$deck.'"#', '$1DECK"', $html);
        $html = (string) preg_replace('#([?&;]deck=)'.$deck.'\b#', '$1DECK', $html);
        foreach ([$game->getId() => 'GAME', $this->onePiece->getId() => 'ONE_PIECE'] as $id => $name) {
            $html = (string) preg_replace(
                '#((?:game|data-game-id)(?:=|=")|game: ?|/games/|name="game" value=")'.$id.'\b#',
                '$1'.$name,
                $html,
            );
        }
        $html = (string) preg_replace('#(name="_token" value=")[^"]*"#', '$1TOKEN"', $html);
        $html = (string) preg_replace('#(name="_csrf_token" value=")[^"]*"#', '$1TOKEN"', $html);

        return hash('sha256', $html);
    }

    private function game(string $slug): Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);
        $game = $games->findOneBy(['slug' => $slug]);
        if (!$game instanceof Game) {
            self::markTestSkipped(sprintf('Corpus %s absent — lancer `make db-test`.', $slug));
        }

        return $game;
    }

    private function persistDeck(Game $game): int
    {
        $entityManager = $this->entityManager();
        $deck = (new Deck())->setName('E4 5.2 html')->setImported(false)
            ->setGame($entityManager->find(Game::class, $game->getId()))
            ->setOwner($entityManager->find(User::class, $this->user->getId()));
        $entityManager->persist($deck);
        $entityManager->flush();

        return (int) $deck->getId();
    }

}
