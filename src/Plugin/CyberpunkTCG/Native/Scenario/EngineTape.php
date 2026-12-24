<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Scenario;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\KnowledgeAbilities;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;
use App\Plugin\CyberpunkTCG\Game\Chance\DeclaredChance;
use App\Plugin\CyberpunkTCG\Game\Engine\Answer;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\Turn\SkippedEffect;

/**
 * <a id="la-bande"></a>
 * What a test of the engine does to it, taped as the gestures of `document/engine/scenario.md` (cyberpunk E12/2.9):
 * each step, answer, offer and concession, and what the engine gave back or raised.
 *
 * Called by the taped copies of the engine only ({@see EngineCopies}). What the engine calls within a gesture is not a
 * gesture (`$depth`): `answer()` reads an offer, a step may read another. A gesture follows the most recent case of the
 * test left on its state, with the same cards and the same draws; any other opens a new case, so that a test that
 * comes back to a state, or touches it between two gestures, gives several.
 *
 * An offer judged on its own (`Offer::judge()`) is an `answer` when refused, the verdict being the one the referee
 * returns; accepted, it changes nothing and the offer already holds the action. An offer a test wrote by hand has no
 * state, and is not taped.
 */
final class EngineTape
{
    private const string CARDS = 'src/Plugin/CyberpunkTCG';

    private static ?self $running = null;

    private int $depth = 0;

    private bool $effects = false;

    /** @var list<TapedChain> */
    private array $chains = [];

    /** @var list<TapedReaders> those of the test */
    private array $readers = [];

    /** @var \WeakMap<Offer, array{string, TapedReaders|null, object|null}> what each offer was read from */
    private \WeakMap $offers;

    private function __construct(private readonly TapedCards $cards, private readonly TapedReaders $corpus)
    {
        $this->offers = new \WeakMap();
    }

    /** From here, the gestures of one test. */
    public static function start(string $projectDir): void
    {
        $plugin = $projectDir . '/' . self::CARDS;
        $corpus = (string) file_get_contents($plugin . '/Cards/cards.json');
        $printed = (array) json_decode($corpus, true, 512, \JSON_THROW_ON_ERROR);
        $cards = self::$running->cards ?? new TapedCards($printed);
        $abilities = KnowledgeAbilities::inPlugin($plugin);
        self::$running = new self($cards, self::$running->corpus ?? new TapedReaders(
            $cards,
            new AbilityCharacteristics(TrackedPrintedCorpus::fromArray($printed), $abilities),
            $abilities,
        ));
    }

    /**
     * The cases taped since {@see start()}, a case identical to an earlier one of the same test left out and counted.
     *
     * @return array{effects: bool, twice: int, cases: list<array<string, mixed>>}
     */
    public static function stop(): array
    {
        $tape = self::$running ?? throw new \LogicException('Nothing is taped.');
        ++$tape->depth; // what the writing reads of the engine is no gesture
        $cases = [];
        foreach ($tape->chains as $chain) {
            $case = $chain->written($tape->corpus);
            $cases[hash('sha256', serialize($case))] ??= $case;
        }

        return [
            'effects' => $tape->effects,
            'twice' => \count($tape->chains) - \count($cases),
            'cases' => array_values($cases),
        ];
    }

    /** The engine of the effects called by the test itself. */
    public static function effects(): void
    {
        if (null !== self::$running && 0 === self::$running->depth) {
            self::$running->effects = true;
        }
    }

    /**
     * @param array{CharacteristicsReader|null, Abilities|null} $readers
     * @param \Closure(): ?StepTaken                            $play
     */
    public static function advance(Referee $referee, array $readers, GameState $state, \Closure $play): ?StepTaken
    {
        return self::taped(['route' => 'advance'], $state, $play, $readers, $referee, static function (
            ?StepTaken $step,
            ?object $draws,
        ) use ($state): array {
            if (null !== $step && null !== $draws) {
                TapedDeclaration::shown($draws, $step);
            }

            return [['step' => $step?->toArray(), 'skipped' => self::skipped($step->skipped ?? [])],
                $step->state ?? $state];
        });
    }

    /**
     * @param Referee|null                                      $referee `null` for an offer asked without one
     * @param array{CharacteristicsReader|null, Abilities|null} $readers
     * @param \Closure(): ?Offer                                $play
     */
    public static function offer(?Referee $referee, array $readers, GameState $state, \Closure $play): ?Offer
    {
        return self::taped(['route' => 'legal-actions'], $state, $play, $readers, $referee, static fn (
            ?Offer $offer,
        ): array => [['offer' => $offer?->toArray()], null]);
    }

    /**
     * @param array{CharacteristicsReader|null, Abilities|null} $readers
     * @param \Closure(): Answer                                $play
     */
    public static function answer(
        Referee $referee,
        array $readers,
        GameState $state,
        int $seat,
        string $action,
        \Closure $play,
    ): Answer {
        $gesture = ['route' => 'answer', 'request' => ['seat' => $seat, 'action' => $action]];

        return self::taped($gesture, $state, $play, $readers, $referee, static fn (
            Answer $answer,
        ): array => null === $answer->fact ? self::refused($answer->verdict) : [[
            'fact' => $answer->fact->toArray(),
            'paid' => $answer->paid,
            'skipped' => self::skipped($answer->skipped),
        ], $answer->state]);
    }

    /** @param \Closure(): ActionVerdict $play */
    public static function judge(Offer $offer, int $seat, string $action, \Closure $play): ActionVerdict
    {
        $verdict = $play();
        $from = self::$running->offers[$offer] ?? null;
        if (null !== self::$running && 0 === self::$running->depth && null !== $from && !$verdict->isAccepted()) {
            self::$running->add(['route' => 'answer', 'request' => ['seat' => $seat, 'action' => $action],
                'expected' => self::refused($verdict)[0]], $from[0], null, $from[1], $from[2]);
        }

        return $verdict;
    }

    /** @param \Closure(): GameState $play */
    public static function concede(GameState $state, int $seat, \Closure $play): GameState
    {
        $gesture = ['route' => 'concede', 'request' => ['seat' => $seat]];

        return self::taped($gesture, $state, $play, null, null, static fn (GameState $after): array
            => [['result' => $after->result?->toArray() + ['rule' => '1.16']], $after]);
    }

    /**
     * @template T
     *
     * @param array<string, mixed>                                   $gesture
     * @param \Closure(): T                                          $play
     * @param array{CharacteristicsReader|null, Abilities|null}|null $readers
     * @param \Closure(T, object|null): array{array<string, mixed>, GameState|null} $told the result, the state it left
     *
     * @return T
     */
    private static function taped(
        array $gesture,
        GameState $state,
        \Closure $play,
        ?array $readers,
        ?Referee $referee,
        \Closure $told,
    ): mixed {
        $tape = self::$running ?? throw new \LogicException(
            'The engine is played outside a test — by a data provider? —: this gesture would be in no case.',
        );
        if ($tape->depth > 0) {
            return $play();
        }
        $draws = self::draws($referee);
        $before = self::json($state);
        ++$tape->depth;
        try {
            $played = $play();
        } catch (\Throwable $raised) {
            $gesture['expected'] = self::raised($gesture['route'], $state, $raised);
            $tape->add($gesture, $before, null, null === $readers ? null : $tape->readers($readers), $draws);

            throw $raised;
        } finally {
            --$tape->depth;
        }
        $silent = null === $referee && null === ($readers[0] ?? null); // no reader given, and none missed
        $read = $silent ? null : $tape->readers($readers ?? [null, null]);
        [$expected, $after] = $told($played, $draws);
        if ($played instanceof Offer) {
            $tape->offers[$played] = [$before, $read, $draws];
        }
        $gesture['expected'] = isset($expected['refusal']) ? $expected : ['result' => $expected];
        $tape->add($gesture, $before, null === $after ? null : self::json($after), $read, $draws);

        return $played;
    }

    /** @param array<string, mixed> $gesture */
    private function add(array $gesture, string $before, ?string $after, ?TapedReaders $readers, ?object $draws): void
    {
        foreach (array_reverse($this->chains) as $chain) {
            if ($chain->isFollowedBy($before, $readers, $draws)) {
                $chain->add($gesture, $after, $readers, $draws);

                return;
            }
        }
        $chain = new TapedChain($before, GameStateVersion::CURRENT, $readers, $draws);
        $chain->add($gesture, $after, $readers, $draws);
        $this->chains[] = $chain;
    }

    /** @param array{CharacteristicsReader|null, Abilities|null} $given */
    private function readers(array $given): TapedReaders
    {
        foreach ($this->readers as $readers) {
            if ($readers->isMadeOf(...$given)) {
                return $readers;
            }
        }

        return $this->readers[] = new TapedReaders($this->cards, ...$given);
    }

    /** What a referee without a seed draws from; `null` for a seeded one. */
    private static function draws(?Referee $referee): ?object
    {
        $chance = null === $referee ? null : EngineOrigins::of($referee);

        return $chance instanceof DeclaredChance ? EngineOrigins::of($chance) : null;
    }

    /** @return array{array<string, mixed>, null} */
    private static function refused(ActionVerdict $verdict): array
    {
        return [['refusal' => ['code' => 'action_refused', 'rule' => $verdict->rule,
            'message' => (string) $verdict->reason]], null];
    }

    /** @return array<string, mixed> a game over is a refusal of `concede` (`http.md#concede`), anything else raises */
    private static function raised(string $route, GameState $state, \Throwable $raised): array
    {
        if ('concede' === $route && null !== $state->result && $raised instanceof \LogicException) {
            return ['refusal' => ['code' => 'game_over', 'rule' => $state->result->cause->rule(),
                'message' => $raised->getMessage()]];
        }

        return ['raises' => ['exception' => (new \ReflectionClass($raised))->getShortName(),
            'message' => $raised->getMessage()]];
    }

    /**
     * @param list<SkippedEffect> $skipped
     *
     * @return list<array<string, mixed>>
     */
    private static function skipped(array $skipped): array
    {
        return array_map(static fn (SkippedEffect $effect): array => $effect->toArray(), $skipped);
    }

    private static function json(GameState $state): string
    {
        return json_encode($state->toArray(), \JSON_THROW_ON_ERROR);
    }
}
