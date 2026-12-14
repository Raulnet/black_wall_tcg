<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\Fixture\E2eFixtureFile;
use App\Core\Session\Fixture\E2eFixtureGames;
use App\Core\Session\Service\GameSessionPlayService;
use App\Plugin\CyberpunkTCG\Game\Effect\Sights;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkHiddenCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkJournal;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * <a id="journal-par-siege"></a>
 * THE JOURNAL OF A CYBERPUNK GAME SERVED TO ONE SEAT — cyberpunk E9/4.3, ADR 0730. Each fixture game is played to its
 * last gesture in the test database (`CyberpunkJournalGames`), a refused attempt of seat 0 added before its first turn,
 * and its journal — the lines as the Core describes them — is served to seat 0, seat 1 and no seat. Each family of
 * masked key is checked for both seats, and the whole journal is swept: no identity nor printed name of a card hidden
 * to a seat in the states around a line is in what that seat is served of it.
 *
 * Everything is written inside one transaction rolled back after each test.
 */
final class CyberpunkJournalTest extends KernelTestCase
{
    /** Seat 0's card played out of its request, before turn 1 (the request open is the Roll in): refused. */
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

    public function test_no_card_hidden_to_a_seat_is_named_anywhere_in_its_journal(): void
    {
        $swept = 0;
        foreach (CyberpunkJournalGames::fixtures() as $file) {
            $session = $this->played($file);
            $states = $this->states($session);
            $rows = $this->rows($session);
            foreach ([0, 1] as $seat) {
                $served = $this->journal()->serve($session, $rows, $seat);
                self::assertCount(\count($rows), $served, $file->slug);
                foreach ($served as $index => $line) {
                    $this->assertLineHidesNothing($file->slug, $rows[$index], $line, $states, $seat);
                    ++$swept;
                }
                $this->assertNeverSeenIsNeverServed($file->slug, $served, $states, $seat);
            }
            $this->service(EntityManagerInterface::class)->clear();
        }

        self::assertGreaterThan(300, $swept);
    }

    public function test_the_offer_is_served_to_the_seat_it_asked_only_named_as_it_was_served(): void
    {
        $session = $this->played($this->fixture('cyberpunk-board'));
        $rows = $this->rows($session);
        foreach ([0, 1] as $seat) {
            foreach ($this->journal()->serve($session, $rows, $seat) as $line) {
                $asked = 'accepted' === $line['outcome'] ? $line['seat'] : $line['detail']['asked'];
                $where = sprintf('seat %d, line %d', $seat, $line['sequence']);
                if ($asked === $seat) {
                    self::assertIsArray($line['alternatives'], $where);
                    self::assertNotEmpty($line['alternatives'], $where);
                } else {
                    self::assertNull($line['alternatives'], $where);
                    self::assertTrue($line['masked'], $where);
                }
            }
        }
        $sale = $this->line($this->journal()->serve($session, $rows, 0), 'sell_for_turn:s0-m37');
        $offer = array_column((array) $sale['alternatives'], 'id');
        self::assertContains('call_legend:s0-legends-00', $offer, 'a face-down Legend of its own, by its place');
        self::assertNotContains('call_legend:s0-l1', $offer);
        self::assertSame(['s0-legends-00'], $sale['alternatives'][0]['designates']);
    }

    public function test_a_card_chosen_in_a_hand_is_named_by_its_place_to_the_other_seat(): void
    {
        $session = $this->played($this->fixture('cyberpunk-effects'));
        $rows = $this->rows($session);

        $theirs = $this->line($this->journal()->serve($session, $rows, 0), 'choose_targets:s1-hand-02');
        self::assertSame(1, $theirs['seat']);
        self::assertSame('Augmented Negotiators : choisit une carte cachée (s1-hand-02)', $theirs['text']);
        self::assertSame(['s1-hand-02'], $theirs['detail']['fact']['designates']);
        self::assertSame('choose_targets:s1-hand-02', $theirs['detail']['fact']['actionId']);
        self::assertNull($theirs['alternatives']);
        self::assertTrue($theirs['masked']);
        self::assertSame('10.31.2', $theirs['publicBy']);

        $own = $this->line($this->journal()->serve($session, $rows, 1), 'choose_targets:s1-m04');
        self::assertSame('Augmented Negotiators : choisit Dexter DeShawn', $own['text']);
        self::assertSame($theirs['sequence'], $own['sequence']);
        self::assertContains('choose_targets:s1-m04', array_column((array) $own['alternatives'], 'id'));
    }

    public function test_a_refused_line_is_readable_by_its_seat_and_masked_to_the_other(): void
    {
        $session = $this->played($this->fixture('cyberpunk-setup'));
        $rows = $this->rows($session);
        $raw = $this->line($rows, 'play_unit:s0-m04');
        self::assertSame('"play_unit:s0-m04" is not a legal action of the `roll_in` request.', $raw['refusedReason']);

        $own = $this->line($this->journal()->serve($session, $rows, 0), 'play_unit:s0-m04');
        self::assertSame(
            '"play_unit:Augmented Negotiators" is not a legal action of the `roll_in` request.',
            $own['refusedReason'],
        );
        self::assertSame('Refusé : ' . $own['refusedReason'], $own['text']);
        self::assertNull($own['publicBy']);
        self::assertSame($raw['refusedCode'], $own['refusedCode']);

        $index = (int) array_search($raw, $rows, true);
        $other = $this->journal()->serve($session, $rows, 1)[$index] ?? self::fail('no line');
        self::assertNull($other['actionId']);
        self::assertNull($other['alternatives']);
        self::assertNull($other['refusedReason']);
        self::assertSame('Action refusée (règle 8.6.5.1)', $other['text']);
        self::assertSame([$raw['seat'], $raw['kind'], $raw['rule'], $raw['refusedCode']], [
            $other['seat'], $other['kind'], $other['rule'], $other['refusedCode'],
        ]);
        self::assertTrue($other['masked']);

        $whole = $this->journal()->serve($session, $rows, null)[$index] ?? self::fail('no line');
        self::assertSame('Refusé : ' . $raw['refusedReason'], $whole['text']);
    }

    public function test_a_public_action_reads_the_same_sentence_for_both_seats(): void
    {
        $session = $this->played($this->fixture('cyberpunk-board'));
        $rows = $this->rows($session);
        $expected = [
            'sell_for_turn:s0-m37' => ['Vend Take Control (Sell for Turn) · +1 €$', '8.11.1'],
            'call_legend:s0-l1' => ['Call a Legend : Hanako Arasaka', '11.14.2.1'],
            'play_gear:s0-m19,s0-m04' => ['Équipe Riot Shield sur Augmented Negotiators', '4.10'],
            'attack:s1-m01,s0-gig' => ['Jacked-In Voodoo Boy attaque le Gig area adverse', '9.3'],
            'decline_effect' => ['N\'applique pas l\'effet de Peace Offering', '2.1.1'],
            'steal_gig:s0-d4' => ['Vole le d4 adverse', '11.5.1.4.2'],
            'keep_hand' => ['Garde sa main', '7.9.2'],
        ];
        foreach ([0, 1, null] as $seat) {
            $served = $this->journal()->serve($session, $rows, $seat);
            foreach ($expected as $actionId => [$text, $rule]) {
                $line = $this->line($served, $actionId);
                self::assertSame([$text, $rule], [$line['text'], $line['publicBy']], $actionId . ' for ' . $seat);
                self::assertSame($actionId, $line['actionId'], $actionId . ' for ' . $seat);
            }
        }
    }

    public function test_a_caller_without_a_seat_reads_every_line_whole_and_nothing_is_written(): void
    {
        $session = $this->played($this->fixture('cyberpunk-effects'));
        $rows = $this->rows($session);
        $snapshots = $this->service(GameSnapshotRepository::class)->count(['session' => $session]);

        foreach ($this->journal()->serve($session, $rows, null) as $index => $line) {
            self::assertFalse($line['masked']);
            self::assertIsString($line['text']);
            unset($line['text'], $line['publicBy'], $line['masked']);
            self::assertSame($rows[$index], $line);
        }
        $this->journal()->serve($session, $rows, 0);
        $this->journal()->serve($session, $rows, 1);

        $this->service(EntityManagerInterface::class)->clear();
        self::assertSame($rows, $this->rows($session), 'the journal stored stays whole');
        self::assertSame($snapshots, $this->service(GameSnapshotRepository::class)->count(['session' => $session]));
    }

    /**
     * No identity hidden to `$seat` in BOTH states around the line, and no printed name of such a card unless a card
     * the seat sees there has it too, is in what the seat is served of the line.
     *
     * @param array<string, mixed>   $row
     * @param array<string, mixed>   $line
     * @param array<int, GameState> $states
     */
    private function assertLineHidesNothing(string $slug, array $row, array $line, array $states, int $seat): void
    {
        $after = $states[$row['sequence']];
        $before = 'accepted' === $row['outcome'] ? $states[$row['sequence'] - 1] : $after;
        $hiddenBefore = $this->hidden($before, $seat);
        $hiddenAfter = $this->hidden($after, $seat);
        $served = (string) json_encode($line, JSON_UNESCAPED_UNICODE);
        $corpus = $this->service(CyberpunkCards::class)->corpus();
        $seen = [];
        $hidden = [];
        foreach ([$before, $after] as $state) {
            foreach ($state->seats as $holder) {
                foreach ($holder->allCards() as $card) {
                    $name = $corpus->card($card->card)->name;
                    if ($hiddenBefore->hides($card->id) && $hiddenAfter->hides($card->id)) {
                        $hidden[$card->id] = $name;
                    } else {
                        $seen[$name] = true;
                    }
                }
            }
        }
        $effect = $row['detail']['effect'] ?? null;
        if (\is_array($effect) && !isset($hidden[$effect['source']])) { // a Program resolving is in no zone: played
            $seen[$corpus->card((string) $effect['card'])->name] = true;
        }
        $where = sprintf('%s, line %d, seat %d', $slug, $row['sequence'], $seat);
        foreach ($hidden as $id => $name) {
            self::assertDoesNotMatchRegularExpression('/(?<![\w-])' . preg_quote($id, '/') . '(?![\w-])/', $served, $where);
            if (!isset($seen[$name])) {
                self::assertStringNotContainsString($name, $served, $where . ': ' . $id);
            }
        }
    }

    /**
     * An identity the seat sees at no rank of the game is nowhere in its journal.
     *
     * @param list<array<string, mixed>> $served
     * @param array<int, GameState>     $states
     */
    private function assertNeverSeenIsNeverServed(string $slug, array $served, array $states, int $seat): void
    {
        $never = null;
        foreach ($states as $state) {
            $hidden = [];
            foreach ($state->seats as $holder) {
                foreach ($holder->allCards() as $card) {
                    if ($this->hidden($state, $seat)->hides($card->id)) {
                        $hidden[$card->id] = true;
                    }
                }
            }
            $never = null === $never ? $hidden : array_intersect_key($never, $hidden);
        }
        $json = (string) json_encode($served);
        self::assertNotEmpty($never, $slug);
        foreach (array_keys((array) $never) as $id) {
            self::assertDoesNotMatchRegularExpression(
                '/(?<![\w-])' . preg_quote((string) $id, '/') . '(?![\w-])/',
                $json,
                sprintf('%s: %s, never seen by seat %d', $slug, $id, $seat),
            );
        }
    }

    private function hidden(GameState $state, int $seat): CyberpunkHiddenCards
    {
        return CyberpunkHiddenCards::for(
            $state,
            $seat,
            Sights::of($state, $this->service(CyberpunkCards::class)->abilities()),
        );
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

    /** @return array<int, GameState> */
    private function states(GameSession $session): array
    {
        $states = [];
        foreach ($this->service(GameSnapshotRepository::class)->findBy(['session' => $session]) as $snapshot) {
            $states[$snapshot->getSequence()] = GameStateVersion::read(
                $snapshot->getSchemaVersion(),
                $snapshot->getState(),
            );
        }

        return $states;
    }

    /**
     * @param list<array<string, mixed>> $lines
     *
     * @return array<string, mixed> the first line of that action
     */
    private function line(array $lines, string $actionId): array
    {
        foreach ($lines as $line) {
            if ($actionId === $line['actionId']) {
                return $line;
            }
        }

        self::fail('No line ' . $actionId);
    }

    private function journal(): CyberpunkJournal
    {
        return new CyberpunkJournal(
            $this->service(GameSnapshotRepository::class),
            $this->service(CyberpunkCards::class),
        );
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
