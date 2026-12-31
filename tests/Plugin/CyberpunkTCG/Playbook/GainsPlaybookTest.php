<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Core\Simulation\Entity\SimulationCampaign;
use App\Plugin\CyberpunkTCG\Playbook\BookTable;
use App\Plugin\CyberpunkTCG\Playbook\ChainLabel;
use App\Plugin\CyberpunkTCG\Playbook\DeckPlaybook;
use App\Plugin\CyberpunkTCG\Playbook\DiscardedPlays;
use App\Plugin\CyberpunkTCG\Playbook\PlaybookFormat;
use App\Plugin\CyberpunkTCG\Playbook\PlaybookGuard;
use App\Plugin\CyberpunkTCG\Playbook\PlayIndex;
use App\Plugin\CyberpunkTCG\Playbook\PlayLibrary;
use App\Plugin\CyberpunkTCG\Playbook\Tables\BookPage;
use App\Plugin\CyberpunkTCG\Playbook\Tables\LabelTable;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisGains;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **What a chain brings in, in the playbook, and its label** (cyberpunk E18/2.6, ADR 0966,
 * `document/playbook/README.md#etiquette`): derived from a short campaign that counted it, from one that did not, and
 * from both; then read by the tables. The API is held by `DeckCyberpunkPlaybookApiTest`.
 *
 * @phpstan-import-type Library from PlayLibrary
 */
final class GainsPlaybookTest extends TestCase
{
    private const string PLUGIN = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/';

    private const string RIVER = 'river-ward-detective-on-the-hunt zetatech-faceplate';

    private const string RIPPER = 'sketchy-ripper zetatech-faceplate';

    public function testTheWeightCarriesTheEightSumsAndTheirLabelIsTheOneOfTheExample(): void
    {
        $playbook = ShortCampaign::playbook([ShortCampaign::gaining()]);
        $weight = self::weight($playbook, self::RIVER, 'bbg');
        ['row' => $row, 'label' => $label] = ShortCampaign::gained();
        $keys = array_flip(SynthesisGains::keys());

        self::assertSame(array_intersect_key($row, $keys), array_intersect_key($weight, $keys));
        self::assertSame($label, ChainLabel::of($weight, $playbook['points']));
        self::assertSame(PlaybookFormat::GAINS, $playbook['format']);
        self::assertSame([], self::faults($playbook));
        foreach ($playbook['starts'] as $start) {
            self::assertStringNotContainsString('eddiesGained', json_encode($start, \JSON_THROW_ON_ERROR));
        }
    }

    public function testTheSumsOfTwoCampaignsAreAdded(): void
    {
        $two = ShortCampaign::playbook([ShortCampaign::gaining(), ShortCampaign::gaining(seed: 13)]);
        $row = ShortCampaign::gained()['row'];
        $weight = self::weight($two, self::RIVER, 'bbg');

        self::assertSame(2 * $row['games'], $weight['games']);
        foreach (['value', ...SynthesisGains::keys()] as $key) {
            self::assertSame(2 * $row[$key]['total'], $weight[$key]['total'], $key);
            self::assertSame(2 * $row[$key]['inWins'], $weight[$key]['inWins'], $key);
        }
    }

    /**
     * ADR 0971, reading 5: a weight one of its campaigns did not count has none of the eight; one that only the other
     * wrote keeps them, in the same playbook.
     */
    public function testAWeightOneCampaignDidNotCountHasNoSum(): void
    {
        $playbook = ShortCampaign::playbook([ShortCampaign::gaining(), ShortCampaign::played(seed: 13)]);
        $both = self::weight($playbook, self::RIPPER, 'bbg');
        $alone = self::weight($playbook, self::RIVER, 'bbg');

        self::assertCount(2, $both['campaigns']);
        self::assertSame(2, $both['games']);
        self::assertSame([], array_intersect(SynthesisGains::keys(), array_keys($both)));
        self::assertNull(ChainLabel::of($both, $playbook['points']));
        self::assertCount(1, $alone['campaigns']);
        self::assertSame(ShortCampaign::gained()['label'], ChainLabel::of($alone, $playbook['points']));
        self::assertSame(PlaybookFormat::GAINS, $playbook['format']);
        self::assertSame([], self::faults($playbook));
    }

    /** The file itself is held to the byte by `PlaybookExampleTest`. */
    public function testWithoutTheSumsTheVersionIsTheOneOfHeldDrifts(): void
    {
        $playbook = ShortCampaign::playbook([ShortCampaign::played(), ShortCampaign::played(seed: 13)]);

        self::assertSame(PlaybookFormat::PLANS, $playbook['format']);
        self::assertStringNotContainsString('eddiesGained', DeckPlaybook::text($playbook));
    }

    /** The derivation only writes a key: the version follows. Without `heldDrifts`, it is the one of a book derived before. */
    public function testTheVersionSaysWhatThePlaybookCarries(): void
    {
        $held = $base = ShortCampaign::playbook([ShortCampaign::played()]);
        $plans = array_intersect_key(self::json('document/playbook/plans-example.json'), ['plans' => 0]);
        $hands = array_intersect_key(self::json('document/playbook/hands-example.json'), ['hands' => 0]);
        self::assertSame(['plans', 'hands'], array_keys($plans + $hands));
        foreach ($base['starts'] as $rank => $start) {
            foreach ($start['matchups'] as $at => $matchup) {
                foreach (['first', 'second'] as $position) {
                    if (isset($matchup[$position]['outcomes'])) {
                        unset($base['starts'][$rank]['matchups'][$at][$position]['outcomes']['heldDrifts']);
                    }
                }
            }
        }

        self::assertSame(PlaybookFormat::BASE, PlaybookFormat::of($base));
        self::assertSame(PlaybookFormat::PLANS, PlaybookFormat::of($held));
        self::assertSame(PlaybookFormat::PLANS, PlaybookFormat::of($base + $plans));
        self::assertSame(PlaybookFormat::HANDS, PlaybookFormat::of($base + $plans + $hands));
        $gaining = ShortCampaign::playbook([ShortCampaign::gaining()]);
        self::assertSame(PlaybookFormat::GAINS, PlaybookFormat::of($gaining + $plans + $hands));
        self::assertSame(self::json('Resources/Schema/Playbook.schema.json')['properties']['format']['enum'], PlaybookFormat::READ);
    }

    /** @param \Closure(array<string, mixed>, array<string, mixed>): void $break of the playbook, or of the weight in it */
    #[DataProvider('unheld')]
    public function testTheGuardRefuses(\Closure $break, string $path, string $said): void
    {
        $campaigns = [ShortCampaign::gaining()];
        $playbook = ShortCampaign::playbook($campaigns);
        $rank = array_search(explode(' ', self::RIVER), array_column($playbook['plays'], 'cards'), true);
        self::assertIsInt($rank);
        $break($playbook, $playbook['plays'][$rank]['matchups'][0]['first']);
        $playbook['fingerprint'] = DeckPlaybook::fingerprint($playbook);
        $violations = iterator_to_array(PlaybookGuard::violations($playbook, self::library($campaigns)));

        self::assertSame([\sprintf($path, $rank)], array_keys($violations));
        self::assertStringContainsString($said, implode($violations));
    }

    /** @return iterable<string, array{\Closure, string, string}> */
    public static function unheld(): iterable
    {
        $at = '$.plays[%d].matchups[0].first.value';
        yield 'another version' => [static function (array &$book, array &$weight): void {
            $book['format'] = '2.0';
        }, '$.format', 'pas celui de ce qu\'il porte'];
        yield 'seven sums' => [static function (array &$book, array &$weight): void {
            unset($weight['gigsGained']);
        }, $at, 'il manque gigsGained'];
        yield 'sums that do not give the value back' => [static function (array &$book, array &$weight): void {
            ++$weight['cardsGained']['total'];
        }, $at, 'ne redonne pas sa value'];
    }

    /** Both schemas refuse it (`GainsExampleTest`), and no text the derivation writes has a word of it. */
    public function testTheLabelIsInNoFileWritten(): void
    {
        $campaigns = [ShortCampaign::gaining(), ShortCampaign::gaining(seed: 13)];
        $library = self::library($campaigns);
        $texts = [PlayLibrary::text($library), PlayIndex::text(PlayIndex::of($library))];
        foreach ([ShortCampaign::STUDIED, 'hanako_control_bbg', 'ola_rrg'] as $list) {
            $texts[] = DeckPlaybook::text(ShortCampaign::derive($campaigns, $library, $list));
        }
        self::assertStringContainsString('"rivalPowerGained"', $texts[2]);
        $root = \dirname(__DIR__, 4).'/';
        foreach ([
            ...glob($root.'src/Plugin/CyberpunkTCG/Resources/Decks/*.playbook.json') ?: [],
            ...glob($root.'src/Plugin/CyberpunkTCG/Resources/Plays/*.json') ?: [],
        ] as $file) {
            $texts[] = (string) file_get_contents($file);
        }
        self::assertGreaterThan(15, \count($texts));
        foreach ($texts as $text) {
            self::assertDoesNotMatchRegularExpression('/"(label|brings|costs|says)"|gagne d|perd d|laisse l|retire d/', $text);
        }
    }

    /** ADR 0966: the readings for a person, and nothing that plays. */
    public function testOnlyTheThreeReadingsAskForTheLabel(): void
    {
        $source = \dirname(__DIR__, 4).'/src/';
        $readers = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS)) as $file) {
            \assert($file instanceof \SplFileInfo);
            if ('php' === $file->getExtension() && str_contains((string) file_get_contents($file->getPathname()), 'ChainLabel::')) {
                $readers[] = $file->getFilename();
            }
        }
        sort($readers);

        self::assertSame(['BookTable.php', 'CyberpunkPlaybook.php', 'LabelTable.php'], $readers);
    }

    public function testAnEmptyLabelIsNotAMissingOne(): void
    {
        $points = self::json('document/playbook/playbook-example.json')['points'];
        $zeros = array_fill_keys(SynthesisGains::keys(), ['total' => 0, 'inWins' => 0]);

        self::assertSame(['brings' => [], 'costs' => []], ChainLabel::of($zeros, $points));
        self::assertNull(ChainLabel::of(['answer' => 'unwritten'], $points));
        self::assertSame('rien', ChainLabel::text([]));
    }

    /** `cyberpunk:playbook:show`: in the order of the library, with what is not labelled counted, and never unplayed ones. */
    public function testTheTablesOfAListSayIt(): void
    {
        $unplayed = static function (array $synthesis): array {
            foreach ($synthesis['opponents'][0]['first']['combos']['deck']['chains']['suites'] as &$row) {
                if (explode(' ', self::RIPPER) === $row['cards']) {
                    $none = ['total' => 0, 'inWins' => 0];
                    $row = ['games' => 0, 'wins' => 0, 'value' => $none, 'named' => true]
                        + array_fill_keys(SynthesisGains::keys(), $none) + $row;
                }
            }

            return $synthesis;
        };
        $of = static function (SimulationCampaign ...$given): array {
            $campaigns = array_values($given);
            $table = BookTable::of(ShortCampaign::playbook($campaigns), PlayLibrary::text(self::library($campaigns)));

            return $table->labels('bbg', 'first');
        };

        $whole = $of(ShortCampaign::gaining($unplayed));
        self::assertSame(0, $whole['without']);
        self::assertStringNotContainsString('sketchy-ripper', implode(array_column($whole['labels'], 'play')));
        $said = array_column($whole['labels'], null, 'play');
        self::assertSame([
            'play' => str_replace(' ', ' → ', self::RIVER).' (1>0:equipped)',
            'value' => 38,
            'brings' => 'gagne des cartes (30), gagne de la Power (20), retire des €$ à l\'adversaire (15), '
                .'gagne des Gigs (15), retire des Gigs à l\'adversaire (5)',
            'costs' => 'laisse l\'adversaire gagner des cartes (35), laisse l\'adversaire gagner de la Power (12)',
        ], $said[str_replace(' ', ' → ', self::RIVER).' (1>0:equipped)']);

        $mixed = $of(ShortCampaign::gaining(), ShortCampaign::played(seed: 13));
        self::assertCount(1, $mixed['labels']);
        self::assertSame(5, $mixed['without']);
        self::assertSame([], $of(ShortCampaign::played())['labels']);
    }

    /** `document/playbook/book.md`: a section more when a weight has its sums, not a byte otherwise. */
    public function testThePageOfTheBookSaysItWhenAWeightHasItsSums(): void
    {
        $page = static function (SimulationCampaign ...$given): string {
            $campaigns = array_values($given);
            $library = self::library($campaigns);

            return (new BookPage($library, [ShortCampaign::derive($campaigns, $library)], PlayIndex::of($library)))->page();
        };
        $labelled = $page(ShortCampaign::gaining(), ShortCampaign::played(seed: 13));

        self::assertStringContainsString('<a id="etiquettes"></a>', $labelled);
        self::assertStringContainsString('| `yyr_river` | `river-ward-detective-on-the-hunt` → `zetatech-faceplate` '
            .'| `1>0:equipped` | `bbg` | premier | gagne des cartes (30), gagne de la Power (20),', $labelled);
        self::assertStringContainsString('gagner de la Power (12) | 2 | 38 |', $labelled);
        self::assertStringNotContainsString('etiquette', $page(ShortCampaign::played(), ShortCampaign::played(seed: 13)));
        $playbook = ShortCampaign::playbook([ShortCampaign::gaining(), ShortCampaign::played(seed: 13)]);
        self::assertSame(1, LabelTable::count([$playbook])['labelled']);
    }

    /**
     * @param array<string, mixed> $playbook
     *
     * @return array<string, mixed>
     */
    private static function weight(array $playbook, string $cards, string $signature): array
    {
        return ShortCampaign::answer($playbook, 'plays', $cards, $signature, 'first', '1>0:equipped')
            ?? self::fail('The playbook has not this play.');
    }

    /**
     * @param list<SimulationCampaign> $campaigns
     *
     * @return Library
     */
    private static function library(array $campaigns): array
    {
        return (new PlayLibrary())->of($campaigns, DiscardedPlays::none());
    }

    /**
     * @param array<string, mixed> $playbook
     *
     * @return list<array<string, mixed>>
     */
    private static function faults(array $playbook): array
    {
        return (new CyberpunkJsonSchemaValidator())->validate($playbook, self::json('Resources/Schema/Playbook.schema.json'));
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents(self::PLUGIN.$file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
