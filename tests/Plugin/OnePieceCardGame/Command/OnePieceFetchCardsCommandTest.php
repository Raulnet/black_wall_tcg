<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Command\OnePieceFetchCardsCommand;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardFetchReporter;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardListClient;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardListHarvester;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardListPage;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardNormalizer;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceEnglishSupplement;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceFetchedCorpusBuilder;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use App\Tests\Plugin\OnePieceCardGame\CorpusInvariants;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * `onepiece:cards:fetch` WITHOUT the network (one-piece E1/4.1): a {@see MockHttpClient} or `--from-cache` on the
 * OP-16 sample page, a {@see MockClock} that sleeps by advancing — no real pause —, and a temporary project
 * directory in place of the repository, so nothing here can touch the tracked `Cards/`.
 */
final class OnePieceFetchCardsCommandTest extends TestCase
{
    private const PLUGIN = __DIR__ . '/../../../../src/Plugin/OnePieceCardGame';
    private const DICTIONARY = self::PLUGIN . '/Resources/Dictionary/keywords.json';
    private const RAW_SCHEMA = self::PLUGIN . '/Resources/Schema/CardsRaw.schema.json';
    private const SCHEMA = self::PLUGIN . '/Resources/Schema/Cards.schema.json';
    private const PAGE = __DIR__ . '/../Fixtures/cardlist-op16-sample.html';
    private const ENGLISH_PAGE = __DIR__ . '/../Fixtures/cardlist-en-sample.html';
    private const SELECTOR_SETS = 39;
    private const NORM = 'cards.normalized.json';

    private string $project;
    private MockClock $clock;

    protected function setUp(): void
    {
        $this->project = sys_get_temp_dir() . '/onepiece-fetch-' . bin2hex(random_bytes(6));
        mkdir($this->project, 0o775, true);
        $this->clock = new MockClock('2026-11-15 10:00:00');
    }

    protected function tearDown(): void
    {
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->project, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->project);
    }

    public function test_without_write_nothing_is_written_in_the_tracked_directory(): void
    {
        $tester = $this->fetch(['--from-cache' => $this->cache(), '--set' => ['OP-16']]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertDirectoryDoesNotExist($this->tracked());
        self::assertFileExists($this->written('cards.json'));
        self::assertFileExists($this->written('cards.normalized.json'));
        self::assertFileExists($this->written('undeclared-brackets.json'));
        // The sample page prints no divergent printing: the list is written, empty (2.1.4).
        self::assertSame([], self::decode($this->written('divergent-printings.json')));
        $display = $this->display($tester);
        self::assertStringContainsString('Les fichiers suivis ne sont PAS remplacés', $display);
        self::assertMatchesRegularExpression('/622116\s+OP-16\s+0 → 6\s+0 → 10\s+modifié/u', $display);
    }

    public function test_write_fetches_every_set_in_series_with_the_pause_and_writes_both_files(): void
    {
        $requests = [];
        $client = new MockHttpClient(function (string $method, string $url, array $options) use (&$requests) {
            $requests[] = [$method, $options['body'] ?? '', $this->clock->now()->getTimestamp()];

            return new MockResponse((string) file_get_contents(self::PAGE));
        });

        $tester = $this->fetch(['--write' => true], $client);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $this->display($tester));
        self::assertCount(1 + self::SELECTOR_SETS, $requests);
        self::assertSame(['GET', ''], \array_slice($requests[0], 0, 2));
        $sets = (new OnePieceCardListPage())->sets((string) file_get_contents(self::PAGE));
        foreach ($sets as $rank => $set) {
            self::assertSame(['POST', 'freewords=&series=' . $set->seriesId], \array_slice($requests[$rank + 1], 0, 2));
            self::assertSame(2, $requests[$rank + 1][2] - $requests[$rank][2], 'deux secondes entre deux appels');
        }
        $raw = self::decode($this->tracked('cards.json'));
        $normalized = self::decode($this->tracked('cards.normalized.json'));
        self::assertSame([], JsonSchemaSubset::validate($raw, self::decode(self::RAW_SCHEMA)));
        self::assertSame([], JsonSchemaSubset::validate($normalized, self::decode(self::SCHEMA)));
        self::assertSame([], CorpusInvariants::violations($normalized));
        self::assertSame('2026-11-15', $raw['retrievedOn']);
        self::assertCount(self::SELECTOR_SETS * 10, $raw['printings']);
        // The same page served for every series: each printing is one entry PER series, with the series it was
        // posted for (2.1.2) — and the normalizer, which does not read `seriesId` yet, still keeps it once.
        self::assertSame(
            array_fill_keys(array_map(static fn ($set): string => $set->seriesId, $sets), 10),
            array_count_values(array_column($raw['printings'], 'seriesId')),
        );
        self::assertCount(6, $normalized['cards']);
        self::assertStringContainsString('Appels à la source : 40.', $this->display($tester));
        self::assertStringContainsString('Sets lus sans aucune carte normalisée : 38', $this->display($tester));
    }

    public function test_the_delay_is_the_one_asked_and_never_under_a_second(): void
    {
        $times = [];
        $client = new MockHttpClient(function () use (&$times) {
            $times[] = $this->clock->now()->getTimestamp();

            return new MockResponse((string) file_get_contents(self::PAGE));
        });

        self::assertSame(Command::SUCCESS, $this->fetch(['--set' => ['622116'], '--delay' => '5'], $client)
            ->getStatusCode());
        self::assertSame(5, $times[1] - $times[0]);
        $refused = $this->fetch(['--set' => ['622116'], '--delay' => '0.5'], $client);
        self::assertSame(Command::FAILURE, $refused->getStatusCode());
        self::assertStringContainsString('au moins une seconde', $this->display($refused));
        self::assertCount(2, $times, 'un délai refusé ne fait aucun appel');
    }

    public function test_a_set_in_error_fails_the_command_and_writes_nothing(): void
    {
        $client = new MockHttpClient(static function (string $method, string $url, array $options) {
            $failing = str_contains((string) ($options['body'] ?? ''), 'series=622115');

            return $failing
                ? new MockResponse('', ['http_code' => 500])
                : new MockResponse((string) file_get_contents(self::PAGE));
        });

        $tester = $this->fetch(['--write' => true, '--set' => ['OP-16', 'OP15-EB04']], $client);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('statut HTTP 500', $this->display($tester));
        self::assertStringContainsString('rien n\'est écrit', $this->display($tester));
        self::assertDirectoryDoesNotExist($this->tracked());
        self::assertDirectoryDoesNotExist($this->project . '/var/onepiece-cards');
    }

    public function test_a_set_missing_from_the_cache_is_an_error_named(): void
    {
        $tester = $this->fetch(['--from-cache' => $this->cache(), '--write' => true]);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('absente du cache', $this->display($tester));
        self::assertDirectoryDoesNotExist($this->tracked());
    }

    public function test_a_partial_fetch_does_not_replace_the_tracked_files_even_under_write(): void
    {
        mkdir($this->tracked(), 0o775, true);
        file_put_contents($this->tracked('cards.json'), 'SENTINEL');
        file_put_contents($this->tracked('cards.normalized.json'), '{}');

        $tester = $this->fetch(['--from-cache' => $this->cache(), '--set' => ['622116'], '--write' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertSame('SENTINEL', file_get_contents($this->tracked('cards.json')));
        self::assertSame('{}', file_get_contents($this->tracked('cards.normalized.json')));
        self::assertFileExists($this->written('cards.normalized.json'));
    }

    public function test_merge_replaces_the_printings_of_the_sets_read_and_keeps_the_others(): void
    {
        $this->fetch(['--from-cache' => $this->cache(), '--set' => ['OP-16']]);
        $raw = self::decode($this->written('cards.json'));
        $other = ['seriesId' => '622115', 'id' => 'OP15-001', 'number' => 'OP15-001',
            'extension' => '-AVENTURE SUR L\'ÎLE DE DIEU- [OP15-EB04]'] + $raw['printings'][2];
        $stale = ['id' => 'OP16-999', 'number' => 'OP16-999'] + $raw['printings'][2];
        $raw['printings'] = [$other, $stale, ...$raw['printings']];
        mkdir($this->tracked(), 0o775, true);
        file_put_contents($this->tracked('cards.json'), json_encode($raw));

        $tester = $this->fetch(['--from-cache' => $this->cache(), '--set' => ['OP-16'], '--merge' => true,
            '--write' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $this->display($tester));
        $ids = array_column(self::decode($this->tracked('cards.json'))['printings'], 'id');
        self::assertContains('OP15-001', $ids);
        self::assertNotContains('OP16-999', $ids);
        self::assertCount(11, $ids);
        $numbers = array_column(self::decode($this->tracked('cards.normalized.json'))['cards'], 'number');
        self::assertContains('OP15-001', $numbers);
        self::assertSame(Command::FAILURE, $this->fetch(['--merge' => true])->getStatusCode(), '--merge demande --set');
    }

    /**
     * E1/2.1.6, E4/1.1: `--from-cache-en` replays the WHOLE English list (the selector kept as `_selector.html`, as
     * the hand-taken cache), the raw document carries it with its `supplements`, the replay gives the same bytes
     * twice; a fetch without the option carries the tracked English part as it is. A cache that lacks a page of the
     * list is refused, nothing written.
     */
    public function test_the_english_supplement_is_replayed_and_then_carried(): void
    {
        $english = $this->englishCache();
        $options = ['--from-cache' => $this->cache(), '--set' => ['OP-16'], '--from-cache-en' => $english];

        $tester = $this->fetch($options);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $this->display($tester));
        self::assertStringContainsString('Sets lus : 62 sur 62 au sélecteur', $this->display($tester));
        $first = (string) file_get_contents($this->written('cards.json'));
        $raw = self::decode($this->written('cards.json'));
        self::assertSame('1.4', $raw['version']);
        self::assertSame([['language' => 'en', 'source' => 'https://en.onepiece-cardgame.com/cardlist/',
            'retrievedOn' => null]], $raw['supplements']);
        self::assertSame(62, \count(array_filter($raw['sets'], static fn (array $s): bool => $s['source'] === 'en')));
        $partial = $this->fetch(['--from-cache' => $this->cache(), '--set' => ['OP-16'],
            '--from-cache-en' => $this->englishCache(false)]);
        self::assertSame(Command::FAILURE, $partial->getStatusCode());
        self::assertStringContainsString('rien n\'est écrit', $this->display($partial));
        $this->fetch($options);
        self::assertSame([], JsonSchemaSubset::validate($raw, self::decode(self::RAW_SCHEMA)));
        $normalized = self::decode($this->written(self::NORM));
        self::assertSame([], JsonSchemaSubset::validate($normalized, self::decode(self::SCHEMA)));
        self::assertContains('OP01-001', array_column($normalized['cards'], 'number'));

        $this->fetch($options);
        self::assertSame($first, file_get_contents($this->written('cards.json')), 'a replay gives the same bytes');

        mkdir($this->tracked(), 0o775, true);
        file_put_contents($this->tracked('cards.json'), $first);
        $tester = $this->fetch(['--from-cache' => $this->cache(), '--set' => ['OP-16'], '--merge' => true,
            '--write' => true]);
        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $this->display($tester));
        self::assertSame($first, file_get_contents($this->tracked('cards.json')), 'the English part is carried');
    }

    /**
     * E1/4.1.1: `--fetch-en` asks the English list for the selector and the 25 pages of the supplement only, one at a
     * time with the pause, keeps them where `--from-cache-en` reads them, dates the cache, and its replay gives the
     * same bytes.
     */
    public function test_fetch_en_asks_only_the_supplement_in_series_and_its_cache_replays(): void
    {
        $requests = [];
        $client = new MockHttpClient(function (string $method, string $url, array $options) use (&$requests) {
            $requests[] = [$method, $url, $options['body'] ?? '', $this->clock->now()->getTimestamp()];

            return new MockResponse((string) file_get_contents(self::ENGLISH_PAGE));
        });
        $kept = $this->project . '/var/en';
        $options = ['--from-cache' => $this->cache(), '--set' => ['OP-16']];

        $tester = $this->fetch($options + ['--fetch-en' => $kept], $client);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $this->display($tester));
        $expected = $this->supplementSeries();
        self::assertCount(25, $expected);
        self::assertSame(
            [['GET', 'https://en.onepiece-cardgame.com/cardlist/', '']],
            array_map(static fn (array $r): array => \array_slice($r, 0, 3), \array_slice($requests, 0, 1)),
        );
        foreach ($expected as $rank => $seriesId) {
            $request = $requests[$rank + 1];
            self::assertSame(['POST', 'freewords=&series=' . $seriesId], [$request[0], $request[2]]);
            self::assertSame(2, $request[3] - $requests[$rank][3], 'deux secondes entre deux appels');
        }
        self::assertCount(26, $requests, 'the selector and the 25 pages of the supplement, nothing else');
        self::assertStringContainsString('Appels à la source : 26.', $this->display($tester));
        self::assertSame("2026-11-15\n", file_get_contents($kept . '/retrieved-on.txt'));
        self::assertFileExists($kept . '/index.html');
        $fetched = (string) file_get_contents($this->written('cards.json'));
        self::assertSame('2026-11-15', self::decode($this->written('cards.json'))['supplements'][0]['retrievedOn']);
        self::assertStringContainsString('--fetch-en ne lit que le supplément', $this->display($tester));

        $again = new MockHttpClient(static fn () => throw new \LogicException('aucun appel attendu'));
        $this->fetch($options + ['--fetch-en' => $kept], $again);
        self::assertSame(0, $again->getRequestsCount());
        self::assertSame($fetched, file_get_contents($this->written('cards.json')), 'its cache gives the same bytes');
    }

    /** E4/1.1: `--fetch-en` reads the supplement only, so it never replaces the tracked files, `--write` or not. */
    public function test_fetch_en_never_replaces_the_tracked_files(): void
    {
        $client = new MockHttpClient(static fn () => throw new \LogicException('aucun appel attendu'));
        $french = $this->cache();
        $page = (string) file_get_contents(self::PAGE);
        foreach ((new OnePieceCardListPage())->sets($page) as $set) {
            file_put_contents($french . '/' . $set->seriesId . '.html', $page);
        }

        $tester = $this->fetch(['--from-cache' => $french, '--fetch-en' => $this->englishCache(false),
            '--write' => true], $client);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $this->display($tester));
        self::assertFileDoesNotExist($this->tracked('cards.json'));
        self::assertFileExists($this->written('cards.json'));

        $whole = $this->fetch(['--from-cache' => $french, '--from-cache-en' => $this->englishCache(), '--write' => true]);
        self::assertSame(Command::SUCCESS, $whole->getStatusCode(), $this->display($whole));
        self::assertFileExists($this->tracked('cards.json'), 'the whole list replaces them');
    }

    /**
     * A cache taken by hand (`_selector.html`, no day) and complete: `--fetch-en` asks nothing, writes nothing in it,
     * and its corpus is the replay's restricted to the supplement — the day stays `null`.
     */
    public function test_fetch_en_on_a_complete_hand_taken_cache_asks_nothing_and_keeps_its_form(): void
    {
        $english = $this->englishCache();
        $before = scandir($english);
        $client = new MockHttpClient(static fn () => throw new \LogicException('aucun appel attendu'));
        $options = ['--from-cache' => $this->cache(), '--set' => ['OP-16']];

        $this->fetch($options + ['--from-cache-en' => $english]);
        $replayed = self::decode($this->written('cards.json'));
        $tester = $this->fetch($options + ['--fetch-en' => $english], $client);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $this->display($tester));
        self::assertSame(0, $client->getRequestsCount());
        self::assertSame($before, scandir($english), 'no index.html, no retrieved-on.txt');
        $supplement = $this->supplementSeries();
        $fetched = self::decode($this->written('cards.json'));
        self::assertSame(
            array_values(array_filter(
                $replayed['printings'],
                static fn (array $p): bool => $p['language'] === 'fr' || \in_array($p['seriesId'], $supplement, true),
            )),
            $fetched['printings'],
        );
        self::assertNull($fetched['supplements'][0]['retrievedOn']);
        self::assertStringContainsString('Appels à la source : 0.', $this->display($tester));
    }

    /** A cache missing two pages: `--fetch-en` asks those two and only those, then dates the cache. */
    public function test_fetch_en_resumes_on_the_pages_its_cache_already_holds(): void
    {
        $english = $this->englishCache();
        $missing = \array_slice($this->supplementSeries(), 3, 2);
        foreach ($missing as $seriesId) {
            unlink($english . '/' . $seriesId . '.html');
        }
        $bodies = [];
        $client = new MockHttpClient(function (string $method, string $url, array $options) use (&$bodies) {
            $bodies[] = [$method, $options['body'] ?? '', $this->clock->now()->getTimestamp()];

            return new MockResponse((string) file_get_contents(self::ENGLISH_PAGE));
        });

        $options = ['--from-cache' => $this->cache(), '--set' => ['OP-16'], '--fetch-en' => $english];
        $tester = $this->fetch($options, $client);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $this->display($tester));
        self::assertSame(
            array_map(static fn (string $id): array => ['POST', 'freewords=&series=' . $id], $missing),
            array_map(static fn (array $b): array => [$b[0], $b[1]], $bodies),
        );
        self::assertSame(2, $bodies[1][2] - $bodies[0][2], 'the pause is owed between two real calls only');
        foreach ($missing as $seriesId) {
            self::assertFileExists($english . '/' . $seriesId . '.html');
        }
        self::assertFileDoesNotExist($english . '/index.html');
        self::assertSame("2026-11-15\n", file_get_contents($english . '/retrieved-on.txt'));
    }

    /**
     * E4/0.1: `--fetch-en-all` on the hand-taken cache asks exactly the English pages it lacks — every Set of the
     * selector outside the supplement —, in series with the pause, keeps them, leaves the cache undated (no page of
     * the supplement was fetched), and the corpus is the bytes of the replay; a second pass asks nothing.
     */
    public function test_fetch_en_all_asks_exactly_the_missing_pages_and_keeps_the_replayed_bytes(): void
    {
        $english = $this->englishCache(false);
        $options = ['--from-cache' => $this->cache(), '--set' => ['OP-16']];
        $bodies = [];
        $client = new MockHttpClient(function (string $method, string $url, array $options) use (&$bodies) {
            $bodies[] = [$method, $options['body'] ?? '', $this->clock->now()->getTimestamp()];

            return new MockResponse((string) file_get_contents(self::ENGLISH_PAGE));
        });

        $tester = $this->fetch($options + ['--fetch-en-all' => $english], $client);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $this->display($tester));
        $all = array_map(
            static fn ($set): string => $set->seriesId,
            (new OnePieceCardListPage('en'))->sets((string) file_get_contents(self::ENGLISH_PAGE)),
        );
        $missing = array_values(array_diff($all, $this->supplementSeries()));
        self::assertCount(\count($all) - 25, $missing);
        self::assertSame(
            array_map(static fn (string $id): array => ['POST', 'freewords=&series=' . $id], $missing),
            array_map(static fn (array $b): array => [$b[0], $b[1]], $bodies),
        );
        foreach (\array_slice($bodies, 1) as $rank => $body) {
            self::assertSame(2, $body[2] - $bodies[$rank][2], 'deux secondes entre deux appels');
        }
        foreach ($all as $seriesId) {
            self::assertFileExists($english . '/' . $seriesId . '.html');
        }
        self::assertFileDoesNotExist($english . '/retrieved-on.txt', 'no page of the supplement was fetched');
        self::assertFileDoesNotExist($english . '/index.html');
        self::assertStringContainsString(\sprintf('Appels à la source : %d.', \count($missing)), $this->display($tester));
        $fetched = [file_get_contents($this->written('cards.json')), file_get_contents($this->written(self::NORM))];
        $this->fetch($options + ['--from-cache-en' => $english]);
        self::assertSame(
            $fetched,
            [file_get_contents($this->written('cards.json')), file_get_contents($this->written(self::NORM))],
            'the completed cache replays the same bytes',
        );
        $replayed = $fetched;

        $again = new MockHttpClient(static fn () => throw new \LogicException('aucun appel attendu'));
        $second = $this->fetch($options + ['--fetch-en-all' => $english], $again);
        self::assertSame(Command::SUCCESS, $second->getStatusCode(), $this->display($second));
        self::assertSame(0, $again->getRequestsCount());
        self::assertSame($replayed[0], file_get_contents($this->written('cards.json')));
    }

    /** A supplement page missing too: fetching it dates the cache, a page outside the supplement does not. */
    public function test_fetch_en_all_is_dated_only_by_a_page_of_the_supplement(): void
    {
        $english = $this->englishCache();
        unlink($english . '/' . $this->supplementSeries()[0] . '.html');
        $client = new MockHttpClient(static fn () => new MockResponse((string) file_get_contents(self::ENGLISH_PAGE)));

        $options = ['--from-cache' => $this->cache(), '--set' => ['OP-16'], '--fetch-en-all' => $english];
        $tester = $this->fetch($options, $client);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $this->display($tester));
        self::assertSame("2026-11-15\n", file_get_contents($english . '/retrieved-on.txt'));
    }

    public function test_fetch_en_all_and_fetch_en_are_exclusive(): void
    {
        $tester = $this->fetch(['--from-cache' => $this->cache(), '--set' => ['OP-16'],
            '--fetch-en' => $this->project . '/var/en', '--fetch-en-all' => $this->project . '/var/en']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('--fetch-en est en trop', $this->display($tester));
        self::assertDirectoryDoesNotExist($this->project . '/var/en');
    }

    public function test_fetch_en_and_from_cache_en_are_exclusive(): void
    {
        $tester = $this->fetch(['--from-cache' => $this->cache(), '--set' => ['OP-16'],
            '--from-cache-en' => $this->englishCache(), '--fetch-en' => $this->project . '/var/en']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('--fetch-en n\'a rien à demander', $this->display($tester));
        self::assertDirectoryDoesNotExist($this->project . '/var/en');
    }

    public function test_the_output_lists_the_refusals_and_the_absent_bases(): void
    {
        $html = (string) file_get_contents(self::PAGE);
        $category = '/(<span>OP16-019<\/span> \| <span>[^<]*<\/span> \| <span>)[^<]*/';
        $html = (string) preg_replace($category, '$1DON!!', $html);
        $html = (string) preg_replace('/<dl class="modalCol" id="OP16-021".*?<\/dl>/s', '', $html);
        $cache = $this->cache($html);

        $tester = $this->fetch(['--from-cache' => $cache, '--set' => ['OP-16']]);

        $display = $this->display($tester);
        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertStringContainsString('Cartes refusées : 1', $display);
        self::assertMatchesRegularExpression('/OP16-019\s+category\s+DON!!/u', $display);
        self::assertStringContainsString('Bases absentes : 1', $display);
        self::assertStringContainsString('OP16-021 (OP16-021_p1)', $display);
    }

    public function test_a_reported_block_fails_but_writes_what_was_read_under_var_only(): void
    {
        $html = (string) preg_replace(
            '/(<dl class="modalCol" id="OP16-019".*?<div class="getInfo">.*?<\/div>)/s',
            '$1<div class="getInfo remarks"><h3>Notes</h3>Cartes Errata</div>',
            (string) file_get_contents(self::PAGE),
        );

        $tester = $this->fetch(['--from-cache' => $this->cache($html), '--set' => ['OP-16'], '--write' => true]);

        $display = $this->display($tester);
        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('bloc OP16-019#2 : .remarks porte 0 a[href], 1 attendu', $display);
        self::assertStringContainsString('Des blocs ont été rapportés', $display);
        self::assertDirectoryDoesNotExist($this->tracked());
        self::assertCount(9, self::decode($this->written('cards.json'))['printings']);
        self::assertCount(5, self::decode($this->written(self::NORM))['cards']);
    }

    public function test_two_passes_on_the_same_cache_give_the_same_bytes(): void
    {
        $cache = $this->cache();
        $this->fetch(['--from-cache' => $cache, '--set' => ['OP-16']]);
        $first = [file_get_contents($this->written('cards.json')), file_get_contents($this->written(self::NORM))];
        $this->fetch(['--from-cache' => $cache, '--set' => ['OP-16']]);
        $second = [file_get_contents($this->written('cards.json')), file_get_contents($this->written(self::NORM))];

        self::assertSame($first, $second);
        self::assertStringEndsWith("}\n", (string) $first[0]);
        self::assertStringEndsNotWith("\n\n", (string) $first[1]);
    }

    public function test_cache_keeps_the_pages_it_fetched_and_from_cache_replays_them(): void
    {
        $client = new MockHttpClient(static fn () => new MockResponse((string) file_get_contents(self::PAGE)));
        $kept = $this->project . '/var/kept';

        $this->fetch(['--set' => ['OP-16'], '--cache' => $kept], $client);
        $fetched = file_get_contents($this->written('cards.normalized.json'));
        $this->fetch(['--from-cache' => $kept, '--set' => ['OP-16']]);

        self::assertFileExists($kept . '/index.html');
        self::assertFileExists($kept . '/622116.html');
        self::assertSame($fetched, file_get_contents($this->written('cards.normalized.json')));
    }

    /**
     * @param array<string, mixed> $options
     */
    private function fetch(array $options, ?MockHttpClient $client = null): CommandTester
    {
        $extractor = new OnePieceKeywordExtractor(self::DICTIONARY);
        $command = new OnePieceFetchCardsCommand(
            $this->project,
            new OnePieceCardListClient($client ?? new MockHttpClient([])),
            new OnePieceCardListHarvester($this->clock),
            new OnePieceFetchedCorpusBuilder(new OnePieceCardNormalizer($extractor)),
            new OnePieceCardFetchReporter(),
            $this->clock,
        );
        $application = new Application();
        $application->addCommand($command);
        $tester = new CommandTester($application->find('onepiece:cards:fetch'));
        $tester->execute($options);

        return $tester;
    }

    /** A cache directory holding the selector page and the OP-16 page — the sample, or the HTML given. */
    private function cache(?string $html = null): string
    {
        $directory = $this->project . '/var/cache-' . bin2hex(random_bytes(3));
        mkdir($directory, 0o775, true);
        $page = $html ?? (string) file_get_contents(self::PAGE);
        file_put_contents($directory . '/index.html', $page);
        file_put_contents($directory . '/622116.html', $page);

        return $directory;
    }

    /**
     * An English cache as the hand-taken one: the sample selector as `_selector.html`, and the sample page — the same
     * six blocks each time — for every Set of the English selector (the whole list, E4/0.1), or, `$whole` false, for
     * the 25 Sets of the supplement only: those the French sample selector does not serve or that print no code.
     */
    private function englishCache(bool $whole = true): string
    {
        $directory = $this->project . '/var/cache-en-' . bin2hex(random_bytes(3));
        mkdir($directory, 0o775, true);
        $page = (string) file_get_contents(self::ENGLISH_PAGE);
        file_put_contents($directory . '/_selector.html', $page);
        $french = (new OnePieceCardListPage())->sets((string) file_get_contents(self::PAGE));
        $sets = (new OnePieceCardListPage('en'))->sets($page);
        $series = $whole
            ? array_map(static fn ($set): string => $set->seriesId, $sets)
            : OnePieceEnglishSupplement::selection($french, $sets);
        foreach ($series as $seriesId) {
            file_put_contents($directory . '/' . $seriesId . '.html', $page);
        }

        return $directory;
    }

    /**
     * The series ids the supplement reads from the samples, in English selector order.
     *
     * @return list<string>
     */
    private function supplementSeries(): array
    {
        $french = (new OnePieceCardListPage())->sets((string) file_get_contents(self::PAGE));
        $english = (new OnePieceCardListPage('en'))->sets((string) file_get_contents(self::ENGLISH_PAGE));

        return OnePieceEnglishSupplement::selection($french, $english);
    }

    private function tracked(string $file = ''): string
    {
        return rtrim($this->project . OnePieceFetchCardsCommand::TRACKED_DIR . '/' . $file, '/');
    }

    private function written(string $file): string
    {
        return $this->project . OnePieceFetchCardsCommand::OUTPUT_DIR . '/' . $file;
    }

    private function display(CommandTester $tester): string
    {
        return (string) preg_replace('/\s+/u', ' ', $tester->getDisplay());
    }

    /**
     * @return array<string, mixed>
     */
    private static function decode(string $file): array
    {
        $document = json_decode((string) file_get_contents($file), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($document);

        return $document;
    }
}
