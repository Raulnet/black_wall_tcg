<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceProjection;
use App\Repository\GameSnapshotRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * One-piece E5/4.8 — the start of a turn in `projection.step` and `projection.journal`, on a CPU game played through
 * the Core's routes (seed 7) and read rank by rank: the first turn of the first player (no draw, one DON!!), the first
 * turn of the second (a draw, two DON!!), a turn where a given DON!! comes back and a rested Character stands up, every
 * step that chains the end of a turn into the next served without `partial`, the drawn card hidden from the other
 * seat, and the four lines in English and in French.
 */
final class GameSessionOnePieceTurnStartTest extends WebTestCase
{
    use OnePieceSessions {
        tearDown as private rollBackSessions;
    }

    private const int SEED = 7;

    /** @var array<int, array{step: array<string, mixed>, before: GameState, after: GameState}> */
    private array $turns = [];

    private int $id = 0;

    /** A whole game read three times in one run: nothing of it is kept once a test is over (memory of the run). */
    protected function tearDown(): void
    {
        $this->turns = [];
        $this->entityManager()->clear();
        $this->rollBackSessions();
    }

    public function test_the_first_turn_of_each_player_says_its_draw_and_its_don(): void
    {
        $this->play();
        [$first, $second] = array_values(array_slice($this->turns, 0, 2, true));
        $one = (int) $first['after']->activeSeat;
        self::assertSame([
            ['kind' => 'phase', 'phase' => 'draw'],
            ['kind' => 'no_draw', 'seat' => $one],
            ['kind' => 'phase', 'phase' => 'don'],
            ['kind' => 'don', 'seat' => $one, 'count' => 1, 'from' => 'don_deck', 'to' => 'active', 'card' => null],
            ['kind' => 'phase', 'phase' => 'main'],
        ], $first['step']['moves']);

        $two = 1 - $one;
        $drawn = $second['before']->seat($two)->zone(ZoneKind::Deck)->ids()[0];
        self::assertSame([
            ['kind' => 'phase', 'phase' => 'end'],
            ['kind' => 'turn_start', 'turn' => 2, 'seat' => $two],
            ['kind' => 'phase', 'phase' => 'refresh'],
            ['kind' => 'phase', 'phase' => 'draw'],
            ['kind' => 'move', 'card' => $drawn, 'from' => ['seat' => $two, 'zone' => 'deck'],
                'to' => ['seat' => $two, 'zone' => 'hand'], 'faceDown' => false],
            ['kind' => 'phase', 'phase' => 'don'],
            ['kind' => 'don', 'seat' => $two, 'count' => 2, 'from' => 'don_deck', 'to' => 'active', 'card' => null],
            ['kind' => 'phase', 'phase' => 'main'],
        ], $second['step']['moves']);
        foreach ([$first, $second] as $turn) {
            self::assertArrayNotHasKey('partial', $turn['step']);
            self::assertSame('imposed', $turn['step']['kind']);
        }

        $name = static fn (int $seat): string => sprintf('Player %d', $seat + 1);
        self::assertSame([
            ['turn.no_draw', ['subject' => $name($one)], 'do not draw on the first turn', 'ne pioche pas au premier tour'],
            ['turn.don', ['subject' => $name($one), 'count' => 1], 'add 1 DON!!', 'ajoute 1 DON!!'],
        ], $this->lines((int) array_key_first($this->turns), $name($one)));
        self::assertSame([
            ['turn.start', ['subject' => $name($two), 'turn' => 2], 'start turn 2', 'commence le tour 2'],
            ['turn.draw', ['subject' => $name($two), 'count' => 1], 'draw 1 card', 'pioche 1 carte'],
            ['turn.don', ['subject' => $name($two), 'count' => 2], 'add 2 DON!!', 'ajoute 2 DON!!'],
        ], $this->lines((int) array_keys($this->turns)[1], $name($two)));
    }

    public function test_a_given_don_comes_back_and_a_rested_character_stands_up(): void
    {
        $this->play();
        $found = null;
        foreach ($this->turns as $rank => $turn) {
            if (self::givenAndCharacter($turn)) {
                $found = $rank;
                break;
            }
        }
        self::assertNotNull($found, 'seed 7 has a turn where a given DON!! comes back and a Character stands up');
        $turn = $this->turns[$found];
        $seat = (int) $turn['after']->activeSeat;
        $moves = $turn['step']['moves'];
        $moves = array_values(array_filter($moves, static fn (array $move): bool => 'expire' !== $move['kind']));
        self::assertSame(['phase', 'turn_start', 'phase'], array_column(array_slice($moves, 0, 3), 'kind'));
        $draw = (int) array_search(['kind' => 'phase', 'phase' => 'draw'], $moves, true);
        $refresh = array_slice($moves, 3, $draw - 3);
        $given = array_filter($refresh, static fn (array $move): bool => 'given' === ($move['from'] ?? null));
        foreach ($given as $move) {
            self::assertSame('rested', $move['to']);
            self::assertCount($move['count'], $turn['before']->seat($seat)->donsGivenTo((string) $move['card']));
        }
        $order = array_map(static fn (array $move): string => $move['kind'] . ':' . ($move['from'] ?? ''), $refresh);
        self::assertSame(
            [...array_fill(0, count($given), 'don:given'), 'ready:', 'don:rested'],
            $order,
            'the given DON!! come back, then everything stands up, then the DON!! (6.2.3, 6.2.4)',
        );
        self::assertArrayNotHasKey('partial', $turn['step']);
        $name = sprintf('Player %d', $seat + 1);
        self::assertContains(
            ['turn.refresh', ['subject' => $name], 'refresh', 'recharge'],
            $this->lines($found, $name),
        );
    }

    /**
     * Every step that chains the end of a turn into the next: no card moved at the end of the turn, never `partial`; an
     * empty DON!! deck places none and writes no `turn.don`.
     */
    public function test_every_start_of_turn_of_the_game_is_said_in_order_and_hides_the_draw(): void
    {
        $this->play();
        self::assertGreaterThan(20, count($this->turns));
        $empty = 0;
        foreach ($this->turns as $rank => $turn) {
            $active = (int) $turn['after']->activeSeat;
            if ([] === $turn['before']->seat($active)->donsIn(DonState::Deck)) {
                ++$empty;
                self::assertSame(
                    [['kind' => 'phase', 'phase' => 'don'], ['kind' => 'phase', 'phase' => 'main']],
                    array_slice($turn['step']['moves'], -2),
                    'an empty DON!! deck places none (6.4.3)',
                );
                self::assertNotContains('turn.don', array_column($this->journalOf($rank), 'key'));
            }
            self::assertArrayNotHasKey('partial', $turn['step'], sprintf('rank %d', $rank));
            foreach ([$active, 1 - $active] as $viewer) {
                $seen = $this->step($rank, $viewer);
                self::assertCount(count($turn['step']['moves']), $seen['moves']);
                foreach ($seen['moves'] as $move) {
                    if ('move' === $move['kind']) {
                        self::assertSame($viewer !== $active, $move['hidden'] ?? false);
                        self::assertSame(
                            $viewer !== $active ? 1 : 0,
                            preg_match('/^s[01]-hand-\d\d$/', $move['card']),
                        );
                    }
                }
                self::assertSame(json_encode($seen), json_encode($this->step($rank, $viewer)));
            }
        }
        self::assertGreaterThan(0, $empty, 'seed 7 reaches an empty DON!! deck');
        $this->example();
    }

    /**
     * Whether a given DON!! comes back and a Character stands up in this start of turn.
     *
     * @param array{step: array<string, mixed>, before: GameState, after: GameState} $turn
     */
    private static function givenAndCharacter(array $turn): bool
    {
        $moves = $turn['step']['moves'];
        $kinds = array_map(static fn (array $move): string => $move['kind'] . ':' . ($move['from'] ?? ''), $moves);
        $ready = array_values(array_filter($moves, static fn (array $move): bool => 'ready' === $move['kind']));
        $characters = $turn['before']->seat((int) $turn['after']->activeSeat)->zone(ZoneKind::Character)->ids();

        return in_array('don:given', $kinds, true) && [] !== $ready
            && [] !== array_intersect($ready[0]['cards'], $characters);
    }

    /**
     * The CPU game to its end, then every imposed rank of a turn read: its step without a seat, its two states.
     */
    private function play(): void
    {
        $body = $this->post([
            ['deck' => $this->decks[self::LISTS[0]], 'controller' => 'cpu'],
            ['deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu'],
        ], self::SEED);
        self::assertResponseStatusCodeSame(201);
        $this->id = (int) $body['data']['sessionId'];
        $sequence = 0;
        for ($step = 0; $step < 5000; ++$step) {
            $body = $this->send(sprintf('/api/sessions/%d/advance', $this->id), ['seq' => $sequence]);
            if (null === $body['data']['step']) {
                break;
            }
            $sequence = $body['data']['step']['sequence'];
            $this->entityManager()->clear(); // a game played whole keeps no snapshot behind it (memory of the run)
        }
        $before = $this->state(0);
        for ($rank = 1; $rank <= $sequence; ++$rank) {
            $after = $this->state($rank);
            if (0 < $before->turn && null === $before->pending && $after->turn >= $before->turn
                && \in_array($before->phase?->value, ['end', 'refresh'], true)
                && 'main' === $after->phase?->value) {
                $this->turns[$rank] = ['step' => $this->step($rank, null), 'before' => $before, 'after' => $after];
            }
            $before = $after;
            $this->entityManager()->clear();
        }
    }

    /**
     * The template lines rank `$rank` wrote, as `[key, params, English without its subject, French without it]`.
     *
     * @return list<array{string, array<string, int|string>, string, string}>
     */
    private function lines(int $rank, string $subject): array
    {
        $switcher = static::getContainer()->get(LocaleSwitcher::class);
        \assert($switcher instanceof LocaleSwitcher);
        $english = $this->journalOf($rank);
        $french = $switcher->runWithLocale('fr', fn (): array => $this->journalOf($rank));
        $strip = static fn (string $text): string => str_starts_with($text, $subject . ' ')
            ? substr($text, strlen($subject) + 1)
            : $text;

        return array_map(
            static fn (array $line, array $fr): array => [
                $line['key'],
                $line['params'],
                $strip((string) $line['text']),
                $strip((string) $fr['text']),
            ],
            $english,
            $french,
        );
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

    /**
     * Three starts of turn as each seat reads them, and their lines in English and French — the examples of the fiche,
     * written only when asked (`ONEPIECE_STEP_MEASURE=1`).
     */
    private function example(): void
    {
        if ('1' !== getenv('ONEPIECE_STEP_MEASURE')) {
            return;
        }
        $switcher = static::getContainer()->get(LocaleSwitcher::class);
        \assert($switcher instanceof LocaleSwitcher);
        $examples = [];
        foreach ($this->turns as $rank => $turn) {
            if (count($examples) >= 2 && !self::givenAndCharacter($turn)) {
                continue;
            }
            $examples[$rank] = [
                'step' => $turn['step'],
                'forOther' => $this->step($rank, 1 - (int) $turn['after']->activeSeat),
                'en' => array_column($this->journalOf($rank), 'text'),
                'fr' => array_column($switcher->runWithLocale('fr', fn (): array => $this->journalOf($rank)), 'text'),
            ];
            if (3 === count($examples)) {
                break;
            }
        }
        $path = dirname(__DIR__, 2) . '/var/onepiece/turn-start-example.json';
        file_put_contents($path, json_encode($examples, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");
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
