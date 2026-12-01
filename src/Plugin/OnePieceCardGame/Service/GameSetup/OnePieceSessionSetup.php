<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Core\Contract\GameSessionSetupInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Core\Session\Exception\SessionSetupRefusedException;
use App\Core\Session\SeatBehaviour;
use App\Core\Session\SeatRequest;
use App\Core\Session\StartedSession;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyName;
use App\Plugin\OnePieceCardGame\Game\Setup\DeckRefused;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Starting a game of One Piece Card Game — one-piece E5/4.3, the first of the three seat contracts of the Core
 * (ADR 0364): `POST /api/sessions` on two One Piece decks opens a `GameSession`, its two seats and its snapshot 0.
 *
 * <a id="la-porte"></a>
 * **The one class outside `Game/` that names the Draft engine** — and it does not carry the Draft attribute. The
 * engine stays in Draft; this is its door, and the Draft guard (`DraftGuardTest`) names this file as the only one
 * allowed to cross it. Every other class of the plugin outside `Game/` still names none.
 *
 * <a id="le-snapshot-0"></a>
 * **The snapshot 0 is the state BEFORE the setup** (ADR 0365): `DraftRules::origin()` as it is — both Leaders in
 * their Leader area, both decks in list order and unshuffled, the ten DON!! of each seat in its DON!! deck, no hand,
 * no Life, turn 0, no request, and the version of the CardAst artefacts of the two lists (ADR 0366). Nothing is
 * advanced here: the shuffle (5.2.1.2) and every later step of 5.2.1 are the snapshots `advance` writes.
 *
 * <a id="les-refus"></a>
 * **Three refusals, each a `SessionSetupRefusedException`** (`422`): a deck that does not follow 5.1.2, with every
 * line of `DeckCheck` in the message (rule `5.2.1.1`); a human at seat 1, since the human is always seat 0, and a CPU
 * seat whose behaviour is not one of `seatBehaviours()` (rule `ADR 0365`, no rule of the rulebook decides a seat).
 */
final readonly class OnePieceSessionSetup implements GameSessionSetupInterface
{
    /** One Piece is played by two players; the mode is the plugin's opaque id (`GameSession::$mode`). */
    public const string MODE = 'duel';

    /**
     * The phase column of a snapshot taken before the first turn. The state writes `phase: null` there (6.1.1, no turn
     * has begun) and the column `game_snapshots.phase` is NOT NULL: it receives the plugin's opaque id of that moment,
     * never a phase of 6.2 → 6.6.
     */
    public const string BEFORE_THE_FIRST_TURN = 'setup';

    private const string SEATS_RULE = 'ADR 0365';
    private const string DECK_RULE = '5.2.1.1';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private OnePieceDeckText $lists = new OnePieceDeckText(),
    ) {
    }

    public function supports(Game $game): bool
    {
        return OnePieceGame::SLUG === $game->getSlug();
    }

    /** ADR 0365 — `random_legal:kind`, and only it. */
    public function seatBehaviours(): array
    {
        return [new SeatBehaviour(
            PolicyName::RandomLegalKind->value,
            'Random legal — by kind',
            'Tire au hasard, à la graine, un genre d\'action parmi ceux que l\'offre contient, puis une action de ce '
            . 'genre : un aveu nommé, sans aucune préférence (E5-9). Le seul comportement offert (ADR 0365).',
        )];
    }

    public function defaultSeatBehaviour(): string
    {
        return PolicyName::RandomLegalKind->value;
    }

    public function start(Game $game, array $seats, ?int $seed, string $matchId): StartedSession
    {
        [$deck0, $deck1] = $this->requireSeats($seats);
        $origin = $this->origin($seed, $deck0, $deck1);

        $session = (new GameSession())
            ->setGame($game)
            ->setMode(self::MODE)
            ->setRngSeed($origin->seed)
            ->setStatus(SessionStatus::Setup);
        foreach ([$seats[0], $seats[1]] as $seat) {
            $session->addSeat((new GameSessionSeat())
                ->setPosition($seat->position)
                ->setController($seat->controller)
                ->setBehaviour($seat->behaviour)
                ->setDisplayName($seat->displayName)
                ->setDeck($seat->deck)
                ->setUser($seat->user));
        }
        $snapshot = (new GameSnapshot())
            ->setSequence(0)
            ->setState($origin->toArray())
            ->setSchemaVersion(GameStateVersion::CURRENT)
            ->setTurnNumber($origin->turn)
            ->setPhase(self::BEFORE_THE_FIRST_TURN);
        $session->addSnapshot($snapshot);

        $this->entityManager->persist($session);
        foreach ($session->getSeats() as $seat) {
            $this->entityManager->persist($seat);
        }
        $this->entityManager->persist($snapshot);
        $this->entityManager->flush();

        return new StartedSession($session, $snapshot, ['next' => '5.2.1.2', 'artefacts' => $origin->artefacts]);
    }

    /** 5.2.1.1 — the two decks presented, checked against 5.1.2 by the engine itself (`DeckCheck`). */
    private function origin(?int $seed, Deck $deck0, Deck $deck1): GameState
    {
        try {
            return DraftRules::origin(new TrackedCorpus(), $seed, $this->lists->of($deck0), $this->lists->of($deck1));
        } catch (DeckRefused $refused) {
            throw new SessionSetupRefusedException($refused->getMessage(), self::DECK_RULE);
        }
    }

    /**
     * @param array<int, SeatRequest> $seats
     *
     * @return array{0: Deck, 1: Deck}
     */
    private function requireSeats(array $seats): array
    {
        $decks = [];
        foreach ([0, 1] as $position) {
            $seat = $seats[$position] ?? throw new SessionSetupRefusedException(
                sprintf('A game of One Piece needs a seat at position %d.', $position),
                self::SEATS_RULE,
            );
            $this->assertController($seat, $position);
            $decks[$position] = $seat->deck ?? throw new SessionSetupRefusedException(
                sprintf('The seat at position %d presents no deck.', $position),
                self::DECK_RULE,
            );
        }

        return [$decks[0], $decks[1]];
    }

    private function assertController(SeatRequest $seat, int $position): void
    {
        if (SeatController::Human === $seat->controller && 0 !== $position) {
            throw new SessionSetupRefusedException(
                sprintf('The human plays seat 0; seat %d is human.', $position),
                self::SEATS_RULE,
            );
        }
        $offered = array_map(static fn (SeatBehaviour $behaviour): string => $behaviour->id, $this->seatBehaviours());
        if (SeatController::Cpu === $seat->controller && !in_array($seat->behaviour, $offered, true)) {
            throw new SessionSetupRefusedException(
                sprintf(
                    'The CPU at seat %d asks for behaviour "%s"; One Piece offers %s.',
                    $position,
                    (string) $seat->behaviour,
                    implode(', ', $offered),
                ),
                self::SEATS_RULE,
            );
        }
    }
}
