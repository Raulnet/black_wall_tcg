<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Seeds;

use App\Plugin\CyberpunkTCG\Game\Effect\EffectStep;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Measure\GameMeasure;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityBodies;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityGame;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityReplay;

/**
 * One game played whole on the PHP engine alone (cyberpunk E12/3.1): the loop of `GameMeasure::play()` for any
 * behaviour, its fingerprint by {@see ParityReplay}, and what the game exercised.
 *
 * <a id="les-bornes"></a>
 * **Two bounds, and beyond them it raises**: the 200 turns of the measure, and {@see MAX_RANKS} ranks — a loop inside
 * one turn, which the bound of the turns never sees (fiche 2.3). The longest game seen has under a thousand ranks.
 */
final class PhpGame
{
    public const int MAX_RANKS = 20000;

    /** @var array<string, array<string, int>> family (`step`, `verb`, `action`, `request`) => line => occurrences */
    public array $exercised = ['step' => [], 'verb' => [], 'action' => [], 'request' => []];

    /** @var array<string, true> the printed cards one of whose effects was finished */
    public array $resolved = [];

    /** What it reached of the cards ([what is read](SeedsReach.php#ce-qui-est-lu)). */
    public readonly SeedsReach $reach;

    /** The ranks of the longest turn. */
    public int $longestTurn = 0;

    /** @var array<int, int> turn => ranks */
    private array $turns = [];

    private function __construct(public readonly ParityReplay $replay)
    {
        $this->reach = new SeedsReach();
    }

    /** @throws PhpGameRaised the engine raises, stalls, or passes a bound: its rank and why */
    public static function play(ParityGame $game, int $maxRanks = self::MAX_RANKS): self
    {
        $played = new self(new ParityReplay($game->origin));
        try {
            while (null === $played->replay->state->result) {
                $played->bounded($maxRanks);
                $step = $game->referee->advance($played->replay->state);
                null !== $step ? $played->step($step) : $played->answer($game);
            }
        } catch (\Throwable $raised) {
            throw new PhpGameRaised($played->replay->rank, $raised);
        }
        $played->longestTurn = max([0, ...$played->turns]);

        return $played;
    }

    /** The `result` the service must give for `play`, to the byte. */
    public function expected(): string
    {
        return ParityBodies::played(
            $this->replay->origin,
            '[' . implode(',', $this->replay->facts) . ']',
            $this->replay->json,
            $this->replay->fingerprint(),
        );
    }

    private function bounded(int $maxRanks): void
    {
        $turn = $this->replay->state->turn;
        if ($turn > GameMeasure::MAX_TURNS) {
            throw new \LogicException(sprintf('aucune fin après %d tours', GameMeasure::MAX_TURNS));
        }
        if ($this->replay->rank >= $maxRanks) {
            throw new \LogicException(sprintf('aucune fin après %d rangs, au tour %d', $maxRanks, $turn));
        }
        $this->turns[$turn] = ($this->turns[$turn] ?? 0) + 1;
    }

    private function step(StepTaken $step): void
    {
        $this->count('step', $step->step->value);
        if (EffectStep::ResolveInstruction === $step->step && isset($step->revealed['verb'])) {
            $this->count('verb', (string) $step->revealed['verb']);
        }
        if (EffectStep::FinishEffect === $step->step && isset($step->revealed['printed'])) {
            $this->resolved[(string) $step->revealed['printed']] = true;
        }
        $this->reach->stepped($this->replay->state, $step);
        $after = ParityBodies::json($step->state->toArray());
        $entry = '{"step":' . ParityBodies::json($step->toArray()) . ',"state":' . $after . '}';
        $this->replay->moved($step->state, $after, $entry);
    }

    private function answer(ParityGame $game): void
    {
        $state = $this->replay->state;
        $offer = $game->referee->offer($state) ?? throw new \LogicException('le moteur ne demande rien');
        $decision = ($game->answerer)($state, $offer, $this->replay->log)
            ?? throw new \LogicException('le siège demandé ne répond rien');
        $answer = $game->referee->answer($state, $offer->request->seat, $decision[0]);
        $fact = $answer->fact ?? throw new \LogicException(sprintf(
            '« %s » refusé (%s)',
            $decision[0],
            (string) $answer->verdict->reason,
        ));
        $this->count('request', $offer->request->kind->value);
        $this->count('action', $fact->action->kind->value);
        $this->reach->answered($state, $fact, $answer->state);
        $after = ParityBodies::json($answer->state->toArray());
        $entry = '{"fact":' . ParityBodies::json($fact->toArray()) . ',"state":' . $after . '}';
        $this->replay->moved($answer->state, $after, $entry, $fact);
    }

    private function count(string $family, string $line): void
    {
        $this->exercised[$family][$line] = ($this->exercised[$family][$line] ?? 0) + 1;
    }
}
