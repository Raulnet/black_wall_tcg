<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\DeckHarvest;

use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardListClient;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardListUnavailable;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkCommunityDeck;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkCommunityDeckCache;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkCommunityDeckClient;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkCommunityDeckHarvest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * The community decks against a mocked source: what is asked and what the cache answers instead, a refresh asking only
 * the decks that moved, a refusal stopping everything, a deleted deck coming back without its cards.
 */
final class CyberpunkCommunityDeckHarvestTest extends TestCase
{
    private string $directory;

    /** @var list<string> */
    private array $asked = [];

    /** @var array<string, string|int> the end of a URL => the body, or an HTTP status */
    private array $source = [];

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/cyberpunk-community-'.bin2hex(random_bytes(4));
        $this->source = [
            '/public?limit=24&offset=0&sort=liked&format=standard' => (string) file_get_contents(
                CommunityAnswers::FOLDER.'/page.sample.json',
            ),
            '/'.CommunityAnswers::ID => CommunityAnswers::json(CommunityAnswers::deck()),
        ];
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->directory.'/*') ?: []);
        if (is_dir($this->directory)) {
            rmdir($this->directory);
        }
    }

    public function testThePageThenEachValidStandardDeckAreAskedAndTheCacheAnswersAfterwards(): void
    {
        $harvest = $this->harvest();

        $decks = $harvest->fetch($this->cache(), 'liked', false, 0, 24, 0);

        self::assertSame(array_keys($this->source), $this->asked, 'an invalid or sealed deck is not asked');
        self::assertSame(2, $harvest->requests());
        self::assertCount(3, $decks);
        self::assertNotNull($decks[0]->zones);
        self::assertNull($decks[1]->zones);

        $again = $harvest->fetch($this->cache(), 'liked', false, 0, 24, 0);

        self::assertSame(0, $harvest->requests());
        self::assertEquals($decks, $again);
    }

    public function testARefreshAsksThePageAgainAndOnlyTheDecksThatMoved(): void
    {
        $harvest = $this->harvest();
        $harvest->fetch($this->cache(), 'liked', false, 0, 24, 0);

        $harvest->fetch($this->cache(), 'liked', true, 0, 24, 0);
        self::assertSame(1, $harvest->requests(), 'the page alone: no deck moved');

        $moved = CommunityAnswers::deck(['updated_at' => '2027-01-01T00:00:00.000Z', 'name' => 'Moved']);
        $this->source = [
            '/public?limit=24&offset=0&sort=liked&format=standard' => CommunityAnswers::page([$moved], 1),
            '/'.CommunityAnswers::ID => CommunityAnswers::json($moved),
        ];
        $decks = $harvest->fetch($this->cache(), 'liked', true, 0, 24, 0);
        self::assertSame(2, $harvest->requests());
        self::assertSame('Moved', $decks[0]->name);
    }

    public function testAPageOfOneOrderNeverAnswersAnother(): void
    {
        $harvest = $this->harvest();
        $harvest->fetch($this->cache(), 'liked', false, 0, 24, 0);
        $recent = '/public?limit=24&offset=0&sort=recent&format=standard';
        $this->source[$recent] = CommunityAnswers::page([CommunityAnswers::deck()], 1);
        $this->asked = [];

        self::assertCount(1, $harvest->fetch($this->cache(), 'recent', false, 0, 24, 0));
        self::assertSame([$recent], $this->asked, 'the page of the other order, the deck being in the cache');
        self::assertCount(3, $harvest->fetch($this->cache(), 'liked', false, 0, 24, 0));
        self::assertSame(0, $harvest->requests());
    }

    public function testOffsetAndLimitCutTheSlice(): void
    {
        $decks = $this->harvest()->fetch($this->cache(), 'liked', false, 1, 1, 0);

        self::assertCount(1, $decks);
        self::assertFalse($decks[0]->valid);
    }

    public function testOneDeckIsAlwaysAskedAgainByItsUuid(): void
    {
        $harvest = $this->harvest();
        $harvest->one($this->cache(), CommunityAnswers::ID);
        $deck = $harvest->one($this->cache(), CommunityAnswers::ID);

        self::assertSame(['/'.CommunityAnswers::ID, '/'.CommunityAnswers::ID], $this->asked);
        self::assertSame(CommunityAnswers::ID, $deck->id);
    }

    public function testARefusalStopsTheHarvest(): void
    {
        $this->source['/'.CommunityAnswers::ID] = 403;

        $this->expectException(CyberpunkCardListUnavailable::class);
        $this->expectExceptionMessage('refus de la source, statut HTTP 403');
        $this->harvest()->fetch($this->cache(), 'liked', false, 0, 24, 0);
    }

    public function testADeckDeletedMeanwhileComesBackWithoutItsCards(): void
    {
        $this->source['/'.CommunityAnswers::ID] = 404;

        $decks = $this->harvest()->fetch($this->cache(), 'liked', false, 0, 24, 0);

        self::assertCount(3, $decks);
        self::assertNull($decks[0]->zones);
    }

    #[DataProvider('names')]
    public function testADeckNamedAfterItsAuthorIsKnown(string $author, string $name, string $slug, bool $named): void
    {
        $deck = CyberpunkCommunityDeck::of(CommunityAnswers::deck([
            'owner' => ['display_name' => $author],
            'name' => $name,
            'slug' => $slug,
        ]));

        self::assertSame($named, $deck->namesItsAuthor());
    }

    /** @return iterable<string, array{string, string, string, bool}> */
    public static function names(): iterable
    {
        yield 'in the name' => ['Auteur Factice', 'Auteur Factice\'s deck', 'new-deck', true];
        yield 'in the slug only' => ['Auteur Factice', 'BYY', 'byy-auteur-factice', true];
        yield 'glued' => ['Factice', 'BYYfactice2', 'byy', true];
        yield 'a short author inside a word' => ['Max', 'Maximum BYY', 'maximum-byy', false];
        yield 'a short author as a word' => ['Max', 'BYY by Max', 'byy', true];
        yield 'absent' => ['Auteur Factice', 'BYY', 'byy', false];
        yield 'symbols only' => ['***', 'BYY *** 2', 'byy', false];
    }

    private function cache(): CyberpunkCommunityDeckCache
    {
        return new CyberpunkCommunityDeckCache($this->directory);
    }

    private function harvest(): CyberpunkCommunityDeckHarvest
    {
        $client = new MockHttpClient(function (string $method, string $url, array $options): MockResponse {
            self::assertSame('GET', $method);
            self::assertContains('user-agent: '.CyberpunkCardListClient::USER_AGENT, $options['headers']);
            $path = '/'.substr($url, \strlen(CyberpunkCommunityDeckClient::URL));
            $this->asked[] = $path;
            $answer = $this->source[$path] ?? 500;

            return \is_int($answer)
                ? new MockResponse('', ['http_code' => $answer])
                : new MockResponse($answer, ['response_headers' => ['content-type' => 'application/json']]);
        });

        return new CyberpunkCommunityDeckHarvest(
            new CyberpunkCommunityDeckClient(new CyberpunkCardListClient($client)),
        );
    }
}
