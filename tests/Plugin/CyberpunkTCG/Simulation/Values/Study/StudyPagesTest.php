<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation\Values\Study;

use App\Plugin\CyberpunkTCG\Simulation\Values\CyberpunkValuesReading;
use App\Plugin\CyberpunkTCG\Simulation\Values\DeclaredValues;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\DeckCurvesPage;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\Markdown;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\StudyCampaign;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\StudyCampaigns;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\StudyCurves;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\StudyOverview;
use PHPUnit\Framework\TestCase;

/**
 * Cyberpunk E16/5.2 — the pages of the study, written from a synthesis the engine really gave, and the tracked ones
 * held to the first study without a database.
 */
final class StudyPagesTest extends TestCase
{
    private const string ROOT = __DIR__.'/../../../../../../';

    private const string PLAYED = 'native/cyberpunk/tests/campaign-values-vector.json';

    private const string COUNTED = 'native/cyberpunk/tests/campaign-vector.json';

    private const string STUDY = 'src/Plugin/CyberpunkTCG/document/study/';

    /** The numbers of turn 5 are those `document/values/README.md#exemple` works out. */
    public function test_a_page_holds_every_level_and_each_point_with_its_sample(): void
    {
        $page = DeckCurvesPage::of('yyr', self::reading());

        self::assertStringContainsString(
            '| 5 | 34 | 3 | **114,7 ± 35,2 (24,3)** | 93,0 ± 9,0 (6,2) | 136,4 ± 25,7 (17,8) | 100,0 ± 71,5 (49,4) |',
            $page,
        );
        self::assertSame(1 + 2 + 3 + 4, substr_count($page, '| Tour | Parties | Graines |'));
    }

    public function test_the_overview_shows_the_reference_of_power_and_labels_nobody(): void
    {
        $campaign = StudyCampaign::of('yyr', 11, self::synthesis(self::PLAYED));
        $curves = new StudyCurves(['yyr' => self::reading(), 'yyr_river' => self::reading()]);
        $page = (new StudyOverview($curves, ['yyr' => $campaign, 'yyr_river' => $campaign]))->page();

        foreach (['agregee', 'parties', 'nommees', 'power', 'regle', 'empreintes'] as $anchor) {
            self::assertStringContainsString('<a id="'.$anchor.'"></a>', $page);
        }
        self::assertStringContainsString('0 %, par décision', $page);
        self::assertStringContainsString('**Aucune étiquette n\'est posée**', $page);
        self::assertStringContainsString('parties : 72.', $page);
    }

    /** A synthesis that never counted its values, given some: once they are off, its counts are what they were. */
    public function test_the_second_fingerprint_forgets_the_values_and_the_format(): void
    {
        $counted = self::synthesis(self::COUNTED);
        $valued = $counted;
        foreach (array_keys($valued['opponents']) as $rank) {
            $valued['opponents'][$rank]['values'] = [['games' => $rank]];
        }
        $before = $counted;
        $before['format'] = '1.0';
        $campaign = StudyCampaign::of('yyr', 11, $valued);

        self::assertSame(hash('sha256', json_encode($before, \JSON_THROW_ON_ERROR)), $campaign->countsFingerprint);
        self::assertSame(hash('sha256', json_encode($valued, \JSON_THROW_ON_ERROR)), $campaign->fingerprint);
    }

    public function test_the_nine_configurations_are_those_of_the_first_study_plus_the_values(): void
    {
        $configurations = StudyCampaigns::configurations();

        self::assertCount(9, $configurations);
        foreach ($configurations as $deck => $configuration) {
            $first = self::json(self::STUDY.'campaigns/'.$deck.'.json');
            $first['synthesis'][] = 'values';
            self::assertSame($first, $configuration);
        }
    }

    /** What lets the tables of the first study stand: its nine campaigns of the same seed played the same games. */
    public function test_the_tracked_campaigns_are_the_games_of_the_first_study(): void
    {
        $first = (string) file_get_contents(self::ROOT.self::STUDY.'tables.md');
        $values = (string) file_get_contents(self::ROOT.self::STUDY.'values/tables.md');

        foreach (array_keys(StudyCampaigns::configurations()) as $deck) {
            $row = sprintf('/^\| `%s` \| %d \| 21600 \| `([0-9a-f]{64})` \|$/m', $deck, StudyCampaigns::SEED);
            self::assertSame(1, preg_match($row, $first, $of));
            self::assertMatchesRegularExpression(
                sprintf('/^\| `%s` \| 21600 \| `[0-9a-f]{64}` \| `%s` \|$/m', $deck, $of[1]),
                $values,
            );
        }
    }

    public function test_a_number_is_written_the_french_way_and_the_unknown_is_a_dash(): void
    {
        self::assertSame('−1 234,5', Markdown::number(-1234.54));
        self::assertSame('0,0', Markdown::number(-0.04));
        self::assertSame('+2,0', Markdown::signed(2.0));
        self::assertSame('0,0', Markdown::signed(0.04));
        self::assertSame('5,0 ± — (—)', Markdown::point(['mean' => 5.0, 'spread' => null, 'margin' => null]));
        self::assertSame('—', Markdown::mean(null));
    }

    /** @return array<string, mixed> */
    private static function reading(): array
    {
        $synthesis = self::synthesis(self::PLAYED);
        $read = (new CyberpunkValuesReading(new DeclaredValues()))->read($synthesis, [$synthesis]);
        self::assertNotNull($read);

        return $read;
    }

    /** @return array<string, mixed> */
    private static function synthesis(string $file): array
    {
        $vector = self::json($file);

        return $vector['synthesis'] ?? $vector;
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents(self::ROOT.$file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
