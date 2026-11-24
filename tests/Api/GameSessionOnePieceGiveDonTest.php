<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceProjection;
use App\Repository\GameSnapshotRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * One-piece E5/4.10 — the fact `give_don` in `projection.step` and `projection.journal`, on a CPU game played through
 * the Core's routes (seed 7, the game of the measures) and read rank by rank: every fact serves ONE `don` move from
 * `active` to `given`, naming the card that received and the count of THIS fact, without `partial`, the same for both
 * seats; and writes `main.give_don` with the card's English name in English and its French name in French.
 */
final class GameSessionOnePieceGiveDonTest extends WebTestCase
{
    use OnePieceSessions {
        tearDown as private rollBackSessions;
    }

    private const int SEED = 7;

    private int $id = 0;

    protected function tearDown(): void
    {
        $this->entityManager()->clear();
        $this->rollBackSessions();
    }

    public function test_every_fact_give_don_of_the_game_serves_its_move_and_its_line(): void
    {
        $last = $this->play(self::SEED);
        $seen = ['facts' => 0, 'leader' => 0, 'several' => 0, 'again' => 0];
        $example = [];
        $before = $this->state(0);
        for ($rank = 1; $rank <= $last; ++$rank) {
            $after = $this->state($rank);
            $step = $this->step($rank, null);
            if ('give_don' === $step['kind']) {
                $move = $this->giveDon($rank, $step, $before, $after);
                $holder = (string) $move['card'];
                $leader = $before->seat((int) $move['seat'])->zone(ZoneKind::Leader);
                ++$seen['facts'];
                $seen['leader'] += in_array($holder, $leader->ids(), true) ? 1 : 0;
                $seen['several'] += 1 < $move['count'] ? 1 : 0;
                $seen['again'] += [] !== $before->seat((int) $move['seat'])->donsGivenTo($holder) ? 1 : 0;
                $example = $example ?: [$rank => [$step, $this->journalOf($rank)]];
            }
            $before = $after;
            $this->entityManager()->clear(); // a game read whole keeps no snapshot behind it (memory of the run)
        }

        self::assertSame(17, $seen['facts'], 'seed 7 gives DON!! 17 times');
        self::assertSame(['facts' => 17, 'leader' => 8, 'several' => 8, 'again' => 5], $seen);
        $this->example($seen, $example);
    }

    /**
     * One fact `give_don`: one `don` move, its count the given DON!! the card gained, the same for both seats, and
     * one line `main.give_don` in English and in French.
     *
     * @param array<string, mixed> $step
     *
     * @return array<string, mixed> the move
     */
    private function giveDon(int $rank, array $step, GameState $before, GameState $after): array
    {
        $at = sprintf('rank %d', $rank);
        self::assertArrayNotHasKey('partial', $step, $at);
        self::assertCount(1, $step['moves'], $at);
        $move = $step['moves'][0];
        $seat = (int) $step['seat'];
        $card = (string) $move['card'];
        $gained = count($after->seat($seat)->donsGivenTo($card)) - count($before->seat($seat)->donsGivenTo($card));
        self::assertSame(
            ['kind' => 'don', 'seat' => $seat, 'count' => $gained, 'from' => 'active', 'to' => 'given',
                'card' => $card],
            $move,
            $at,
        );
        foreach ([0, 1] as $viewer) {
            self::assertSame($step['moves'], $this->step($rank, $viewer)['moves'], $at);
        }
        $number = $before->seat($seat)->cardsById()[$card]->cardNumber;
        [$french, $english] = $this->names($number);
        $switcher = static::getContainer()->get(LocaleSwitcher::class);
        \assert($switcher instanceof LocaleSwitcher);
        $lines = $this->journalOf($rank);
        $frenchLines = $switcher->runWithLocale('fr', fn (): array => $this->journalOf($rank));
        $name = sprintf('Player %d', $seat + 1);
        self::assertCount(1, $lines, $at);
        self::assertSame(
            ['main.give_don', ['subject' => $name, 'count' => $gained, 'number' => $number, 'cardname' => $english]],
            [$lines[0]['key'], $lines[0]['params']],
            $at,
        );
        self::assertSame(sprintf('%s give %d DON!! to %s', $name, $gained, $english), $lines[0]['text']);
        self::assertSame(sprintf('%s donne %d DON!! à %s', $name, $gained, $french), $frenchLines[0]['text']);
        self::assertSame($french, $frenchLines[0]['params']['cardname']);

        return $move;
    }

    /** @return array{string, string} the French then the English name of `$number`'s base printing */
    private function names(string $number): array
    {
        $card = $this->entityManager()->getRepository(CardOnePiece::class)->findOneBy([
            'cardNumber' => $number,
            'originId' => $number,
        ]);
        self::assertInstanceOf(CardOnePiece::class, $card);
        self::assertNotNull($card->getEnglishName(), $number);

        return [(string) $card->getName(), (string) $card->getEnglishName()];
    }

    /**
     * What the game served, written only when asked (`ONEPIECE_STEP_MEASURE=1`) — the example of the fiche.
     *
     * @param array<string, int>   $seen
     * @param array<int, mixed>    $example
     */
    private function example(array $seen, array $example): void
    {
        if ('1' === getenv('ONEPIECE_STEP_MEASURE')) {
            $path = dirname(__DIR__, 2) . '/var/onepiece/give-don-example.json';
            $data = ['seen' => $seen, 'first' => $example];
            file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");
        }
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
