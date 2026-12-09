<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\DecisionOutcome;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\Service\GameSessionRollback;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeck;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeckReader;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupMeasure;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupPlan;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\Setup\GameOrigin;
use App\Plugin\CyberpunkTCG\Game\State\Attack;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateInvariants;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Schema\GameStateSchema;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkFacts;
use App\Repository\SessionDecisionRepository;
use App\Repository\UserRepository;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Playing the setup of a Cyberpunk game through the Core's session routes — cyberpunk E8/4.2: `/advance` takes ONE
 * step per call (an imposed step writes a snapshot and no line, a CPU seat's answer a snapshot and a line), `/action`
 * a human seat's answer (accepted: a snapshot and a line; refused: a line and no snapshot, `422`), through the Start
 * Phase of turn 1 (E8/2.6) to the `main_phase` request, where these tests rest (`advanceUntilRest()`): a whole game
 * through the routes is fiche E8/4.6's. A human passes its turn (E8/2.10), the End of Turn check and the CPU's Start
 * Phase follow, and the CPU is asked its Main Phase. The state reached is the pure engine's (fiche 2.3), byte for byte.
 *
 * The decks are copies of the lists `make db-test` imports, written inside one transaction rolled back after each test.
 */
final class GameSessionCyberpunkPlayTest extends WebTestCase
{
    private const string DECKS = __DIR__ . '/../../src/Plugin/CyberpunkTCG/Resources/Decks/';
    private const string CORPUS = __DIR__ . '/../../src/Plugin/CyberpunkTCG/Cards/cards.json';
    private const array LISTS = ['gig control' => 'gig_control', 'Hanako Control' => 'hanako_control'];
    private const int MAX_STEPS = 40;

    private KernelBrowser $client;

    private Connection $connection;

    private Game $game;

    private User $player;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $game = $this->entityManager()->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);
        $this->player = $users->findOneBy(['username' => 'player'])
            ?? self::markTestSkipped('Fixtures absentes — `make db-test`.');
        $this->connection = $this->entityManager()->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->connection) && $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
    }

    public function test_cpu_against_cpu_plays_the_setup_one_step_per_call_to_the_pure_engine_s_state(): void
    {
        $id = $this->start('cpu', 2026);
        $steps = $this->advanceUntilRest($id);

        $snapshots = $this->snapshots($id);
        self::assertCount(count($steps) + 1, $snapshots, 'one snapshot per step, the snapshot 0 aside');
        self::assertSame(json_encode($this->pure(2026)->toArray()), json_encode(end($snapshots)->getState()));
        $schema = static::getContainer()->get(GameStateSchema::class);
        \assert($schema instanceof GameStateSchema);
        foreach ($snapshots as $snapshot) {
            self::assertSame([], $schema->violations($snapshot->getState()), 'rank ' . $snapshot->getSequence());
            $expected = 0 === $snapshot->getTurnNumber() ? 'setup' : $snapshot->getState()['phase'];
            self::assertSame($expected, $snapshot->getPhase());
        }

        $imposed = array_values(array_filter($steps, static fn (array $step): bool => 'imposed' === $step['kind']));
        $answers = array_values(array_filter($steps, static fn (array $step): bool => 'imposed' !== $step['kind']));
        self::assertSame([null], array_values(array_unique(array_column($imposed, 'decidedBy'))));
        $ids = array_column($imposed, 'actionId');
        $turn = (int) array_search('imposed:begin_first_turn', $ids, true);
        self::assertSame(
            ['imposed:shuffle_and_draw', 'imposed:spend_legends', 'imposed:begin_first_turn'],
            array_slice(array_values(array_unique(array_slice($ids, 0, $turn + 1))), -3),
        );
        self::assertSame(['imposed:check_seven_gigs', 'imposed:start_of_turn_effects', 'imposed:ready', 'imposed:draw',
            'imposed:open_main_phase'], array_slice($ids, $turn + 1), 'the Start Phase, one step each (B2)');
        $rows = $this->decisions($id);
        self::assertSame(
            ['go_first', 'keep_hand', 'keep_hand', 'roll_smallest_gig'],
            array_column($answers, 'decidedBy'),
        );
        self::assertSame(
            [['cpu', 'first_or_second', '7.5.2', 'go_first', 'go_first', 2], ['cpu', 'mulligan', '7.9.2', 'keep_hand',
                'keep_hand', 2], ['cpu', 'mulligan', '7.9.2', 'keep_hand', 'keep_hand', 2],
                ['cpu', 'roll_in', '8.6.5.1', 'roll_gig:s0-d4', 'roll_smallest_gig', 5]],
            array_map(static fn (SessionDecision $row): array => [$row->getController()->value, $row->getKind(),
                $row->getRule(), $row->getActionId(), $row->getDecidedBy(), count($row->getAlternatives())], $rows),
        );
        self::assertSame('in_progress', $this->session($id)->getStatus()->value);
        self::assertSame(['seat' => 0, 'kind' => 'main_phase'], $this->latestState($id)->request?->toArray());

        $measured = (new SetupMeasure())
            ->measure('gig_control', 'hanako_control', $this->origin(2026), SetupPlan::baseline());
        $setup = array_filter($snapshots, static fn (GameSnapshot $snapshot): bool => 0 === $snapshot->getTurnNumber());
        self::assertSame($measured->states, count($setup) + 1, 'the setup `cyberpunk:game:measure` counts (5.1)');
        self::assertCount($measured->facts + 1, $rows, 'one line per fact, the roll in after the setup');
        self::assertSame($measured->steps, $turn + 1);
    }

    /** What `/advance` returned of a step is served again by `GET /state?sequence=N`: the screen can play it again. */
    public function test_every_step_is_served_again_by_the_state_of_its_rank(): void
    {
        $id = $this->start('cpu', 2026);
        $steps = $this->advanceUntilRest($id);

        foreach ($steps as $step) {
            $this->client->request('GET', sprintf('/api/sessions/%d/state?sequence=%d', $id, $step['sequence']));
            $read = $this->json();
            self::assertSame($step['detail'], $read['data']['projection']['step'], 'rank ' . $step['sequence']);
            self::assertFalse($read['data']['projection']['masked']);
        }
        $roll = $steps[0]['detail'];
        self::assertSame(['7.5.1'], $roll['rules']);
        self::assertCount(2, $roll['revealed']['rolls']);
        $shuffle = array_values(array_filter($steps, static fn (array $step): bool
            => 'imposed:shuffle_and_draw' === $step['actionId']))[0]['detail'];
        self::assertSame(
            [[0, 'deck'], [1, 'deck'], [0, 'legends'], [1, 'legends']],
            array_map(static fn (array $pile): array => [$pile['seat'], $pile['zone']], $shuffle['shuffled']),
        );
        self::assertSame([0, 1], array_column($shuffle['drawn'], 'seat'));
        self::assertArrayNotHasKey('spent', $shuffle);
        $spend = array_values(array_filter($steps, static fn (array $step): bool
            => 'imposed:spend_legends' === $step['actionId']))[0]['detail'];
        self::assertCount(2, $spend['spent']);
    }

    public function test_the_same_seed_gives_the_same_snapshots_to_the_byte(): void
    {
        $one = $this->start('cpu', 42);
        $this->advanceUntilRest($one);
        $two = $this->start('cpu', 42);
        $this->advanceUntilRest($two);

        $states = static fn (array $snapshots): string => (string) json_encode(array_map(
            static fn (GameSnapshot $snapshot): array => $snapshot->getState(),
            $snapshots,
        ));
        self::assertSame($states($this->snapshots($one)), $states($this->snapshots($two)));
    }

    /**
     * Each step starts from the base (the unit of work cleared before every call); the facts read back from
     * `session_decisions` replay to the state reached, and after a `/rollback` the facts of the abandoned ranks are not
     * facts any more: the game goes on from the rank copied to the same state, with three facts and not six.
     */
    public function test_a_game_resumes_from_the_base_at_every_step_and_after_a_rollback(): void
    {
        $id = $this->start('cpu', 7);
        $this->advanceUntilRest($id, clear: true);
        $final = $this->latestState($id);
        self::assertCount(4, $this->facts($id)->facts, 'three of the setup, the roll in of turn 1');
        self::assertSame(json_encode($final->toArray()), json_encode($this->facts($id)->replay(Referee::for($final))
            ->toArray()));

        $first = $this->decisions($id)[0]->getSequence();
        $rollback = static::getContainer()->get(GameSessionRollback::class);
        \assert($rollback instanceof GameSessionRollback);
        $session = $this->session($id);
        $target = $this->entityManager()->getRepository(GameSnapshot::class)
            ->findOneBy(['session' => $session, 'sequence' => $first]);
        \assert($target instanceof GameSnapshot);
        $rollback->rollback($session, $target);
        self::assertCount(1, $this->facts($id)->facts);
        self::assertSame('setup', $this->session($id)->getStatus()->value);

        $this->advanceUntilRest($id, clear: true);
        self::assertCount(4, $this->facts($id)->facts);
        self::assertSame(json_encode($final->toArray()), json_encode($this->latestState($id)->toArray()));
        self::assertSame('in_progress', $this->session($id)->getStatus()->value);
    }

    /** The human seat chooses to go first and takes its mulligan; the CPU keeps; three refusals leave their lines. */
    public function test_a_human_goes_first_and_takes_a_mulligan_against_a_cpu(): void
    {
        $id = $this->start('human', $this->seedWhereSeatChooses(0));

        $refused = $this->act($id, 'go_first', 422);
        self::assertSame(['nothing_asked', '7.4'], [$refused['error']['code'], $refused['error']['rule']]);
        $projection = $this->advanceUntilRest($id, last: true);
        self::assertSame(
            ['seat' => 0, 'kind' => 'first_or_second', 'label' => 'Premier ou second', 'rule' => '7.5.2'],
            $projection['awaiting'],
        );
        self::assertSame(['go_first', 'go_second'], array_column($projection['legalActions'], 'id'));
        $before = count($this->snapshots($id));
        $refused = $this->act($id, 'keep_hand', 422);
        self::assertSame(['not_offered', '7.5.2'], [$refused['error']['code'], $refused['error']['rule']]);
        self::assertCount($before, $this->snapshots($id), 'a refused answer writes no snapshot');

        self::assertSame(0, $this->act($id, 'go_first')['data']['firstPlayer']);
        $projection = $this->advanceUntilRest($id, last: true);
        self::assertSame(['seat' => 0, 'kind' => 'mulligan'], array_slice($projection['awaiting'], 0, 2, true));
        $answered = $this->act($id, 'use_mulligan')['data'];
        self::assertCount(6, $answered['step']['returned']);
        $projection = $this->advanceUntilRest($id, last: true, stopOn: 'mulligan_redraw');
        self::assertSame(
            ['seat' => 1, 'kind' => 'mulligan', 'label' => 'Mulligan ou garder', 'rule' => '7.9.2'],
            $projection['awaiting'],
            'the nature of the request of the other seat is public (ADR 0681, 4.3.1)',
        );
        self::assertSame(['seat' => 1, 'kind' => 'mulligan'], $projection['state']['request']);
        self::assertSame([], $projection['legalActions'], 'the offer of the other seat is never served');
        self::assertDoesNotMatchRegularExpression('/s1-[lm]\d/', (string) json_encode($projection));
        self::assertSame(1, $this->latestState($id)->request?->seat);
        $refused = $this->act($id, 'keep_hand', 422);
        self::assertSame(['not_asked', '7.9.2'], [$refused['error']['code'], $refused['error']['rule']]);
        $this->assertTheHumanRollsInThenStopsAtTheMainPhase($id);

        self::assertSame(
            [['human', 'none', 'refused', null], ['human', 'first_or_second', 'refused', null],
                ['human', 'first_or_second', 'accepted', null], ['human', 'mulligan', 'accepted', null],
                ['human', 'mulligan', 'refused', null], ['cpu', 'mulligan', 'accepted', 'keep_hand'],
                ['human', 'roll_in', 'accepted', null], ['human', 'main_phase', 'accepted', null],
                ['human', 'main_phase', 'accepted', null], ['human', 'main_phase', 'accepted', null],
                ['human', 'main_phase', 'accepted', null], ['cpu', 'roll_in', 'accepted', 'roll_smallest_gig'],
                ['cpu', 'main_phase', 'accepted', 'sell_play_attack_pass']],
            $this->lines($id),
        );
        self::assertSame(2, $this->latestState($id)->turn);
        self::assertSame('in_progress', $this->session($id)->getStatus()->value);
        $this->assertLegendsSpentAfterTheLastMulligan($id, 0);
    }

    /**
     * E8/2.6 — turn 1 asks the human seat, first, its roll in (8.6.5): one Gig of the fixer area, rolled and placed;
     * then the `main_phase` request is open; it sells and calls (E8/2.7), plays a card (E8/2.8), and passes (E8/2.10):
     * the End of Turn check, one step each (B10), its card sold turned face down, then the CPU's turn 2, whose Main
     * Phase the CPU is asked by `/advance`.
     */
    private function assertTheHumanRollsInThenStopsAtTheMainPhase(int $id): void
    {
        $projection = $this->advanceUntilRest($id, last: true);
        self::assertSame(['seat' => 0, 'kind' => 'roll_in'], array_slice($projection['awaiting'], 0, 2, true));
        $roll = $projection['legalActions'][0]['id'];
        $rolled = $this->act($id, $roll)['data']['step']['rolled'];
        self::assertSame(substr($roll, strlen('roll_gig:')), $rolled['die']);
        self::assertArrayNotHasKey('rank', $rolled, 'the rank of the draw is the chance of the game');
        $projection = $this->advanceUntilRest($id, last: true);
        self::assertSame(['seat' => 0, 'kind' => 'main_phase'], array_slice($projection['awaiting'], 0, 2, true));
        self::assertNotEmpty($projection['legalActions']);
        $this->assertTheHumanSellsThenCalls($id, $projection);
        $play = $this->assertTheHumanPlaysACard($id);
        $state = $this->latestState($id);
        self::assertCount(1, $state->seat(0)->dice(ZoneKind::Gig));
        self::assertCount(
            str_starts_with($play, 'play_legend:') ? 6 : 5,
            $state->seat(0)->cards(ZoneKind::Hand),
            'the draw of 8.6.4, then the card sold and the card played',
        );
        $passed = $this->act($id, 'pass_turn')['data'];
        self::assertSame([null, 'end'], [$passed['awaiting'], $this->latestState($id)->phase?->value]);
        $steps = $this->advanceUntilRest($id);
        self::assertSame(['imposed:end_of_turn_effects', 'imposed:lose_lag', 'imposed:reset_turn_actions',
            'imposed:begin_turn', 'imposed:check_seven_gigs', 'imposed:start_of_turn_effects', 'imposed:ready',
            'imposed:draw', 'roll_gig:s1-d4', 'imposed:open_main_phase'], array_column($steps, 'actionId'));
        self::assertCount(1, $steps[2]['detail']['flipped'], 'ADR 0667: the card sold, named by its place (ADR 0680)');
        $turned = $this->latestState($id);
        self::assertSame([2, 1, null, null], [$turned->turn, $turned->activeSeat, $turned->seat(0)->soldThisTurn,
            $turned->seat(0)->calledThisTurn]);
        self::assertSame([], array_filter(
            $turned->seat(0)->cards(ZoneKind::Eddies),
            static fn (CardInstance $card): bool => $card->faceUp,
        ), 'every Eddie face down again');
        $cpu = $this->post(sprintf('/api/sessions/%d/advance', $id), ['seq' => $this->latestSequence($id)])['data'];
        self::assertSame('sell_play_attack_pass', $cpu['step']['decidedBy'], 'the CPU is asked its Main Phase');
    }

    /**
     * E8/2.7 — the human sells, then calls a Legend: one snapshot each, the Main Phase asked again after both, the step
     * serving `sold`, then `paid` (the card sold, ADR 0689), `called` (its orientation kept, 11.14.1.3) and `skipped`.
     *
     * @param array<mixed> $projection
     */
    private function assertTheHumanSellsThenCalls(int $id, array $projection): void
    {
        $sell = (string) self::firstOf($projection['legalActions'], 'sell_for_turn:');
        $before = count($this->snapshots($id));
        $sold = $this->act($id, $sell)['data'];
        self::assertSame(substr($sell, strlen('sell_for_turn:')), $sold['step']['sold']);
        self::assertSame(['seat' => 0, 'kind' => 'main_phase'], array_slice($sold['awaiting'], 0, 2, true));
        self::assertNull(self::firstOf($sold['legalActions'], 'sell_for_turn:', false), '8.11.1');
        $call = (string) self::firstOf($sold['legalActions'], 'call_legend:');
        $called = $this->act($id, $call)['data'];
        self::assertSame([$sold['step']['sold']], $called['step']['paid'], 'Eddies first: the card sold pays');
        $legend = substr($call, strlen('call_legend:'));
        $kept = array_values(array_filter(
            $this->latestState($id)->seat(0)->cards(ZoneKind::Legends),
            static fn ($card): bool => $card->id === $legend,
        ))[0];
        self::assertSame(['card' => $legend, 'state' => $kept->readiness?->value], $called['step']['called']);
        self::assertTrue($kept->faceUp, '11.14.1');
        self::assertIsArray($called['step']['skipped']);
        self::assertSame(['seat' => 0, 'kind' => 'main_phase'], array_slice($called['awaiting'], 0, 2, true));
        self::assertCount($before + 2, $this->snapshots($id), 'one snapshot per answer');
    }

    /**
     * E8/2.8 — the human plays the first card offered: one snapshot, the Main Phase asked again, the step serving
     * `paid`, `played` (the card revealed, where it went) and `skipped`.
     */
    private function assertTheHumanPlaysACard(int $id): string
    {
        $projection = $this->advanceUntilRest($id, last: true);
        $play = (string) self::firstOf($projection['legalActions'], 'play_');
        $before = count($this->snapshots($id));
        $played = $this->act($id, $play)['data'];
        $card = explode(',', substr($play, (int) strpos($play, ':') + 1))[0];
        self::assertSame($card, $played['step']['played']['card']);
        self::assertContains($played['step']['played']['zone'], ['field', 'legends', 'trash']);
        self::assertIsArray($played['step']['paid']);
        self::assertIsArray($played['step']['skipped']);
        self::assertSame(['seat' => 0, 'kind' => 'main_phase'], array_slice($played['awaiting'], 0, 2, true));
        self::assertCount($before + 1, $this->snapshots($id), 'one snapshot for the card played');

        return $play;
    }

    /** @param list<array{id: string}> $actions */
    private static function firstOf(array $actions, string $prefix, bool $required = true): ?string
    {
        foreach ($actions as $action) {
            if (str_starts_with($action['id'], $prefix)) {
                return $action['id'];
            }
        }
        if ($required) {
            self::fail(sprintf('No action %s… is offered.', $prefix));
        }

        return null;
    }

    /**
     * 7.7.4, ADR 0674 — rank by rank: no Legend is spent before the last mulligan; the step `spend_legends` spends the
     * two left-most of the first player, both hands kept, and the next rank begins turn 1 with them spent.
     */
    private function assertLegendsSpentAfterTheLastMulligan(int $id, int $first): void
    {
        $ranks = [];
        foreach ($this->snapshots($id) as $snapshot) {
            $state = $snapshot->getState();
            $ranks[] = [
                $state['turn'],
                null !== $state['request'],
                array_column($state['seats'][$first]['zones']['legends'], 'state'),
                array_column($state['seats'][1 - $first]['zones']['legends'], 'state'),
            ];
        }
        $ready = ['ready', 'ready', 'ready'];
        $spent = ['spent', 'spent', 'ready'];
        $begun = (int) array_search(1, array_column($ranks, 0), true);
        $turn = array_slice($ranks, $begun - 1, 2);
        self::assertSame([[0, false, $spent, $ready], [1, false, $spent, $ready]], $turn);
        foreach (array_slice($ranks, $begun + 1) as $rank => [, , $legends, $other]) {
            // the third Legend may pay for a card played in the Main Phase (E8/2.8): only the two of 7.7.4 are read
            self::assertSame(
                [['spent', 'spent'], $ready],
                [array_slice($legends, 0, 2), $other],
                'turn 1 readies none of them (7.7.4), ' . $rank,
            );
        }
        foreach (array_slice($ranks, 0, $begun - 1) as $rank => [, , $legends, $other]) {
            self::assertSame([$ready, $ready], [$legends, $other], 'rank ' . $rank);
        }
        $spend = array_values(array_filter($this->advanceSteps($id), static fn (array $detail): bool
            => 'spend_legends' === ($detail['step'] ?? null)));
        self::assertCount(1, $spend);
        self::assertSame([$first, ['7.7.4']], [$spend[0]['seat'], $spend[0]['rules']]);
        self::assertCount(2, $spend[0]['spent']);
    }

    /**
     * The step of every rank, as `GET /state?sequence=N` serves it to the caller without a seat.
     *
     * @return list<array<string, mixed>>
     */
    private function advanceSteps(int $id): array
    {
        $details = [];
        foreach ($this->snapshots($id) as $snapshot) {
            $this->client->request('GET', sprintf('/api/sessions/%d/state?sequence=%d', $id, $snapshot->getSequence()));
            $details[] = (array) ($this->json()['data']['projection']['step'] ?? []);
        }

        return $details;
    }

    /** The human seat chooses to go second: the CPU, first, keeps first; the human keeps after it. */
    public function test_a_human_goes_second_and_keeps_against_a_cpu(): void
    {
        $id = $this->start('human', $this->seedWhereSeatChooses(0));

        $this->advanceUntilRest($id);
        self::assertSame(1, $this->act($id, 'go_second')['data']['firstPlayer']);
        $projection = $this->advanceUntilRest($id, last: true);
        self::assertSame(['seat' => 0, 'kind' => 'mulligan'], array_slice($projection['awaiting'], 0, 2, true));
        $this->act($id, 'keep_hand');
        $this->advanceUntilRest($id);

        self::assertSame(
            [['human', 'first_or_second', 'accepted', null], ['cpu', 'mulligan', 'accepted', 'keep_hand'],
                ['human', 'mulligan', 'accepted', null], ['cpu', 'roll_in', 'accepted', 'roll_smallest_gig']],
            $this->lines($id),
        );
        $state = $this->latestState($id);
        self::assertSame([1, 1, 1], [$state->turn, $state->firstPlayer, $state->activeSeat]);
        self::assertSame(['seat' => 1, 'kind' => 'main_phase'], $state->request?->toArray(), 'the CPU is asked it');
    }

    /**
     * The human seat reads every rank masked (cyberpunk E8/4.3): no seed, no draw counter, the rival's hand and both
     * decks named by their place; what `/advance` returned of each step is what `/state?sequence=N` serves it again,
     * and no identity of the CPU's cards reaches it.
     */
    public function test_a_human_seat_reads_every_rank_masked(): void
    {
        $id = $this->start('human', $this->seedWhereSeatChooses(0));
        $steps = $this->advanceUntilRest($id);
        $this->act($id, 'go_first');
        $steps = [...$steps, ...$this->advanceUntilRest($id)];
        $this->act($id, 'keep_hand');
        $steps = [...$steps, ...$this->advanceUntilRest($id)];

        $served = [];
        foreach ($this->snapshots($id) as $snapshot) {
            $this->client->request('GET', sprintf('/api/sessions/%d/state?sequence=%d', $id, $snapshot->getSequence()));
            $projection = $this->json()['data']['projection'];
            self::assertTrue($projection['masked']);
            self::assertSame(0, $projection['viewer']);
            self::assertArrayNotHasKey('seed', $projection['state']);
            self::assertArrayNotHasKey('randomDraws', $projection['state']);
            $served[$snapshot->getSequence()] = $projection;
        }
        foreach ($steps as $step) {
            self::assertSame($step['detail'], $served[$step['sequence']]['step'], 'rank ' . $step['sequence']);
        }
        $last = end($served);
        self::assertSame(
            ['s1-hand-00', 's1-hand-01', 's1-hand-02', 's1-hand-03', 's1-hand-04', 's1-hand-05'],
            array_column($last['state']['seats'][1]['zones']['hand'], 'id'),
        );
        self::assertSame('s0-deck-00', $last['state']['seats'][0]['zones']['deck'][0]['id']);
        self::assertDoesNotMatchRegularExpression('/s1-[lm]\d/', (string) json_encode([$served, $steps]));
    }

    /**
     * A `/rollback` then `/advance` replays the same answers of the CPU (cyberpunk E8/4.3): the CPU at seat 1 chooses,
     * goes first and keeps; taken back to the rank before its first answer, the game gives the same steps again,
     * masked for the human seat the same way, to the same state.
     */
    public function test_a_rollback_then_advance_replays_the_same_answers_of_the_cpu(): void
    {
        $id = $this->start('human', $this->seedWhereSeatChooses(1));
        $steps = $this->advanceUntilRest($id);
        $cpu = array_values(array_filter($steps, static fn (array $step): bool => null !== $step['decidedBy']));
        self::assertSame(['go_first', 'keep_hand'], array_column($cpu, 'decidedBy'));
        $reached = $this->latestState($id)->toArray();

        $first = $cpu[0]['sequence'];
        $back = $this->post(
            sprintf('/api/sessions/%d/rollback', $id),
            ['seq' => $this->latestSequence($id), 'target' => $first - 1],
        );
        self::assertTrue($back['success'], (string) json_encode($back));
        $again = $this->advanceUntilRest($id);

        $replayed = static fn (array $steps): array => array_map(
            static fn (array $step): array => [$step['actionId'], $step['decidedBy'], $step['detail']],
            $steps,
        );
        $from = (int) array_search($first, array_column($steps, 'sequence'), true);
        self::assertSame($replayed(array_slice($steps, $from)), $replayed($again));
        self::assertSame(json_encode($reached), json_encode($this->latestState($id)->toArray()));
    }

    /**
     * E8/2.9 — the human attacks the CPU's Gig area by `/action`; `/advance` opens the React Step, the CPU closes it
     * (`end_react_step`, `baseline`), opens the Steal Step and stops on the human's `steal`; the human chooses its Gig,
     * `/advance` moves it and the Main Phase is open again. A position written by hand (ADR 0665 asks a declared game,
     * which cannot reach turn 2 before fiche 2.10): a Unit of the human's hand put on its field without Lag, a Gig
     * rolled in the CPU's Gig area.
     */
    public function test_a_human_attacks_the_gig_area_and_the_cpu_answers_the_react_step(): void
    {
        $id = $this->humanAtTheMainPhase();
        $state = $this->latestState($id);
        $zero = $state->seat(0);
        $hand = $zero->cards(ZoneKind::Hand);
        $unit = self::unitIn($hand, 9);
        $one = $state->seat(1);
        $die = $one->dice(ZoneKind::Fixer)[0]->withValue(1);
        $this->write($id, $state->withSeat($zero
            ->withCards(ZoneKind::Hand, self::without($hand, $unit))
            ->withCards(ZoneKind::Field, [...$zero->cards(ZoneKind::Field), $unit->withFaceUp(true)
                ->withReadiness(Readiness::Ready)]))
            ->withSeat($one->withDice(ZoneKind::Fixer, array_slice($one->dice(ZoneKind::Fixer), 1))
                ->withDice(ZoneKind::Gig, [$die])));

        $attack = $this->act($id, sprintf('attack:%s,s1-gig', $unit->id))['data']['step'];
        self::assertSame(['attacker' => $unit->id, 'target' => 's1-gig'], $attack['attack']);
        $steps = $this->advanceUntilRest($id);
        self::assertSame(
            ['imposed:open_react_step', 'end_react_step', 'imposed:open_steal_step'],
            array_column($steps, 'actionId'),
        );
        self::assertSame('steal', $steps[1]['detail']['next']);
        $chosen = sprintf('s1-%s', $die->shape->value);
        $this->act($id, 'steal_gig:' . $chosen);
        $steal = $this->advanceUntilRest($id);
        self::assertSame(['imposed:steal'], array_column($steal, 'actionId'));
        self::assertSame([['die' => $chosen, 'owner' => 1, 'value' => 1]], $steal[0]['detail']['revealed']['stolen']);
        $after = $this->latestState($id);
        self::assertSame(['seat' => 0, 'kind' => 'main_phase'], $after->request?->toArray());
        self::assertCount(2, $after->seat(0)->dice(ZoneKind::Gig), 'its own Gig and the one stolen');
        self::assertSame([['human', 'main_phase', 'accepted', null], ['cpu', 'react', 'accepted', 'end_react_step'],
            ['human', 'steal', 'accepted', null]], array_slice($this->lines($id), -3));
    }

    /**
     * E8/2.9 — the human defends: the React Step is asked to it (a position written by hand, turn 2, the CPU's Unit
     * attacking the human's), it calls a Legend by `/action` (9.8, once per turn), closes the React Step, and
     * `/advance` takes the Fight; the CPU's Main Phase is open again, where the test rests.
     */
    public function test_a_human_defends_calls_a_legend_in_the_react_step_and_the_fight_is_taken(): void
    {
        $id = $this->humanAtTheMainPhase();
        $state = $this->latestState($id);
        $zero = $state->seat(0);
        $one = $state->seat(1);
        $defender = self::unitIn($zero->cards(ZoneKind::Hand), 99);
        $attacker = self::unitIn($one->cards(ZoneKind::Hand), 99);
        $this->write($id, $state->withTurn(2, 1, Phase::Main)
            ->withSeat($zero->withTurnActions(null, null)
                ->withCards(ZoneKind::Hand, self::without($zero->cards(ZoneKind::Hand), $defender))
                ->withCards(ZoneKind::Field, [$defender->withFaceUp(true)->withReadiness(Readiness::Spent)]))
            ->withSeat($one->withCards(ZoneKind::Hand, self::without($one->cards(ZoneKind::Hand), $attacker))
                ->withCards(ZoneKind::Field, [$attacker->withFaceUp(true)->withReadiness(Readiness::Spent)]))
            ->withAttack(new Attack($attacker->id, $defender->id, AttackStep::React))
            ->withRequest(new PendingRequest(0, RequestKind::React)));

        $projection = $this->advanceUntilRest($id, last: true);
        self::assertSame(['seat' => 0, 'kind' => 'react'], array_slice($projection['awaiting'], 0, 2, true));
        $call = self::firstOf($projection['legalActions'], 'react_call_legend:');
        $called = $this->act($id, (string) $call)['data']['step'];
        self::assertSame(substr((string) $call, strlen('react_call_legend:')), $called['called']['card']);
        $this->act($id, 'end_react_step');
        $fight = $this->advanceUntilRest($id);
        self::assertSame(['imposed:fight'], array_column($fight, 'actionId'));
        self::assertArrayHasKey('powers', $fight[0]['detail']['revealed']);
        self::assertSame(['seat' => 1, 'kind' => 'main_phase'], $this->latestState($id)->request?->toArray());
        self::assertSame([['human', 'react', 'accepted', null], ['human', 'react', 'accepted', null]], array_slice(
            $this->lines($id),
            -2,
        ));
    }

    /**
     * E8/2.10 — the game ends at the start of the CPU's turn (1.10, B14; a position written by hand, the CPU holding its
     * six Gigs and the human's): `/advance` takes `check_seven_gigs`, whose step serves `ended`, and the session is
     * concluded, the CPU's seat its winner; nothing more is taken nor asked.
     */
    public function test_seven_gigs_at_the_start_of_a_turn_conclude_the_session(): void
    {
        $id = $this->humanAtTheMainPhase();
        $state = $this->latestState($id);
        $zero = $state->seat(0);
        $one = $state->seat(1);
        $dice = array_map(
            static fn (GigDie $die): GigDie => $die->withValue(1),
            [...$one->dice(ZoneKind::Fixer), ...$zero->dice(ZoneKind::Gig)],
        );
        $this->write($id, $state->withTurn(2, 1, Phase::Start)->withRequest(null)
            ->withSeat($zero->withDice(ZoneKind::Gig, [])->withTurnActions(null, null))
            ->withSeat($one->withDice(ZoneKind::Fixer, [])->withDice(ZoneKind::Gig, $dice)));

        $steps = $this->advanceUntilRest($id);

        self::assertSame(['imposed:check_seven_gigs'], array_column($steps, 'actionId'));
        self::assertSame(['winner' => 1, 'cause' => 'seven_gigs'], $steps[0]['detail']['ended']);
        $session = $this->session($id);
        self::assertSame(['finished', 1], [$session->getStatus()->value, $session->getWinnerIndex()]);
        $after = $this->post(sprintf('/api/sessions/%d/advance', $id), ['seq' => $this->latestSequence($id)]);
        self::assertNull($after['data']['step'], 'no step after the end (1.13)');
        self::assertNull($after['data']['projection']['awaiting']);
    }

    /**
     * The first Unit of a hand whose printed power is 1 to `$most`.
     *
     * @param list<CardInstance> $hand
     */
    private static function unitIn(array $hand, int $most): CardInstance
    {
        $corpus = TrackedPrintedCorpus::fromFile(self::CORPUS);
        foreach ($hand as $card) {
            $read = $corpus->characteristics($card->card);
            if (CardType::Unit === $read->type && ($read->power ?? 0) > 0 && $read->power <= $most) {
                return $card;
            }
        }

        self::fail(sprintf('No Unit of power 1 to %d in hand.', $most));
    }

    /**
     * @param list<CardInstance> $cards
     *
     * @return list<CardInstance>
     */
    private static function without(array $cards, CardInstance $gone): array
    {
        return array_values(array_filter($cards, static fn (CardInstance $card): bool => $card->id !== $gone->id));
    }

    /** The human goes first, keeps, rolls a Gig in: its `main_phase` is open, turn 1. */
    private function humanAtTheMainPhase(): int
    {
        $id = $this->start('human', $this->seedWhereSeatChooses(0));
        $this->advanceUntilRest($id);
        $this->act($id, 'go_first');
        $this->advanceUntilRest($id);
        $this->act($id, 'keep_hand');
        $projection = $this->advanceUntilRest($id, last: true);
        $this->act($id, $projection['legalActions'][0]['id']);
        $projection = $this->advanceUntilRest($id, last: true);
        self::assertSame(['seat' => 0, 'kind' => 'main_phase'], array_slice($projection['awaiting'], 0, 2, true));

        return $id;
    }

    /** A position written by hand as the next snapshot, after checking it holds every invariant. */
    private function write(int $id, GameState $state): void
    {
        self::assertSame([], GameStateInvariants::violations($state));
        $snapshot = (new GameSnapshot())
            ->setSequence($this->latestSequence($id) + 1)
            ->setState($state->toArray())
            ->setSchemaVersion(GameStateVersion::CURRENT)
            ->setTurnNumber($state->turn)
            ->setPhase((string) $state->phase?->value);
        $this->session($id)->addSnapshot($snapshot);
        $this->entityManager()->persist($snapshot);
        $this->entityManager()->flush();
    }

    /**
     * `/advance` until a call takes no step, one step per call; every call checks the step the response names.
     *
     * @return list<array<string, mixed>>|array<string, mixed> the steps, or the last projection with `$last`
     */
    private function advanceUntilRest(int $id, bool $clear = false, bool $last = false, ?string $stopOn = null): array
    {
        $steps = [];
        for ($calls = 0; $calls < self::MAX_STEPS; ++$calls) {
            if ($clear) {
                $this->entityManager()->clear();
            }
            $body = $this->post(sprintf('/api/sessions/%d/advance', $id), ['seq' => $this->latestSequence($id)]);
            self::assertTrue($body['success'], (string) json_encode($body));
            $step = $body['data']['step'];
            if (null === $step || 'imposed:' . $stopOn === $step['actionId']) {
                return $last ? $body['data']['projection'] : $steps;
            }
            self::assertSame($step['sequence'], $body['data']['projection']['sequence']);
            $steps[] = $step;
            if ('main_phase' === ($body['data']['projection']['awaiting']['kind'] ?? null)) {
                return $last ? $body['data']['projection'] : $steps; // these tests rest at a Main Phase, a CPU's too
            }
        }

        self::fail('The setup did not come to rest.');
    }

    /** @return array<string, mixed> */
    private function act(int $id, string $actionId, int $status = 200): array
    {
        $body = $this->post(
            sprintf('/api/sessions/%d/action', $id),
            ['seq' => $this->latestSequence($id), 'actionId' => $actionId],
        );
        self::assertResponseStatusCodeSame($status);

        return $body;
    }

    /** The pure engine of fiche 2.3 on the two tracked lists, both seats answering as `baseline`. */
    private function pure(int $seed): GameState
    {
        $state = $this->origin($seed);
        $referee = Referee::for($state);
        for ($guard = 0; $guard < self::MAX_STEPS; ++$guard) {
            $step = $referee->advance($state);
            if (null !== $step) {
                $state = $step->state;
                continue;
            }
            $offer = RequestKind::MainPhase === $state->request?->kind ? null : $referee->offer($state);
            if (null === $offer) {
                return $state; // the Main Phase of turn 1: where the routes stop this pure game too
            }
            $answer = CpuBehaviour::Baseline->profile()->answer($offer);
            $state = $referee->answer($state, $offer->request->seat, $answer->actionId)->state;
        }

        self::fail('The pure setup did not come to rest.');
    }

    /** The first seed from which seat `$seat` wins the d20 (ADR 0670), found by the pure engine. */
    private function seedWhereSeatChooses(int $seat): int
    {
        for ($seed = 1; $seed < 100; ++$seed) {
            $state = $this->origin($seed);
            $referee = Referee::for($state);
            while (null === $state->request && null !== $step = $referee->advance($state)) {
                $state = $step->state;
            }
            if ($seat === $state->request?->seat) {
                return $seed;
            }
        }

        self::fail('No seed below 100 gives the choice to seat ' . $seat);
    }

    private function origin(int $seed): GameState
    {
        $reader = new GameDeckReader(TrackedPrintedCorpus::fromFile(self::CORPUS));
        $decks = array_map(
            static fn (string $file): GameDeck
                => $reader->read((string) file_get_contents(self::DECKS . $file . '.txt')),
            array_values(self::LISTS),
        );

        return GameOrigin::of($decks[0], $decks[1], $seed);
    }

    /** A game, `gig control` at seat 0 played by `$seat0`, `Hanako Control` at seat 1 played by the CPU. */
    private function start(string $seat0, int $seed): int
    {
        $body = $this->post('/api/sessions', ['seed' => $seed, 'seats' => [
            ['deck' => $this->copy('gig control'), 'controller' => $seat0],
            ['deck' => $this->copy('Hanako Control'), 'controller' => 'cpu'],
        ]]);
        self::assertResponseStatusCodeSame(201);

        return (int) $body['data']['sessionId'];
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function post(string $uri, array $payload): array
    {
        $this->client->loginUser($this->player);
        $this->client->request(
            'POST',
            $uri,
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, JSON_THROW_ON_ERROR),
        );

        return $this->json();
    }

    /** @return array<string, mixed> */
    private function json(): array
    {
        $content = (string) $this->client->getResponse()->getContent();

        return (array) json_decode($content, true, flags: JSON_THROW_ON_ERROR);
    }

    /** @return list<array{0: string, 1: string, 2: string, 3: string|null}> controller, kind, outcome, decided_by */
    private function lines(int $id): array
    {
        return array_map(static fn (SessionDecision $row): array => [
            $row->getController()->value,
            $row->getKind(),
            $row->getOutcome()->value,
            $row->getDecidedBy(),
        ], $this->decisions($id, all: true));
    }

    /** @return list<SessionDecision> the accepted lines, or every line with `$all`, in their order */
    private function decisions(int $id, bool $all = false): array
    {
        $repository = static::getContainer()->get(SessionDecisionRepository::class);
        \assert($repository instanceof SessionDecisionRepository);

        return array_values(array_filter(
            $repository->journalOf($this->session($id)),
            static fn (SessionDecision $row): bool => $all || DecisionOutcome::Accepted === $row->getOutcome(),
        ));
    }

    private function facts(int $id): FactLog
    {
        $facts = static::getContainer()->get(CyberpunkFacts::class);
        \assert($facts instanceof CyberpunkFacts);
        $session = $this->session($id);
        $this->entityManager()->refresh($session);

        return $facts->of($session, GameStateVersion::read(GameStateVersion::CURRENT, $this->snapshots($id)[0]->getState()));
    }

    /** @return list<GameSnapshot> */
    private function snapshots(int $id): array
    {
        return $this->entityManager()->getRepository(GameSnapshot::class)
            ->findBy(['session' => $id], ['sequence' => 'ASC']);
    }

    private function latestSequence(int $id): int
    {
        $snapshots = $this->snapshots($id);

        return end($snapshots) instanceof GameSnapshot ? end($snapshots)->getSequence() : 0;
    }

    private function latestState(int $id): GameState
    {
        $snapshots = $this->snapshots($id);
        $latest = end($snapshots);
        \assert($latest instanceof GameSnapshot);

        return GameStateVersion::read($latest->getSchemaVersion(), $latest->getState());
    }

    private function session(int $id): GameSession
    {
        $session = $this->entityManager()->find(GameSession::class, $id);
        \assert($session instanceof GameSession);

        return $session;
    }

    /** A copy of an imported list, rows in the same order. */
    private function copy(string $name): int
    {
        $entityManager = $this->entityManager();
        $game = $entityManager->find(Game::class, $this->game->getId()); // the unit of work may have been cleared
        $reference = $entityManager->getRepository(Deck::class)->findOneBy(['name' => $name, 'game' => $game])
            ?? self::markTestSkipped(sprintf('The list « %s » is not imported (make db-test).', $name));
        $rows = $reference->getDeckCards()->toArray();
        usort($rows, static fn (DeckCard $a, DeckCard $b): int => ($a->getId() ?? 0) <=> ($b->getId() ?? 0));
        $copy = (new Deck())->setName('E8 4.2 ' . $name)->setGame($game)
            ->setOwner($entityManager->find(User::class, $this->player->getId()));
        foreach ($rows as $row) {
            $copy->addDeckCard((new DeckCard())->setCard($row->getCard())->setQuantity($row->getQuantity())
                ->setSection((string) $row->getSection()));
        }
        $entityManager->persist($copy);
        $entityManager->flush();

        return (int) $copy->getId();
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
