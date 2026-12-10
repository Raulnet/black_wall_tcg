<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Effects;

/**
 * The state of a game of Cyberpunk TCG: immutable, complete, and serialisable to a stable JSON array.
 *
 * <a id="ce-que-l-etat-stocke"></a>
 * **Only what nothing re-derives**: the two seats and their nine areas in their order (`SeatState`), ready or spent,
 * face up or down, lagging or equipped on each card, the Gig dice and their values, the turn, the active seat, the
 * phase (8.1, 8.1.1), the first player (7.5.2), the seed and the number of random draws already made from it, the one
 * request open, the attack in progress (9.4), the overtime and what leads to it (1.11.1), and how the game ended
 * (chapter 01). No Street Cred, no number of Eddies, no count of cards, no controller (1.7.2), no power (3.17.2), no
 * count of Gigs: they are read from the areas.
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
 * <a id="la-demande"></a>
 * **`request` is the ONE request open** (fiche 1.2), `null` when no seat is asked anything: at most one by
 * construction. Its answers are not stored — `Request\LegalActions::offer()` reads them from the state.
 *
 * <a id="le-tour"></a>
 * **The turn, contract 1.1** (fiche 1.4):
 *
 * - `attack` — the [attack in progress](Attack.php), at most one, `null` outside an attack;
 * - `emptyFixerTurns` — how many turns in a row have begun with both fixer areas empty (1.11.1), counted when a turn
 *   begins: no area says it once the turn is under way, and none says it at all of the turn before;
 * - `overtime` — overtime has begun (8.17, 1.11.1), after two such turns: from then on seven Gigs win at any point
 *   (1.11);
 * - `result` — [how the game ended](GameResult.php), `null` while it goes on.
 *
 * <a id="le-pas-de-la-phase"></a>
 * **The step of the phase, contract 1.3** (fiche 2.6): `phaseStep`, the [last imposed step taken](PhaseStep.php) in the
 * phase under way — the Start Phase takes four with nobody asked, most of which change nothing the state shows.
 * `withTurn()` resets it: a phase begins with no step taken.
 *
 * The two Legends of 7.7.4 that do not ready on the first player's starting turn need no key: before that turn's
 * Ready Step (8.6.3) nothing but 7.7.4 spends a card of the first player's Legends area, so on turn 1 its spent
 * Legends are exactly those two (`document/engine/state.md#legendes-7-7-4`).
 *
 * <a id="les-effets"></a>
 * **The effects, contract 1.5** (fiche 1.7, chapter 10): `effects`, [one key](Effect/Effects.php) holding the pending
 * effects in their order of arrival, the effect under resolution and where it stands, the effects with a duration, the
 * triggers an effect created and the « first time … each turn » past. A persistent effect is read, never stored.
 *
 * <a id="points-d-extension"></a>
 * **Where the next fiches extend it, each by a version of the contract**: on the card, what `CardInstance` names. The
 * JSON schema of this array is
 * `Resources/Schema/GameState.schema.json`, its version `GameStateVersion` (fiche 1.3).
 *
 * Every `with…` returns a new state. None checks a rule: `GameStateInvariants` is the verifier. No method holds a
 * preference (ADR 0065). **Fourteen public methods**, four over the bar of `.agent/conventions.md`: one `with…` per
 * thing a step changes is the shape of this value object, and grouping them would hide which one moved.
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
        'attack',
        'emptyFixerTurns',
        'overtime',
        'result',
        'phaseStep',
        'effects',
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
        public ?Attack $attack = null,
        public int $emptyFixerTurns = 0,
        public bool $overtime = false,
        public ?GameResult $result = null,
        public ?PhaseStep $phaseStep = null,
        public Effects $effects = new Effects(),
    ) {
        if ($randomDraws < 0 || $turn < 0 || $emptyFixerTurns < 0) {
            throw new \InvalidArgumentException('The turn, the draws and the empty fixer turns are not negative.');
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
        return $this->copy(seats: 0 === $seat->seat ? [$seat, $this->seats[1]] : [$this->seats[0], $seat]);
    }

    /**
     * The turn counter, the active seat and the phase move together: a turn begins in its Start Phase (8.1, 8.2), and
     * a phase begins with [no step taken](#le-pas-de-la-phase).
     */
    public function withTurn(int $turn, ?int $activeSeat, ?Phase $phase): self
    {
        return $this->copy(turn: $turn, activeSeat: $activeSeat, phase: $phase, phaseStep: null);
    }

    /** [The last imposed step taken](#le-pas-de-la-phase) in the phase under way. */
    public function withPhaseStep(?PhaseStep $step): self
    {
        return $this->copy(phaseStep: $step);
    }

    /** [The effects](#les-effets): pending, resolving, with a duration, created triggers, first times past. */
    public function withEffects(Effects $effects): self
    {
        return $this->copy(effects: $effects);
    }

    /** 7.5.2: the player the random method chose says who goes first. */
    public function withFirstPlayer(?int $seat): self
    {
        return $this->copy(firstPlayer: $seat);
    }

    /** [The one request open](#la-demande), or none. */
    public function withRequest(?PendingRequest $request): self
    {
        return $this->copy(request: $request);
    }

    /** The draws made from the seed so far ([le hasard](#le-hasard)). */
    public function withRandomDraws(int $randomDraws): self
    {
        return $this->copy(randomDraws: $randomDraws);
    }

    /** 9.4: [the attack in progress](#le-tour), or none once it has ended (9.24). */
    public function withAttack(?Attack $attack): self
    {
        return $this->copy(attack: $attack);
    }

    /** 1.11.1, 8.17: the turns begun with both fixer areas empty, and whether overtime has begun. */
    public function withOvertime(int $emptyFixerTurns, bool $overtime): self
    {
        return $this->copy(emptyFixerTurns: $emptyFixerTurns, overtime: $overtime);
    }

    /** 1.13, 1.17: how the game ended. */
    public function withResult(?GameResult $result): self
    {
        return $this->copy(result: $result);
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
            'attack' => $this->attack?->toArray(),
            'emptyFixerTurns' => $this->emptyFixerTurns,
            'overtime' => $this->overtime,
            'result' => $this->result?->toArray(),
            'phaseStep' => $this->phaseStep?->value,
            'effects' => $this->effects->toArray(),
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
        $step = StateReader::nullableString($data, 'phaseStep');

        return new self(
            StateReader::nullableInt($data, 'seed'),
            [SeatState::fromArray($seats[0]), SeatState::fromArray($seats[1])],
            StateReader::int($data, 'turn'),
            StateReader::nullableInt($data, 'firstPlayer'),
            StateReader::nullableInt($data, 'activeSeat'),
            null === $phase ? null : Phase::from($phase),
            StateReader::int($data, 'randomDraws'),
            null === $data['request'] ? null : PendingRequest::fromArray(StateReader::array($data, 'request')),
            null === $data['attack'] ? null : Attack::fromArray(StateReader::array($data, 'attack')),
            StateReader::int($data, 'emptyFixerTurns'),
            StateReader::bool($data, 'overtime'),
            null === $data['result'] ? null : GameResult::fromArray(StateReader::array($data, 'result')),
            null === $step ? null : PhaseStep::from($step),
            Effects::fromArray(StateReader::array($data, 'effects')),
        );
    }

    /**
     * This state with the keys named changed, every other one as it is: `false` (`null` for `seats`, `overtime` and
     * `effects`, which are never null) means « unchanged », since `null` is a value most keys take.
     *
     * @param array{0: SeatState, 1: SeatState}|null $seats
     */
    private function copy(
        ?array $seats = null,
        int|false $turn = false,
        int|false|null $firstPlayer = false,
        int|false|null $activeSeat = false,
        Phase|false|null $phase = false,
        int|false $randomDraws = false,
        PendingRequest|false|null $request = false,
        Attack|false|null $attack = false,
        int|false $emptyFixerTurns = false,
        ?bool $overtime = null,
        GameResult|false|null $result = false,
        PhaseStep|false|null $phaseStep = false,
        ?Effects $effects = null,
    ): self {
        return new self(
            $this->seed,
            $seats ?? $this->seats,
            false === $turn ? $this->turn : $turn,
            false === $firstPlayer ? $this->firstPlayer : $firstPlayer,
            false === $activeSeat ? $this->activeSeat : $activeSeat,
            false === $phase ? $this->phase : $phase,
            false === $randomDraws ? $this->randomDraws : $randomDraws,
            false === $request ? $this->request : $request,
            false === $attack ? $this->attack : $attack,
            false === $emptyFixerTurns ? $this->emptyFixerTurns : $emptyFixerTurns,
            $overtime ?? $this->overtime,
            false === $result ? $this->result : $result,
            false === $phaseStep ? $this->phaseStep : $phaseStep,
            $effects ?? $this->effects,
        );
    }
}
