<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboCut;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignSynthesis;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;

/**
 * **The plays a campaign is named** (cyberpunk E17/2.4, `document/engine/combos.md#nommer`), on what the engine wrote:
 * `campaign-named-plays-vector.json`, the two games of the example cut at ONE chain, with two plays named. One was played
 * and is cut; nobody played the other.
 */
final class NamedPlaysTest extends TestCase
{
    private const string TRACKED = __DIR__ . '/../../../../native/cyberpunk/tests/';

    private const string PLAYED = 'river-ward-detective-on-the-hunt mantis-blades zetatech-faceplate mantis-blades'
        . ' | 1>0:equipped 2>0:equipped 3>0:equipped';

    private const string UNPLAYED = 'river-ward-detective-on-the-hunt satori-sword-of-saburo gorilla-arms'
        . ' | 1>0:equipped 2>0:equipped';

    public function testItsSynthesisHolds(): void
    {
        self::assertSame([], self::violations(self::vector()));
    }

    /** The same numbers as at the limit of twenty, its starts and their issues included. */
    public function testAPlayTheCutLeavesOutHasTheNumbersOfAHigherLimit(): void
    {
        $wide = self::json('campaign-rival-plays-vector.json')['synthesis']['opponents'][0]['first']['combos']['deck'];
        $vector = self::vector();
        $deck = self::chains($vector);
        self::assertSame(1, $vector['synthesis']['opponents'][0]['first']['combos']['limit']);

        foreach (['suites' => 4, 'starts' => 3] as $key => $played) {
            $all = self::byName($wide['chains'][$key]);
            $compared = 0;
            foreach (self::byName($deck[$key]) as $name => $row) {
                self::assertSame('suites' === $key && \in_array($name, [self::PLAYED, self::UNPLAYED], true), isset($row['named']));
                unset($row['named']);
                if (0 !== $row['games']) {
                    ++$compared;
                    self::assertSame($all[$name], $row);
                }
            }
            self::assertSame($played, $compared, $key);
        }
    }

    public function testAPlayNobodyPlayedIsWrittenWithItsStartsAtZero(): void
    {
        $deck = self::chains(self::vector());
        $unplayed = static fn (array $row): bool => 0 === $row['games'];
        $start = 'river-ward-detective-on-the-hunt satori-sword-of-saburo | 1>0:equipped';

        self::assertSame([$start, self::UNPLAYED], array_keys(array_filter(self::byName($deck['suites']), $unplayed)));
        self::assertSame([$start], array_keys(array_filter(self::byName($deck['starts']), $unplayed)));
    }

    /** What the index receives: the kept chain, the named ones, their starts, nothing less. */
    public function testTheCutKeepsThem(): void
    {
        /** @var list<array{cards: list<string>, links: list<array{from: int, to: int, form: string}>, value: array{total: int, inWins: int}, ...}> $suites */
        $suites = self::chains(self::vector())['suites'];

        self::assertSame($suites, ComboCut::of($suites, 1));
        $unmarked = $suites;
        foreach (array_keys($unmarked) as $rank) {
            unset($unmarked[$rank]['named']);
        }
        self::assertCount(1, ComboCut::of($unmarked, 1));
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $break changes the chains of the studied deck */
    #[DataProvider('broken')]
    public function testABrokenSynthesisIsRefused(\Closure $break, string $said): void
    {
        $vector = self::vector();
        $chains = &$vector['synthesis']['opponents'][0]['first']['combos']['deck']['chains'];
        $chains = $break($chains);

        self::assertStringContainsString($said, implode("\n", self::violations($vector)));
    }

    /** @return iterable<string, array{\Closure, string}> */
    public static function broken(): iterable
    {
        $change = static fn (string $name, \Closure $of): \Closure => static function (array $chains) use ($name, $of): array {
            foreach ($chains['suites'] as $rank => $row) {
                if ($name === ComboLinks::name($row)) {
                    $chains['suites'][$rank] = $of($row);
                }
            }
            $chains['suites'] = array_values(array_filter($chains['suites']));

            return $chains;
        };
        $unmarked = static fn (array $row): array => array_diff_key($row, ['named' => true]);

        yield 'a named play is missing' => [$change(self::UNPLAYED, static fn (): array => []), 'nommée, pas écrite'];
        yield 'a named play is not marked' => [$change(self::PLAYED, $unmarked), 'nommée, pas écrite ou pas marquée'];
        yield 'another line is marked' => [
            $change('river-ward-detective-on-the-hunt zetatech-faceplate | 1>0:equipped', static fn (array $row): array => ['named' => true] + $row),
            'marquée sans être nommée',
        ];
        yield 'a line without a game that nothing names' => [$change(self::UNPLAYED, $unmarked), 'aucune partie, sans être nommée'];
        yield 'a value without a game' => [
            $change(self::UNPLAYED, static fn (array $row): array => ['value' => ['total' => 3, 'inWins' => 0]] + $row),
            'des comptes sans partie',
        ];
        yield 'games without a list' => [
            $change(self::PLAYED, static fn (array $row): array => ['opponentLists' => 0] + $row),
            'des parties sans liste adverse',
        ];
        yield 'the start of a named play is missing' => [static function (array $chains): array {
            $chains['starts'] = array_values(array_filter($chains['starts'], static fn (array $row): bool => 0 !== $row['games']));

            return $chains;
        }, 'pas une ligne par début'];
    }

    /** Asked and answered go together, whatever else the campaign asks. */
    public function testItIsWrittenWhenAskedAndOnlyThen(): void
    {
        $vector = self::vector();
        unset($vector['configuration']['plays']);
        $said = implode("\n", self::violations($vector));
        self::assertStringContainsString('le format 3.4 est celui d\'une campagne qui nomme des plays', $said);
        self::assertStringContainsString('marquée sans être nommée', $said);

        $bare = self::json('campaign-rival-plays-vector.json');
        $bare['configuration']['plays'] = self::vector()['configuration']['plays'];
        self::assertStringContainsString('le format 3.4 est celui', implode("\n", self::violations($bare)));
    }

    /** The opponent may have no access to them: none is written for it. */
    public function testTheOpponentHasNoNamedPlay(): void
    {
        $vector = self::vector();
        $both = &$vector['synthesis']['opponents'][0]['first']['combos'];
        self::assertSame([], $both['opponent']['chains']['suites']);
        $both['opponent']['chains'] = $both['deck']['chains'];

        self::assertStringContainsString('opponent.chains.suites', implode("\n", self::violations($vector)));
    }

    /** The order the links are written in names nothing. */
    public function testTheConfigurationThatNamesThemIsValid(): void
    {
        $configuration = self::vector()['configuration'];
        self::assertSame([], self::refused($configuration));
        $configuration['plays'][0]['links'] = array_reverse($configuration['plays'][0]['links']);
        self::assertSame([], self::refused($configuration));
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $break */
    #[DataProvider('refusedConfigurations')]
    public function testAPlayTheCampaignCannotNameIsRefusedAtItsPath(\Closure $break, string $path, string $said = ''): void
    {
        $refused = self::refused($break(self::vector()['configuration']));

        self::assertArrayHasKey($path, $refused);
        self::assertStringContainsString($said, $refused[$path]);
    }

    /** @return iterable<string, array{0: \Closure, 1: string, 2?: string}> */
    public static function refusedConfigurations(): iterable
    {
        $plays = static fn (mixed $plays): \Closure
            => static fn (array $configuration): array => ['plays' => $plays] + $configuration;
        $first = static fn (array $change): \Closure => static function (array $configuration) use ($change): array {
            $configuration['plays'][0] = $change + $configuration['plays'][0];

            return $configuration;
        };
        $equipped = static fn (int $from, int $to): array => ['from' => $from, 'to' => $to, 'form' => 'equipped'];

        yield 'without the chains' => [
            static fn (array $configuration): array => ['synthesis' => ['measures']] + $configuration,
            '$.plays',
            '`combos`',
        ];
        yield 'none' => [$plays([]), '$.plays'];
        yield 'null' => [$plays(null), '$.plays'];
        yield 'a card alone' => [$first(['cards' => ['mantis-blades']]), '$.plays[0].cards'];
        yield 'no link' => [$first(['links' => []]), '$.plays[0].links'];
        yield 'a link to itself' => [$first(['links' => [$equipped(1, 1)]]), '$.plays[0].links', 'à elle-même'];
        yield 'a link to no card' => [
            $first(['cards' => ['river-ward-detective-on-the-hunt', 'mantis-blades'], 'links' => [$equipped(1, 0), $equipped(2, 0)]]),
            '$.plays[0].links',
            'qu\'il n\'a pas',
        ];
        yield 'a card nothing links' => [$first(['links' => [$equipped(1, 0), $equipped(3, 0)]]), '$.plays[0].links', 'rien ne lie'];
        yield 'twice, its links in another order' => [
            static function (array $configuration): array {
                $configuration['plays'][1] = $configuration['plays'][0];
                $configuration['plays'][1]['links'] = array_reverse($configuration['plays'][1]['links']);

                return $configuration;
            },
            '$.plays[1]',
            'deux fois',
        ];
        yield 'a play the studied list has no access to' => [
            static fn (array $configuration): array => ['deck' => 'hanako_control_bbg'] + $configuration,
            '$.plays[0].cards',
            'il lui manque river-ward-detective-on-the-hunt, mantis-blades',
        ];
    }

    /**
     * @param array<string, mixed> $configuration
     *
     * @return array<string, string> the message by its path
     */
    private static function refused(array $configuration): array
    {
        return array_column(CampaignProvider::on(new MockHttpClient())->violations($configuration), 'message', 'path');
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

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array<string, array<string, mixed>>
     */
    private static function byName(array $rows): array
    {
        return array_combine(array_map(ComboLinks::name(...), $rows), $rows);
    }

    /**
     * @param array{synthesis: array<string, mixed>, ...} $vector
     *
     * @return array<string, mixed>
     */
    private static function chains(array $vector): array
    {
        return $vector['synthesis']['opponents'][0]['first']['combos']['deck']['chains'];
    }

    /** @return array{configuration: array<string, mixed>, synthesis: array<string, mixed>} */
    private static function vector(): array
    {
        return self::json('campaign-named-plays-vector.json');
    }

    /** @return array{configuration: array<string, mixed>, synthesis: array<string, mixed>} */
    private static function json(string $file): array
    {
        /** @var array{configuration: array<string, mixed>, synthesis: array<string, mixed>} $vector */
        $vector = json_decode((string) file_get_contents(self::TRACKED . $file), true, 512, \JSON_THROW_ON_ERROR);

        return $vector;
    }
}
