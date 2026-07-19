<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * The full runtime context of one Riftbound match - the aggregate root every
 * other runtime component (LayersResolver, EffectExecutor, SearchEngine,
 * per PROJECT_GUIDELINES.md §10) reads and mutates. Distinct from CardAst
 * (static, parsed-once rules text) and CardKnowledge (offline metrics) per
 * principle 5's strict offline/runtime split - this class holds ONLY
 * in-progress match state, nothing precomputed or analytical.
 *
 * MVP scope: exactly 2 players, rule 480 (1v1 Duel) - Victory Score 8,
 * Battlefield Count 2 (rule 480.3/480.4). $mode is kept as an explicit field
 * rather than hard-coding those two numbers, so a later Mode of Play (rule
 * 476, e.g. 1v1 Match's Bo3 or a future Team mode) only needs a new
 * GameMode case, not a shape change here - PROJECT_GUIDELINES principle 4
 * (systematic versioning) extends to "the shape must survive its own
 * planned extensions", not just schemaVersion bumps for unplanned ones.
 *
 * JSON-serializable end to end: every nested object (Player, Battlefield,
 * Zone, CardInstance) implements JsonSerializable itself, so
 * json_encode($boardgame) recurses correctly with no manual flattening here.
 * fromArray() is the inverse, needed for PROJECT_GUIDELINES §9's Snapshot/
 * Replay (a snapshot IS a serialized Boardgame plus the RNG seed/draw count
 * needed to resume deterministically - both already fields here, not
 * bolted on separately).
 */
final class Boardgame implements \JsonSerializable
{
    public const SCHEMA_VERSION = '1.0';

    /** @var list<Player> exactly 2 for the MVP (self::MIN_PLAYERS/MAX_PLAYERS) - kept as a list, not two named properties, so this class does not need a shape change when a later Mode of Play allows more (rule 476: modes range 2-4 players per GameStructure.json). */
    private array $players;

    /** @var list<Battlefield> shared Battlefield Zone (rule 171/478.4) - count dictated by $mode, 2 for rule 480's 1v1 Duel. */
    private array $battlefields;

    public readonly Zone $chain;

    private int $turnNumber = 1;

    private int $turnPlayerIndex;

    private readonly int $firstPlayerIndex;

    private Phase $currentPhase = Phase::Awaken;

    private ?Step $currentStep = null;

    private bool $gameOver = false;

    private ?int $winnerIndex = null;

    /**
     * @param list<Player> $players
     * @param list<Battlefield> $battlefields
     */
    public function __construct(
        public readonly string $matchId,
        public readonly GameMode $mode,
        public readonly int $victoryScore,
        array $players,
        array $battlefields,
        int $firstPlayerIndex,
        public readonly int $rngSeed,
        private int $rngDrawCount = 0,
    ) {
        if (count($players) !== 2) {
            // MVP constraint, not a rule constraint (rule 476/480 permits up
            // to 4 in other modes) - enforced here because nothing past
            // this constructor (Player::index-based opponent/ally
            // resolution, GameMode::Duel1v1's own battlefieldCount/
            // victoryScore) has been built to handle anything else yet.
            throw new \InvalidArgumentException(sprintf('Boardgame MVP requires exactly 2 players, got %d.', count($players)));
        }
        if ($firstPlayerIndex !== 0 && $firstPlayerIndex !== 1) {
            throw new \InvalidArgumentException('firstPlayerIndex must be 0 or 1 for a 2-player game.');
        }
        $this->players = $players;
        $this->battlefields = $battlefields;
        $this->firstPlayerIndex = $firstPlayerIndex;
        $this->turnPlayerIndex = $firstPlayerIndex;
        $this->chain = new Zone(ZoneId::Chain, ordered: true);
    }

    /**
     * Convenience factory for the MVP's only supported shape: rule 480 (1v1
     * Duel). Builds two empty Players and $mode->battlefieldCount() empty
     * Battlefield slots (callers still need to assign real CardInstances to
     * them during setup - this only establishes the SHAPE rule 480.4
     * requires, not deck-building/Battlefield-selection itself, which
     * belongs to a setup routine outside this class).
     */
    public static function newDuel(string $matchId, string $player1Name, string $player2Name, int $rngSeed): self
    {
        $mode = GameMode::Duel1v1;

        return new self(
            matchId: $matchId,
            mode: $mode,
            victoryScore: $mode->victoryScore(),
            players: [new Player(0, $player1Name), new Player(1, $player2Name)],
            battlefields: [],
            firstPlayerIndex: 0,
            rngSeed: $rngSeed,
        );
    }

    /** @return list<Player> */
    public function players(): array
    {
        return $this->players;
    }

    public function player(int $index): Player
    {
        return $this->players[$index] ?? throw new \OutOfRangeException("No player at index {$index}.");
    }

    /** The single opponent, valid only in a 2-player game (the MVP's only supported shape) - a 3+ player mode needs ReferenceNode's all_opponents/chosen_opponent split instead, not this method. */
    public function opponentOf(int $playerIndex): Player
    {
        return $this->player(1 - $playerIndex);
    }

    /** @return list<Battlefield> */
    public function battlefields(): array
    {
        return $this->battlefields;
    }

    public function setBattlefields(array $battlefields): void
    {
        $this->battlefields = $battlefields;
    }

    /**
     * Every zone in the game, across both players and the shared ones
     * (Battlefield facedown zones + the Chain) - the single place a card
     * lookup by instanceId alone (no known owner) should search, e.g. for
     * TargetPhraseParser's runtime counterpart resolving "target_binding"
     * against live state.
     *
     * @return list<Zone>
     */
    public function allZones(): array
    {
        $zones = [$this->chain];
        foreach ($this->players as $player) {
            array_push($zones, ...$player->zones());
        }
        foreach ($this->battlefields as $battlefield) {
            $zones[] = $battlefield->facedownZone;
        }

        return $zones;
    }

    public function findCard(string $instanceId): ?CardInstance
    {
        foreach ($this->allZones() as $zone) {
            $card = $zone->find($instanceId);
            if ($card !== null) {
                return $card;
            }
        }
        foreach ($this->battlefields as $battlefield) {
            if ($battlefield->card->instanceId === $instanceId) {
                return $battlefield->card;
            }
        }

        return null;
    }

    public function turnNumber(): int
    {
        return $this->turnNumber;
    }

    /** Rule 304: the player taking the current turn. */
    public function turnPlayerIndex(): int
    {
        return $this->turnPlayerIndex;
    }

    public function turnPlayer(): Player
    {
        return $this->player($this->turnPlayerIndex);
    }

    public function currentPhase(): Phase
    {
        return $this->currentPhase;
    }

    public function currentStep(): ?Step
    {
        return $this->currentStep;
    }

    public function setPhase(Phase $phase, ?Step $step = null): void
    {
        $this->currentPhase = $phase;
        $this->currentStep = $step;
    }

    /**
     * Rule 306: the Turn Player changes when they reach the End of all
     * Phases of their turn. Rule 317.2.d/317.3: resources expire and the
     * next queued player becomes Turn Player - both folded into one call
     * since nothing in the MVP needs to observe the moment between them.
     */
    public function advanceToNextTurn(): void
    {
        $this->turnPlayer()->clearExpiringResources();
        $this->turnPlayerIndex = 1 - $this->turnPlayerIndex;
        $this->turnNumber++;
        $this->setPhase(Phase::Awaken);
    }

    public function isGameOver(): bool
    {
        return $this->gameOver;
    }

    public function winnerIndex(): ?int
    {
        return $this->winnerIndex;
    }

    /**
     * Rule 467: a cleanup check - Points >= victoryScore AND more Points
     * than any opponent. Callers invoke this after any Point change
     * (rule 466.1.b already triggers a check earlier, at 1-point-from
     * threshold, for early-out effects; that check belongs to
     * EffectExecutor, not here - this method only performs the actual
     * cleanup-time win determination, rule 467 itself).
     */
    public function checkVictoryCondition(): void
    {
        if ($this->gameOver) {
            return;
        }
        foreach ($this->players as $player) {
            $hasMorePointsThanEveryOpponent = true;
            foreach ($this->players as $other) {
                if ($other->index !== $player->index && $other->points() >= $player->points()) {
                    $hasMorePointsThanEveryOpponent = false;
                    break;
                }
            }
            if ($player->points() >= $this->victoryScore && $hasMorePointsThanEveryOpponent) {
                $this->gameOver = true;
                $this->winnerIndex = $player->index;

                return;
            }
        }
    }

    /** Rule "Concede": removes a player and awards the win to whoever remains, per GameStructure.json's lossConditions. */
    public function concede(int $playerIndex): void
    {
        $this->gameOver = true;
        $this->winnerIndex = 1 - $playerIndex;
    }

    /**
     * A fresh Randomizer seeded from $rngSeed, fast-forwarded by
     * $rngDrawCount draws so it resumes exactly where a prior session left
     * off. PROJECT_GUIDELINES principle 1 (determinism) + §9 (Snapshot must
     * capture the RNG seed): every shuffle/random choice in this engine
     * MUST come from here, never an unseeded global - two replays of the
     * same snapshot must draw identically. Callers that consume from the
     * returned Randomizer are responsible for calling recordRngDraws() with
     * how many draws they made, so the NEXT randomizer() call resumes
     * correctly.
     */
    public function randomizer(): Randomizer
    {
        $randomizer = new Randomizer(new Mt19937($this->rngSeed));
        for ($i = 0; $i < $this->rngDrawCount; $i++) {
            $randomizer->getInt(0, PHP_INT_MAX);
        }

        return $randomizer;
    }

    public function recordRngDraws(int $count): void
    {
        $this->rngDrawCount += $count;
    }

    public function rngDrawCount(): int
    {
        return $this->rngDrawCount;
    }

    public function jsonSerialize(): array
    {
        return [
            'schemaVersion' => self::SCHEMA_VERSION,
            'matchId' => $this->matchId,
            'mode' => $this->mode->value,
            'victoryScore' => $this->victoryScore,
            'players' => $this->players,
            'battlefields' => $this->battlefields,
            'chain' => $this->chain,
            'turnNumber' => $this->turnNumber,
            'turnPlayerIndex' => $this->turnPlayerIndex,
            'firstPlayerIndex' => $this->firstPlayerIndex,
            'currentPhase' => $this->currentPhase->value,
            'currentStep' => $this->currentStep?->value,
            'gameOver' => $this->gameOver,
            'winnerIndex' => $this->winnerIndex,
            'rngSeed' => $this->rngSeed,
            'rngDrawCount' => $this->rngDrawCount,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $players = array_map(static fn (array $p): Player => Player::fromArray($p), $data['players']);
        $battlefields = array_map(static fn (array $b): Battlefield => Battlefield::fromArray($b), $data['battlefields']);

        $game = new self(
            matchId: $data['matchId'],
            mode: GameMode::from($data['mode']),
            victoryScore: $data['victoryScore'],
            players: $players,
            battlefields: $battlefields,
            firstPlayerIndex: $data['firstPlayerIndex'],
            rngSeed: $data['rngSeed'],
            rngDrawCount: $data['rngDrawCount'] ?? 0,
        );
        $game->turnNumber = $data['turnNumber'];
        $game->turnPlayerIndex = $data['turnPlayerIndex'];
        $game->setPhase(
            Phase::from($data['currentPhase']),
            isset($data['currentStep']) ? Step::from($data['currentStep']) : null,
        );
        $game->gameOver = $data['gameOver'];
        $game->winnerIndex = $data['winnerIndex'];
        foreach (Zone::fromArray($data['chain'])->cards() as $card) {
            $game->chain->add($card);
        }

        return $game;
    }
}
