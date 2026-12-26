<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\SimulationCampaignStatus;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Simulation\Values\CampaignValues;
use App\Plugin\CyberpunkTCG\Simulation\Values\CyberpunkValuesReading;
use App\Plugin\CyberpunkTCG\Simulation\Values\DeclaredValues;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * Cyberpunk E16/4.1 — the values of campaigns over HTTP. What the numbers are worth is the test of the reading; these
 * hold that the routes serve it unchanged, in the right pool, and name what they cannot serve. Nothing is played:
 * the syntheses are the frozen ones of the engine's tests.
 */
final class SimulationCampaignValuesTest extends WebTestCase
{
    use SimulationRoutes {
        setUp as private connect;
    }

    private const string PATH = '/api/cyberpunk/simulation-campaigns';

    private const string FROZEN = __DIR__ . '/../../native/cyberpunk/tests/';

    protected function setUp(): void
    {
        $this->connect();
    }

    public function test_each_level_is_the_reading_in_the_pool_of_the_scenario_and_of_nothing_else(): void
    {
        $other = (new Game())->setName('Autre jeu')->setSlug('un-autre-jeu');
        $this->manager()->persist($other);
        $read = $this->store(self::valued(), scenario: 'nine');
        $this->store(self::of('bbg', self::shorter()), scenario: 'nine');
        $this->store(self::of('bbg', self::vector('campaign-format-1-0.json')), scenario: 'nine');
        $this->store(self::shorter(), SimulationCampaignStatus::Running, scenario: 'nine');
        $this->store(self::shorter(), game: $other, scenario: 'nine');
        $this->store(self::shorter(), scenario: 'ten');
        $this->store(self::shorter());

        $levels = [];
        foreach (CampaignValues::LEVELS as $level) {
            $answer = $this->call(200, 'GET', self::PATH . "/{$read}/values?level={$level}");
            self::assertSame(['campaign', 'level', 'scenario', 'reading'], array_keys($answer));
            self::assertSame('nine', $answer['campaign']['scenario']);
            self::assertSame(
                ['name' => 'nine', 'decks' => ['yyr', 'bbg'], 'withoutSynthesis' => 1],
                $answer['scenario'],
            );
            self::assertSame([$read, 'finished', $level], [
                $answer['campaign']['id'], $answer['campaign']['status'], $answer['level'],
            ]);
            self::assertArrayNotHasKey('synthesis', $answer['campaign']);
            self::assertSame([$level], array_keys($answer['reading']['levels']));
            $levels[$level] = $answer['reading']['levels'][$level];
        }

        $whole = [...$answer['reading'], 'levels' => $levels];
        $expected = self::reading(self::valued(), [self::shorter(), self::vector('campaign-format-1-0.json')]);
        self::assertSame([2, 2, 1], [
            $whole['pool']['members'], $whole['pool']['campaigns'], $whole['pool']['withoutValues'],
        ]);
        self::assertEquals($expected, $whole);
        $schema = json_decode(
            (string) file_get_contents(CyberpunkValuesReading::SCHEMA),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );
        self::assertSame([], CyberpunkJsonSchema::validate($whole, $schema));

        $default = $this->call(200, 'GET', self::PATH . "/{$read}/values");
        self::assertSame(['all'], array_keys($default['reading']['levels']));
    }

    public function test_a_campaign_outside_the_scenario_moves_nothing_and_one_inside_does(): void
    {
        $read = $this->store(self::valued(), scenario: 'pool');
        $this->store(self::of('bbg', self::shorter()), scenario: 'pool');
        $power = fn (): array => array_column(
            $this->call(200, 'GET', self::PATH . "/{$read}/values")['reading']['references'],
            null,
            'value',
        )['value_power'];
        $before = $power();

        $this->store(self::of('ggy', self::idle()));
        $this->store(self::of('ggy', self::idle()), scenario: 'another pool');
        self::assertSame($before, $power());

        $this->store(self::of('ggy', self::idle()), scenario: 'pool');
        self::assertSame(3, $power()['first'][3]['marks']);
        self::assertNotSame($before['first'][3]['amount'], $power()['first'][3]['amount']);
    }

    /** Without a scenario, or alone of its deck in one: the deck and its opponents (ADR 0910, point 29). */
    public function test_one_deck_against_several_is_read_among_them_and_a_shared_signature_says_so(): void
    {
        $this->store(self::shorter());
        foreach ([null, 'yyr against three'] as $name) {
            $read = $this->store(self::valued(), scenario: $name);

            $answer = $this->call(200, 'GET', self::PATH . "/{$read}/values");

            self::assertSame($name, $answer['scenario']['name']);
            self::assertEqualsCanonicalizing(
                ['yyr', 'ola_rry', 'gig_control_ggy', 'ideal_blue_mono_bbb'],
                $answer['scenario']['decks'],
            );
            self::assertSame(['deck_and_opponents', 4, 1], [
                $answer['reading']['pool']['kind'],
                $answer['reading']['pool']['members'],
                $answer['reading']['pool']['campaigns'],
            ]);
            $expected = self::reading(self::valued(), [], 'yyr');
            self::assertEquals($expected['references'], $answer['reading']['references']);
            self::assertEquals($expected['levels']['all'], $answer['reading']['levels']['all']);
        }

        $shared = self::valued();
        $shared['synthesis']['opponents'][2]['lists'][] = 'another_rry';
        $answer = $this->call(200, 'GET', self::PATH . '/' . $this->store($shared) . '/values');
        self::assertSame([0, ['rry']], [
            $answer['reading']['pool']['members'], $answer['reading']['pool']['sharedSignatures'],
        ]);
        self::assertContains('another_rry', $answer['scenario']['decks']);
    }

    public function test_the_three_ways_to_have_no_values_are_three_answers(): void
    {
        $without = $this->store(self::vector('campaign-vector.json'));
        $this->store(self::valued());

        $answer = $this->call(200, 'GET', self::PATH . "/{$without}/values");
        self::assertSame($without, $answer['campaign']['id']);
        self::assertNull($answer['reading']);

        foreach (['created', 'running', 'failed'] as $status) {
            $pending = $this->store(self::valued(), SimulationCampaignStatus::from($status));
            $error = $this->call(409, 'GET', self::PATH . "/{$pending}/values");
            self::assertSame('NO_SYNTHESIS', $error['code']);
            self::assertStringContainsString("`{$status}`", $error['message']);
        }

        self::assertSame('UNKNOWN_CAMPAIGN', $this->call(404, 'GET', self::PATH . '/999999999/values')['code']);
        $other = (new Game())->setName('Autre jeu')->setSlug('un-autre-jeu');
        $this->manager()->persist($other);
        $theirs = $this->store(self::valued(), game: $other);
        self::assertSame('UNKNOWN_CAMPAIGN', $this->call(404, 'GET', self::PATH . "/{$theirs}/values")['code']);
    }

    public function test_campaigns_side_by_side_are_read_against_their_common_mean_alone(): void
    {
        $one = $this->store(self::valued());
        $other = $this->store(self::shorter());
        $without = $this->store(self::vector('campaign-vector.json'));
        $this->store(self::valued());

        $answer = $this->call(
            200,
            'GET',
            self::PATH . "/values?campaigns={$other},{$one},{$without}&level=byPosition",
        );

        self::assertSame(['level', 'campaigns'], array_keys($answer));
        self::assertSame('byPosition', $answer['level']);
        self::assertSame([$other, $one, $without], array_column(array_column($answer['campaigns'], 'campaign'), 'id'));
        [$first, $second, $none] = array_column($answer['campaigns'], 'reading');
        self::assertNull($none);
        foreach ([[$first, self::shorter(), self::valued()], [$second, self::valued(), self::shorter()]] as $case) {
            [$read, $synthesis, $mate] = $case;
            $expected = self::reading($synthesis, [$mate, self::vector('campaign-vector.json')]);
            self::assertSame([2, 1], [$read['pool']['campaigns'], $read['pool']['withoutValues']]);
            self::assertEquals(['byPosition' => $expected['levels']['byPosition']], $read['levels']);
            self::assertEquals($expected['references'], $read['references']);
        }
    }

    public function test_what_is_asked_badly_is_refused(): void
    {
        $one = $this->store(self::valued());
        $created = $this->store(self::valued(), SimulationCampaignStatus::Created);

        foreach (["/{$one}/values?level=byDomain", "/values?campaigns={$one},{$created}&level="] as $path) {
            $error = $this->call(422, 'GET', self::PATH . $path);
            self::assertSame('INVALID_LEVEL', $error['code']);
            self::assertStringContainsString('all, byOpponent, byPosition, byVariant', $error['message']);
        }
        foreach (['', '?campaigns=', "?campaigns={$one}", "?campaigns={$one},x", "?campaigns={$one},0{$one}"] as $query) {
            self::assertSame('INVALID_CAMPAIGNS', $this->call(422, 'GET', self::PATH . '/values' . $query)['code']);
        }
        $error = $this->call(409, 'GET', self::PATH . "/values?campaigns={$one},{$created}");
        self::assertSame('NO_SYNTHESIS', $error['code']);
        self::assertStringContainsString((string) $created, $error['message']);
        $error = $this->call(404, 'GET', self::PATH . "/values?campaigns={$one},999999999");
        self::assertSame('UNKNOWN_CAMPAIGN', $error['code']);
        self::assertStringContainsString('999999999', $error['message']);
    }

    public function test_both_routes_ask_for_an_account_in_json(): void
    {
        $this->client->getCookieJar()->clear();
        $tokens = static::getContainer()->get('security.untracked_token_storage');
        \assert($tokens instanceof TokenStorageInterface);
        $tokens->setToken(null);
        foreach (['/1/values', '/values?campaigns=1,2'] as $path) {
            self::assertSame('UNAUTHENTICATED', $this->call(401, 'GET', self::PATH . $path)['code']);
        }
    }

    /** @param array{configuration: array<string, mixed>, synthesis: array<string, mixed>} $campaign */
    private function store(
        array $campaign,
        SimulationCampaignStatus $status = SimulationCampaignStatus::Finished,
        ?Game $game = null,
        ?string $scenario = null,
    ): int {
        $game ??= $this->manager()->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        \assert($game instanceof Game);
        $stored = (new SimulationCampaign($game, $campaign['configuration'], 11, $scenario))->setStatus($status);
        if (SimulationCampaignStatus::Finished === $status) {
            $stored->setGames($campaign['synthesis']['games'])->setSynthesis($campaign['synthesis']);
        }
        $this->manager()->persist($stored);
        $this->manager()->flush();

        return $stored->getId() ?? self::fail('Not stored.');
    }

    /**
     * @param array{configuration: array<string, mixed>, synthesis: array<string, mixed>} $campaign
     * @param list<array{configuration: array<string, mixed>, synthesis: array<string, mixed>}> $others
     *
     * @return array<string, mixed> as a JSON client decodes it
     */
    private static function reading(array $campaign, array $others, ?string $oneDeck = null): array
    {
        $read = (new CyberpunkValuesReading(new DeclaredValues()))
            ->read($campaign['synthesis'], array_column($others, 'synthesis'), $oneDeck);

        return json_decode(json_encode($read, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);
    }

    /** @return array{configuration: array<string, mixed>, synthesis: array<string, mixed>} */
    private static function valued(): array
    {
        return self::vector('campaign-values-vector.json');
    }

    /** @return array{configuration: array<string, mixed>, synthesis: array<string, mixed>} one opponent only */
    private static function shorter(): array
    {
        $campaign = self::valued();
        $campaign['synthesis']['opponents'] = \array_slice($campaign['synthesis']['opponents'], 0, 1);

        return $campaign;
    }

    /** @return array{configuration: array<string, mixed>, synthesis: array<string, mixed>} no Unit ever attacks */
    private static function idle(): array
    {
        $campaign = self::valued();
        foreach ($campaign['synthesis']['opponents'] as &$opponent) {
            foreach ($opponent['values'] as &$row) {
                foreach ($row['deck']['ownTurnEnd'] as &$line) {
                    $line['attackPower'] = ['sum' => 0, 'squares' => 0];
                }
            }
        }

        return $campaign;
    }

    /**
     * @param array{configuration: array<string, mixed>, synthesis: array<string, mixed>} $campaign
     *
     * @return array{configuration: array<string, mixed>, synthesis: array<string, mixed>} as if this deck had played it
     */
    private static function of(string $deck, array $campaign): array
    {
        $campaign['configuration']['deck'] = $deck;

        return $campaign;
    }

    /** @return array{configuration: array<string, mixed>, synthesis: array<string, mixed>} */
    private static function vector(string $file): array
    {
        return json_decode((string) file_get_contents(self::FROZEN . $file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
