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
use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;
use App\Plugin\CyberpunkTCG\Game\Deck\DeckFault;
use App\Plugin\CyberpunkTCG\Game\Deck\DeckRefused;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeck;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeckReader;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Policy\UnknownCpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Setup\GameOrigin;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateInvariants;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Schema\GameStateSchema;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Starting a game of Cyberpunk TCG — cyberpunk E8/4.1, the first seat contract of the Core this plugin implements
 * (ADR 0662): `POST /api/sessions` on two Cyberpunk decks opens a `GameSession`, its two seats and its snapshot 0.
 *
 * <a id="le-snapshot-0"></a>
 * **The snapshot 0 is `GameOrigin::of()`** (ADR 0669): the six dice of each seat at its Fixer, the three Legends face
 * down in their zone and the main deck in place, both in list order, nothing shuffled, no hand, no request, turn 0.
 * Nothing is advanced here: the draw of the player who chooses (7.5.1, ADR 0670) and every later step of 7.5 → 7.9
 * are the snapshots `advance` writes (4.2). It is checked against the 1.0 schema and the state's invariants before
 * it is written; a violation is a defect of the engine, never a refusal, and raises.
 *
 * <a id="les-refus"></a>
 * **Two refusals, each a `SessionSetupRefusedException`** (`422`): a deck that does not follow 7.3, every fault in
 * the message with the lines of the list it was read from (rule: the rules of its faults); a CPU seat whose
 * behaviour is not one of `CpuBehaviour` (rule `ADR 0663`, no rule of the rulebook decides a seat). The controller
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

    private const string CORPUS = __DIR__ . '/../../Cards/cards.json';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private GameStateSchema $schema,
        private CyberpunkRustEngine $rust,
        #[Autowire(env: 'enum:' . CyberpunkSessionMotor::class . ':CYBERPUNK_SESSION_ENGINE')]
        private CyberpunkSessionMotor $motor,
        private CyberpunkDeckText $lists = new CyberpunkDeckText(),
    ) {
    }

    public function supports(Game $game): bool
    {
        return CyberpunkGame::SLUG === $game->getSlug();
    }

    /** cyberpunk E8/3.1 — `CpuBehaviour`, its closed list. */
    public function seatBehaviours(): array
    {
        return array_map(
            static fn (CpuBehaviour $behaviour): SeatBehaviour => new SeatBehaviour(
                $behaviour->value,
                $behaviour->label(),
                $behaviour->description(),
            ),
            CpuBehaviour::cases(),
        );
    }

    public function defaultSeatBehaviour(): string
    {
        return CpuBehaviour::default()->value;
    }

    public function start(Game $game, array $seats, ?int $seed, string $matchId): StartedSession
    {
        return $this->write($game, $seats, $seed, $this->opening($seats, $seed));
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
     * The origin of a game on these seats' decks (ADR 0669), checked, nothing written — what `start()` writes as its
     * snapshot 0, and what the copy door of the e2e rebuilds a fixture's origin from (cyberpunk E8/4.5). A `null` seed
     * is a declared game (ADR 0665).
     *
     * @param array<int, SeatRequest> $seats
     */
    public function origin(array $seats, ?int $seed): GameState
    {
        [$deck0, $deck1] = $this->requireSeats($seats);
        $reader = new GameDeckReader(TrackedPrintedCorpus::fromFile(self::CORPUS));
        $origin = GameOrigin::of($this->read($reader, $deck0), $this->read($reader, $deck1), $seed);
        $this->assertValid($origin);

        return $origin;
    }

    /**
     * The state the snapshot 0 stores, from the engine that [plays this session](CyberpunkSessionMotor.php#le-reglage).
     *
     * <a id="origine-rust"></a>
     * **Under `rust`, the engine refuses and PHP words the refusal** (cyberpunk E12/4.1): the route names one rule, where
     * the screen shows every fault with its lines — the list refused is read again here to say them all.
     *
     * @param array<int, SeatRequest> $seats
     */
    private function opening(array $seats, ?int $seed): CyberpunkStatePayload
    {
        return $this->motor->isRust()
            ? $this->rustOrigin($seats, $seed)
            : new CyberpunkStatePayload(GameStateVersion::CURRENT, $this->origin($seats, $seed)->toArray());
    }

    /**
     * The origin the Rust engine makes of these seats' decks, for a seed OR for a declaration, which it judges against
     * that origin (`document/engine/http.md#origin`).
     *
     * @param array<int, SeatRequest>   $seats
     * @param array<string, mixed>|null $declared
     *
     * @throws SessionSetupRefusedException a deck, a seat, or a declaration refused
     */
    public function rustOrigin(array $seats, ?int $seed, ?array $declared = null): CyberpunkStatePayload
    {
        $decks = $this->requireSeats($seats);
        [$first, $second] = array_map(
            fn (Deck $deck): array => ['name' => (string) $deck->getName(), 'list' => $this->lists->of($deck)],
            $decks,
        );
        try {
            return $this->rust->origin([$first, $second], $seed, $declared);
        } catch (SessionSetupRefusedException $refused) {
            $reader = new GameDeckReader(TrackedPrintedCorpus::fromFile(self::CORPUS));
            foreach ($decks as $deck) {
                $this->read($reader, $deck);
            }

            throw $refused; // a list the engine refuses and PHP reads: the engine's own sentence
        }
    }

    /** 7.3 — the deck written back as its list and read by the engine itself (`GameDeckReader`). */
    private function read(GameDeckReader $reader, Deck $deck): GameDeck
    {
        $text = $this->lists->of($deck);
        try {
            return $reader->read($text);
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

    /** ADR 0669 — the snapshot 0 holds the 1.0 contract and the state's invariants, or the engine is wrong. */
    private function assertValid(GameState $origin): void
    {
        $violations = [...GameStateInvariants::violations($origin), ...array_map(
            static fn (array $violation): string => $violation['path'] . ': ' . $violation['message'],
            $this->schema->violations($origin->toArray()),
        )];
        if ([] !== $violations) {
            throw new \LogicException('The origin of a Cyberpunk game is invalid: ' . implode('; ', $violations));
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
            CpuBehaviour::fromName((string) $seat->behaviour);
        } catch (UnknownCpuBehaviour $unknown) {
            throw new SessionSetupRefusedException(
                sprintf('The CPU at seat %d: %s', $seat->position, $unknown->getMessage()),
                self::SEATS_RULE,
            );
        }
    }
}
