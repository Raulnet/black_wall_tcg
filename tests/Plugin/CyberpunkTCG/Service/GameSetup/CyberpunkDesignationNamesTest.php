<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\Fixture\E2eFixtureFile;
use App\Core\Session\Fixture\E2eFixtureGames;
use App\Core\Session\Service\GameSessionPlayService;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkJournal;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkPieceWords;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRustProjection;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRustReader;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;
use App\Tests\Plugin\CyberpunkTCG\Support\HiddenPrints;
use App\Tests\Plugin\CyberpunkTCG\Support\RequiresTheEngine;
use App\Tests\Plugin\CyberpunkTCG\Support\SeatSight;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * <a id="aucun-identifiant"></a>
 * NO IDENTIFIER IS SHOWN TO THE PLAYER — cyberpunk E9/5.42, ADR 0870. Each fixture game is played to its last gesture
 * (`CyberpunkJournalGames`, a refused attempt of seat 0 added) and read at EVERY rank by both seats: no text served
 * for the screen to write — the names of the offer (`legalActions[].names`), of the effects (`effects.*.name`), of the
 * request (`awaiting.effect.name`, `label`, `question`, `options[].text`), of the step (`chosenNames`, `about.name`,
 * `label`), the lines of the imposed steps and of the journal (`text`) — carries a designation of the engine: a die
 * `s0-d6`, a Gig area `s1-gig`, a card instance `s0-m04`, a place `s1-hand-02`, an effect `e4`, an option `o0`, a
 * number `n1`, a line `l2`, a replacement `r0`. Every designation of an offer has its name, and nothing a card hidden to
 * the seat prints is in the request or the board it is served (`HiddenPrints`).
 */
final class CyberpunkDesignationNamesTest extends KernelTestCase
{
    use RequiresTheEngine;

    /** A designation of the engine, as a whole word (`SeatSight` for a place). */
    private const string RAW = '/(?<![\w-])(s[01]-(d\d+|gig|[a-z]+-\d{2}|[lm]\d+)|[eolnr]-?\d+)(?![\w-])/';

    private const array REFUSED = [0, 'play_unit:s0-m04'];

    private Connection $connection;

    protected function setUp(): void
    {
        self::bootKernel();
        if ([] === CyberpunkJournalGames::fixtures()) {
            self::markTestSkipped('No Cyberpunk fixture game.');
        }
        $this->connection = $this->service(EntityManagerInterface::class)->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->connection) && $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }
        parent::tearDown();
        gc_collect_cycles();
    }

    public function test_no_text_served_for_the_screen_writes_a_designation_on_any_fixture_game(): void
    {
        $counts = ['names' => 0, 'texts' => 0];
        foreach (CyberpunkJournalGames::fixtures() as $file) {
            $this->rebooted();
            $session = $this->played($file);
            foreach ($this->service(GameSnapshotRepository::class)->findBy(['session' => $session]) as $snapshot) {
                foreach ([0, 1] as $seat) {
                    $where = sprintf('%s, rank %d, seat %d', $file->slug, $snapshot->getSequence(), $seat);
                    $projection = $this->service(CyberpunkRustProjection::class)->project($session, $snapshot, $seat);
                    $sight = SeatSight::in($snapshot, $seat, $this->service(CyberpunkRustReader::class));
                    (new HiddenPrints())->assertNoneServed(
                        ['awaiting' => $projection['awaiting'], 'board' => $projection['board']],
                        $snapshot->getState(),
                        $sight,
                        $seat,
                        $where,
                    );
                    $counts['names'] += $this->offer($projection['legalActions'], $where);
                    $counts['texts'] += $this->texts(self::shown($projection), $where);
                }
            }
            foreach ([0, 1] as $seat) {
                $lines = $this->journal()->serve($session, $this->rows($session), $seat);
                $counts['texts'] += $this->texts(array_column($lines, 'text'), $file->slug . ', journal, seat ' . $seat);
            }
        }

        self::assertGreaterThan(100, $counts['names'], 'designations named in the offers');
        self::assertGreaterThan(1000, $counts['texts'], 'texts swept');
    }

    /** The table of the fiche, on the fixture game of the effects: what each designation is called. */
    public function test_each_designation_reads_as_the_table_of_the_fiche_says(): void
    {
        self::assertSame(['+1', "\u{2212}1", '0'], array_map(CyberpunkPieceWords::signed(...), [1, -1, 0]));

        $session = $this->played($this->fixture('cyberpunk-effects'));
        $lines = array_column($this->journal()->serve($session, $this->rows($session), 0), 'text');
        $all = implode("\n", $lines);
        self::assertStringContainsString('choisit une carte cachée de la main de e2e:cp-effects cpu', $all);
        self::assertStringNotContainsString('(s1-hand-', $all, 'never the rank of a hidden card');
        self::assertMatchesRegularExpression('/ : choisit [+\x{2212}]?\d\b/u', $all, 'a number by its signed gap');
    }

    /**
     * @param list<array<string, mixed>> $offer
     */
    private function offer(array $offer, string $where): int
    {
        $named = 0;
        foreach ($offer as $action) {
            $names = (array) ($action['names'] ?? []);
            self::assertCount(\count((array) $action['designates']), $names, $where . ': ' . $action['id']);
            foreach ($names as $name) {
                self::assertIsString($name, $where);
                self::assertNotSame('', $name, $where . ': ' . $action['id']);
                self::assertDoesNotMatchRegularExpression(self::RAW, $name, $where . ': ' . $action['id']);
                ++$named;
            }
        }

        return $named;
    }

    /**
     * @param list<mixed> $texts
     */
    private function texts(array $texts, string $where): int
    {
        foreach ($texts as $text) {
            self::assertIsString($text, $where);
            self::assertDoesNotMatchRegularExpression(self::RAW, $text, $where);
        }

        return \count($texts);
    }

    /**
     * Every text of a projection the screen writes as it is served.
     *
     * @param array<string, mixed> $projection
     *
     * @return list<mixed>
     */
    private static function shown(array $projection): array
    {
        $effects = (array) $projection['effects'];
        $awaiting = (array) ($projection['awaiting'] ?? []);
        $step = (array) ($projection['step'] ?? []);
        $texts = [];
        foreach ([...(array) $effects['queue'], $effects['resolving'], $effects['suspended']] as $effect) {
            if (\is_array($effect)) {
                $texts[] = $effect['name'];
            }
        }
        foreach ((array) $effects['replaced'] as $mark) {
            $texts[] = $mark['name'];
        }
        if (\is_array($awaiting['effect'] ?? null)) {
            $texts[] = $awaiting['effect']['name'];
        }
        foreach (['label', 'question'] as $key) {
            if (isset($awaiting[$key])) {
                $texts[] = $awaiting[$key];
            }
        }
        foreach ((array) ($awaiting['options'] ?? []) as $option) {
            $texts[] = $option['text'] ?? '';
        }
        if (\is_array($step['about'] ?? null) && \array_key_exists('name', $step['about'])) {
            $texts[] = $step['about']['name'];
        }
        if (isset($step['label'])) {
            $texts[] = $step['label'];
        }

        return array_values([
            ...$texts,
            ...(array) ($step['chosenNames'] ?? []),
            ...array_column($projection['journalSteps'], 'text'),
        ]);
    }

    /** A kernel and a transaction of their own for each fixture game (ADR 0459, task-243). */
    private function rebooted(): void
    {
        $this->connection->rollBack();
        self::ensureKernelShutdown();
        self::bootKernel();
        $this->connection = $this->service(EntityManagerInterface::class)->getConnection();
        $this->connection->beginTransaction();
    }

    private function played(E2eFixtureFile $file): GameSession
    {
        return (new CyberpunkJournalGames(
            $this->service(E2eFixtureGames::class),
            $this->service(GameSessionPlayService::class),
        ))->played($file, self::REFUSED);
    }

    private function fixture(string $slug): E2eFixtureFile
    {
        foreach (CyberpunkJournalGames::fixtures() as $file) {
            if ($slug === $file->slug) {
                return $file;
            }
        }

        self::fail('No fixture ' . $slug);
    }

    /**
     * The journal as `GameSessionJournalController::describe()` writes it, the time of each line aside.
     *
     * @return list<array<string, mixed>>
     */
    private function rows(GameSession $session): array
    {
        return array_map(static fn (SessionDecision $d): array => [
            'sequence' => $d->getSequence(),
            'seat' => $d->getSeatIndex(),
            'controller' => $d->getController()->value,
            'kind' => $d->getKind(),
            'rule' => $d->getRule(),
            'actionId' => $d->getActionId(),
            'decidedBy' => $d->getDecidedBy(),
            'alternatives' => $d->getAlternatives(),
            'detail' => $d->getDetail(),
            'outcome' => $d->getOutcome()->value,
            'refusedReason' => $d->getRefusedReason(),
            'refusedCode' => $d->getRefusedCode(),
        ], $this->service(SessionDecisionRepository::class)->journalOf($session));
    }

    private function journal(): CyberpunkJournal
    {
        return $this->service(CyberpunkJournal::class);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private function service(string $id): object
    {
        $service = static::getContainer()->get($id);
        \assert($service instanceof $id);

        return $service;
    }
}
