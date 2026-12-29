<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * **The example of the library of plays** (cyberpunk E17/1.2, `document/playbook/README.md`): nothing derives a play yet,
 * so `plays-example.json` is held to its two schemas, to what no schema says, and to the two examples it is drawn from.
 */
final class PlaysExampleTest extends TestCase
{
    private const string PLUGIN = __DIR__ . '/../../../../src/Plugin/CyberpunkTCG/';

    private const int COMPACT = \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR;

    #[TestWith(['Play'])]
    #[TestWith(['PlayLibrary'])]
    public function testTheValidatorKnowsEveryKeywordOfTheSchema(string $name): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(self::schema($name)));
    }

    public function testTheSchemasTakeTheExample(): void
    {
        $library = self::library();

        self::assertSame([], self::refused($library, 'PlayLibrary'));
        self::assertCount(21, $library['plays']);
        foreach ($library['plays'] as $play) {
            self::assertSame([], self::refused($play, 'Play'), self::named($play['cards']));
        }
    }

    /** @param array<string, mixed> $change the keys of a play it replaces */
    #[DataProvider('broken')]
    public function testTheSchemaRefusesAnotherForm(array $change, string $path): void
    {
        $refused = self::refused($change + self::library()['plays'][0], 'Play');

        self::assertSame([$path], array_column($refused, 'path'));
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function broken(): iterable
    {
        yield 'an unknown state' => [['lifecycle' => ['state' => 'validated']], '$.lifecycle'];
        yield 'a discarded play without its reason' => [['lifecycle' => ['state' => 'discarded']], '$.lifecycle'];
        yield 'a discarded play with an empty reason' => [
            ['lifecycle' => ['state' => 'discarded', 'reason' => '']], '$.lifecycle',
        ];
        yield 'a discovered play with a reason' => [
            ['lifecycle' => ['state' => 'discovered', 'reason' => 'x']], '$.lifecycle',
        ];
        yield 'a weight' => [['value' => 38], '$.value'];
        yield 'a play without a card' => [['cards' => []], '$.cards'];
        yield 'a third category' => [['categories' => ['chain', 'control']], '$.categories[1]'];
        yield 'a counter that does not say what it reduces' => [
            ['counters' => [['form' => 'defend', 'targets' => []]]], '$.counters[0].targets',
        ];
        yield 'a play of five cards' => [['cards' => array_fill(0, 5, 'mantis-blades')], '$.cards'];
        yield 'conditions already filled' => [['conditions' => []], '$.conditions'];
        yield 'no campaign' => [
            ['provenance' => ['enteredBy' => '7b719fc7d0c8', 'weighedBy' => []]], '$.provenance.weighedBy',
        ];
    }

    /** Version 1.1 (E17/1.5): Raulnet's three examples, of one category or two; the plays above stay valid without any. */
    #[TestWith(['blocker'])]
    #[TestWith(['overwatch'])]
    #[TestWith(['maxtac'])]
    public function testTheSchemaTakesACounter(string $case): void
    {
        $library = self::library();
        $play = self::json('document/engine/counters-example.json')['plays'][$case];

        self::assertSame([], self::refused($play, 'Play'));
        self::assertSame([], self::refused(['format' => '1.1', 'plays' => [$play]] + $library, 'PlayLibrary'));
        self::assertSame('1.0', $library['format']);
        self::assertSame(\array_slice($play['cards'], 0, -1), $play['start']);
    }

    #[TestWith(['provenance'])]
    #[TestWith(['lifecycle'])]
    #[TestWith(['afterBreak'])]
    public function testEveryKeyIsRequired(string $key): void
    {
        $play = self::library()['plays'][0];
        unset($play[$key]);

        self::assertSame(['$.' . $key], array_column(self::refused($play, 'Play'), 'path'));
    }

    public function testThePlaysAreTheTwoTreesOfTheCombosAndTheirDrifts(): void
    {
        $expected = [
            ...self::tree('opponent', 'alt-cunningham-soulkiller-architect'),
            ...self::tree('deck', 'river-ward-detective-on-the-hunt'),
        ];
        $plays = self::library()['plays'];

        self::assertSame($expected, array_map(
            static fn (array $play): array => ['cards' => $play['cards'], 'drifts' => $play['drifts']],
            $plays,
        ));
        $names = array_map(static fn (array $play): string => self::named($play['cards']), $plays);
        foreach ($plays as $play) {
            self::assertGreaterThan(1, \count($play['cards']), 'one card alone is a counter, and says so');
            self::assertSame(\array_slice($play['cards'], 0, -1), $play['start']);
            if (\count($play['start']) > 1) {
                self::assertContains(self::named($play['start']), $names);
            }
        }
    }

    public function testItsCampaignIsTheOneOfTheCombosAndIsNamedByWhatItPlays(): void
    {
        $library = self::library();
        [$campaign] = $library['campaigns'];
        $played = array_diff_key($campaign, ['id' => 0, 'scenario' => 0]);

        self::assertSame(substr(hash('sha256', json_encode($played, self::COMPACT)), 0, 12), $campaign['id']);
        self::assertSame([819, 'yyr_river', ['hanako_control_bbg'], 2], [
            $campaign['seed'], $campaign['deck'], $campaign['opponents'], $campaign['seeds'],
        ]);
        foreach ($library['plays'] as $play) {
            self::assertSame(
                ['enteredBy' => $campaign['id'], 'weighedBy' => [$campaign['id']]],
                $play['provenance'],
            );
        }
    }

    public function testItsFingerprintIsTheOneOfItsContent(): void
    {
        $library = self::library();
        $content = array_diff_key($library, ['fingerprint' => 0]);

        self::assertSame(['format', 'campaigns', 'plays'], array_keys($content));
        self::assertSame(hash('sha256', json_encode($content, self::COMPACT)), $library['fingerprint']);
    }

    /** The values the document writes beside the tree of River Ward: its line is its greatest total. */
    public function testTheLineOfTheDocumentIsTheGreatestValueOfItsTree(): void
    {
        $values = [];
        foreach (self::json('document/engine/combos-example.json')['deck']['graph']['suites'] as $suite) {
            if ('river-ward-detective-on-the-hunt' === $suite['cards'][0]) {
                $values[self::named(\array_slice($suite['cards'], 1))] = $suite['value']['total'];
            }
        }
        arsort($values);

        self::assertSame([38, 23], \array_slice(array_values($values), 0, 2));
        self::assertSame('zetatech-faceplate', array_key_first($values));
        self::assertSame(15, $values['meredith-stout-stone-cold-corpo']);
    }

    /**
     * The combos written from one first card, and beside each the other cards that followed its start: those of the
     * combos of the same start, and those of `followed`.
     *
     * @return list<array{cards: array<mixed>, drifts: list<mixed>}>
     */
    private static function tree(string $seat, string $first): array
    {
        $after = [];
        foreach (self::json('document/engine/starts-example.json')[$seat] as $start) {
            $after[self::named($start['cards'])] = array_column($start['followed'], 'card');
        }
        $suites = [];
        foreach (self::json('document/engine/combos-example.json')[$seat]['graph']['suites'] as $suite) {
            if ($first === $suite['cards'][0]) {
                $suites[] = $suite['cards'];
                $after[self::named(\array_slice($suite['cards'], 0, -1))][] = $suite['cards'][\count($suite['cards']) - 1];
            }
        }

        return array_map(static function (array $cards) use ($after): array {
            $followers = $after[self::named(\array_slice($cards, 0, -1))];
            $drifts = array_unique(array_diff($followers, [$cards[\count($cards) - 1]]));
            sort($drifts, \SORT_STRING);

            return ['cards' => $cards, 'drifts' => $drifts];
        }, $suites);
    }

    /** @param array<mixed> $cards */
    private static function named(array $cards): string
    {
        return implode('/', $cards);
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return list<array<string, string>>
     */
    private static function refused(array $document, string $schema): array
    {
        return (new CyberpunkJsonSchemaValidator())->validate($document, self::schema($schema));
    }

    /** @return array<string, mixed> */
    private static function schema(string $name): array
    {
        return self::json('Resources/Schema/' . $name . '.schema.json');
    }

    /** @return array<string, mixed> */
    private static function library(): array
    {
        return self::json('document/playbook/plays-example.json');
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents(self::PLUGIN . $file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
