<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignSynthesis;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisGains;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRows;
use App\Tests\Plugin\CyberpunkTCG\Simulation\CampaignProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;

/**
 * **What the engine counted a chain brings in** (cyberpunk E18/2.5, `document/engine/combos.md#gains`):
 * `campaign-gains-vector.json`, the seven chains of `gains-example.json` over its two games, then the campaign of these
 * games, which the guard reads.
 */
final class GainsPlayedTest extends TestCase
{
    private const string TRACKED = __DIR__.'/../../../../native/cyberpunk/tests/';

    private const string EXAMPLE = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/document/engine/gains-example.json';

    public function testTheEngineTellsTheExample(): void
    {
        $vector = self::vector();
        $named = self::json(self::TRACKED.'campaign-gains-plays.json');
        $said = 0;
        foreach (self::json(self::EXAMPLE)['chains'] as $seat => $chains) {
            $rows = array_column($chains, 'row');
            $identity = static fn (array $row): array => ['cards' => $row['cards'], 'links' => $row['links']];
            self::assertSame(array_map($identity, $rows), $named[$seat]);
            foreach ($rows as $at => $row) {
                self::assertEquals($row, array_intersect_key($vector[$seat][$at], $row), implode(' ', $row['cards']));
                ++$said;
            }
        }
        self::assertSame(7, $said);
        self::assertSame(self::json(self::EXAMPLE)['points'], self::combos($vector)['points']);
    }

    /** The campaign writes the five of the studied deck as it told them alone, and others beside. */
    public function testItsCampaignWritesThemAndHolds(): void
    {
        $vector = self::vector();
        $suites = self::combos($vector)['deck']['chains']['suites'];
        $marked = array_values(array_filter($suites, static fn (array $row): bool => isset($row['named'])));

        self::assertEquals($vector['deck'], $marked);
        self::assertGreaterThan(\count($marked), \count($suites));
        self::assertSame('3.8', $vector['synthesis']['format']);
        self::assertSame([], CampaignProvider::on(new MockHttpClient())->violations($vector['configuration']));
        self::assertSame([], self::violations($vector));
    }

    /** They are asked with the chains, `values` is not enough: it carries the readings turn by turn. */
    public function testTheyAreAskedWithTheChains(): void
    {
        $configuration = self::vector()['configuration'];
        unset($configuration['plays']);
        $configuration['synthesis'] = ['values', 'gains'];
        $refused = CampaignProvider::on(new MockHttpClient())->violations($configuration);

        self::assertSame(['$.synthesis'], array_column($refused, 'path'));
        self::assertStringContainsString('`gains` ne se demande qu\'avec `combos`', $refused[0]['message']);
    }

    /** Two campaigns are compared count by count: each of these has a path, that names its row. */
    public function testEachCountHasItsPath(): void
    {
        $vector = self::vector();
        $paths = array_keys(SynthesisRows::counts($vector['synthesis']));
        $rows = \count(self::combos($vector)['deck']['chains']['suites']);
        foreach (array_merge(...array_values(SynthesisGains::CHAIN)) as $key) {
            $counted = static fn (string $path): bool => str_contains($path, '.first.combos.deck.chains.suites[')
                && str_ends_with($path, '].'.$key.'.total');
            self::assertCount($rows, array_filter($paths, $counted), $key);
        }
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $break changes the vector */
    #[DataProvider('broken')]
    public function testABrokenSynthesisIsRefused(\Closure $break, string $said): void
    {
        self::assertStringContainsString($said, implode("\n", self::violations($break(self::vector()))));
    }

    /** @return iterable<string, array{\Closure, string}> */
    public static function broken(): iterable
    {
        $row = static fn (\Closure $change): \Closure => static function (array $vector) use ($change): array {
            $change($vector['synthesis']['opponents'][0]['first']['combos']['deck']['chains']['suites'][0]);

            return $vector;
        };

        yield 'not asked' => [static function (array $vector): array {
            $vector['configuration']['synthesis'] = ['combos', 'starts'];

            return $vector;
        }, 'compté sans être demandé'];
        foreach (['3.4', '3.7'] as $format) {
            yield 'at '.$format => [static function (array $vector) use ($format): array {
                $vector['synthesis']['format'] = $format;

                return $vector;
            }, 'le format 3.8 est celui'];
        }
        yield 'none of the eight' => [$row(static function (array &$one): void {
            $one = array_diff_key($one, array_flip(array_merge(...array_values(SynthesisGains::CHAIN))));
        }), 'demandé, pas compté'];
        yield 'seven of them' => [$row(static function (array &$one): void {
            unset($one['rivalGigsGained']);
        }), 'les huit sommes de ce qu\'elle rapporte, ou aucune : il manque rivalGigsGained'];
        yield 'one more card' => [$row(static function (array &$one): void {
            ++$one['cardsGained']['total'];
        }), 'ne redonne pas sa value'];
        yield 'only in the wins' => [$row(static function (array &$one): void {
            ++$one['rivalPowerGained']['inWins'];
        }), 'ne redonne pas sa value'];
        yield 'both sides swapped' => [$row(static function (array &$one): void {
            [$one['cardsGained'], $one['rivalCardsGained']] = [$one['rivalCardsGained'], $one['cardsGained']];
        }), 'ne redonne pas sa value'];
        yield 'gained without a game' => [$row(static function (array &$one): void {
            $one = ['games' => 0, 'wins' => 0] + $one;
        }), 'des gains sans partie'];
    }

    /**
     * @param array<string, mixed> $vector
     *
     * @return list<string>
     */
    private static function violations(array $vector): array
    {
        return array_column(
            (new CyberpunkCampaignSynthesis(new CyberpunkJsonSchemaValidator()))
                ->violations($vector['synthesis'], $vector['configuration']),
            'message',
        );
    }

    /**
     * @param array<string, mixed> $vector
     *
     * @return array<string, mixed>
     */
    private static function combos(array $vector): array
    {
        return $vector['synthesis']['opponents'][0]['first']['combos'];
    }

    /** @return array<string, mixed> */
    private static function vector(): array
    {
        return self::json(self::TRACKED.'campaign-gains-vector.json');
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
