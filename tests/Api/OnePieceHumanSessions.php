<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\DecisionOutcome;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\SeatRequest;
use App\Core\Session\Service\GameSessionPlayService;
use App\Core\Session\Service\GameSessionService;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;
use App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step\DraftRank;

/**
 * A game a human plays against the CPU, as the probe of one-piece E5/5.5 plays it (`OnePieceHumanGames`): started by
 * `GameSessionService::start()`, then driven to its end through the services the routes cross —
 * `GameSessionPlayService::project()` for seat 0, `apply()` when the request awaits it, `advance()` otherwise —, the
 * human answering by `OnePieceHumanSeat`; then its ranks, each the snapshot before, the snapshot and the accepted
 * journal line of its fact, as `DraftRank`s. Used with `OnePieceProtocolDecks`, in a `WebTestCase`.
 *
 * @phpstan-require-extends \Symfony\Bundle\FrameworkBundle\Test\WebTestCase
 */
trait OnePieceHumanSessions
{
    /** The game `$first` (human) against `$second` (CPU) under `$seed`, played to its end under `$policy`. */
    private function played(string $first, string $second, int $seed, string $policy): GameSession
    {
        $sessions = static::getContainer()->get(GameSessionService::class);
        \assert($sessions instanceof GameSessionService);
        $game = $this->game();
        $session = $sessions->start($game, [
            SeatRequest::human(0, $this->deck(OnePieceHumanGames::LISTS[$first]), null, $this->player()),
            SeatRequest::cpu(
                1,
                $sessions->defaultSeatBehaviour($game),
                $this->deck(OnePieceHumanGames::LISTS[$second]),
            ),
        ], $seed, sprintf('op-e5-5.5 %s %s %d', $first, $second, $seed))->session;
        $this->drive($session, new OnePieceHumanSeat($policy), sprintf(
            '%s / %s #%d %s',
            $first,
            $second,
            $seed,
            $policy,
        ));

        return $session;
    }

    /** The game to its end: seat 0 answered by `$seat`, every other step advanced; two refusals at a rank fail. */
    private function drive(GameSession $session, OnePieceHumanSeat $seat, string $game): void
    {
        [$play, $snapshots] = [$this->play(), $this->snapshots()];
        $refusedAt = null;
        for ($calls = 0; $calls < 8000; ++$calls) { // longer: in circles (instruction E5/5.3)
            $projection = $play->project($session, $snapshots->findLatest($session) ?? self::fail($game), 0);
            if (null !== $projection['outcome']) {
                return;
            }
            if ($projection['advance']) {
                $play->advance($session) ?? self::fail(sprintf(
                    '%s, rank %d: nothing to advance',
                    $game,
                    $projection['sequence'],
                ));
                continue;
            }
            $answer = $seat->answer($projection) ?? self::fail(sprintf(
                '%s, rank %d: no answer to %s',
                $game,
                $projection['sequence'],
                json_encode($projection['awaiting']),
            ));
            try {
                $play->apply($session, $answer, 0);
            } catch (SessionActionRefusedException $refusal) {
                $seat->refused($answer);
                self::assertNotSame($refusedAt, $projection['sequence'], sprintf(
                    '%s: two refusals at rank %d, %s: %s',
                    $game,
                    $projection['sequence'],
                    $answer,
                    $refusal->getMessage(),
                ));
                $refusedAt = $projection['sequence'];
            }
        }

        self::fail(sprintf('%s: not over after 8000 calls', $game));
    }

    /**
     * Each rank of `$session` from rank 1, named `<game>, rank <n>`.
     *
     * @return \Generator<int, DraftRank>
     */
    private function ranks(GameSession $session, string $game): \Generator
    {
        [$snapshots, $decisions] = [$this->snapshots(), $this->decisions()];
        $texts = new ArtefactFiles();
        $power = Readers::of(new TrackedCorpus(), $texts)->power;
        $last = (int) $snapshots->findLatest($session)?->getSequence();
        $before = $snapshots->findOneBySequence($session, 0) ?? self::fail($game);
        for ($sequence = 1; $sequence <= $last; ++$sequence) {
            $snapshot = $snapshots->findOneBySequence($session, $sequence) ?? self::fail($game);
            $row = $decisions->findOneBy(['snapshot' => $snapshot, 'outcome' => DecisionOutcome::Accepted]);
            yield $sequence => new DraftRank(
                sprintf('%s, rank %d', $game, $sequence),
                GameStateVersion::read($before->getSchemaVersion(), $before->getState()),
                GameStateVersion::read($snapshot->getSchemaVersion(), $snapshot->getState()),
                null === $row ? null : StepFact::of($row),
                $power,
                $texts,
            );
            $before = $snapshot;
        }
    }

    private function play(): GameSessionPlayService
    {
        $play = static::getContainer()->get(GameSessionPlayService::class);
        \assert($play instanceof GameSessionPlayService);

        return $play;
    }

    private function snapshots(): GameSnapshotRepository
    {
        $snapshots = static::getContainer()->get(GameSnapshotRepository::class);
        \assert($snapshots instanceof GameSnapshotRepository);

        return $snapshots;
    }

    private function decisions(): SessionDecisionRepository
    {
        $decisions = static::getContainer()->get(SessionDecisionRepository::class);
        \assert($decisions instanceof SessionDecisionRepository);

        return $decisions;
    }
}
