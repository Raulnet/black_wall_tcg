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
 * `all()` replays the games of `make onepiece-draft-measure` — the seven pairs of the protocol, seeds 1 to 10 — one
 * after the other and lazily: a test that wants the first rank of a kind stops at it. `games()` names them for a data
 * provider, `game()` plays one.
 */
final class DraftRanks
{
    /** @return \Generator<int, array{string, int, GameState, GameState, StepFact|null}> pair, seed, the rank */
    public static function all(): \Generator
    {
        foreach (self::games() as [$first, $second, $seed]) {
            foreach (self::game($first, $second, $seed) as [$before, $after, $fact]) {
                yield [$first . ' / ' . $second, $seed, $before, $after, $fact];
            }
        }
    }

    /**
     * The seventy games as SCALARS, a data provider's (task-240, ADR 0468): each list of the pair and the seed, keyed
     * by the name of the game — `koala / black_teach #3` — in the order `all()` plays them.
     *
     * @return array<string, array{string, string, int}>
     */
    public static function games(): array
    {
        $games = [];
        foreach (ProtocolPairs::of(new DeckLists()) as $pair) {
            for ($seed = 1; $seed <= 10; ++$seed) {
                $games[sprintf('%s / %s #%d', $pair[0], $pair[1], $seed)] = [$pair[0], $pair[1], $seed];
            }
        }

        return $games;
    }

    /**
     * The ranks of ONE game of the protocol, played here: nothing of it outlives the generator.
     *
     * @return \Generator<int, array{GameState, GameState, StepFact|null}> before, after, fact
     */
    public static function game(string $first, string $second, int $seed): \Generator
    {
        $cards = SetupGames::corpus();
        $lists = new DeckLists();
        $origin = DraftRules::origin($cards, $seed, $lists->text($first), $lists->text($second));
        $policy = PolicyName::default();
        $played = DraftGame::create($cards, new ArtefactFiles())
            ->play($origin, [$policy->policy(), $policy->policy()], new GameLimits(200));

        yield from self::of($played->game->log);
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
