<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalCursor;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalKey;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\OnePieceJournal;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceProjection;
use App\Repository\GameSnapshotRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * One-piece E5/4.34 — the journal by pages (ADR 0426): `projection.journalBefore` and `?journalBefore=&journalSkip=`
 * on `GET /api/sessions/{id}/state`, on real games played through the Core's routes.
 *
 * The whole journal, the oracle, is read rank by rank: the lines a rank writes are those of `projection.journal` at
 * that rank whose `sequence` is the rank — a rank writes four lines at most, under the six of a reading.
 */
final class GameSessionOnePieceJournalPagesTest extends WebTestCase
{
    use OnePieceSessions;

    private const int SEED = 7;

    /** The three readers: no seat, then each seat. */
    private const array READERS = [null, 0, 1];

    public function test_the_pages_put_end_to_end_are_the_whole_journal_for_every_reader(): void
    {
        $seed = (int) (getenv('ONEPIECE_JOURNAL_PAGES_SEED') ?: self::SEED);
        $id = $this->create('cpu', $seed);
        $last = $this->advance($id, 0, 5000);
        self::assertSame('finished', $this->session($id)->getStatus()->value);
        [$whole, $partial, $untemplated] = $this->whole($id, $last);
        self::assertSame($whole[0], $whole[1], 'the journal is the same for seat 0 and a spectator');
        self::assertSame($whole[0], $whole[2], 'the journal is the same for seat 1 and a spectator');
        $reads = [];
        foreach (self::READERS as $index => $reader) {
            self::assertSame($whole[$index], $this->paged($id, $last, $reader, $reads));
        }
        $this->measure($seed, $last + 1, $partial, count($whole[0]), $untemplated, $reads);
    }

    public function test_a_page_is_served_by_the_state_route_in_the_language_of_the_page(): void
    {
        $id = $this->create('human', self::SEED);
        $last = $this->play($id, 60);
        $projection = $this->http($id, []);
        self::assertArrayNotHasKey('journalPage', $projection, 'a page is served only when asked');
        self::assertCount(OnePieceJournal::LIMIT, $projection['journal']);
        $cursor = $projection['journalBefore'];
        self::assertIsArray($cursor);
        $query = ['journalBefore' => $cursor['sequence'], 'journalSkip' => $cursor['skip']];
        $page = $this->http($id, $query)['journalPage'];
        self::assertSame($page, $this->projected($id, $last, 0, $query)['journalPage'], 'the route serves the seat');
        self::assertCount(OnePieceJournal::PAGE, $page['lines']);
        self::assertLessThan($projection['journal'][0]['sequence'] + 1, end($page['lines'])['sequence']);
        $switcher = static::getContainer()->get(LocaleSwitcher::class);
        \assert($switcher instanceof LocaleSwitcher);
        $french = $switcher->runWithLocale('fr', fn (): array => $this->projected($id, $last, 0, $query));
        $french = $french['journalPage'];
        self::assertSame(array_column($page['lines'], 'key'), array_column($french['lines'], 'key'));
        self::assertNotSame(array_column($page['lines'], 'text'), array_column($french['lines'], 'text'));
        $wrongs = [
            ['journalBefore' => $last + 1],
            ['journalBefore' => 'x'],
            ['journalBefore' => 3, 'journalSkip' => -1],
        ];
        foreach ($wrongs as $wrong) {
            self::assertNull($this->http($id, $wrong)['journalPage'], (string) json_encode($wrong));
        }
        self::assertSame(['lines' => [], 'before' => null], $this->http($id, ['journalBefore' => 0])['journalPage']);
        if ('1' === getenv('ONEPIECE_JOURNAL_PAGES_MEASURE')) {
            $next = ['journalBefore' => $page['before']['sequence'], 'journalSkip' => $page['before']['skip']];
            file_put_contents(dirname(__DIR__, 2) . '/var/onepiece/journal-pages-example.json', json_encode([
                'rank' => $last,
                'journal' => $projection['journal'],
                'journalBefore' => $cursor,
                'page' => ['query' => $query, 'journalPage' => $page, 'fr' => array_column($french['lines'], 'text')],
                'next' => ['query' => $next, 'journalPage' => $this->http($id, $next)['journalPage']],
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");
        }
    }

    /**
     * The whole journal for each reader, rank by rank, and what the game counts besides: its `partial` ranks and its
     * lines without a template.
     *
     * @return array{array<int, list<array<string, mixed>>>, int, int}
     */
    private function whole(int $id, int $last): array
    {
        [$whole, $partial, $untemplated] = [[[], [], []], 0, 0];
        for ($rank = 0; $rank <= $last; ++$rank) {
            $this->entityManager()->clear();
            foreach (self::READERS as $index => $reader) {
                $projection = $this->projected($id, $rank, $reader, null);
                $own = array_values(array_filter(
                    $projection['journal'],
                    static fn (array $line): bool => $line['sequence'] === $rank,
                ));
                self::assertLessThan(OnePieceJournal::LIMIT, count($own), sprintf('rank %d is read whole', $rank));
                $whole[$index] = [...$whole[$index], ...$own];
                if (null === $reader) {
                    $partial += ($projection['step']['partial'] ?? false) ? 1 : 0;
                    $untemplated += count(array_filter($own, static fn (array $line): bool => null === $line['text']
                        && null === JournalKey::tryFrom($line['key'])));
                }
            }
        }

        return [$whole, $partial, $untemplated];
    }

    /**
     * The journal of the last rank read by its six lines and then page by page, by the cursor each one serves.
     *
     * @param list<int> $reads the snapshots each page read, appended
     *
     * @return list<array<string, mixed>>
     */
    private function paged(int $id, int $last, ?int $reader, array &$reads): array
    {
        $this->entityManager()->clear();
        $projection = $this->projected($id, $last, $reader, null);
        $lines = $projection['journal'];
        $cursor = $projection['journalBefore'];
        $journal = static::getContainer()->get(OnePieceJournal::class);
        \assert($journal instanceof OnePieceJournal);
        while (null !== $cursor) {
            $query = ['journalBefore' => $cursor['sequence'], 'journalSkip' => $cursor['skip']];
            $page = $this->projected($id, $last, $reader, $query)['journalPage'];
            self::assertIsArray($page);
            self::assertNotSame([], $page['lines'], 'a cursor is served only when older lines remain');
            self::assertLessThanOrEqual(OnePieceJournal::PAGE, count($page['lines']));
            $read = $journal->page($this->session($id), new JournalCursor($cursor['sequence'], $cursor['skip']));
            self::assertNotNull($read);
            $reads[] = $read->snapshotsRead;
            $lines = [...$page['lines'], ...$lines];
            $cursor = $page['before'];
        }

        return $lines;
    }

    /**
     * The projection of a rank for a reader, the request carrying `$query` when given — what `/state` reads.
     *
     * @param array<string, int|string>|null $query
     *
     * @return array<string, mixed>
     */
    private function projected(int $id, int $rank, ?int $reader, ?array $query): array
    {
        $requests = static::getContainer()->get(RequestStack::class);
        \assert($requests instanceof RequestStack);
        $requests->push(Request::create('/', 'GET', $query ?? []));
        try {
            return $this->projector()->project($this->session($id), $this->snapshot($id, $rank), $reader);
        } finally {
            $requests->pop();
        }
    }

    /**
     * The measure of the fiche, written only when asked (`ONEPIECE_JOURNAL_PAGES_MEASURE=1`).
     *
     * @param list<int> $reads
     */
    private function measure(int $seed, int $ranks, int $partial, int $lines, int $untemplated, array $reads): void
    {
        if ('1' !== getenv('ONEPIECE_JOURNAL_PAGES_MEASURE') || [] === $reads) {
            return;
        }
        $perReader = (int) (count($reads) / count(self::READERS));
        $one = array_slice($reads, 0, $perReader);
        if ([] === $one) {
            return;
        }
        $path = dirname(__DIR__, 2) . sprintf('/var/onepiece/journal-pages-measure-%d.json', $seed);
        file_put_contents($path, json_encode([
            'seed' => $seed,
            'ranks' => $ranks,
            'partial' => $partial,
            'lines' => $lines,
            'untemplated' => $untemplated,
            'pages' => $perReader,
            'snapshotsReadPerPage' => ['max' => max($one), 'min' => min($one),
                'mean' => round(array_sum($one) / count($one), 2), 'total' => array_sum($one), 'each' => $one],
        ], JSON_PRETTY_PRINT) . "\n");
    }

    /** A game with a human seat 0, played `$count` ranks: `/advance` while it says so, the first legal action else. */
    private function play(int $id, int $count): int
    {
        $projection = $this->http($id, []);
        while ($projection['sequence'] < $count) {
            if ($projection['advance']) {
                $body = $this->send(sprintf('/api/sessions/%d/advance', $id), ['seq' => $projection['sequence']]);
                $projection = $body['data']['projection'];
                continue;
            }
            $actions = array_column($projection['legalActions'], 'id');
            self::assertNotSame([], $actions);
            $projection = $this->send(
                sprintf('/api/sessions/%d/action', $id),
                ['seq' => $projection['sequence'], 'actionId' => $actions[0]],
            )['data'];
        }

        return $projection['sequence'];
    }

    /** @return int the last rank */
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

    private function create(string $seat0, int $seed): int
    {
        $body = $this->post([
            ['deck' => $this->decks[self::LISTS[0]], 'controller' => $seat0],
            ['deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu'],
        ], $seed);
        self::assertResponseStatusCodeSame(201);

        return (int) $body['data']['sessionId'];
    }

    /**
     * @param array<string, int|string> $query
     *
     * @return array<string, mixed>
     */
    private function http(int $id, array $query): array
    {
        $this->client->loginUser($this->player());
        $this->client->request('GET', sprintf('/api/sessions/%d/state', $id), $query);
        $content = (string) $this->client->getResponse()->getContent();

        return ((array) json_decode($content, true, flags: JSON_THROW_ON_ERROR))['data']['projection'];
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
