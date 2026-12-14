<?php

declare(strict_types=1);

namespace App\Core\Session\Service;

use App\Core\Contract\GameSessionJournalInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Exception\UnsupportedGameSessionException;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Résout le fournisseur de [`GameSessionJournalInterface`](../../Contract/GameSessionJournalInterface.php#lecture)
 * d'une partie
 * ([ADR 0819](../../../../docs/adr/0819-le-journal-d-une-partie-traverse-le-plugin-par-un-contrat-optionnel-du-core.md)).
 * Deux réponses distinctes : `supports()` dit si le jeu en a un, `serve()` le traverse et lève pour un jeu qui n'en a
 * pas ([deux réponses](../../Contract/GameSessionJournalInterface.php#deux-reponses)).
 */
final readonly class GameSessionJournalService
{
    /** @param iterable<GameSessionJournalInterface> $journals */
    public function __construct(
        #[AutowireIterator('app.game_session_journal')]
        private iterable $journals,
    ) {
    }

    public function supports(Game $game): bool
    {
        return null !== $this->journalFor($game);
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array<string, mixed>>
     */
    public function serve(GameSession $session, array $rows, ?int $forSeat): array
    {
        $game = $session->getGame()
            ?? throw new UnsupportedGameSessionException('This session is attached to no game.');
        $journal = $this->journalFor($game) ?? throw new UnsupportedGameSessionException(sprintf(
            'A game of "%s" serves no journal by seat.',
            (string) $game->getSlug(),
        ));

        return $journal->serve($session, $rows, $forSeat);
    }

    private function journalFor(Game $game): ?GameSessionJournalInterface
    {
        foreach ($this->journals as $journal) {
            if ($journal->supports($game)) {
                return $journal;
            }
        }

        return null;
    }
}
