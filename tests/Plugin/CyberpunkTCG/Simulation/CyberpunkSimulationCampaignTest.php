<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Service\SimulationCampaignService;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkColor;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDomainCode;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCpuBehaviour;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkSimulationCampaign;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\MockHttpClient;

/**
 * Cyberpunk E14/1.1 — `Resources/Schema/CampaignConfiguration.schema.json` holds the configuration of a campaign and
 * refuses what no campaign can play. The valid configuration is the one `document/engine/campaign.md` prints.
 */
final class CyberpunkSimulationCampaignTest extends KernelTestCase
{
    private const string PLUGIN = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/';

    public function test_the_schema_uses_only_the_keywords_the_validator_evaluates(): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(CyberpunkSimulationCampaign::schema()));
    }

    public function test_the_core_reaches_the_schema_of_the_game(): void
    {
        $service = static::getContainer()->get(SimulationCampaignService::class);
        \assert($service instanceof SimulationCampaignService);
        $game = (new Game())->setName(CyberpunkGame::NAME)->setSlug(CyberpunkGame::SLUG);

        self::assertSame([], $service->violations($game, self::documented()));
        self::assertNotSame([], $service->violations($game, []));
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function valid(): iterable
    {
        yield 'the documented one, the eight variants' => [self::documented()];
        yield 'one signature' => [[...self::documented(), 'opponents' => ['signature' => 'bbg']]];
        yield 'nothing imposed, victories alone' => [[
            ...self::documented(),
            'variants' => [['deckHand' => null, 'opponentHand' => null, 'first' => null]],
            'synthesis' => [],
        ]];
    }

    /** @param array<string, mixed> $configuration */
    #[DataProvider('valid')]
    public function test_a_valid_configuration_passes(array $configuration): void
    {
        self::assertSame([], self::violations($configuration));
    }

    /** @return iterable<string, array{array<string, mixed>, string}> what changes, and the path refused */
    public static function refused(): iterable
    {
        yield 'no opponent' => [['opponents' => ['lists' => []]], '$.opponents'];
        yield 'lists and a signature' => [['opponents' => ['lists' => ['yyr'], 'signature' => 'yyr']], '$.opponents'];
        yield 'the same list twice' => [['opponents' => ['lists' => ['yyr', 'yyr']]], '$.opponents'];
        yield 'a signature out of order' => [['opponents' => ['signature' => 'ryy']], '$.opponents'];
        yield 'a list that leaves its folder' => [['deck' => '../yyr'], '$.deck'];
        yield 'an unknown behaviour' => [
            ['behaviours' => ['deck' => 'baseline', 'opponent' => 'aggro']],
            '$.behaviours.opponent',
        ];
        yield 'no seed' => [['seeds' => 0], '$.seeds'];
        yield 'no variant' => [['variants' => []], '$.variants'];
        yield 'the same variant twice, its keys in another order' => [['variants' => [
            ['deckHand' => 'keep', 'opponentHand' => 'keep', 'first' => 'deck'],
            ['first' => 'deck', 'deckHand' => 'keep', 'opponentHand' => 'keep'],
        ]], '$.variants'];
        yield 'a player that is not a seat of the campaign' => [
            ['variants' => [['deckHand' => 'keep', 'opponentHand' => 'keep', 'first' => 0]]],
            '$.variants[0].first',
        ];
        yield 'an unknown count' => [['synthesis' => ['plans']], '$.synthesis[0]'];
        yield 'the suites outside the graph, which no longer exist' => [['synthesis' => ['combos', 'outside']], '$.synthesis[1]'];
        yield 'the issues of the starts without the chains' => [['synthesis' => ['measures', 'starts']], '$.synthesis'];
        yield 'the counters without the chains' => [['synthesis' => ['measures', 'counters']], '$.synthesis'];
        yield 'the plays of the rival without the starts' => [['synthesis' => ['combos', 'counters', 'rival_plays']], '$.synthesis'];
        yield 'the plays of the rival without the counters' => [['synthesis' => ['combos', 'starts', 'rival_plays']], '$.synthesis'];
        yield 'no thread' => [['threads' => 0], '$.threads'];
        yield 'the seed of the campaign, which stands beside it' => [['seed' => 7], '$.seed'];
        yield 'another format' => [['format' => '2.0'], '$.format'];
    }

    /** @param array<string, mixed> $change */
    #[DataProvider('refused')]
    public function test_an_invalid_configuration_is_refused_at_its_path(array $change, string $path): void
    {
        self::assertSame([$path], array_column(self::violations([...self::documented(), ...$change]), 'path'));
    }

    public function test_a_campaign_names_the_search_for_either_seat_or_both(): void
    {
        foreach ([['mcts', 'baseline'], ['baseline', 'mcts'], ['mcts', 'mcts']] as [$deck, $opponent]) {
            $behaviours = ['behaviours' => ['deck' => $deck, 'opponent' => $opponent]];
            self::assertSame([], self::violations([...self::documented(), ...$behaviours]), $deck . ' × ' . $opponent);
        }
    }

    public function test_the_issues_of_the_starts_are_asked_with_the_chains(): void
    {
        self::assertSame([], self::violations([...self::documented(), 'synthesis' => ['starts', 'combos']]));
    }

    public function test_the_counters_are_asked_with_the_chains(): void
    {
        self::assertSame([], self::violations([...self::documented(), 'synthesis' => ['counters', 'combos']]));
    }

    public function test_the_plays_of_the_rival_are_asked_with_the_starts_and_the_counters(): void
    {
        $parts = ['rival_plays', 'counters', 'starts', 'combos'];
        self::assertSame([], self::violations([...self::documented(), 'synthesis' => $parts]));
    }

    public function test_every_key_is_required(): void
    {
        $required = array_map(static fn (string $key): string => '$.'.$key, array_keys(self::documented()));

        self::assertEqualsCanonicalizing($required, array_column(self::violations([]), 'path'));
    }

    public function test_the_behaviours_and_the_signatures_are_those_of_the_plugin(): void
    {
        $definitions = CyberpunkSimulationCampaign::schema()['$defs'];
        $codes = [];
        foreach (CyberpunkColor::cases() as $first) {
            foreach (CyberpunkColor::cases() as $second) {
                foreach (CyberpunkColor::cases() as $third) {
                    $codes[] = (string) CyberpunkDomainCode::of([$first, $second, $third]);
                }
            }
        }

        self::assertSame(array_column(CyberpunkCpuBehaviour::cases(), 'value'), $definitions['Behaviour']['enum']);
        self::assertEqualsCanonicalizing(array_values(array_unique($codes)), $definitions['Signature']['enum']);
    }

    public function test_every_tracked_list_can_be_named(): void
    {
        $decks = self::PLUGIN.'Resources/Decks/';
        $files = [...glob($decks.'*.txt') ?: [], ...glob($decks.'community/*.txt') ?: []];
        $lists = array_map(static fn (string $file): string => substr($file, \strlen($decks), -4), $files);

        self::assertNotSame([], $lists);
        self::assertSame([], self::violations([...self::documented(), 'opponents' => ['lists' => $lists]]));
    }

    /** @return iterable<string, array{array<string, mixed>, string, string}> */
    public static function unplayable(): iterable
    {
        yield 'no such studied list' => [['deck' => 'nobody'], '$.deck', '« nobody » n\'existe pas'];
        yield 'no such opponent, at its rank' => [
            ['opponents' => ['lists' => ['yyr', 'community/nobody']]],
            '$.opponents.lists[1]',
            '« community/nobody » n\'existe pas',
        ];
        yield 'a signature nobody carries' => [
            ['opponents' => ['signature' => 'bgr']],
            '$.opponents.signature',
            'aucune liste ne porte `bgr`',
        ];
    }

    /** @param array<string, mixed> $change */
    #[DataProvider('unplayable')]
    public function test_a_list_the_configuration_names_must_exist(array $change, string $path, string $message): void
    {
        $violations = self::violations([...self::documented(), ...$change]);

        self::assertSame([$path], array_column($violations, 'path'));
        self::assertStringContainsString($message, $violations[0]['message']);
    }

    /**
     * @param array<string, mixed> $configuration
     *
     * @return list<array{path: string, schema: string, message: string, type?: string}>
     */
    private static function violations(array $configuration): array
    {
        return CampaignProvider::on(new MockHttpClient())->violations($configuration);
    }

    /** @return array<string, mixed> the configuration the document prints */
    private static function documented(): array
    {
        $document = (string) file_get_contents(self::PLUGIN.'document/engine/campaign.md');
        self::assertSame(1, preg_match('/^```json\n(.+?)^```$/ms', $document, $match));

        return json_decode($match[1], true, 512, \JSON_THROW_ON_ERROR);
    }
}
