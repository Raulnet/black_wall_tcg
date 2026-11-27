<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\Fact\FactLog;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyName;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Run\DeckLists;
use App\Plugin\OnePieceCardGame\Game\Run\DraftGame;
use App\Plugin\OnePieceCardGame\Game\Run\GameLimits;
use App\Plugin\OnePieceCardGame\Game\Run\ProtocolPairs;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;

/**
 * The RANKS of real games, as a session writes them (one-piece E5/4.19): a log of facts replayed by the stepwise
 * referee (`Referee::stepwise()`, E5/4.4) — each fact one rank with its own, and between two facts the imposed ranks
 * of `OnePieceSessionAdvance#le-pas-impose`: one procedure of the setup at turn 0, the whole run of imposed steps up to
 * the next request from the first turn on. What `projection.step` reads of a rank: the state before, the state after,
 * the fact.
 *
 * `all()` replays the games of `make onepiece-draft-measure` — the seven pairs of the protocol, seeds 1 to 10.
 */
final class DraftRanks
{
    /** @return \Generator<int, array{string, int, GameState, GameState, StepFact|null}> pair, seed, the rank */
    public static function all(): \Generator
    {
        $cards = SetupGames::corpus();
        $lists = new DeckLists();
        $draft = DraftGame::create($cards, new ArtefactFiles());
        $policy = PolicyName::default();
        foreach (ProtocolPairs::of($lists) as $pair) {
            for ($seed = 1; $seed <= 10; ++$seed) {
                $origin = DraftRules::origin($cards, $seed, $lists->text($pair[0]), $lists->text($pair[1]));
                $log = $draft->play($origin, [$policy->policy(), $policy->policy()], new GameLimits(200))->game->log;
                foreach (self::of($log) as [$before, $after, $fact]) {
                    yield [$pair[0] . ' / ' . $pair[1], $seed, $before, $after, $fact];
                }
            }
        }
    }

    /** @return \Generator<int, array{GameState, GameState, StepFact|null}> the ranks of `$log`: before, after, fact */
    public static function of(FactLog $log, ?Referee $referee = null): \Generator
    {
        $referee = ($referee ?? SetupGames::referee())->stepwise();
        $rules = $referee->rules();
        $state = $log->origin;
        foreach ([...$log->facts, null] as $fact) {
            while (null !== ($next = self::imposed($referee, $state))) {
                yield [$state, $next, null];
                $state = $next;
            }
            if (null !== $fact) {
                $after = $rules->apply($state, $fact);
                yield [$state, $after, new StepFact($fact->kind->value, $fact->seat, $fact->option, $fact->cards)];
                $state = $after;
            }
        }
    }

    /**
     * The state ONE imposed rank writes: one procedure of the setup at turn 0, the whole run of imposed steps up to the
     * next request from the first turn on; null at rest.
     */
    public static function imposed(Referee $referee, GameState $state): ?GameState
    {
        $step = $referee->step($state);
        if (null === $step || 0 === $state->turn) {
            return $step?->state;
        }
        for ($steps = 0; null !== $step; ++$steps) {
            if (10000 < $steps) {
                throw new \LogicException('An imposed run that does not come to rest.');
            }
            $state = $step->state;
            $step = $referee->step($state);
        }

        return $state;
    }
}
