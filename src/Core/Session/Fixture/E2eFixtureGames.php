<?php

declare(strict_types=1);

namespace App\Core\Session\Fixture;

use App\Core\Contract\E2eFixtureGameInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\SeatRequest;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use App\Repository\UserRepository;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Le jeu d'une partie de fixture, son fournisseur (`E2eFixtureGameInterface`, résolu par `supports()`), et ses sièges
 * résolus dans la base courante : les listes par leur nom, le compte d'un siège humain par son `user`. Le Core ne nomme
 * aucun jeu ; il lit le slug du fichier.
 */
final readonly class E2eFixtureGames
{
    /** @param iterable<E2eFixtureGameInterface> $games */
    public function __construct(
        #[AutowireIterator('app.e2e_fixture_game')]
        private iterable $games,
        private GameRepository $gameRows,
        private DeckRepository $decks,
        private UserRepository $users,
    ) {
    }

    /**
     * @return array{Game, E2eFixtureGameInterface, list<SeatRequest>}
     *
     * @throws E2eFixtureRefused
     */
    public function resolve(E2eFixtureFile $file): array
    {
        $slug = (string) $file->data['game'];
        $game = $this->gameRows->findOneBy(['slug' => $slug])
            ?? throw E2eFixtureRefused::of($file->slug, sprintf('aucun jeu « %s » dans cette base', $slug));
        foreach ($this->games as $provider) {
            if ($provider->supports($game)) {
                return [$game, $provider, $this->seats($file, $game)];
            }
        }

        throw E2eFixtureRefused::of($file->slug, sprintf('le jeu « %s » n’a pas de partie de fixture', $slug));
    }

    /**
     * @return list<SeatRequest>
     *
     * @throws E2eFixtureRefused
     */
    private function seats(E2eFixtureFile $file, Game $game): array
    {
        $seats = [];
        foreach ((array) $file->data['seats'] as $position => $seat) {
            $deck = $this->deck($file, $game, (string) ($file->data['decks'][$position] ?? ''));
            $name = isset($seat['name']) ? (string) $seat['name'] : null;
            if ('human' !== ($seat['controller'] ?? null)) {
                $seats[] = SeatRequest::cpu((int) $position, (string) ($seat['behaviour'] ?? ''), $deck, $name);
                continue;
            }
            $user = $this->users->findOneBy(['username' => (string) ($seat['user'] ?? '')])
                ?? throw E2eFixtureRefused::of($file->slug, sprintf('aucun compte « %s »', $seat['user'] ?? ''));
            $seats[] = SeatRequest::human((int) $position, $deck, $name, $user);
        }

        return $seats;
    }

    /** @throws E2eFixtureRefused */
    private function deck(E2eFixtureFile $file, Game $game, string $name): Deck
    {
        return $this->decks->findOneBy(['name' => $name, 'game' => $game])
            ?? throw E2eFixtureRefused::of($file->slug, sprintf('aucune liste « %s »', $name));
    }
}
