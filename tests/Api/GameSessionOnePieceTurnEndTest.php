<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceProjection;
use App\Repository\GameSnapshotRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * One-piece E5/4.9 — the end of the Main phase and the end of a turn in `projection.step` and `projection.journal`, on
 * a CPU game played through the Core's routes (seed 7) and read rank by rank: every fact `end_main_phase` serves
 * `phase` End without `partial` and writes `turn.end` in English and in French; every step that ends a turn serves
 * `phase` End, then the `expire` of the effects it ended — the active seat's first —, then the start of the next turn.
 */
final class GameSessionOnePieceTurnEndTest extends WebTestCase
{
    use OnePieceSessions {
        tearDown as private rollBackSessions;
    }

    private const int SEED = 7;

    /** A seed whose game leaves a bonus « this turn » on the field at three End phases. */
    private const int EXPIRES = 4;

    private int $id = 0;

    /** @var array<int, array<string, mixed>> the steps that end a turn with an `expire`, by rank */
    private array $examples = [];

    protected function tearDown(): void
    {
        $this->examples = [];
        $this->entityManager()->clear();
        $this->rollBackSessions();
    }

    /** Seed 7, the game of the measures: 22 facts `end_main_phase`, no effect « this turn » left at an End phase. */
    public function test_every_end_of_the_main_phase_and_every_end_of_turn_of_the_game(): void
    {
        [$facts, $ends, $expired] = $this->read(self::SEED);

        self::assertSame(22, $facts, 'seed 7 ends its Main phase 22 times');
        self::assertGreaterThan(20, $ends);
        self::assertSame(0, $expired, 'seed 7 leaves no effect « this turn » on the field at an End phase');
    }

    /**
     * Seed 4: three ends of turn where a bonus « this turn » falls — the card named, its derived values changed. The
     * three are keywords granted for the turn ([Double Attack], [Rush]); a power bonus that falls is
     * `TurnEndStepsTest`'s, set by hand on the Draft.
     */
    public function test_a_bonus_of_this_turn_falls_at_the_end_of_the_turn(): void
    {
        [, , $expired, $first] = $this->read(self::EXPIRES);

        self::assertSame(3, $expired);
        foreach ($this->examples as $rank => $step) {
            $before = $this->projector()->project($this->session(), $this->snapshot($rank - 1), null)['derived'];
            $after = $this->projector()->project($this->session(), $this->snapshot($rank), null)['derived'];
            $expire = array_filter($step['moves'], static fn (array $move): bool => 'expire' === $move['kind']);
            foreach (self::onCards(array_values($expire)) as $move) {
                foreach ($move['cards'] as $card) {
                    self::assertNotSame($before[$card], $after[$card], $card);
                    $keywords = array_diff($before[$card]['keywords'] ?? [], $after[$card]['keywords'] ?? []);
                    self::assertNotSame([], $keywords, $card . ': the keyword granted for the turn falls');
                }
            }
        }
        $this->example($first);
    }

    /**
     * The CPU game of `$seed` read rank by rank: every fact `end_main_phase` and every step that ends a turn checked.
     *
     * @return array{int, int, int, int} the facts, the ends of turn, the `expire` served, the rank of the first fact
     */
    private function read(int $seed): array
    {
        $last = $this->play($seed);
        [$facts, $ends, $expired, $first] = [0, 0, 0, 0];
        $before = $this->state(0);
        for ($rank = 1; $rank <= $last; ++$rank) {
            $after = $this->state($rank);
            $step = $this->step($rank, null);
            if ('end_main_phase' === $step['kind']) {
                ++$facts;
                $first = $first ?: $rank;
                $this->endOfMainPhase($rank, $step);
            }
            if ('imposed' === $step['kind'] && 'end' === $before->phase?->value && $after->turn === $before->turn + 1) {
                ++$ends;
                $expired += $this->endOfTurn($rank, $step, $before);
            }
            $before = $after;
            $this->entityManager()->clear(); // a game read whole keeps no snapshot behind it (memory of the run)
        }

        return [$facts, $ends, $expired, $first];
    }

    /**
     * One fact `end_main_phase`: `phase` End alone, not `partial`, one line `turn.end` in English and in French.
     *
     * @param array<string, mixed> $step
     */
    private function endOfMainPhase(int $rank, array $step): void
    {
        $switcher = static::getContainer()->get(LocaleSwitcher::class);
        \assert($switcher instanceof LocaleSwitcher);
        self::assertArrayNotHasKey('partial', $step, sprintf('rank %d', $rank));
        self::assertSame([['kind' => 'phase', 'phase' => 'end']], $step['moves']);
        $name = sprintf('Player %d', $step['seat'] + 1);
        $english = $this->journalOf($rank);
        $french = $switcher->runWithLocale('fr', fn (): array => $this->journalOf($rank));
        self::assertCount(1, $english);
        self::assertSame(
            ['turn.end', ['subject' => $name], $name . ' end the turn', $name . ' termine son tour'],
            [$english[0]['key'], $english[0]['params'], $english[0]['text'], $french[0]['text']],
        );
    }

    /**
     * One step that ends a turn: `phase` End, its `expire` in the rule's order, then `turn_start`; every card an
     * `expire` names was on the field and carried an effect the step ended; no `expire` writes a line.
     *
     * @param array<string, mixed> $step
     */
    private function endOfTurn(int $rank, array $step, GameState $before): int
    {
        $moves = $step['moves'];
        self::assertSame(['kind' => 'phase', 'phase' => 'end'], $moves[0]);
        $expire = [];
        foreach (array_slice($moves, 1) as $move) {
            if ('expire' !== $move['kind']) {
                self::assertSame('turn_start', $move['kind'], sprintf('rank %d', $rank));
                break;
            }
            $expire[] = $move;
        }
        $active = (int) $before->activeSeat;
        $seats = array_column(array_filter($expire, static fn (array $move): bool => 'once_per_turn'
            !== $move['modifies']), 'seat'); // the effects first, then the [Once Per Turn] used (E5/4.21)
        self::assertSame(array_values(array_intersect([$active, 1 - $active], $seats)), $seats);
        foreach ($expire as $move) {
            $used = array_column($before->resolution->activated, 'card'); // an [Once Per Turn] used: E5/4.21
            foreach ($move['cards'] as $card) {
                self::assertNotSame([], 'once_per_turn' === $move['modifies'] ? array_keys($used, $card, true)
                    : $before->effects->on($card), sprintf('rank %d: %s', $rank, $card));
            }
        }
        foreach ($before->effects->effects as $effect) {
            if ('this_turn' === $effect->duration->value && [] !== $effect->cards) {
                self::assertContains($effect->seat, $seats, sprintf('rank %d: an effect this turn ends', $rank));
            }
        }
        foreach ([0, 1] as $viewer) {
            $seen = array_slice($this->step($rank, $viewer)['moves'], 1, count($expire));
            self::assertSame(json_encode($expire), json_encode($seen));
        }
        self::assertNotContains('expire', array_column($this->journalOf($rank), 'key'));
        $onCards = self::onCards($expire);
        if ([] !== $onCards) {
            $this->examples[$rank] = $step;
        }

        return count($onCards);
    }

    /**
     * The `expire` of effects on cards — not those of an effect on a player nor of an `[Once Per Turn]` used, which
     * E5/4.21 serves too.
     *
     * @param list<array<string, mixed>> $expire
     *
     * @return list<array<string, mixed>>
     */
    private static function onCards(array $expire): array
    {
        return array_values(array_filter($expire, static fn (array $move): bool => !isset($move['player'])
            && 'once_per_turn' !== $move['modifies']));
    }

    /**
     * A fact `end_main_phase` and the steps that end a turn with an `expire` (seed 4), as served without a seat — the
     * examples of the fiche, written only when asked (`ONEPIECE_STEP_MEASURE=1`).
     */
    private function example(int $fact): void
    {
        if ('1' !== getenv('ONEPIECE_STEP_MEASURE')) {
            return;
        }
        $examples = [$fact => $this->step($fact, null)] + array_slice($this->examples, 0, 3, true);
        $path = dirname(__DIR__, 2) . '/var/onepiece/turn-end-example.json';
        file_put_contents($path, json_encode($examples, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");
    }

    /** The CPU game of `$seed` to its end: its last rank. */
    private function play(int $seed): int
    {
        $body = $this->post([
            ['deck' => $this->decks[self::LISTS[0]], 'controller' => 'cpu'],
            ['deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu'],
        ], $seed);
        self::assertResponseStatusCodeSame(201);
        $this->id = (int) $body['data']['sessionId'];
        $sequence = 0;
        for ($step = 0; $step < 5000; ++$step) {
            $body = $this->send(sprintf('/api/sessions/%d/advance', $this->id), ['seq' => $sequence]);
            if (null === $body['data']['step']) {
                break;
            }
            $sequence = $body['data']['step']['sequence'];
            $this->entityManager()->clear();
        }

        return $sequence;
    }

    /** @return list<array<string, mixed>> the journal lines written by rank `$rank` */
    private function journalOf(int $rank): array
    {
        $journal = $this->projector()->project($this->session(), $this->snapshot($rank), null)['journal'];

        return array_values(array_filter($journal, static fn (array $line): bool => $rank === $line['sequence']));
    }

    /** @return array<string, mixed> */
    private function step(int $rank, ?int $viewer): array
    {
        return $this->projector()->project($this->session(), $this->snapshot($rank), $viewer)['step'];
    }

    private function state(int $rank): GameState
    {
        $snapshot = $this->snapshot($rank);

        return GameStateVersion::read($snapshot->getSchemaVersion(), $snapshot->getState());
    }

    private function snapshot(int $rank): GameSnapshot
    {
        $repository = static::getContainer()->get(GameSnapshotRepository::class);
        \assert($repository instanceof GameSnapshotRepository);

        return $repository->findOneBySequence($this->session(), $rank) ?? self::fail(sprintf('No rank %d.', $rank));
    }

    private function session(): GameSession
    {
        $session = $this->entityManager()->find(GameSession::class, $this->id);
        self::assertInstanceOf(GameSession::class, $session);

        return $session;
    }

    private function projector(): OnePieceProjection
    {
        $projection = static::getContainer()->get(OnePieceProjection::class);
        \assert($projection instanceof OnePieceProjection);

        return $projection;
    }
}
