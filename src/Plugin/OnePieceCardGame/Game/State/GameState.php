<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * The state of a game of One Piece Card Game: immutable, complete, and serialisable to a stable JSON array.
 *
 * <a id="ce-que-l-etat-stocke"></a>
 * **Only what nothing re-derives** (E5-5): the zones in their order, active / rested on each card, the DON!! and who
 * holds them, the turn, the active seat, who plays first, the phase (6.1.1), the battle step with attacker and target
 * (7.1), the end (1.2), the effects in progress (`ActiveEffects`), the ONE pending request (`PendingRequest`,
 * fiche 1.3), the effects between their window and their end (`EffectResolution`, 8.6, fiche 3.2), the seed and the
 * number of draws already made from it (E5-6, `Chance`) — the seed `null` for a game whose draws are declared
 * (one-piece E5/5.4, ADR 0495, `Declared/DeclaredDraws`), its ranks still counted by `draws`. No power, no current
 * cost: they are recomputed on each read.
 *
 * <a id="artefacts"></a>
 * **`artefacts` names the CardAst artefacts that play the game** (ADR 0366): the digest `ArtefactFiles::version()`
 * gives of the artefacts of every card of the two lists, written at the origin and carried unchanged by every `with…`.
 * The effects of the state are named by the identifiers those artefacts give them; a state re-read against other
 * artefacts says so (`GameStateVersion::resume()`) instead of mis-reading them.
 *
 * <a id="le-hasard-du-cpu"></a>
 * **`policyPicks` is the counter of each seat's POLICY chance** (`Policy/PolicyChance::$picks`, ADR 0372): the picks
 * the policy answering for seat 0, then seat 1, already made on the game's seed. It is not a rule of the game — no
 * rule reads it, every `with…` carries it unchanged —, it is what lets a state alone resume a CPU seat on the same
 * draws, a rollback included. Only the one that answers for a CPU seat writes it (`StatePolicy::picked()`); a
 * replay of the facts asks no policy and leaves it where the origin put it (`[0, 0]`). Never served to a seat.
 *
 * <a id="tours-passes"></a>
 * **`lastGestureTurn` is the last turn in which a gesture that counts was made** — a card played, an attack declared,
 * an effect activated (ADR 0463, `End/IdleTurns`) —, 0 before any. It is what the draw of six turns passed in a row
 * (ADR 0462) reads, and the one thing of it nothing else re-derives: the count of turns passed is the turn minus it.
 * Only `End/CountedGestures` writes it; every other `with…` carries it unchanged.
 *
 * <a id="le-tampon-n-est-pas-ici"></a>
 * **The payment buffer is NOT part of the state** (ADR 0224): it lives beside it, in `LiveGame`, and is never in a
 * serialised state, a snapshot or a recorded fact.
 *
 * Before the first turn (5.2.1.8) `turn` is 0 and `phase`, `activeSeat` are null; `firstPlayer` is null until the
 * player chosen by 5.2.1.4 announces it (5.2.1.5). Seats are indexed 0 and 1.
 *
 * Every `with…` returns a new state. None checks a rule: `GameStateInvariants` is the verifier, and the rules that
 * change a state are the waves 2 and 3. No method holds a preference (ADR 0065).
 */
#[Draft]
final readonly class GameState
{
    /** @var array{0: SeatState, 1: SeatState} */
    public array $seats;

    /**
     * @param array{0: SeatState, 1: SeatState} $seats
     * @param array{0: int, 1: int}             $policyPicks     [the picks of each seat's policy](#le-hasard-du-cpu)
     * @param int                               $lastGestureTurn [the last turn a gesture counted](#tours-passes)
     */
    public function __construct(
        public ?int $seed,
        public string $artefacts,
        array $seats,
        public int $turn = 0,
        public ?int $firstPlayer = null,
        public ?int $activeSeat = null,
        public ?Phase $phase = null,
        public ?Battle $battle = null,
        public ?GameOutcome $outcome = null,
        public ?PendingRequest $pending = null,
        public ActiveEffects $effects = new ActiveEffects(),
        public int $draws = 0,
        public EffectResolution $resolution = new EffectResolution(),
        public array $policyPicks = [0, 0],
        public int $lastGestureTurn = 0,
    ) {
        if ($lastGestureTurn < 0 || $lastGestureTurn > $turn) {
            throw new \InvalidArgumentException('The last turn a gesture counted is a turn already begun, or 0.');
        }
        if ($draws < 0) {
            throw new \InvalidArgumentException('The draws already made from the seed cannot be negative.');
        }
        if ($policyPicks[0] < 0 || $policyPicks[1] < 0) {
            throw new \InvalidArgumentException('The picks of the two seats\' policies are two counts, seat 0 then 1.');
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
        $seats = $this->seats;
        $seats[0 === $seat->seat ? 0 : 1] = $seat;

        return new self(
            $this->seed,
            $this->artefacts,
            $seats,
            $this->turn,
            $this->firstPlayer,
            $this->activeSeat,
            $this->phase,
            $this->battle,
            $this->outcome,
            $this->pending,
            $this->effects,
            $this->draws,
            $this->resolution,
            $this->policyPicks,
            $this->lastGestureTurn,
        );
    }

    /** The turn counter, the active seat and the phase move together: a new turn starts in a phase (6.1.1). */
    public function withTurn(int $turn, ?int $activeSeat, ?Phase $phase): self
    {
        return new self(
            $this->seed,
            $this->artefacts,
            $this->seats,
            $turn,
            $this->firstPlayer,
            $activeSeat,
            $phase,
            $this->battle,
            $this->outcome,
            $this->pending,
            $this->effects,
            $this->draws,
            $this->resolution,
            $this->policyPicks,
            $this->lastGestureTurn,
        );
    }

    public function withFirstPlayer(?int $seat): self
    {
        return new self(
            $this->seed,
            $this->artefacts,
            $this->seats,
            $this->turn,
            $seat,
            $this->activeSeat,
            $this->phase,
            $this->battle,
            $this->outcome,
            $this->pending,
            $this->effects,
            $this->draws,
            $this->resolution,
            $this->policyPicks,
            $this->lastGestureTurn,
        );
    }

    /** The battle in progress and the end of the game: two facts that change outside the turn structure. */
    public function withBattle(?Battle $battle): self
    {
        return new self(
            $this->seed,
            $this->artefacts,
            $this->seats,
            $this->turn,
            $this->firstPlayer,
            $this->activeSeat,
            $this->phase,
            $battle,
            $this->outcome,
            $this->pending,
            $this->effects,
            $this->draws,
            $this->resolution,
            $this->policyPicks,
            $this->lastGestureTurn,
        );
    }

    public function withOutcome(?GameOutcome $outcome): self
    {
        return new self(
            $this->seed,
            $this->artefacts,
            $this->seats,
            $this->turn,
            $this->firstPlayer,
            $this->activeSeat,
            $this->phase,
            $this->battle,
            $outcome,
            $this->pending,
            $this->effects,
            $this->draws,
            $this->resolution,
            $this->policyPicks,
            $this->lastGestureTurn,
        );
    }

    public function withPending(?PendingRequest $pending): self
    {
        return new self(
            $this->seed,
            $this->artefacts,
            $this->seats,
            $this->turn,
            $this->firstPlayer,
            $this->activeSeat,
            $this->phase,
            $this->battle,
            $this->outcome,
            $pending,
            $this->effects,
            $this->draws,
            $this->resolution,
            $this->policyPicks,
            $this->lastGestureTurn,
        );
    }

    /**
     * One more draw made from the seed (`Chance`). A tenth public method, against the « fewer than ten » of the
     * conventions: the state is a record with one `with…` per thing that changes, and folding this one into another
     * would hide the only counter that keeps a replay on the same random draws.
     */
    public function withDraws(int $draws): self
    {
        return new self(
            $this->seed,
            $this->artefacts,
            $this->seats,
            $this->turn,
            $this->firstPlayer,
            $this->activeSeat,
            $this->phase,
            $this->battle,
            $this->outcome,
            $this->pending,
            $this->effects,
            $draws,
            $this->resolution,
            $this->policyPicks,
            $this->lastGestureTurn,
        );
    }

    /**
     * A gesture that counts was made in this turn ([above](#tours-passes)). An eleventh public method, for the reason
     * `withDraws()` gives: one `with…` per thing that changes.
     */
    public function withLastGestureTurn(): self
    {
        return new self(
            $this->seed,
            $this->artefacts,
            $this->seats,
            $this->turn,
            $this->firstPlayer,
            $this->activeSeat,
            $this->phase,
            $this->battle,
            $this->outcome,
            $this->pending,
            $this->effects,
            $this->draws,
            $this->resolution,
            $this->policyPicks,
            $this->turn,
        );
    }

    /** @return array<string, mixed> the stable JSON form: same state, same keys in the same order */
    public function toArray(): array
    {
        return [
            'seed' => $this->seed,
            'artefacts' => $this->artefacts,
            'draws' => $this->draws,
            'policyPicks' => $this->policyPicks,
            'turn' => $this->turn,
            'lastGestureTurn' => $this->lastGestureTurn,
            'firstPlayer' => $this->firstPlayer,
            'activeSeat' => $this->activeSeat,
            'phase' => $this->phase?->value,
            'battle' => $this->battle?->toArray(),
            'outcome' => $this->outcome?->toArray(),
            'pending' => $this->pending?->toArray(),
            'effects' => $this->effects->toArray(),
            'resolution' => $this->resolution->toArray(),
            'seats' => [$this->seats[0]->toArray(), $this->seats[1]->toArray()],
        ];
    }

    /**
     * @param array<mixed> $picks
     *
     * @return array{0: int, 1: int}
     */
    private static function picks(array $picks): array
    {
        if (!array_is_list($picks) || 2 !== count($picks) || !is_int($picks[0]) || !is_int($picks[1])) {
            throw new \InvalidArgumentException('State key "policyPicks" is two counts, seat 0 then 1.');
        }

        return [$picks[0], $picks[1]];
    }

    /** @param array<mixed> $data a payload this class wrote; anything else THROWS */
    public static function fromArray(array $data): self
    {
        $seats = ArrayReader::listOfArrays($data, 'seats');
        if (2 !== count($seats)) {
            throw new \InvalidArgumentException('A game has two seats.');
        }
        $phase = ArrayReader::nullableString($data, 'phase');
        $battle = ArrayReader::nullableArray($data, 'battle');
        $outcome = ArrayReader::nullableArray($data, 'outcome');
        $pending = ArrayReader::nullableArray($data, 'pending');

        return new self(
            ArrayReader::nullableInt($data, 'seed'),
            ArrayReader::string($data, 'artefacts'),
            [SeatState::fromArray($seats[0]), SeatState::fromArray($seats[1])],
            ArrayReader::int($data, 'turn'),
            ArrayReader::nullableInt($data, 'firstPlayer'),
            ArrayReader::nullableInt($data, 'activeSeat'),
            null === $phase ? null : Phase::from($phase),
            null === $battle ? null : Battle::fromArray($battle),
            null === $outcome ? null : GameOutcome::fromArray($outcome),
            null === $pending ? null : PendingRequest::fromArray($pending),
            ActiveEffects::fromArray(ArrayReader::array($data, 'effects')),
            ArrayReader::int($data, 'draws'),
            EffectResolution::fromArray(ArrayReader::nullableArray($data, 'resolution')),
            self::picks(ArrayReader::array($data, 'policyPicks')),
            ArrayReader::int($data, 'lastGestureTurn'),
        );
    }
}
