<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation;

use App\Core\Simulation\Native\NativeGameEngineFailed;
use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Core\Simulation\SimulationCampaignRefused;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Cyberpunk E14/3.3 — what the plugin asks the campaign route, and what it makes of each answer. No service: the
 * synthesis served is the one the engine's own test plays (`native/cyberpunk/tests/campaign-vector.json`).
 */
final class CyberpunkCampaignAskedTest extends TestCase
{
    private const string PLAYED = __DIR__ . '/../../../../native/cyberpunk/tests/campaign-vector.json';

    public function test_the_route_gets_the_configuration_the_seed_and_the_lists_and_its_own_patience(): void
    {
        ['configuration' => $configuration, 'synthesis' => $synthesis] = self::vector();
        $sent = [];
        $campaigns = CampaignProvider::on(new MockHttpClient(
            static function (string $method, string $url, array $options) use (&$sent, $synthesis): MockResponse {
                $sent = [$method, $url, $options['timeout'], json_decode($options['body'], true)];

                return self::served($synthesis);
            },
        ));

        $played = $campaigns->play($configuration, 11, [], 900);

        self::assertSame($synthesis['games'], $played->games);
        self::assertTrue($played->gives($synthesis));
        [$method, $url, $timeout, $body] = $sent;
        self::assertSame(['POST', 'http://engine:8080/cyberpunk_tcg/campaign'], [$method, $url]);
        self::assertEquals(900, $timeout);
        self::assertSame(['contract', 'content', 'configuration', 'seed', 'deck', 'opponents'], array_keys($body));
        self::assertSame($configuration, $body['configuration']);
        self::assertSame(11, $body['seed']);
        self::assertSame($configuration['deck'], $body['deck']['name']);
        self::assertStringContainsString('// Legends (3)', $body['deck']['list']);
        self::assertSame($configuration['opponents']['lists'], array_column($body['opponents'], 'name'));
        foreach ([$body['deck'], ...$body['opponents']] as $list) {
            self::assertStringContainsString($list['signature'], $list['name']);
        }
    }

    public function test_a_signature_asks_every_list_that_carries_it_the_community_ones_included(): void
    {
        $names = [];
        $campaigns = CampaignProvider::on(new MockHttpClient(
            static function (string $method, string $url, array $options) use (&$names): MockResponse {
                $names = array_column(json_decode($options['body'], true)['opponents'], 'name');

                return new MockResponse('{"error":{"code":"bad_request","message":"assez"}}', ['http_code' => 400]);
            },
        ));
        try {
            $campaigns->play([...self::vector()['configuration'], 'opponents' => ['signature' => 'yyy']], 11, [], 1);
        } catch (NativeGameEngineFailed) {
        }

        self::assertContains('relic_smasher_yyy', $names);
        self::assertNotSame([], preg_grep('~^community/.+yyy$~', $names));
        self::assertNotContains('yyr', $names);
    }

    public function test_a_synthesis_that_does_not_hold_is_never_returned(): void
    {
        ['configuration' => $configuration, 'synthesis' => $synthesis] = self::vector();
        ++$synthesis['opponents'][0]['first']['wins'];

        $this->expectException(NativeGameEngineFailed::class);
        $this->expectExceptionMessageMatches('/ne tient pas.+\n\$\.opponents/');

        CampaignProvider::on(new MockHttpClient(self::served($synthesis)))->play($configuration, 11, [], 1);
    }

    public function test_a_list_the_engine_refuses_refuses_the_campaign(): void
    {
        $refusal = '{"refusal":{"code":"deck_refused","rule":"7.3","message":"The deck is refused"}}';

        $this->expectException(SimulationCampaignRefused::class);
        $this->expectExceptionMessage('The deck is refused');

        CampaignProvider::on(new MockHttpClient(new MockResponse($refusal, ['http_code' => 422])))
            ->play(self::vector()['configuration'], 11, [], 1);
    }

    public function test_an_invalid_configuration_is_refused_before_the_service_is_asked(): void
    {
        $this->expectException(SimulationCampaignRefused::class);

        CampaignProvider::on(new MockHttpClient(static fn () => self::fail('Nothing to ask.')))->play([], 11, [], 1);
    }

    /** Cyberpunk E15/3.1 — the budget of a campaign, never the board's, from the settings it copied. */
    public function test_a_campaign_that_searches_is_sent_its_own_budget_and_the_constant(): void
    {
        $sent = [];
        $campaigns = CampaignProvider::on(new MockHttpClient(
            static function (string $method, string $url, array $options) use (&$sent): MockResponse {
                $body = json_decode($options['body'], true);
                $sent[] = $body['search'] ?? null;

                return self::served(self::searched($body['configuration']['behaviours']));
            },
        ));
        $settings = ['search' => ['playouts' => 200, 'campaignPlayouts' => 50, 'exploration' => \M_SQRT2]];
        $pairs = [['mcts', 'baseline'], ['random', 'mcts'], ['mcts', 'mcts'], ['baseline', 'random']];
        foreach ($pairs as [$deck, $opponent]) {
            $campaigns->play(self::searching($deck, $opponent), 11, $settings, 1);
        }

        $search = ['playouts' => 50, 'exploration' => \M_SQRT2];
        self::assertSame([$search, $search, $search, null], $sent, 'a campaign that does not search is asked as before');
    }

    public function test_a_campaign_that_searches_without_a_budget_is_refused_before_the_service_is_asked(): void
    {
        $campaigns = CampaignProvider::on(new MockHttpClient(static fn () => self::fail('Nothing to ask.')));
        $unset = ['search' => ['playouts' => 200, 'campaignPlayouts' => null, 'exploration' => 1.5]];
        foreach ([$unset, []] as $settings) {
            try {
                $campaigns->play(self::searching('baseline', 'mcts'), 11, $settings, 1);
                self::fail('Refused.');
            } catch (SimulationCampaignRefused $refused) {
                self::assertSame(['$.behaviours.opponent'], array_column($refused->violations, 'path'));
                self::assertStringContainsString('`search.campaignPlayouts` is null', $refused->getMessage());
            }
        }
    }

    public function test_the_settings_are_those_the_service_says_it_read(): void
    {
        $health = '{"contract":"1.3","games":{"cyberpunk_tcg":"1.10"},"threads":2,'
            . '"settings":{"cyberpunk_tcg":{"maxThreads":8,"search":{"campaignPlayouts":null,"exploration":1.4142135623730951,"playouts":null}}}}';

        self::assertSame(
            ['serviceThreads' => 2, 'maxThreads' => 8, 'search' => [
                'campaignPlayouts' => null,
                'exploration' => \M_SQRT2,
                'playouts' => null,
            ]],
            CampaignProvider::on(new MockHttpClient(new MockResponse($health)))->settings(1),
        );
    }

    public function test_a_service_that_does_not_say_its_settings_is_out_of_contract(): void
    {
        $this->expectException(NativeGameEngineUnavailable::class);
        $this->expectExceptionMessage('ne dit pas ses réglages');

        CampaignProvider::on(new MockHttpClient(
            new MockResponse('{"contract":"1.3","games":{"cyberpunk_tcg":"1.10"}}'),
        ))->settings(1);
    }

    /** @return array<string, mixed> */
    private static function searching(string $deck, string $opponent): array
    {
        return [...self::vector()['configuration'], 'behaviours' => ['deck' => $deck, 'opponent' => $opponent]];
    }

    /**
     * The synthesis of the vector as a campaign of these behaviours answers it, its searches empty.
     *
     * @param array{deck: string, opponent: string} $behaviours
     *
     * @return array<string, mixed>
     */
    private static function searched(array $behaviours): array
    {
        $synthesis = self::vector()['synthesis'];
        if (!\in_array('mcts', $behaviours, true)) {
            return $synthesis;
        }
        $seat = ['requests' => [], 'choices' => [], 'optionalEffects' => []];
        $search = array_map(static fn (string $behaviour): ?array => 'mcts' === $behaviour ? $seat : null, $behaviours);
        foreach ($synthesis['opponents'] as &$opponent) {
            $opponent['first']['search'] = $opponent['second']['search'] = $search;
        }

        return ['format' => '1.2'] + $synthesis;
    }

    /** @param array<string, mixed> $synthesis */
    private static function served(array $synthesis): MockResponse
    {
        return new MockResponse(
            '{"contract":"1.3","content":"1.10","result":' . json_encode($synthesis, \JSON_THROW_ON_ERROR) . '}',
        );
    }

    /** @return array{configuration: array<string, mixed>, synthesis: array<string, mixed>} */
    private static function vector(): array
    {
        return json_decode((string) file_get_contents(self::PLAYED), true, 512, \JSON_THROW_ON_ERROR);
    }
}
