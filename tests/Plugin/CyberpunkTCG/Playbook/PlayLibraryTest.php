<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Core\Simulation\Entity\SimulationCampaign;
use App\Plugin\CyberpunkTCG\Playbook\DiscardedPlays;
use App\Plugin\CyberpunkTCG\Playbook\LibraryCampaign;
use App\Plugin\CyberpunkTCG\Playbook\LibraryGuard;
use App\Plugin\CyberpunkTCG\Playbook\LibraryPlays;
use App\Plugin\CyberpunkTCG\Playbook\PlayLibrary;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Tests\Plugin\CyberpunkTCG\Playbook\LibrarySyntheses as Syntheses;
use App\Tests\Plugin\CyberpunkTCG\Simulation\Combos\CombosVector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The library of the plays, derived whole (cyberpunk E17/3.1, `document/playbook/README.md#derivee`). */
final class PlayLibraryTest extends TestCase
{
    private const string PLUGIN = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/';

    private const string EXAMPLE = 'document/playbook/library-example.json';

    /**
     * `library-example.json`, from the chains, the issues and the counters the documents of the synthesis write of the same
     * two games. `baseline` played them, so {@see PlayLibrary::of()} would refuse their campaign: the example shows a form.
     */
    public function test_the_example_is_what_the_examples_of_the_synthesis_give_to_the_byte(): void
    {
        $chains = Syntheses::document('engine/chains-example.json')['combos'];
        $starts = Syntheses::document('engine/chain-starts-example.json');
        $counters = Syntheses::document('engine/counters-example.json');
        $seat = static fn (string $seat): array => [
            'chains' => ['suites' => $chains[$seat]['chains']['suites'], 'starts' => $starts[$seat]],
            'counters' => $counters[$seat],
        ];
        $synthesis = Syntheses::of($seat('deck'), $seat('opponent'), $chains['limit']);
        $campaign = LibraryCampaign::cited(Syntheses::campaign($synthesis, 819, [
            'behaviours' => ['deck' => 'baseline', 'opponent' => 'baseline'], 'seeds' => 2,
        ]));
        $plays = new LibraryPlays();
        $plays->add($campaign['id'], $synthesis);
        $library = PlayLibrary::sealed([$campaign], $plays->all());

        self::assertStringEqualsFile(self::PLUGIN.self::EXAMPLE, PlayLibrary::text($library));
        self::assertSame(
            Syntheses::document('playbook/plays-example.json')['campaigns'],
            $library['campaigns'],
            'the campaign of the combos of the same games',
        );
        $chained = array_filter($library['plays'], static fn (array $play): bool => \count($play['cards']) > 1);
        self::assertSame([9, 5], [\count($chained), \count($library['plays']) - \count($chained)]);
    }

    public function test_its_schemas_take_what_it_derives(): void
    {
        $library = Syntheses::document('playbook/library-example.json');
        $linked = (new PlayLibrary())->of([self::one()], DiscardedPlays::none());

        foreach ([$library, $linked] as $of) {
            self::assertSame([], self::refused($of, 'PlayLibrary'));
            foreach ($of['plays'] as $play) {
                self::assertSame([], self::refused($play, 'Play'));
            }
        }
        self::assertArrayHasKey('otherLinks', $linked['plays'][0]);
    }

    public function test_two_derivations_of_the_same_campaigns_are_the_same_to_the_byte(): void
    {
        $reordered = static fn (SimulationCampaign $campaign): SimulationCampaign => $campaign
            ->setSynthesis(self::reversed($campaign->getSynthesis() ?? []));
        $first = PlayLibrary::text((new PlayLibrary())->of([self::one(), self::one(2)], DiscardedPlays::none()));

        self::assertSame($first, PlayLibrary::text((new PlayLibrary())->of([self::one(), self::one(2)], DiscardedPlays::none())));
        self::assertSame(
            $first,
            PlayLibrary::text((new PlayLibrary())->of([$reordered(self::one()), $reordered(self::one(2))], DiscardedPlays::none())),
            'whatever the order a base gives the keys in',
        );
        self::assertSame(
            json_decode($first, true)['fingerprint'],
            PlayLibrary::fingerprint(json_decode($first, true)),
            'read back from its file',
        );
    }

    public function test_a_campaign_is_named_by_its_games_and_two_of_the_same_games_are_one(): void
    {
        $one = LibraryCampaign::cited(self::one(change: ['threads' => 8, 'variants' => [
            ['first' => 'opponent', 'deckHand' => 'keep', 'opponentHand' => null],
            ['first' => 'deck', 'deckHand' => null, 'opponentHand' => null],
        ]]));
        self::assertSame([null, 'keep'], array_column($one['variants'], 'deckHand'), 'in the order of the ranks');
        self::assertSame(['playouts' => 200, 'exploration' => 1.5], $one['search']);
        self::assertNotSame($one['id'], LibraryCampaign::cited(self::one(2))['id']);

        $library = (new PlayLibrary())->of([
            self::one(scenario: 'first'),
            self::one(change: ['synthesis' => ['combos', 'starts']], scenario: 'second'),
        ], DiscardedPlays::none());
        self::assertSame(['first'], array_column($library['campaigns'], 'scenario'));
        self::assertCount(1, $library['plays'][0]['provenance']['weighedBy']);
    }

    /** @param array<string, mixed> $change */
    #[DataProvider('refusals')]
    public function test_a_campaign_that_may_not_enter_is_refused_by_its_name(array $change, string $format, string $why): void
    {
        $campaign = self::one(31, $change);
        $campaign->setSynthesis(['format' => $format] + ($campaign->getSynthesis() ?? []));

        try {
            (new PlayLibrary())->of([self::one(), $campaign], DiscardedPlays::none());
            self::fail('It entered.');
        } catch (\InvalidArgumentException $refused) {
            self::assertStringContainsString('(yyr_river, graine 31)', $refused->getMessage());
            self::assertStringContainsString($why, $refused->getMessage());
        }
    }

    /** @return iterable<string, array{array<string, mixed>, string, string}> */
    public static function refusals(): iterable
    {
        $behaviours = static fn (string $deck, string $opponent): array
            => ['behaviours' => ['deck' => $deck, 'opponent' => $opponent]];
        yield 'baseline' => [$behaviours('baseline', 'baseline'), '3.5', '`baseline` contre `baseline`'];
        yield 'mcts against another' => [$behaviours('mcts', 'baseline'), '3.5', '`mcts` contre `baseline`'];
        yield 'combos' => [[], '2.0', 'des combos et non des chaînes'];
        yield 'no chains' => [['synthesis' => ['measures']], '3.5', '`combos`'];
        yield 'no issues' => [['synthesis' => ['combos']], '3.5', '`starts`'];
    }

    public function test_no_campaign_is_no_library(): void
    {
        $this->expectExceptionMessage('Aucune campagne finie');

        (new PlayLibrary())->of([], DiscardedPlays::none());
    }

    /** What the engine writes of a campaign that names plays: the one nobody played is not in the library. */
    public function test_a_named_play_nobody_played_does_not_enter(): void
    {
        $synthesis = CombosVector::named()['synthesis'];
        $library = (new PlayLibrary())->of([Syntheses::campaign($synthesis)], DiscardedPlays::none());
        $cards = array_merge(...array_column($library['plays'], 'cards'));

        self::assertContains('zetatech-faceplate', $cards);
        self::assertNotContains('satori-sword-of-saburo', $cards);
    }

    public function test_the_guard_takes_the_examples_of_every_version(): void
    {
        foreach (['plays-example.json', 'library-example.json'] as $file) {
            self::assertSame([], iterator_to_array(LibraryGuard::violations(Syntheses::document('playbook/'.$file))));
        }
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $broken */
    #[DataProvider('broken')]
    public function test_the_guard_names_what_the_schemas_cannot_hold(\Closure $broken, string $path): void
    {
        $library = $broken(Syntheses::document('playbook/library-example.json'));
        $library['fingerprint'] = PlayLibrary::fingerprint($library);

        self::assertArrayHasKey($path, iterator_to_array(LibraryGuard::violations($library)));
    }

    /** @return iterable<string, array{\Closure(array<string, mixed>): array<string, mixed>, string}> */
    public static function broken(): iterable
    {
        // 0 is a counter of one card, 4 a chain of two, 5 and 6 of three.
        $play = static fn (int $rank, array $change): \Closure => static function (array $library) use ($rank, $change): array {
            $library['plays'][$rank] = $change + $library['plays'][$rank];

            return $library;
        };
        $links = Syntheses::links(...);
        yield 'one card that is a chain' => [$play(0, ['categories' => ['chain', 'counter']]), '$.plays[0]'];
        yield 'one card with a drift' => [$play(0, ['drifts' => ['mantis-blades']]), '$.plays[0]'];
        yield 'counters without the category' => [$play(0, ['categories' => ['chain']]), '$.plays[0].counters'];
        yield 'the category without counters' => [$play(4, ['categories' => ['chain', 'counter']]), '$.plays[4].counters'];
        yield 'a start of other cards' => [$play(4, ['start' => ['mantis-blades']]), '$.plays[4].start'];
        yield 'its own card in its drifts' => [$play(4, ['drifts' => ['mantis-blades']]), '$.plays[4].drifts'];
        yield 'a card nothing links' => [$play(5, ['links' => $links('1>0:equipped')]), '$.plays[5].links'];
        yield 'its own links in the others' => [$play(4, ['otherLinks' => [$links('1>0:equipped')]]), '$.plays[4].otherLinks'];
        yield 'a start linked otherwise' => [$play(5, ['links' => $links('0>1:played 2>0:equipped')]), '$.plays[5].start'];
        yield 'a campaign it does not cite' => [
            $play(4, ['provenance' => ['enteredBy' => '7b719fc7d0c8', 'weighedBy' => ['7b719fc7d0c8', 'ffffffffffff']]]),
            '$.plays[4].provenance.weighedBy',
        ];
        yield 'plays out of order' => [
            static fn (array $library): array => ['plays' => array_reverse($library['plays'])] + $library, '$.plays[1]',
        ];
        yield 'no links' => [static function (array $library): array {
            unset($library['plays'][4]['links']);

            return $library;
        }, '$.plays[4].links'];
        yield 'a campaign of another id' => [static function (array $library): array {
            $library['campaigns'][0]['seed'] = 820;

            return $library;
        }, '$.campaigns[0].id'];
    }

    /** @param array<string, mixed> $change */
    private static function one(int $seed = 1, array $change = [], ?string $scenario = null): SimulationCampaign
    {
        return Syntheses::campaign(Syntheses::of(['chains' => [
            'suites' => [
                Syntheses::chain('river zetatech', '1>0:equipped'),
                Syntheses::chain('river zetatech', '0>1:played'),
            ],
            'starts' => [],
        ]]), $seed, $change, $scenario);
    }

    /**
     * @param array<mixed> $node
     *
     * @return array<mixed> the keys of every object in the other order
     */
    private static function reversed(array $node): array
    {
        $children = array_map(static fn (mixed $of): mixed => \is_array($of) ? self::reversed($of) : $of, $node);

        return array_is_list($children) ? $children : array_reverse($children, true);
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return list<array<string, string>>
     */
    private static function refused(array $document, string $schema): array
    {
        return (new CyberpunkJsonSchemaValidator())->validate(
            $document,
            json_decode((string) file_get_contents(self::PLUGIN.'Resources/Schema/'.$schema.'.schema.json'), true),
        );
    }
}
