<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;

/**
 * The state of a game of Cyberpunk TCG: immutable, complete, and serialisable to a stable JSON array.
 *
 * <a id="ce-que-l-etat-stocke"></a>
 * **Only what nothing re-derives**: the two seats and their nine areas in their order (`SeatState`), ready or spent and
 * face up or down on each card, the Gig dice and their values, the turn, the active seat, the phase (8.1), the first
 * player (7.5.2), the seed and the number of random draws already made from it, and the one request open. No Street
 * Cred, no number of Eddies, no count of cards, no controller (1.7.2): they are read from the areas.
 *
 * One game, two players, one round, no side deck (ADR 0664): the state carries neither a match score nor a side deck.
 *
 * <a id="le-hasard"></a>
 * **`seed` and `randomDraws` are the two halves of the game's chance** (ADR 0665): the seed the game was created
 * with — `null` for a declared game, whose order of decks and other draws are declared instead (fiche 2.4) — and the
 * number of draws already made, which a game resumes from. A draw, and the counter it advances, is `Chance\Chance`.
 *
 * Before the first turn (7.4, the pre-game setup) `turn` is 0 and `phase`, `activeSeat` are null; `firstPlayer` is
 * null until the player chosen by 7.5.1 announces it (7.5.2). Seats are indexed 0 and 1.
 *
 * <a id="points-d-extension"></a>
 * <a id="la-demande"></a>
 * **`request` is the ONE request open** (fiche 1.2), `null` when no seat is asked anything: at most one by
 * construction. Its answers are not stored — `Request\LegalActions::offer()` reads them from the state.
 *
 * **Where the next fiches extend it, each by a version of the contract**: the overtime (1.11, which the current areas
 * do not re-derive), the « once per turn » of Sell for Turn
 * (8.11.1) and of Call a Legend (5.7.3), the effects in progress — and, on the card, what `CardInstance` names. The
 * JSON schema of this array is `Resources/Schema/GameState.schema.json`, its version `GameStateVersion` (fiche 1.3).
 *
 * Every `with…` returns a new state. None checks a rule: `GameStateInvariants` is the verifier. No method holds a
 * preference (ADR 0065).
 */
final readonly class GameState
{
    private const array KEYS = [
        'seed',
        'randomDraws',
        'turn',
        'firstPlayer',
        'activeSeat',
        'phase',
        'seats',
        'request',
    ];

    /** @var array{0: SeatState, 1: SeatState} */
    public array $seats;

    /** @param array{0: SeatState, 1: SeatState} $seats */
    public function __construct(
        public ?int $seed,
        array $seats,
        public int $turn = 0,
        public ?int $firstPlayer = null,
        public ?int $activeSeat = null,
        public ?Phase $phase = null,
        public int $randomDraws = 0,
        public ?PendingRequest $request = null,
    ) {
        if ($randomDraws < 0 || $turn < 0) {
            throw new \InvalidArgumentException('The turn and the draws already made from the seed are not negative.');
        }
        foreach ([$firstPlayer, $activeSeat] as $seat) {
            if (null !== $seat && 0 !== $seat && 1 !== $seat) {
                throw new \InvalidArgumentException(sprintf('A seat is 0 or 1, not %d.', $seat));
            }
        }
        if (0 !== $seats[0]->seat || 1 !== $seats[1]->seat) {
            throw new \InvalidArgumentException('A game has two seats, indexed 0 and 1, in that order.');
        }
        $this->seats = $seats;
    }

    public function seat(int $index): SeatState
    {
        return match ($index) {
            0 => $this->seats[0],
            1 => $this->seats[1],
            default => throw new \InvalidArgumentException(sprintf('No seat %d: seats are 0 and 1.', $index)),
        };
    }

    public function withSeat(SeatState $seat): self
    {
        $seats = 0 === $seat->seat ? [$seat, $this->seats[1]] : [$this->seats[0], $seat];

        return new self(
            $this->seed,
            $seats,
            $this->turn,
            $this->firstPlayer,
            $this->activeSeat,
            $this->phase,
            $this->randomDraws,
            $this->request,
        );
    }

    /** The turn counter, the active seat and the phase move together: a turn begins in its Start Phase (8.1, 8.2). */
    public function withTurn(int $turn, ?int $activeSeat, ?Phase $phase): self
    {
        return new self(
            $this->seed,
            $this->seats,
            $turn,
            $this->firstPlayer,
            $activeSeat,
            $phase,
            $this->randomDraws,
            $this->request,
        );
    }

    /** 7.5.2: the player the random method chose says who goes first. */
    public function withFirstPlayer(?int $seat): self
    {
        return new self(
            $this->seed,
            $this->seats,
            $this->turn,
            $seat,
            $this->activeSeat,
            $this->phase,
            $this->randomDraws,
            $this->request,
        );
    }

    /** [The one request open](#la-demande), or none. */
    public function withRequest(?PendingRequest $request): self
    {
        return new self(
            $this->seed,
            $this->seats,
            $this->turn,
            $this->firstPlayer,
            $this->activeSeat,
            $this->phase,
            $this->randomDraws,
            $request,
        );
    }

    /** The draws made from the seed so far ([le hasard](#le-hasard)). */
    public function withRandomDraws(int $randomDraws): self
    {
        return new self(
            $this->seed,
            $this->seats,
            $this->turn,
            $this->firstPlayer,
            $this->activeSeat,
            $this->phase,
            $randomDraws,
            $this->request,
        );
    }

    /**
     * 1.7.2: the seat that controls this card — the one whose field, Legends area or Eddies area holds it —, null
     * when the card is in no controlled area (hand, deck, trash, removed from game) or not in the game.
     */
    public function controllerOf(string $cardId): ?int
    {
        foreach ($this->seats as $seat) {
            $zone = $seat->zoneOf($cardId);
            if (null !== $zone) {
                return $zone->isControlled() ? $seat->seat : null;
            }
        }

        return null;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'seed' => $this->seed,
            'randomDraws' => $this->randomDraws,
            'turn' => $this->turn,
            'firstPlayer' => $this->firstPlayer,
            'activeSeat' => $this->activeSeat,
            'phase' => $this->phase?->value,
            'seats' => [$this->seats[0]->toArray(), $this->seats[1]->toArray()],
            'request' => $this->request?->toArray(),
        ];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        StateReader::exactKeys($data, self::KEYS, 'game state');
        $seats = StateReader::listOfArrays($data, 'seats');
        if (2 !== count($seats)) {
            throw new \InvalidArgumentException('A game state carries exactly two seats.');
        }
        $phase = StateReader::nullableString($data, 'phase');
        $request = null === $data['request'] ? null : PendingRequest::fromArray(StateReader::array($data, 'request'));

        return new self(
            StateReader::nullableInt($data, 'seed'),
            [SeatState::fromArray($seats[0]), SeatState::fromArray($seats[1])],
            StateReader::int($data, 'turn'),
            StateReader::nullableInt($data, 'firstPlayer'),
            StateReader::nullableInt($data, 'activeSeat'),
            null === $phase ? null : Phase::from($phase),
            StateReader::int($data, 'randomDraws'),
            $request,
        );
    }
}
