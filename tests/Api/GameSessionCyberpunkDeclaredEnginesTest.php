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
use App\Plugin\CyberpunkTCG\Game\Chance\UndeclaredDraw;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclarationRefused;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkDeclaredGames;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkPhpDeclaredGame;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRustDeclaredGame;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSessionMotor;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStatePayload;
use App\Repository\DeckRepository;
use App\Repository\SessionDecisionRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * A declared Cyberpunk game under the two engines, side by side — cyberpunk E12/4.4: where it starts, at every point of
 * every fixture, and what a session does of a declaration that stops or that the rule refuses. That a whole fixture is
 * recorded to the byte under `rust` is [another test](GameSessionCyberpunkFixturePointsRustTest.php).
 */
final class GameSessionCyberpunkDeclaredEnginesTest extends KernelTestCase
{
    private const string FIXTURES = __DIR__ . '/../js/e2e/fixtures';

    /** @var array{mixed, mixed} */
    private array $settingBefore;

    private ?Connection $connection = null;

    protected function setUp(): void
    {
        $this->settingBefore = SessionEngineSetting::read();
        SessionEngineSetting::requireTheService();
    }

    protected function tearDown(): void
    {
        $this->rollBack();
        SessionEngineSetting::restore($this->settingBefore);
        parent::tearDown();
    }

    /** The origin, the state of the snapshot 0 and the declaration left, as the text the base would store. */
    public function test_every_point_of_every_fixture_starts_the_same_with_the_same_declaration_left(): void
    {
        self::bootKernel();
        $php = self::service(CyberpunkPhpDeclaredGame::class);
        $rust = self::service(CyberpunkRustDeclaredGame::class);
        $points = 0;
        $answered = 0;
        foreach (self::fixtures() as $file) {
            $seats = self::seats($file);
            $declaration = (array) $file->data['declaration'];
            $whole = $php->atOrigin($seats, $declaration);
            self::assertSame(self::text($whole), self::text($rust->atOrigin($seats, $declaration)), $file->slug);
            foreach ($file->record()['points'] as $point) {
                $where = sprintf('%s, point %s', $file->slug, $point['name']);
                $state = new CyberpunkStatePayload($point['schemaVersion'], $point['state']);
                $left = $php->atPoint($seats, $declaration, $state);
                self::assertSame(self::text($left), self::text($rust->atPoint($seats, $declaration, $state)), $where);
                self::assertFalse($left->isAtOrigin(), $where);
                $answered += \count($whole->declaration['answers'][0]) - \count($left->declaration['answers'][0]);
                ++$points;
            }
        }

        self::assertSame(34, $points);
        self::assertGreaterThan(0, $answered, 'answers were taken off');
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
    public function test_a_declaration_is_refused_with_the_same_sentence(array $declaration): void
    {
        self::bootKernel();
        $seats = self::seats(self::fixtures()[0]);
        $said = [];
        foreach ([CyberpunkPhpDeclaredGame::class, CyberpunkRustDeclaredGame::class] as $engine) {
            try {
                self::service($engine)->atOrigin($seats, $declaration);
                self::fail($engine);
            } catch (DeclarationRefused|SessionSetupRefusedException $refused) {
                $said[] = $refused->getMessage();
            }
        }

        self::assertSame($said[0], $said[1]);
        self::assertStringStartsWith('Declaration refused at "', $said[0]);
    }

    /** A state the declaration does not go through: the sentence says how far it went. */
    public function test_a_point_out_of_the_declaration_is_refused_with_the_same_sentence(): void
    {
        self::bootKernel();
        $file = self::fixture('cyberpunk-setup');
        $point = $file->record()['points'][0];
        $state = new CyberpunkStatePayload($point['schemaVersion'], ['randomDraws' => 99] + $point['state']);
        $said = [];
        foreach ([CyberpunkPhpDeclaredGame::class, CyberpunkRustDeclaredGame::class] as $engine) {
            try {
                self::service($engine)->atPoint(self::seats($file), (array) $file->data['declaration'], $state);
                self::fail($engine);
            } catch (DeclarationRefused|SessionSetupRefusedException $refused) {
                $said[] = $refused->getMessage();
            }
        }

        self::assertSame($said[0], $said[1]);
    }

    /** The CPU is made to answer off its offer: its line `refused`, the `422`, no state written. */
    public function test_a_declared_answer_off_the_offer_is_the_same_refused_line(): void
    {
        $played = $this->underBoth([['go_first', 'keep_hand'], ['pass_turn']], ['go_first', 'keep_hand']);

        self::assertSame($played['php'], $played['rust']);
        self::assertSame('declaration_refused', $played['rust']['refused'][0]);
        self::assertCount(3, $played['rust']['lines']);
        self::assertStringContainsString('"declared"', $played['rust']['lines'][2]);
    }

    /** The CPU declares nothing for the request it is asked: `/advance` returns no step, the position is reached. */
    public function test_a_seat_that_declares_no_more_answer_rests(): void
    {
        $played = $this->underBoth([['go_first', 'keep_hand'], []], ['go_first', 'keep_hand']);

        self::assertSame($played['php'], $played['rust']);
        self::assertNull($played['rust']['refused']);
        self::assertCount(2, $played['rust']['lines']);
    }

    /** The CPU, first player, rolls in a Gig whose value is not declared (8.6.5.2, ADR 0688). */
    public function test_a_draw_the_declaration_does_not_give_is_the_same_refusal(): void
    {
        $answers = [['go_second', 'keep_hand'], ['keep_hand', 'roll_gig:s1-d4']];
        $played = $this->underBoth($answers, ['go_second', 'keep_hand']);

        self::assertSame($played['php'], $played['rust']);
        self::assertSame('undeclared', $played['rust']['refused'][0]);
        self::assertStringContainsString('declares no draw at this rank', $played['rust']['refused'][2]);
    }

    /**
     * The same draw asked by a HUMAN seat's answer: PHP lets its exception through, which no route catches (cyberpunk
     * E12/4.4, a finding); the session on Rust refuses it as `/advance` does. Neither writes anything.
     */
    public function test_a_human_answer_whose_draw_is_not_declared_is_refused_on_rust_and_raises_on_php(): void
    {
        $acts = ['go_first', 'keep_hand', 'roll_gig:s0-d4'];
        $answers = [['go_first', 'keep_hand', 'roll_gig:s0-d4'], ['keep_hand']];
        $played = $this->underBoth($answers, $acts);

        self::assertSame(UndeclaredDraw::class, $played['php']['refused'][0]);
        self::assertSame('undeclared', $played['rust']['refused'][0]);
        self::assertSame($played['php']['refused'][2], $played['rust']['refused'][2]);
        self::assertSame($played['php']['ranks'], $played['rust']['ranks']);
        self::assertSame($played['php']['lines'], $played['rust']['lines']);
    }

    /**
     * The fixture `cyberpunk-setup` with other answers and no Gig declared, played by the services of the routes until
     * it rests or is refused, under each engine.
     *
     * @param list<list<string>> $answers
     * @param list<string>       $acts    the human's
     *
     * @return array{php: array<string, mixed>, rust: array<string, mixed>}
     */
    private function underBoth(array $answers, array $acts): array
    {
        $played = [];
        foreach (CyberpunkSessionMotor::cases() as $motor) {
            $this->rollBack();
            self::ensureKernelShutdown();
            SessionEngineSetting::set($motor);
            self::bootKernel();
            $asked = new AskedNativeEngine();
            self::getContainer()->set('cyberpunk.session.native_engine', $asked);
            $this->connection = self::service(EntityManagerInterface::class)->getConnection();
            $this->connection->beginTransaction();
            $file = self::fixture('cyberpunk-setup');
            $declaration = ['answers' => $answers] + (array) $file->data['declaration'];
            $session = self::service(CyberpunkDeclaredGames::class)
                ->start(self::game(), self::seats($file, 'human'), $declaration, 'test')->session;
            $refused = $this->play($session, $acts);
            $played[$motor->value] = [...$this->left($session), 'refused' => $refused];
            self::assertSame(CyberpunkSessionMotor::Rust === $motor, [] !== $asked->asked, $motor->value);
        }

        return $played;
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
        } catch (UndeclaredDraw $draw) {
            return [$draw::class, '', $draw->getMessage()];
        }

        self::fail('The game did not rest.');
    }

    /**
     * What the session holds, and what each reader is served of each rank: a step that draws is taken again from the
     * declaration.
     *
     * @return array{ranks: list<string>, lines: list<string>, read: list<string>}
     */
    private function left(GameSession $session): array
    {
        $ranks = [];
        $read = [];
        $play = self::service(GameSessionPlayService::class);
        foreach ($session->getSnapshots() as $snapshot) {
            foreach ([null, 0, 1] as $seat) {
                $served = $play->project($session, $snapshot, $seat);
                self::assertNotNull($served['step'], sprintf('rank %d', $snapshot->getSequence()));
                $read[] = json_encode($served, JSON_THROW_ON_ERROR);
            }
            $ranks[] = json_encode([$snapshot->getSequence(), $snapshot->getSchemaVersion(), $snapshot->getTurnNumber(),
                $snapshot->getPhase(), $snapshot->getState()], JSON_THROW_ON_ERROR);
        }
        $lines = array_map(static fn (SessionDecision $row): string => json_encode([
            $row->getSequence(), $row->getSeatIndex(), $row->getController(), $row->getKind(), $row->getRule(),
            $row->getActionId(), $row->getDecidedBy(), $row->getAlternatives(), $row->getDetail(), $row->getOutcome(),
            $row->getRefusedReason(), $row->getRefusedCode(),
        ], JSON_THROW_ON_ERROR), self::service(SessionDecisionRepository::class)->journalOf($session));

        return ['ranks' => $ranks, 'lines' => $lines, 'read' => $read];
    }

    private function rollBack(): void
    {
        if (true === $this->connection?->isTransactionActive()) {
            $this->connection->rollBack();
        }
        $this->connection = null;
    }

    private static function text(object $start): string
    {
        return json_encode($start, JSON_THROW_ON_ERROR);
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
