<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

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
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Played\DeckFault;
use App\Plugin\CyberpunkTCG\Deck\Played\DeckRefused;
use App\Plugin\CyberpunkTCG\Deck\Played\GameDeckReader;
use App\Plugin\CyberpunkTCG\Deck\Played\TrackedPrintedCorpus;
use App\Plugin\CyberpunkTCG\Native\CyberpunkSearchSettings;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Starting a game of Cyberpunk TCG — cyberpunk E8/4.1, the first seat contract of the Core this plugin implements
 * (ADR 0662): `POST /api/sessions` on two Cyberpunk decks opens a `GameSession`, its two seats and its snapshot 0.
 *
 * <a id="le-snapshot-0"></a>
 * **The snapshot 0 is the origin the Rust engine makes** (`document/engine/http.md#origin`, ADR 0669): the six dice of
 * each seat at its Fixer, the three Legends face down in their zone and the main deck in place, both in list order, nothing shuffled, no hand, no request, turn 0.
 * Nothing is advanced here: the draw of the player who chooses (7.5.1, ADR 0670) and every later step of 7.5 → 7.9
 * are the snapshots `advance` writes (4.2). It is held to the schema of the state before it is written; a violation is
 * a defect of the engine, never a refusal, and raises ([where](CyberpunkRustEngine.php#valide)).
 *
 * <a id="les-refus"></a>
 * **Three refusals, each a `SessionSetupRefusedException`** (`422`): a deck that does not follow 7.3, every fault in
 * the message with the lines of the list it was read from (rule: the rules of its faults); a CPU seat whose
 * behaviour is not one of `CyberpunkCpuBehaviour` (rule `ADR 0663`, no rule of the rulebook decides a seat); a CPU seat
 * that searches on a machine that retains no budget (rule `ADR 0913`), said here and not at its first decision. The controller
 * already refuses an unknown behaviour before reaching here; the plugin repeats it for a caller that is not the
 * controller (`cyberpunk:game:init`, 4.4). Who plays which seat is not refused: the Core allows a human and a CPU at
 * either position, and nothing in 7.5 → 7.9 ties a seat to a controller.
 *
 * `$matchId` is not used: a game of Cyberpunk is one game, no match of several (ADR 0664).
 */
final readonly class CyberpunkSessionSetup implements GameSessionSetupInterface
{
    /** One game between two players (ADR 0664); the mode is the plugin's opaque id (`GameSession::$mode`). */
    public const string MODE = 'duel';

    /**
     * The phase column of a snapshot taken before the first turn: the state writes `phase: null` there, and the
     * column `game_snapshots.phase` is NOT NULL. It receives the plugin's opaque id of that moment.
     */
    public const string BEFORE_THE_FIRST_TURN = 'setup';

    /** The rule a refused deck answers when none of its faults names one (a list the reader could not read). */
    private const string DECK_RULE = '7.3';

    private const string SEATS_RULE = 'ADR 0663';

    private const string BUDGET_RULE = 'ADR 0913';

    public const string NO_BUDGET = 'the behaviour "mcts" needs a budget, and the engine applies none: '
        . '`search.playouts` is null in its settings (native_config.json).';

    private const string CORPUS = __DIR__ . '/../../Cards/cards.json';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private CyberpunkRustEngine $engine,
        private CyberpunkSearchSettings $search,
        private CyberpunkDeckText $lists = new CyberpunkDeckText(),
    ) {
    }

    public function supports(Game $game): bool
    {
        return CyberpunkGame::SLUG === $game->getSlug();
    }

    /** cyberpunk E8/3.1 — `CyberpunkCpuBehaviour`, its closed list. */
    public function seatBehaviours(): array
    {
        return array_map(
            static fn (CyberpunkCpuBehaviour $behaviour): SeatBehaviour => new SeatBehaviour(
                $behaviour->value,
                $behaviour->label(),
                $behaviour->description(),
            ),
            CyberpunkCpuBehaviour::cases(),
        );
    }

    public function defaultSeatBehaviour(): string
    {
        return CyberpunkCpuBehaviour::default()->value;
    }

    public function start(Game $game, array $seats, ?int $seed, string $matchId): StartedSession
    {
        return $this->write($game, $seats, $seed, $this->origin($seats, $seed));
    }

    /**
     * The session, its two seats and its snapshot 0, the origin already judged: what `start()` writes, and what a
     * declared game writes (`CyberpunkDeclaredGames`), its seed `null`.
     *
     * @param array<int, SeatRequest> $seats
     */
    public function write(Game $game, array $seats, ?int $seed, CyberpunkStatePayload $origin): StartedSession
    {
        $session = (new GameSession())
            ->setGame($game)
            ->setMode(self::MODE)
            ->setRngSeed($seed)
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
            ->setState($origin->payload)
            ->setSchemaVersion($origin->version)
            ->setTurnNumber($origin->turn())
            ->setPhase(self::BEFORE_THE_FIRST_TURN);
        $session->addSnapshot($snapshot);

        $this->entityManager->persist($session);
        foreach ($session->getSeats() as $seat) {
            $this->entityManager->persist($seat);
        }
        $this->entityManager->persist($snapshot);
        $this->entityManager->flush();

        return new StartedSession($session, $snapshot, ['next' => '7.5.1']);
    }

    /**
     * The origin the Rust engine makes of these seats' decks (ADR 0669), nothing written: for a seed, OR for the
     * declaration of a game without one (ADR 0665), which it judges against that origin (`document/engine/http.md#origin`).
     *
     * <a id="origine-refusee"></a>
     * **The engine refuses and PHP words the refusal** (cyberpunk E12/4.1): the route names one rule, where the screen
     * shows every fault with its lines — the list refused is
     * [read again here](../../Deck/Played/GameDeckReader.php#toutes-les-fautes) to say them all.
     *
     * @param array<int, SeatRequest>   $seats
     * @param array<string, mixed>|null $declared
     *
     * @throws SessionSetupRefusedException a deck, a seat, or a declaration refused
     */
    public function origin(array $seats, ?int $seed, ?array $declared = null): CyberpunkStatePayload
    {
        $decks = $this->requireSeats($seats);
        [$first, $second] = array_map(
            fn (Deck $deck): array => ['name' => (string) $deck->getName(), 'list' => $this->lists->of($deck)],
            $decks,
        );
        try {
            return $this->engine->origin([$first, $second], $seed, $declared);
        } catch (SessionSetupRefusedException $refused) {
            $reader = new GameDeckReader(TrackedPrintedCorpus::fromFile(self::CORPUS));
            foreach ($decks as $deck) {
                $this->read($reader, $deck);
            }

            throw $refused; // a list the engine refuses and PHP reads: the engine's own sentence
        }
    }

    /** 7.3 — the deck written back as its list, every fault of it thrown. */
    private function read(GameDeckReader $reader, Deck $deck): void
    {
        $text = $this->lists->of($deck);
        try {
            $reader->read($text);
        } catch (DeckRefused $refused) {
            $rules = $refused->rules();
            throw new SessionSetupRefusedException(
                self::refusal($refused, $text),
                [] === $rules ? self::DECK_RULE : implode(', ', $rules),
            );
        }
    }

    /** Every fault, each with the lines of the list it names — the list the deck was written back as. */
    private static function refusal(DeckRefused $refused, string $text): string
    {
        $lines = explode("\n", $text);
        $faults = array_map(
            static fn (DeckFault $fault): string => sprintf(
                '%s%s [%s]%s',
                null === $fault->rule ? '' : 'rule ' . $fault->rule . ': ',
                $fault->message,
                $fault->code,
                [] === $fault->lines ? '' : ' — ' . implode(' · ', array_map(
                    static fn (int $line): string => sprintf('line %d `%s`', $line, $lines[$line - 1] ?? ''),
                    $fault->lines,
                )),
            ),
            $refused->faults,
        );

        return sprintf('The deck « %s » is refused: %s.', $refused->title ?? '?', implode('; ', $faults));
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
                sprintf('A game of Cyberpunk TCG needs a seat at position %d.', $position),
                self::SEATS_RULE,
            );
            $this->assertBehaviour($seat);
            $decks[$position] = $seat->deck ?? throw new SessionSetupRefusedException(
                sprintf('The seat at position %d presents no deck.', $position),
                self::DECK_RULE,
            );
        }

        return [$decks[0], $decks[1]];
    }

    private function assertBehaviour(SeatRequest $seat): void
    {
        if (SeatController::Cpu !== $seat->controller) {
            return;
        }
        try {
            $behaviour = CyberpunkCpuBehaviour::fromName((string) $seat->behaviour);
        } catch (CyberpunkUnknownBehaviour $unknown) {
            throw new SessionSetupRefusedException(
                sprintf('The CPU at seat %d: %s', $seat->position, $unknown->getMessage()),
                self::SEATS_RULE,
            );
        }
        if (CyberpunkCpuBehaviour::Mcts === $behaviour && null === $this->search->board()) {
            throw new SessionSetupRefusedException(
                sprintf('The CPU at seat %d: %s', $seat->position, self::NO_BUDGET),
                self::BUDGET_RULE,
            );
        }
    }
}
