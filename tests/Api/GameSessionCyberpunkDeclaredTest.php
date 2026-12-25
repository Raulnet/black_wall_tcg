<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Exception\SessionSetupRefusedException;
use App\Core\Session\Fixture\E2eFixtureFile;
use App\Core\Session\SeatRequest;
use App\Core\Session\Service\GameSessionPlayService;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkDeclaredGames;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRustDeclaredGame;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStatePayload;
use App\Repository\DeckRepository;
use App\Repository\SessionDecisionRepository;
use App\Tests\Plugin\CyberpunkTCG\Support\RequiresTheEngine;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * A declared Cyberpunk game — cyberpunk E12/4.4: where it starts, at every point of every fixture, and what a session does
 * of a declaration that stops or that the rule refuses. That a whole fixture is recorded to the byte is
 * [another test](GameSessionCyberpunkFixturePointsTest.php).
 */
final class GameSessionCyberpunkDeclaredTest extends KernelTestCase
{
    use RequiresTheEngine;

    private const string FIXTURES = __DIR__ . '/../js/e2e/fixtures';

    private ?Connection $connection = null;

    protected function tearDown(): void
    {
        $this->rollBack();
        parent::tearDown();
        gc_collect_cycles();
    }

    /** The origin, the state of the snapshot 0 and the answers left of the declaration. */
    public function test_every_point_of_every_fixture_is_reached_with_the_answers_left(): void
    {
        self::bootKernel();
        $games = self::service(CyberpunkRustDeclaredGame::class);
        $points = 0;
        foreach (self::fixtures() as $file) {
            $seats = self::seats($file);
            $whole = $games->atOrigin($seats, (array) $file->data['declaration']);
            self::assertTrue($whole->isAtOrigin(), $file->slug);
            foreach ($file->record()['points'] as $point) {
                $where = sprintf('%s, point %s', $file->slug, $point['name']);
                $state = new CyberpunkStatePayload($point['schemaVersion'], $point['state']);
                $left = $games->atPoint($seats, (array) $file->data['declaration'], $state);
                self::assertSame($whole->origin->payload, $left->origin->payload, $where);
                self::assertSame($point['state'], $left->state->payload, $where);
                foreach ([0, 1] as $seat) {
                    $answers = $left->declaration['answers'][$seat];
                    $kept = \array_slice($whole->declaration['answers'][$seat], -\count($answers), \count($answers));
                    self::assertSame($kept, $answers, $where . ': the last ones');
                }
                self::assertSame(
                    array_diff_key($whole->declaration, ['answers' => 0]),
                    array_diff_key($left->declaration, ['answers' => 0]),
                    $where,
                );
                self::assertFalse($left->isAtOrigin(), $where);
                ++$points;
            }
        }

        self::assertSame(34, $points);
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function refusedDeclarations(): iterable
    {
        yield 'no throw' => [[]];
        yield 'an unknown key' => [['rolls' => [[2, 1]], 'dice' => []]];
        yield 'three seats' => [['rolls' => [[2, 1]], 'answers' => [[], [], []]]];
        yield 'a card the list does not have' => [['rolls' => [[2, 1]], 'decks' => [['s1-m01']]]];
    }

    /** @param array<string, mixed> $declaration */
    #[DataProvider('refusedDeclarations')]
    public function test_a_declaration_the_decks_or_its_form_refuse_is_refused(array $declaration): void
    {
        self::bootKernel();
        $this->expectException(SessionSetupRefusedException::class);
        $this->expectExceptionMessageMatches('/^Declaration refused at "/');

        self::service(CyberpunkRustDeclaredGame::class)->atOrigin(self::seats(self::fixtures()[0]), $declaration);
    }

    /** A state the declaration does not go through: the sentence says how far it went. */
    public function test_a_point_out_of_the_declaration_is_refused(): void
    {
        self::bootKernel();
        $file = self::fixture('cyberpunk-setup');
        $point = $file->record()['points'][0];
        $draws = ['dice' => 99] + $point['state']['randomDraws'];
        $state = new CyberpunkStatePayload($point['schemaVersion'], ['randomDraws' => $draws] + $point['state']);
        $this->expectException(SessionSetupRefusedException::class);
        $this->expectExceptionMessageMatches('/does not pass through this point: it stops after \d+ fact\(s\), turn \d+/');

        self::service(CyberpunkRustDeclaredGame::class)
            ->atPoint(self::seats($file), (array) $file->data['declaration'], $state);
    }

    /** The CPU is made to answer off its offer: its line `refused`, the `422`, no state written. */
    public function test_a_declared_answer_off_the_offer_is_a_refused_line(): void
    {
        $played = $this->played([['go_first', 'keep_hand'], ['pass_turn']], ['go_first', 'keep_hand']);

        self::assertSame('declaration_refused', $played['refused'][0] ?? null);
        self::assertCount(3, $played['lines']);
        self::assertStringContainsString('"declared"', $played['lines'][2]);
    }

    /** The CPU declares nothing for the request it is asked: `/advance` returns no step, the position is reached. */
    public function test_a_seat_that_declares_no_more_answer_rests(): void
    {
        $played = $this->played([['go_first', 'keep_hand'], []], ['go_first', 'keep_hand']);

        self::assertNull($played['refused']);
        self::assertCount(2, $played['lines']);
    }

    /** The CPU, first player, rolls in a Gig whose value is not declared (8.6.5.2, ADR 0688). */
    public function test_a_draw_the_declaration_does_not_give_is_a_refusal(): void
    {
        $answers = [['go_second', 'keep_hand'], ['keep_hand', 'roll_gig:s1-d4']];
        $played = $this->played($answers, ['go_second', 'keep_hand']);

        self::assertSame('undeclared', $played['refused'][0] ?? null);
        self::assertStringContainsString('declares no draw at this rank', $played['refused'][2]);
    }

    /** The same draw asked by a HUMAN seat's answer is refused as `/advance` refuses it, and writes no state. */
    public function test_a_human_answer_whose_draw_is_not_declared_is_the_same_refusal(): void
    {
        $answers = [['go_first', 'keep_hand', 'roll_gig:s0-d4'], ['keep_hand']];
        $rested = $this->played($answers, ['go_first', 'keep_hand']);
        $played = $this->played($answers, ['go_first', 'keep_hand', 'roll_gig:s0-d4']);

        self::assertSame('undeclared', $played['refused'][0] ?? null);
        self::assertStringContainsString('declares no draw at this rank', $played['refused'][2]);
        self::assertSame($rested['ranks'], $played['ranks'], 'no rank is written');
    }

    /**
     * The fixture `cyberpunk-setup` with other answers and no Gig declared, played by the services of the routes until
     * it rests or is refused, then read at each rank.
     *
     * @param list<list<string>> $answers
     * @param list<string>       $acts    the human's
     *
     * @return array{ranks: list<string>, lines: list<string>, refused: array{0: string, 1: string, 2: string}|null}
     */
    private function played(array $answers, array $acts): array
    {
        $this->rollBack();
        self::ensureKernelShutdown();
        self::bootKernel();
        $this->connection = self::service(EntityManagerInterface::class)->getConnection();
        $this->connection->beginTransaction();
        $file = self::fixture('cyberpunk-setup');
        $session = self::service(CyberpunkDeclaredGames::class)->start(
            self::game(),
            self::seats($file, 'human'),
            ['answers' => $answers] + (array) $file->data['declaration'],
            'test',
        )->session;
        $refused = $this->play($session, $acts);

        return [...$this->left($session), 'refused' => $refused];
    }

    /**
     * @param list<string> $acts
     *
     * @return array{0: string, 1: string, 2: string}|null the code, the rule and the sentence of the refusal
     */
    private function play(GameSession $session, array $acts): ?array
    {
        $play = self::service(GameSessionPlayService::class);
        try {
            for ($calls = 0; $calls < 40; ++$calls) {
                if (null !== $play->advance($session)) {
                    continue;
                }
                if ([] === $acts) {
                    return null;
                }
                $play->apply($session, array_shift($acts), 0);
            }
        } catch (SessionActionRefusedException $refused) {
            return [(string) $refused->refusalCode, (string) $refused->rule, $refused->getMessage()];
        }

        self::fail('The game did not rest.');
    }

    /**
     * What the session holds; each rank is served its step to each reader, one that draws taken again from the
     * declaration.
     *
     * @return array{ranks: list<string>, lines: list<string>}
     */
    private function left(GameSession $session): array
    {
        $ranks = [];
        $play = self::service(GameSessionPlayService::class);
        foreach ($session->getSnapshots() as $snapshot) {
            foreach ([null, 0, 1] as $seat) {
                $served = $play->project($session, $snapshot, $seat);
                self::assertNotNull($served['step'], sprintf('rank %d', $snapshot->getSequence()));
            }
            $ranks[] = json_encode([$snapshot->getSequence(), $snapshot->getSchemaVersion(), $snapshot->getTurnNumber(),
                $snapshot->getPhase(), $snapshot->getState()], JSON_THROW_ON_ERROR);
        }
        $lines = array_map(static fn (SessionDecision $row): string => json_encode([
            $row->getSequence(), $row->getSeatIndex(), $row->getController(), $row->getKind(), $row->getRule(),
            $row->getActionId(), $row->getDecidedBy(), $row->getAlternatives(), $row->getDetail(), $row->getOutcome(),
            $row->getRefusedReason(), $row->getRefusedCode(),
        ], JSON_THROW_ON_ERROR), self::service(SessionDecisionRepository::class)->journalOf($session));

        return ['ranks' => $ranks, 'lines' => $lines];
    }

    private function rollBack(): void
    {
        if (true === $this->connection?->isTransactionActive()) {
            $this->connection->rollBack();
        }
        $this->connection = null;
    }

    /** @return list<E2eFixtureFile> */
    private static function fixtures(): array
    {
        return array_values(array_filter(
            array_map(E2eFixtureFile::read(...), E2eFixtureFile::in(self::FIXTURES)),
            static fn (E2eFixtureFile $file): bool => CyberpunkGame::SLUG === $file->data['game'],
        ));
    }

    private static function fixture(string $slug): E2eFixtureFile
    {
        return E2eFixtureFile::read(self::FIXTURES . '/' . $slug . '.json');
    }

    /** @return list<SeatRequest> */
    private static function seats(E2eFixtureFile $file, string $first = 'cpu'): array
    {
        [$zero, $one] = array_map(
            static fn (string $name): Deck => self::service(DeckRepository::class)
                ->findOneBy(['name' => $name, 'game' => self::game()])
                ?? self::markTestSkipped(sprintf('« %s » is not in the test database (make db-test).', $name)),
            array_values((array) $file->data['decks']),
        );

        return [
            'human' === $first
                ? SeatRequest::human(0, $zero, 'human', null)
                : SeatRequest::cpu(0, 'baseline', $zero, null),
            SeatRequest::cpu(1, 'baseline', $one, 'cpu'),
        ];
    }

    private static function game(): Game
    {
        return self::service(EntityManagerInterface::class)->getRepository(Game::class)
            ->findOneBy(['slug' => CyberpunkGame::SLUG])
            ?? self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private static function service(string $id): object
    {
        $service = self::getContainer()->get($id);
        \assert($service instanceof $id);

        return $service;
    }
}
