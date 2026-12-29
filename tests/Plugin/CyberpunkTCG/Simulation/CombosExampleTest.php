<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation;

use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignSynthesis;
use App\Tests\Plugin\CyberpunkTCG\Simulation\Combos\CombosVector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * **What PHP sends for the example of `document/engine/combos.md`, and what it refuses of an answer** (cyberpunk E15/3.3,
 * E17/2.5, 2.8): the synthesis the engine returns for it, held by a test of `native/cyberpunk`
 * (`campaign-combos-vector.json`), broken one count at a time. {@see ChainsExampleTest} compares its rows to the example.
 */
final class CombosExampleTest extends TestCase
{
    private const string TRACKED = __DIR__ . '/../../../../native/cyberpunk/tests/';

    /** The four measures of the two games, as the document adds them up. */
    public function testTheMeasuresOfTheTwoGamesAreTheOnesOfTheDocument(): void
    {
        self::assertSame(['powerPlayed' => 49, 'eddiesSpent' => 59, 'rivalPowerDefeated' => 17, 'gigsStolen' => 7], array_map(
            static fn (array $sum): int => $sum['total'],
            self::vector()['synthesis']['opponents'][0]['first']['measures'],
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

    /** Their own limit is sent when they are asked and only then; settings copied before them have none. */
    public function testTheLimitOfTheCountersIsSentWhenTheyAreAsked(): void
    {
        $request = self::json(self::TRACKED . 'campaign-combos-request.json')['request'];
        $asked = $request['configuration'];
        $asked['synthesis'][] = 'counters';
        $sent = [];
        $campaigns = CampaignProvider::on(new MockHttpClient(
            static function (string $method, string $url, array $options) use (&$sent) {
                $sent[] = json_decode($options['body'], true, 512, \JSON_THROW_ON_ERROR)['combos'];

                return new MockResponse('{}', ['http_code' => 500]);
            },
        ));
        $limits = ['combos' => ['countersLimit' => 30, 'limit' => 40]];
        $plays = [[$asked, []], [$asked, $limits], [$request['configuration'], $limits]];
        foreach ($plays as [$configuration, $settings]) {
            try {
                $campaigns->play($configuration, $request['seed'], $settings, 1.0);
            } catch (NativeGameEngineUnavailable) {
            }
        }

        self::assertSame([100, 100], [$sent[0]['limit'], $sent[0]['countersLimit']]);
        self::assertSame([40, 30], [$sent[1]['limit'], $sent[1]['countersLimit']]);
        self::assertArrayNotHasKey('countersLimit', $sent[2]);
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
            foreach ($combos['deck']['chains']['suites'] as $rank => $suite) {
                if ($cards === implode('/', $suite['cards'])) {
                    $combos['deck']['chains']['suites'][$rank] = $change($suite);
                }
            }

            return $combos;
        };
        $set = static fn (string $cards, array $keys): \Closure => $row(
            $cards,
            static fn (array $suite): array => array_replace_recursive($suite, $keys),
        );
        $two = 'river-ward-detective-on-the-hunt/zetatech-faceplate';
        $three = 'river-ward-detective-on-the-hunt/mantis-blades/zetatech-faceplate';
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
            'ne contient pas les cartes de sa chaîne',
        ];
        yield 'un début qui manque' => [
            static function (array $combos): array {
                $suites = &$combos['deck']['chains']['suites'];
                $suites = array_values(array_filter($suites, static fn (array $suite): bool => $suite['cards']
                    !== ['river-ward-detective-on-the-hunt', 'mantis-blades', 'zetatech-faceplate']));

                return $combos;
            },
            'son début manque',
        ];
        yield 'un lien qui manque' => [
            $row($two, static fn (array $suite): array => ['links' => [['from' => 1, 'to' => 1, 'form' => 'equipped']]] + $suite),
            'un lien d\'une carte à elle-même',
        ];
        yield 'une carte que rien ne lie' => [
            $row($three, static fn (array $suite): array => ['links' => [$suite['links'][0]]] + $suite),
            'rien ne lie à une carte d\'avant',
        ];
        yield 'des liens dans le désordre' => [
            $row($three, static fn (array $suite): array => ['links' => array_reverse($suite['links'])] + $suite),
            'pas dans l\'ordre de la carte la plus tardive',
        ];
        yield 'le début lié autrement' => [
            $row(
                'river-ward-detective-on-the-hunt/mantis-blades',
                static fn (array $suite): array => ['links' => [['from' => 0, 'to' => 1, 'form' => 'played']]] + $suite,
            ),
            'son début manque',
        ];
        yield 'une racine ouverte plus souvent que la chaîne jouée' => [
            $row($two, static fn (array $suite): array => ['opens' => [['card' => 'yyr', 'games' => 3, 'wins' => 0]]] + $suite),
            'plus de parties ou de victoires que sa chaîne',
        ];
        yield 'plus que la limite' => [
            static fn (array $combos): array => ['limit' => 8] + $combos,
            'au-delà des 8 premières, et le début d\'aucune',
        ];
        yield 'une suite sans value qui n\'est le début d\'aucune' => [
            $set('river-ward-detective-on-the-hunt/mantis-blades/zetatech-faceplate/zetatech-faceplate', ['value' => ['total' => 0]]),
            'une value nulle ou négative, et le début d\'aucune',
        ];
        yield 'des places restent' => [
            static fn (array $combos): array => ['limit' => 100]
                + array_replace_recursive($combos, ['deck' => ['chains' => ['others' => [['value' => 1]]]]]),
            'alors qu\'il reste des places',
        ];
        yield 'des suites écartées sans partie' => [
            static fn (array $combos): array => array_replace_recursive($combos, ['opponent' => ['chains' => ['others' => [
                1 => ['plays' => 1],
            ]]]]),
            'sans partie',
        ];
        yield 'deux lignes échangées' => [
            static function (array $combos): array {
                $suites = &$combos['deck']['chains']['suites'];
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
        foreach (['1.1', '2.0'] as $format) {
            $asked['synthesis']['format'] = $format;
            self::assertStringContainsString('le format 3.0', implode("\n", self::violations($asked)));
        }

        $former = CombosVector::former();
        $former['configuration']['synthesis'] = ['measures', 'combos'];
        $said = implode("\n", self::violations($former));
        self::assertStringContainsString('le format 3.0', $said);
        self::assertStringContainsString('first.combos.deck des combos d\'un format d\'avant', $said);

        $unasked = self::vector();
        $unasked['configuration']['synthesis'] = ['measures'];
        $said = implode("\n", self::violations($unasked));
        self::assertStringContainsString('le format 3.0', $said);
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
