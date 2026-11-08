<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Exception\SeatWithoutDeck;
use App\Plugin\Riftbound\Game\Decision\Belief\Knowledge;
use App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Projection\Projection;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;

/**
 * **Le contexte `PlayGame` d'un siège, depuis une session et l'un de ses snapshots** (fiche 3.1) — la fabrique
 * de {@see PlayGameContext} (1.6) en partie. Elle vit à côté de {@see MulliganViewFactory} pour la même raison :
 * une composition se construit depuis des entités Doctrine, que `Game/Decision/` ne doit pas voir.
 *
 * <a id="sans-boardgame"></a>
 * ## Aucun `Boardgame` n'est restauré
 *
 * Rien de ce qu'elle rend n'en a besoin : les decklists viennent des decks des sièges, la Connaissance est
 * `Knowledge::empty()` et la Projection `Projection::none()` tant que la 3.9 ne les câble pas. Le snapshot n'est
 * lu que pour vérifier qu'il appartient à la session ; son contenu (l'historique public, 3.7) est la 3.9.
 *
 * <a id="decklist"></a>
 * ## La decklist est la composition de {@see RiftboundDeckCompositionBuilder}
 *
 * La « decklist » de la règle 103 : le deck principal, les runes, la légende, le Champion choisi, les champs de
 * bataille, et la réserve tenue hors de la pile. Une session ne déclare aucune substitution de réserve (le Duel
 * est une manche, le Bo3 de la 488 n'est pas modélisé) : la composition post-substitution d'un siège est donc
 * celle que le constructeur rend, la réserve jamais comptée dans `$mainCards`.
 *
 * <a id="adverse"></a>
 * ## La decklist adverse n'est construite que cochée
 *
 * Case `opponent_decklist` non cochée, la composition adverse **n'est pas construite** : le contexte ne la tient
 * sous aucune forme (RFT-IA-003, `PlayGameContext.php#absent`), et la fabrique ne la calcule pas pour la jeter.
 * Le deck adverse est pourtant exigé dans les deux cas : un siège sans deck est une session qui ne se
 * reconstruit plus ({@see SeatWithoutDeck}), et ce refus ne doit pas dépendre des cases cochées.
 */
final readonly class PlayGameContextFactory
{
    /** Le Duel : deux sièges, en positions 0 et 1. */
    private const SEATS = 2;

    public function __construct(private RiftboundDeckCompositionBuilder $compositions)
    {
    }

    public function contextFor(
        GameSession $session,
        GameSnapshot $snapshot,
        int $seat,
        InformationBoxes $boxes,
    ): PlayGameContext {
        if ($snapshot->getSession() !== $session) {
            throw new \InvalidArgumentException(sprintf(
                'Snapshot %d does not belong to session %s.',
                $snapshot->getSequence(),
                $session->getId() ?? '?',
            ));
        }

        if ($seat < 0 || $seat >= self::SEATS) {
            throw new \InvalidArgumentException(sprintf('A Duel has seats 0 and 1, not %d.', $seat));
        }

        $own = $this->deckOf($session, $seat);
        $opponent = $this->deckOf($session, self::SEATS - 1 - $seat);

        return new PlayGameContext(
            seatIndex: $seat,
            boxes: $boxes,
            ownDecklist: $this->compositions->build($own),
            knowledge: Knowledge::empty(),
            projection: Projection::none(),
            opponentDecklist: $boxes->has(InformationBox::OpponentDecklist)
                ? $this->compositions->build($opponent)
                : null,
        );
    }

    private function deckOf(GameSession $session, int $position): Deck
    {
        $deck = $session->getSeat($position)?->getDeck();

        return $deck ?? throw SeatWithoutDeck::at($position, $session->getId());
    }
}
