<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalKey;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\OnePieceJournal;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceProjection;
use App\Repository\GameSnapshotRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * One-piece E5/4.7 — `projection.journal`, the light journal, on real games played through the Core's routes: every
 * key of the setup with its English sentence and its values on a human-against-CPU game, the subject a seat is given
 * at creation, the French pool, the purity of a reading and a `/rollback`, and a CPU game read rank by rank to its end.
 */
final class GameSessionOnePieceJournalTest extends WebTestCase
{
    use OnePieceSessions;

    private const int SEED = 7;

    /** A seed whose draw names seat 0, the human, to choose the turn order (seed 7 names the CPU). */
    private const int HUMAN_CHOOSES = 3;

    /** The keys of the start of a turn after the first (E5/4.8): `GameSessionOnePieceTurnStartTest`'s. */
    private const array START_OF_TURN = ['turn.refresh', 'turn.draw', 'turn.no_draw', 'turn.don'];

    /** The key of the end of a turn (E5/4.9): `GameSessionOnePieceTurnEndTest`'s. */
    private const array END_OF_TURN = ['turn.end'];

    /**
     * The keys of the facts of the Main phase: `GameSessionOnePieceGiveDonTest`'s (E5/4.10),
     * `GameSessionOnePiecePlayCharacterTest`'s (E5/4.12), `GameSessionOnePieceAttackTest`'s (E5/4.13),
     * `GameSessionOnePieceBlockTest`'s (E5/4.14), `GameSessionOnePieceCounterTest`'s (E5/4.15),
     * `GameSessionOnePiecePlayStageTest`'s (E5/4.17), `GameSessionOnePieceSixthCharacterTest`'s (E5/4.18) and
     * `GameSessionOnePieceTriggerTest`'s and `TriggerStepsTest`'s (E5/4.26), `GameSessionOnePieceEventTest`'s and
     * `EventStepsTest`'s (E5/4.25), and `battle.clash`, the powers of every battle (E5/4.33,
     * `GameSessionOnePieceDamageTest`'s), `main.reset_idle_turns` (E5/4.36.1, `MainStepsTest`'s) and `main.activate`
     * (E5/4.24, `GameSessionOnePieceEffectCostTest`'s).
     */
    private const array MAIN = ['main.give_don', 'main.play_character', 'main.play_stage', 'main.discard_character',
        'main.reset_idle_turns', 'main.activate',
        'battle.declare_attack', 'battle.attack_target', 'battle.block', 'battle.no_block', 'battle.counter_character',
        'battle.no_counter', 'battle.damage', 'battle.ko', 'battle.failed', 'battle.trigger', 'battle.banish',
        'main.play_event', 'battle.counter_event', 'battle.clash'];

    /** The keys of the end of the game and of an extra turn: `GameSessionOnePieceEndTest`'s and `EndStepsTest`'s. */
    private const array END = ['game.victory', 'game.concede', 'game.double_defeat', 'game.draw', 'game.draw_idle_turns',
        'turn.extra'];

    /**
     * The keys of an effect (E5/4.19): `GameSessionOnePieceEffectTest`'s and `EffectStepsTest`'s; of an answer to one
     * (E5/4.23): `GameSessionOnePieceEffectRequestTest`'s and `AnswerStepsTest`'s; of the cards an effect moves
     * (E5/4.20): `GameSessionOnePieceEffectCardsTest`'s and `EffectCardsTest`'s; of what an effect poses (E5/4.21) and
     * of the DON!! it moves (E5/4.22): `EffectValuesTest`'s; `effect.decline_cost` (E5/4.24) and `effect.pay_cost`
     * (E5/4.24.1): `GameSessionOnePieceEffectCostTest`'s and `AnswerSurvey`'s; `effect.replace` and `effect.prevent`
     * (E5/4.27): `ReplacementStepsTest`'s and `AnswerSurvey`'s.
     */
    private const array EFFECT = ['effect.resolve', 'effect.nothing', 'effect.skipped', 'effect.choose',
        'effect.choose_count', 'effect.choose_nothing', 'effect.decline', 'effect.decline_cost', 'effect.option',
        'effect.pay_cost', 'effect.draw',
        'effect.discard', 'effect.mill', 'effect.search', 'effect.to_hand', 'effect.to_deck', 'effect.to_deck_count',
        'effect.play', 'effect.ko', 'effect.trash', 'effect.reveal', 'effect.life_add', 'effect.life_take',
        'effect.rest', 'effect.ready', 'effect.power', 'effect.power_set', 'effect.cost', 'effect.cost_set',
        'effect.keyword', 'effect.cannot', 'effect.negate', 'effect.negate_player', 'effect.don_add', 'effect.don_return',
        'effect.don_give', 'effect.don_ready', 'effect.don_rest', 'effect.replace', 'effect.prevent'];

    public function test_every_key_of_the_setup_writes_its_english_sentence(): void
    {
        $runs = [
            [self::HUMAN_CHOOSES, 'play_first', 'redraw_hand'],
            [self::HUMAN_CHOOSES, 'play_second', 'keep_hand'],
            [self::SEED, 'play_first', 'keep_hand'],
        ];
        $keys = [];
        foreach ($runs as [$seed, $order, $mulligan]) {
            $id = $this->create('human', null, $seed);
            $ranks = $this->setUpWith($id, $order, $mulligan);
            $lines = $this->linesOf($id, $ranks);
            self::assertSame($this->expected($id, $ranks), array_map(
                static fn (array $line): array => [$line['sequence'], $line['seat'], $line['key'], $line['params']],
                $lines,
            ));
            foreach ($lines as $line) {
                self::assertSame(self::english($line['key'], $line['params']), $line['text']);
                $keys[$line['key']] = true;
            }
        }
        $all = array_map(static fn (JournalKey $key): string => $key->value, JournalKey::cases());
        $all = array_values(
            array_diff($all, self::START_OF_TURN, self::END_OF_TURN, self::MAIN, self::END, self::EFFECT),
        );
        sort($all);
        ksort($keys);
        self::assertSame($all, array_keys($keys), 'every key of the setup is written');
    }

    public function test_the_subject_is_the_name_given_at_creation_and_the_journal_is_the_same_for_every_seat(): void
    {
        $id = $this->create('human', 'Raulnet');
        $ranks = $this->setUpWith($id, 'play_first', 'keep_hand');
        $last = $ranks[5];
        $journal = $this->journal($id, $last, null);
        self::assertSame($journal, $this->journal($id, $last, 0));
        self::assertSame($journal, $this->journal($id, $last, 1));
        self::assertSame($journal, $this->http($id)['journal']);
        self::assertCount(OnePieceJournal::LIMIT, $journal);
        $subjects = array_values(array_unique(array_filter(array_map(
            static fn (array $line): ?string => $line['params']['subject'] ?? null,
            $journal,
        ))));
        sort($subjects);
        self::assertSame(['Player 2', 'Raulnet'], $subjects);
        self::assertContains('Raulnet keep hand', array_column($journal, 'text'));
    }

    public function test_the_french_pool_says_the_same_lines(): void
    {
        $id = $this->create('human', null);
        $ranks = $this->setUpWith($id, 'play_first', 'redraw_hand');
        $switcher = static::getContainer()->get(LocaleSwitcher::class);
        \assert($switcher instanceof LocaleSwitcher);
        $english = $this->linesOf($id, $ranks);
        $french = $switcher->runWithLocale('fr', fn (): array => $this->linesOf($id, $ranks));
        $this->example($id, $ranks, $english, $french);

        self::assertCount(count($english), $french);
        foreach ($french as $index => $line) {
            self::assertSame($english[$index]['params'], $line['params']);
            self::assertSame(self::french($line['key'], $line['params']), $line['text']);
        }
    }

    public function test_a_reading_is_pure_and_a_rollback_duplicates_no_line(): void
    {
        $id = $this->create('cpu', null);
        $last = $this->advance($id, 0, 20);
        foreach (range(0, $last) as $rank) {
            self::assertSame(json_encode($this->journal($id, $rank, 0)), json_encode($this->journal($id, $rank, 0)));
        }
        self::assertSame([], $this->journal($id, 0, null));
        $target = 6;
        $taken = $this->journal($id, $target, null);
        $body = $this->send(sprintf('/api/sessions/%d/rollback', $id), ['seq' => $last, 'target' => $target]);
        self::assertTrue($body['success'] ?? false, json_encode($body, JSON_THROW_ON_ERROR));

        self::assertSame($taken, $this->journal($id, $last + 1, null), 'the journal of the rank taken back');
        self::assertSame($taken, $body['data']['projection']['journal'] ?? null);
        $next = $this->advance($id, $last + 1, 1);
        $after = $this->journal($id, $next, null);
        $sequences = array_column($after, 'sequence');
        $kept = array_filter($sequences, static fn (int $one): bool => $one <= $target || $one === $next);
        self::assertSame($sequences, array_values($kept), 'the ranks given up are not read');
        $keys = array_map(
            static fn (array $line): string => json_encode(
                [$line['sequence'], $line['key'], $line['params']],
                JSON_THROW_ON_ERROR,
            ),
            $after,
        );
        self::assertSame($keys, array_values(array_unique($keys)));
    }

    /** A CPU game, rank by rank to its end: every rank serves a journal; what no template says yet is counted. */
    public function test_every_rank_of_a_whole_cpu_game_serves_a_journal(): void
    {
        $id = $this->create('cpu', null);
        $last = $this->advance($id, 0, 5000);
        $session = $this->session($id);
        self::assertSame('finished', $session->getStatus()->value);
        $journal = static::getContainer()->get(OnePieceJournal::class);
        \assert($journal instanceof OnePieceJournal);
        [$untemplated, $reads, $lines] = [[], [], []];
        for ($rank = 0; $rank <= $last; ++$rank) {
            // A game read whole keeps no snapshot behind it: the identity map would hold all 276 (memory of the run).
            $this->entityManager()->clear();
            $session = $this->session($id);
            $snapshot = $this->snapshot($id, $rank);
            $served = $this->projector()->project($session, $snapshot, null)['journal'];
            self::assertSame($served, $this->projector()->project($session, $snapshot, 1)['journal']);
            self::assertLessThanOrEqual(OnePieceJournal::LIMIT, count($served));
            self::assertSame(min($rank, 1), min(count($served), 1), sprintf('rank %d serves lines', $rank));
            $reads[] = $journal->reading($session, $snapshot, $this->state($snapshot))->snapshotsRead;
            foreach ($served as $line) {
                $lines[$line['sequence'] . '|' . json_encode($line)] = $line;
            }
        }
        foreach ($lines as $line) {
            if (null === $line['text']) {
                self::assertNull(JournalKey::tryFrom($line['key']));
                $untemplated[$line['key']] = ($untemplated[$line['key']] ?? 0) + 1;
            }
        }
        $this->measure($last + 1, count($lines), $untemplated, $reads);
    }

    /**
     * The lines of the setup as the rule writes them: the shuffle and the draw, the turn order, the opening hands
     * (first player first), the two mulligans, the Life (first player first) and the first turn.
     *
     * @param list<int> $ranks
     *
     * @return list<array{int, int|null, string, array<string, int|string>}>
     */
    private function expected(int $id, array $ranks): array
    {
        $state = fn (int $rank) => $this->state($this->snapshot($id, $rank));
        $name = static fn (int $seat): string => sprintf('Player %d', $seat + 1);
        $chooser = (int) $state($ranks[0])->pending?->seat;
        $first = (int) $state($ranks[1])->firstPlayer;
        $order = $chooser === $first ? 'turn_order.first' : 'turn_order.second';
        $lines = [
            [$ranks[0], null, 'setup.decks_shuffled', []],
            [$ranks[0], $chooser, 'setup.designated', ['subject' => $name($chooser)]],
            [$ranks[1], $chooser, $order, ['subject' => $name($chooser)]],
        ];
        foreach ([$first, 1 - $first] as $seat) {
            $lines[] = [$ranks[2], $seat, 'setup.opening_hand', ['subject' => $name($seat), 'count' => 5]];
        }
        foreach ([3, 4] as $index) {
            $row = $this->journal($id, $ranks[$index], null);
            $mulligan = end($row);
            self::assertIsArray($mulligan);
            $redrawn = $state($ranks[$index])->seat($mulligan['seat'])->zone(ZoneKind::Hand)->ids()
                !== $state($ranks[$index - 1])->seat($mulligan['seat'])->zone(ZoneKind::Hand)->ids();
            $key = $redrawn ? 'mulligan.redraw' : 'mulligan.keep';
            $lines[] = [$ranks[$index], $mulligan['seat'], $key, ['subject' => $name($mulligan['seat'])]];
        }
        foreach ([$first, 1 - $first] as $seat) {
            $count = $state($ranks[5])->seat($seat)->zone(ZoneKind::Life)->count();
            $lines[] = [$ranks[5], $seat, 'setup.life', ['subject' => $name($seat), 'count' => $count]];
        }
        $lines[] = [$ranks[5], $first, 'turn.start', ['subject' => $name($first), 'turn' => 1]];

        return $lines;
    }

    /** @param array<string, int|string> $params */
    private static function english(string $key, array $params): string
    {
        $subject = (string) ($params['subject'] ?? '');

        return match ($key) {
            'setup.decks_shuffled' => 'Both decks are shuffled',
            'setup.designated' => $subject . ' win the draw',
            'turn_order.first' => $subject . ' play first',
            'turn_order.second' => $subject . ' play second',
            'setup.opening_hand' => sprintf('%s draw %d cards', $subject, $params['count']),
            'mulligan.keep' => $subject . ' keep hand',
            'mulligan.redraw' => $subject . ' mulligan',
            'setup.life' => sprintf('%s place %d Life cards', $subject, $params['count']),
            'turn.start' => sprintf('%s start turn %d', $subject, $params['turn']),
            default => self::fail($key),
        };
    }

    /** @param array<string, int|string> $params */
    private static function french(string $key, array $params): string
    {
        $subject = (string) ($params['subject'] ?? '');

        return match ($key) {
            'setup.decks_shuffled' => 'Les deux decks sont mélangés',
            'setup.designated' => $subject . ' gagne le tirage',
            'turn_order.first' => $subject . ' joue en premier',
            'turn_order.second' => $subject . ' joue en second',
            'setup.opening_hand' => sprintf('%s pioche %d cartes', $subject, $params['count']),
            'mulligan.keep' => $subject . ' garde sa main',
            'mulligan.redraw' => $subject . ' fait un mulligan',
            'setup.life' => sprintf('%s pose %d cartes de Vie', $subject, $params['count']),
            'turn.start' => sprintf('%s commence le tour %d', $subject, $params['turn']),
            default => self::fail($key),
        };
    }

    /**
     * Every line the setup wrote, each read in the journal of the rank that wrote it.
     *
     * @param list<int> $ranks
     *
     * @return list<array<string, mixed>>
     */
    private function linesOf(int $id, array $ranks): array
    {
        $lines = [];
        foreach ($ranks as $rank) {
            foreach ($this->journal($id, $rank, null) as $line) {
                if ($rank === $line['sequence']) {
                    $lines[] = $line;
                }
            }
        }

        return $lines;
    }

    /**
     * The setup driven to the first turn: `/advance` while the projection says so, the human's answers otherwise.
     *
     * @return list<int> the six ranks of the setup, the origin excluded
     */
    private function setUpWith(int $id, string $order, string $mulligan): array
    {
        $ranks = [];
        $projection = $this->http($id);
        while (0 === $projection['state']['turn']) {
            if ($projection['advance']) {
                $body = $this->send(sprintf('/api/sessions/%d/advance', $id), ['seq' => $projection['sequence']]);
                $projection = $body['data']['projection'];
            } else {
                $actions = array_column($projection['legalActions'], 'id');
                $answer = in_array($mulligan, $actions, true) ? $mulligan : $order;
                self::assertContains($answer, $actions);
                $projection = $this->send(
                    sprintf('/api/sessions/%d/action', $id),
                    ['seq' => $projection['sequence'], 'actionId' => $answer],
                )['data'];
            }
            $ranks[] = $projection['sequence'];
        }
        self::assertCount(6, $ranks);

        return $ranks;
    }

    /** @return int the last rank, after `$count` steps at most from `$sequence` */
    private function advance(int $id, int $sequence, int $count): int
    {
        for ($step = 0; $step < $count; ++$step) {
            $body = $this->send(sprintf('/api/sessions/%d/advance', $id), ['seq' => $sequence]);
            self::assertTrue($body['success'] ?? false, json_encode($body, JSON_THROW_ON_ERROR));
            if (null === $body['data']['step']) {
                break;
            }
            $sequence = $body['data']['step']['sequence'];
        }

        return $sequence;
    }

    /** @return list<array<string, mixed>> */
    private function journal(int $id, int $rank, ?int $viewer): array
    {
        return $this->projector()->project($this->session($id), $this->snapshot($id, $rank), $viewer)['journal'];
    }

    /**
     * The measure of the fiche, written only when asked (`ONEPIECE_JOURNAL_MEASURE=1`).
     *
     * @param array<string, int> $untemplated
     * @param list<int>          $reads
     */
    private function measure(int $ranks, int $lines, array $untemplated, array $reads): void
    {
        if ('1' !== getenv('ONEPIECE_JOURNAL_MEASURE') || [] === $reads) {
            return;
        }
        ksort($untemplated);
        $histogram = array_count_values($reads);
        ksort($histogram);
        file_put_contents(dirname(__DIR__, 2) . '/var/onepiece/journal-measure.json', json_encode([
            'seed' => self::SEED,
            'ranks' => $ranks,
            'lines' => $lines,
            'untemplated' => array_sum($untemplated),
            'untemplatedByKind' => $untemplated,
            'snapshotsRead' => ['max' => max($reads), 'mean' => round(array_sum($reads) / count($reads), 2),
                'histogram' => $histogram],
        ], JSON_PRETTY_PRINT | JSON_FORCE_OBJECT) . "\n");
    }

    /**
     * The journal of the last rank of the setup and every line of the setup in the two languages — the example of
     * the fiche, written only when asked (`ONEPIECE_JOURNAL_MEASURE=1`).
     *
     * @param list<int>                  $ranks
     * @param list<array<string, mixed>> $english
     * @param list<array<string, mixed>> $french
     */
    private function example(int $id, array $ranks, array $english, array $french): void
    {
        if ('1' === getenv('ONEPIECE_JOURNAL_MEASURE')) {
            file_put_contents(dirname(__DIR__, 2) . '/var/onepiece/journal-example.json', json_encode([
                'journal' => $this->journal($id, (int) end($ranks), 0),
                'en' => array_column($english, 'text'),
                'fr' => array_column($french, 'text'),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");
        }
    }

    private function create(string $seat0, ?string $name, int $seed = self::SEED): int
    {
        $body = $this->post([
            ['deck' => $this->decks[self::LISTS[0]], 'controller' => $seat0, 'name' => $name],
            ['deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu'],
        ], $seed);
        self::assertResponseStatusCodeSame(201);

        return (int) $body['data']['sessionId'];
    }

    /** @return array<string, mixed> */
    private function http(int $id): array
    {
        $this->client->loginUser($this->player());
        $this->client->request('GET', sprintf('/api/sessions/%d/state', $id));
        $content = (string) $this->client->getResponse()->getContent();

        return ((array) json_decode($content, true, flags: JSON_THROW_ON_ERROR))['data']['projection'];
    }

    private function state(GameSnapshot $snapshot): GameState
    {
        return GameStateVersion::read($snapshot->getSchemaVersion(), $snapshot->getState());
    }

    private function snapshot(int $id, int $rank): GameSnapshot
    {
        $repository = static::getContainer()->get(GameSnapshotRepository::class);
        \assert($repository instanceof GameSnapshotRepository);

        return $repository->findOneBySequence($this->session($id), $rank) ?? self::fail(sprintf('No rank %d.', $rank));
    }

    private function session(int $id): GameSession
    {
        $session = $this->entityManager()->find(GameSession::class, $id);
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
