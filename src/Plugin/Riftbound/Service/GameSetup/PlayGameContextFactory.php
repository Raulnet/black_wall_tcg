<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Exception\SeatWithoutDeck;
use App\Plugin\Riftbound\Game\Decision\Belief\BeliefService;
use App\Plugin\Riftbound\Game\Decision\Belief\Knowledge;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory;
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
 * Rien de ce qu'elle rend n'en a besoin : les decklists viennent des decks des sièges, la Connaissance de
 * l'historique public du siège, et la Projection est `Projection::none()` (E5). Le snapshot dit à quel rang
 * s'arrête cet historique ; son état complet n'est jamais lu ici.
 *
 * <a id="connaissance"></a>
 * ## La Connaissance : l'historique public du siège, et ses cases (fiche 3.9)
 *
 * L'historique est celui de {@see PublicHistoryFactory} (3.7) pour CE siège, **jusqu'au rang du snapshot inclus** —
 * la suite des masques que ce siège a reçus, et rien d'autre (⚖️ D2). La Connaissance en est le recalcul par
 * {@see BeliefService::rebuild()} (3.8), avec les cases du contexte et les compositions que la partie a montées
 * (fiche 3.8, `#reconciliation-3-8` : la clef de composition EST le `cardId` d'une instance) ;
 * la liste adverse ne lui est passée que cochée (`#adverse`). Recalculée à chaque appel, jamais stockée : le
 * snapshot ne porte pas de Connaissance, et `extend()` (le pas de plus) n'a pas d'appelant ici — un contexte se
 * demande pour un snapshot, pas pour une suite. {@see Knowledge::empty()} ne reste qu'aux contextes construits à la
 * main, sans session (les tests de la 1.6).
 *
 * <a id="deck-vide"></a>
 * ## Un Main Deck vide est un refus, pas une case retirée
 *
 * `draw_probabilities` cochée sur un rang où le Main Deck du siège (ou, sa liste cochée, celui d'en face) est vide
 * fait lever le calculateur (fiche 2.14, `DrawProbabilityCalculator` `#refus`, un `\InvalidArgumentException`
 * « *A draw probability needs a deck to draw from* ») : la 315.4.b.2 fait piocher après le Burn Out (432), dans un
 * deck que le masque ne décrit pas encore. La fabrique le laisse passer tel quel plutôt que de décocher la case
 * pour ce pas : une case cochée que la Connaissance ne porterait pas changerait en silence ce que l'appelant a
 * demandé, alors qu'un refus se voit. Les cases du niveau 1 se servent sur ce même rang.
 *
 * <a id="precalcule"></a>
 * ## Le Playbook v2, l'index du deck et la classification (task E3/3.2)
 *
 * Les trois lectures précalculées du contexte (`PlayGameContext#precalcule`, ⚖️ E3-6) viennent de
 * {@see SeatOfflineReadings} pour le deck du siège : l'index **au niveau des cases du siège** (le fichier suivi au
 * niveau 1, recompilé en mémoire sous toute autre case, jamais écrit), absentes et dites quand le deck n'a pas de
 * Playbook v2 ou que l'index général manque. La fabrique ne lit jamais l'AST.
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

    public function __construct(
        private RiftboundDeckCompositionBuilder $compositions,
        private PublicHistoryFactory $histories,
        private BeliefService $beliefs,
        private SeatOfflineReadings $offline,
    ) {
    }

    public function contextFor(
        GameSession $session,
        GameSnapshot $snapshot,
        int $seat,
        InformationBoxes $boxes,
    ): PlayGameContext {
        return $this->contextOn($session, $this->historyFor($session, $snapshot, $seat), $boxes);
    }

    /**
     * <a id="historique"></a>
     * **L'historique public du siège jusqu'au rang du snapshot inclus** — celui sur lequel {@see self::contextFor()}
     * recalcule la Connaissance, servi à part pour que `RiftboundPlayGame` le passe à l'évaluateur sans le projeter
     * une seconde fois (task E3/3.4). Les refus sont ceux de `contextFor()`, dans le même ordre.
     */
    public function historyFor(GameSession $session, GameSnapshot $snapshot, int $seat): PublicHistory
    {
        if ($snapshot->getSession() !== $session) {
            throw new \InvalidArgumentException(sprintf(
                'Snapshot %d does not belong to session %s.',
                $snapshot->getSequence(),
                $session->getId() ?? '?',
            ));
        }

        self::assertDuelSeat($seat);
        // `#adverse` : un siège sans deck est refusé avant toute projection, quelles que soient les cases.
        $this->deckOf($session, $seat);
        $this->deckOf($session, self::SEATS - 1 - $seat);

        return $this->histories->forSeat($session, $seat, $snapshot->getSequence());
    }

    /**
     * <a id="sur-un-historique"></a>
     * **Le contexte du siège de cet historique, sur cet historique** — la moitié de {@see self::contextFor()} qui ne
     * lit aucun snapshot en base : le coureur de scénario l'appelle sur une session EN MÉMOIRE, dont il projette
     * lui-même l'état de la décision (task E3/3.4). La session ne sert qu'à ses sièges et à leurs decks.
     */
    public function contextOn(GameSession $session, PublicHistory $history, InformationBoxes $boxes): PlayGameContext
    {
        $seat = $history->seatIndex;
        self::assertDuelSeat($seat);

        $ownDeck = $this->deckOf($session, $seat);
        $own = $this->compositions->build($ownDeck);
        $opponentDeck = $this->deckOf($session, self::SEATS - 1 - $seat);
        $opponent = $boxes->has(InformationBox::OpponentDecklist) ? $this->compositions->build($opponentDeck) : null;

        $offline = $this->offline->of($ownDeck, $boxes);

        return new PlayGameContext(
            seatIndex: $seat,
            boxes: $boxes,
            ownDecklist: $own,
            knowledge: $this->beliefs->rebuild($history, $boxes, $own, $opponent),
            projection: Projection::none(),
            opponentDecklist: $opponent,
            deckIndex: $offline['deckIndex'],
            playbook: $offline['playbook'],
            classification: $offline['classification'],
        );
    }

    private static function assertDuelSeat(int $seat): void
    {
        if ($seat < 0 || $seat >= self::SEATS) {
            throw new \InvalidArgumentException(sprintf('A Duel has seats 0 and 1, not %d.', $seat));
        }
    }

    private function deckOf(GameSession $session, int $position): Deck
    {
        $deck = $session->getSeat($position)?->getDeck();

        return $deck ?? throw SeatWithoutDeck::at($position, $session->getId());
    }
}
