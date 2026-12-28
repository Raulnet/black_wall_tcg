<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation;

use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionIndex;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Report\CyberpunkCorpusPopulations;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Plugin\CyberpunkTCG\Simulation\Combos\CardLinks;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignSynthesis;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisCombos;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * **The whole example of `document/engine/combos.md`** (cyberpunk E15/3.3, E17/2.5): the synthesis the engine returns for
 * it, held by a test of `native/cyberpunk` (`campaign-combos-vector.json`), is compared to `combos-example.json` row by
 * row. What PHP sends with it is compared too, so nothing of the example is assumed.
 */
final class CombosExampleTest extends TestCase
{
    private const string TRACKED = __DIR__ . '/../../../../native/cyberpunk/tests/';

    private const string DOCUMENT = __DIR__ . '/../../../../src/Plugin/CyberpunkTCG/document/engine/';

    public function testTheEngineCountsTheExampleRowByRow(): void
    {
        $expected = self::json(self::DOCUMENT . 'combos-example.json');
        $first = self::vector()['synthesis']['opponents'][0]['first'];

        self::assertSame([20, 20], [$expected['limit'], $first['combos']['limit']]);
        self::assertSame(['deck' => [21, 25], 'opponent' => [22, 21]], array_map(
            static fn (array $seat): array => [\count($seat['graph']['suites']), \count($seat['outside']['suites'])],
            array_intersect_key($first['combos'], ['deck' => 0, 'opponent' => 0]),
        ), 'the rows the document says are written');
        foreach (SynthesisCombos::SEATS as $seat) {
            foreach (['graph', SynthesisCombos::OUTSIDE] as $family) {
                foreach ($expected[$seat][$family]['suites'] as $rank => $row) {
                    self::assertSame(
                        $row,
                        $first['combos'][$seat][$family]['suites'][$rank] ?? null,
                        \sprintf('%s, %s, %s', $seat, $family, implode(' → ', $row['cards'])),
                    );
                }
            }
        }
        self::assertSame($expected, $first['combos']);
        self::assertSame(['powerPlayed' => 49, 'eddiesSpent' => 59, 'rivalPowerDefeated' => 17, 'gigsStolen' => 7], array_map(
            static fn (array $sum): int => $sum['total'],
            $first['measures'],
        ));
    }

    /** The request of the example is the one a campaign sends, its limit aside. */
    public function testWhatItIsAskedWithIsWhatPhpSends(): void
    {
        $request = self::json(self::TRACKED . 'campaign-combos-request.json')['request'];
        $sent = null;
        $http = new MockHttpClient(
            static function (string $method, string $url, array $options) use (&$sent) {
                $sent = json_decode($options['body'], true, 512, \JSON_THROW_ON_ERROR);

                return new MockResponse('{}', ['http_code' => 500]);
            },
        );
        try {
            CampaignProvider::on($http)->play($request['configuration'], $request['seed'], [], 1.0);
        } catch (NativeGameEngineUnavailable) {
        }

        self::assertSame(100, $sent['combos']['limit'] ?? null);
        $sent['combos']['limit'] = 20;
        unset($sent['contract'], $sent['content']);
        self::assertSame($request, $sent);
    }

    /**
     * Cyberpunk E17/2.3 — the limit is the one the campaign copied; settings that do not carry it, as those of every
     * campaign stored before it was a setting, ask for a hundred.
     */
    public function testTheLimitIsTheOneOfTheSettingsAndAHundredWithoutIt(): void
    {
        $request = self::json(self::TRACKED . 'campaign-combos-request.json')['request'];
        $bodies = [];
        $campaigns = CampaignProvider::on(new MockHttpClient(
            static function (string $method, string $url, array $options) use (&$bodies) {
                $bodies[] = $options['body'];

                return new MockResponse('{}', ['http_code' => 500]);
            },
        ));
        foreach ([[], ['combos' => ['limit' => 100]], ['combos' => ['limit' => 200]]] as $settings) {
            try {
                $campaigns->play($request['configuration'], $request['seed'], $settings, 1.0);
            } catch (NativeGameEngineUnavailable) {
            }
        }

        self::assertCount(3, $bodies);
        self::assertStringContainsString('"combos":{"limit":100,', $bodies[0]);
        self::assertSame($bodies[0], $bodies[1]);
        self::assertSame(str_replace('"limit":100,', '"limit":200,', $bodies[0]), $bodies[2]);
    }

    /** The two counts of `combos.md#graphe`, over the whole corpus. */
    public function testTheLinksOfTheCorpusAreTheOnesTheContractCounts(): void
    {
        $root = __DIR__ . '/../../../..';
        $corpus = new CyberpunkCorpusPopulations($root);
        $links = (new CardLinks(CyberpunkInteractionIndex::fromProjectDir($root)))->between($corpus->bySlug());

        self::assertCount(156, $corpus->bySlug());
        self::assertCount(1646, $links);
        self::assertCount(17, array_filter($links, static fn (array $pair): bool => $pair[0] === $pair[1]));
        self::assertContains(['6th-street-recruits', 'royce-don-t-call-me-simon'], $links);
    }

    public function testItsSynthesisHolds(): void
    {
        self::assertSame([], self::violations(self::vector()));
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $break changes the combos of the position */
    #[DataProvider('broken')]
    public function testABrokenCountIsRefused(\Closure $break, string $said): void
    {
        $vector = self::vector();
        $combos = &$vector['synthesis']['opponents'][0]['first']['combos'];
        $combos = $break($combos);

        self::assertStringContainsString($said, implode("\n", self::violations($vector)));
    }

    /** @return iterable<string, array{\Closure, string}> */
    public static function broken(): iterable
    {
        $row = static fn (string $cards, \Closure $change): \Closure => static function (array $combos) use ($cards, $change) {
            foreach ($combos['deck']['graph']['suites'] as $rank => $suite) {
                if ($cards === implode('/', $suite['cards'])) {
                    $combos['deck']['graph']['suites'][$rank] = $change($suite);
                }
            }

            return $combos;
        };
        $set = static fn (string $cards, array $keys): \Closure => $row(
            $cards,
            static fn (array $suite): array => array_replace_recursive($suite, $keys),
        );
        $two = 'river-ward-detective-on-the-hunt/zetatech-faceplate';
        $most = static fn (array $turns): array => ['ways' => ['most' => [['turns' => $turns]]]];

        yield 'plus de victoires que de parties' => [$set($two, ['wins' => 3]), 'plus de victoires que de parties'];
        yield 'plus de parties que la position' => [$set($two, ['games' => 3]), 'plus de parties que la position'];
        yield 'un écart de plus de trois tours' => [$set($two, ['gap' => ['total' => 7]]), 'plus de trois tours'];
        yield 'plus dans les victoires' => [$set($two, ['gigsStolen' => ['inWins' => 6]]), 'plus dans les victoires'];
        yield 'un départ avant la partie' => [$set($two, ['startTurn' => ['total' => 1]]), 'avant le tour 1'];
        yield 'des exemples dans le désordre' => [$set($two, ['examples' => [1, 0]]), 'rangs, croissants'];
        yield 'trop de façons' => [$set($two, ['ways' => ['distinct' => 3]]), 'plus de façons que de parties'];
        yield 'une façon qui finit par un tour vide' => [
            $row($two, static function (array $suite): array {
                $suite['ways']['most'][0]['turns'][3] = [];

                return $suite;
            }),
            'un tour vide',
        ];
        yield 'une façon sans ses cartes' => [
            $set($two, $most([3 => ['mantis-blades', 'mantis-blades', 'mantis-blades', 'mantis-blades']])),
            'ne contient pas les cartes',
        ];
        yield 'un début qui manque' => [
            static function (array $combos): array {
                $suites = &$combos['deck']['graph']['suites'];
                $suites = array_values(array_filter($suites, static fn (array $suite): bool => $suite['cards']
                    !== ['river-ward-detective-on-the-hunt', 'mantis-blades', 'zetatech-faceplate']));

                return $combos;
            },
            'son début manque',
        ];
        yield 'plus que la limite' => [
            static fn (array $combos): array => ['limit' => 19] + $combos,
            'au-delà des 19 premières, et le début d\'aucune',
        ];
        yield 'une suite sans value qui n\'est le début d\'aucune' => [
            $set('zetatech-faceplate/zetatech-faceplate', ['value' => ['total' => 0]]),
            'une value nulle ou négative, et le début d\'aucune',
        ];
        yield 'des places restent' => [
            static fn (array $combos): array => ['limit' => 100]
                + array_replace_recursive($combos, ['deck' => ['graph' => ['others' => [['value' => 1]]]]]),
            'alors qu\'il reste des places',
        ];
        yield 'des suites écartées sans partie' => [
            static fn (array $combos): array => array_replace_recursive($combos, ['opponent' => ['graph' => ['others' => [
                2 => ['plays' => 433],
            ]]]]),
            'sans partie',
        ];
        yield 'deux lignes échangées' => [
            static function (array $combos): array {
                $suites = &$combos['deck']['outside']['suites'];
                [$suites[0], $suites[1]] = [$suites[1], $suites[0]];

                return $combos;
            },
            'ne suit pas la précédente',
        ];
    }

    public function testTheyAreWrittenWhenAskedAndOnlyThen(): void
    {
        $asked = self::vector();
        unset($asked['synthesis']['opponents'][0]['first']['combos']);
        self::assertStringContainsString('first.combos demandé, pas compté', implode("\n", self::violations($asked)));

        $asked = self::vector();
        foreach (['1.1', '1.3'] as $format) {
            $asked['synthesis']['format'] = $format;
            self::assertStringContainsString('le format 2.0', implode("\n", self::violations($asked)));
        }

        $asked = self::vector();
        unset($asked['synthesis']['opponents'][0]['first']['combos']['deck']['outside']);
        $said = implode("\n", self::violations($asked));
        self::assertStringContainsString('first.combos.deck.outside demandé, pas compté', $said);

        $graph = self::vector();
        $graph['configuration']['synthesis'] = ['measures', 'combos'];
        $said = implode("\n", self::violations($graph));
        self::assertStringContainsString('second.combos.opponent.outside compté sans être demandé', $said);

        $unasked = self::vector();
        $unasked['configuration']['synthesis'] = ['measures'];
        $said = implode("\n", self::violations($unasked));
        self::assertStringContainsString('le format 2.0', $said);
        self::assertStringContainsString('second.combos compté sans être demandé', $said);
    }

    /**
     * @param array{configuration: array<string, mixed>, synthesis: array<string, mixed>} $vector
     *
     * @return list<string>
     */
    private static function violations(array $vector): array
    {
        $guard = new CyberpunkCampaignSynthesis(new CyberpunkJsonSchemaValidator());

        return array_map(
            static fn (array $fault): string => $fault['path'] . ' ' . $fault['message'],
            $guard->violations($vector['synthesis'], $vector['configuration']),
        );
    }

    /** @return array{configuration: array<string, mixed>, synthesis: array<string, mixed>} */
    private static function vector(): array
    {
        /** @var array{configuration: array<string, mixed>, synthesis: array<string, mixed>} $vector */
        $vector = self::json(self::TRACKED . 'campaign-combos-vector.json');

        return $vector;
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
