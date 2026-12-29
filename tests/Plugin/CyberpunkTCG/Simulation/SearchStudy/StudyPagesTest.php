<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation\SearchStudy;

use App\Plugin\CyberpunkTCG\Simulation\SearchStudy\StudyCampaign;
use App\Plugin\CyberpunkTCG\Simulation\SearchStudy\StudyListPage;
use App\Plugin\CyberpunkTCG\Simulation\SearchStudy\StudyOverview;
use App\Plugin\CyberpunkTCG\Simulation\SearchStudy\StudyPlan;
use App\Plugin\CyberpunkTCG\Simulation\SearchStudy\StudyScenario;
use PHPUnit\Framework\TestCase;

/**
 * What the tables of the study of the search print of a synthesis written by hand (cyberpunk E15/5.1): sums over the
 * opponents, positions and turns, and three ways of not having a number that are not a zero.
 */
final class StudyPagesTest extends TestCase
{
    public function test_the_rates_are_added_over_the_opponents_and_a_missing_scenario_is_a_hole(): void
    {
        $page = $this->overview(1)->page();

        self::assertStringContainsString('| `yyr` | premier | 50,0 % (4 / 8 ; nulles : 1) | — | — |', $page);
        self::assertStringContainsString('| `bbg` | premier | 25,0 % (1 / 4) | — | — |', $page);
        self::assertStringContainsString('| `yyr` | second | — | — | — |', $page);
        self::assertStringContainsString('Étude incomplète : 8 parties jouées sur 12, en 1 campagne(s)', $page);
    }

    public function test_a_choice_is_added_over_the_turns_beside_what_the_search_estimated(): void
    {
        $page = $this->listPage();

        // Two opponents, two turns: 1 of 2 each time. Estimates in ten-thousandths, over their own decisions.
        self::assertStringContainsString('| `attack` | 50,0 % (4 / 8) | — | — | 60,0 % / 40,0 % (4, 2) | — |', $page);
        self::assertStringContainsString('| `attack` | `yorinobu` | 50,0 % (4 / 8) | — | — | 60,0 % / 40,0 %', $page);
        self::assertStringContainsString('| `viktor` | `mcts` contre `mcts` | 70,0 % / 30,0 % (2) | — |', $page);
    }

    public function test_a_combo_the_limit_may_have_cut_is_not_said_unplayed(): void
    {
        $page = $this->listPage(baseline: true);

        self::assertStringContainsString('| `bbg` | premier | a → b (2 posée sur 1) | 3 / 4 · +2,0 | non écrite | — |', $page);
        self::assertStringContainsString('| `bbg` | premier | a → b → c (2 posée sur 1, 2 joue 3) | 1 / 4 · −4,0 | 0 / 4 | — |', $page);
    }

    /** Cyberpunk E17/2.8 — a study begun before the chains holds campaigns of two definitions. */
    public function test_a_chain_is_not_said_unplayed_in_a_campaign_that_counted_combos(): void
    {
        $former = self::synthesis();
        foreach ($former['opponents'] as &$opponent) {
            foreach (['first', 'second'] as $position) {
                $opponent[$position]['combos']['deck'] = ['graph' => ['suites' => [], 'others' => []]];
            }
        }
        unset($opponent);
        $page = (new StudyListPage('yyr', ['bbg', 'yyr'], [
            StudyScenario::SearchAgainstSearch->value => StudyCampaign::of(self::synthesis()),
            StudyScenario::BaselineAgainstSearch->value => StudyCampaign::of($former),
        ]))->page();

        self::assertStringContainsString('| a → b (2 posée sur 1) | 3 / 4 · +2,0 | non comptée | — |', $page);
    }

    private function overview(int $gamesPerPair): StudyOverview
    {
        $plan = StudyPlan::of([
            'searchStudy' => ['gamesPerPair' => $gamesPerPair],
            'search' => ['campaignPlayouts' => 200, 'exploration' => \M_SQRT2],
        ], ['yyr', 'hanako_control_bbg']);

        return new StudyOverview(
            $plan,
            ['bbg' => ['hanako_control_bbg'], 'yyr' => ['yyr']],
            ['yyr' => [StudyScenario::SearchAgainstSearch->value => StudyCampaign::of(self::synthesis())]],
        );
    }

    private function listPage(bool $baseline = false): string
    {
        $campaigns = [StudyScenario::SearchAgainstSearch->value => StudyCampaign::of(self::synthesis())];
        if ($baseline) {
            $unwritten = self::synthesis();
            foreach ($unwritten['opponents'] as &$opponent) {
                $opponent['first']['search']['deck'] = null;
                $opponent['first']['combos']['deck']['chains'] = [
                    'suites' => [],
                    'others' => [['length' => 2, 'distinct' => 7], ['length' => 3, 'distinct' => 0]],
                ];
            }
            unset($opponent);
            $campaigns[StudyScenario::BaselineAgainstSearch->value] = StudyCampaign::of($unwritten);
        }

        return (new StudyListPage('yyr', ['bbg', 'yyr'], $campaigns))->page();
    }

    /** @return array<string, mixed> */
    private static function synthesis(): array
    {
        $none = ['decisions' => 0, 'estimates' => 0];
        $equipped = ['from' => 1, 'to' => 0, 'form' => 'equipped'];
        $played = ['from' => 1, 'to' => 2, 'form' => 'played'];
        $card = ['card' => 'yorinobu', 'offered' => 2, 'chosen' => 1];
        $turn = ['kinds' => [['kind' => 'attack', 'offered' => 2, 'chosen' => 1, 'cards' => [$card]]]];
        $first = [
            'games' => 4,
            'wins' => 1,
            'draws' => 0,
            'actions' => [$turn, $turn],
            'search' => ['deck' => [
                'choices' => [[
                    'kind' => 'attack',
                    'card' => 'yorinobu',
                    'chosen' => ['decisions' => 2, 'estimates' => 12000],
                    'rejected' => ['decisions' => 1, 'estimates' => 4000],
                ]],
                'optionalEffects' => [[
                    'card' => 'viktor',
                    'applied' => [
                        'chosen' => ['decisions' => 1, 'estimates' => 7000],
                        'rejected' => ['decisions' => 1, 'estimates' => 3000],
                    ],
                    'declined' => ['chosen' => $none, 'rejected' => $none],
                ]],
            ]],
            'combos' => ['deck' => ['chains' => [
                'suites' => [
                    ['cards' => ['a', 'b'], 'links' => [$equipped], 'games' => 3, 'value' => ['total' => 6]],
                    ['cards' => ['a', 'b', 'c'], 'links' => [$equipped, $played], 'games' => 1, 'value' => ['total' => -4]],
                ],
                'others' => [],
            ]]],
        ];
        $second = [
            'games' => 0,
            'wins' => 0,
            'draws' => 0,
            'actions' => [],
            'search' => ['deck' => ['choices' => [], 'optionalEffects' => []]],
            'combos' => ['deck' => ['chains' => ['suites' => [], 'others' => []]]],
        ];

        return ['games' => 8, 'opponents' => [
            ['signature' => 'bbg', 'first' => $first, 'second' => $second],
            ['signature' => 'yyr', 'first' => ['wins' => 3, 'draws' => 1] + $first, 'second' => $second],
        ]];
    }
}
