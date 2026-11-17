<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Coverage;

use App\Plugin\OnePieceCardGame\Game\Coverage\RuleQuestions;
use App\Plugin\OnePieceCardGame\Game\Coverage\SkipReport;
use App\Plugin\OnePieceCardGame\Game\Run\Tally;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 4.2 — the report of what games did not execute: the two causes never merge, a card all of whose effects met
 * were executed is not among the remainders, raw skips and distinct effects are both said, the questions of rule come
 * first, and a skip caused by a card in play names that card apart.
 */
final class SkipReportTest extends TestCase
{
    public function test_an_ast_gap_and_an_engine_gap_of_the_same_words_stay_two_entries(): void
    {
        $effect = new QueuedEffect(0, 's0-c12', 'OP09-089', 't0', 'on_play');
        $report = self::report([
            EffectOutcome::skipped($effect, EffectOutcome::CAUSE_AST, 'même manque'),
            EffectOutcome::skipped($effect, EffectOutcome::CAUSE_ENGINE, 'même manque'),
        ]);

        self::assertSame(['ast', 'moteur'], array_keys($report['byCause']));
        self::assertSame('ast', $report['byCause']['ast']['missing'][0]['cause']);
        self::assertSame('moteur', $report['byCause']['moteur']['missing'][0]['cause']);
        self::assertSame(1, $report['byCause']['ast']['raw']);
        self::assertSame(1, $report['byCause']['moteur']['raw']);
    }

    public function test_a_card_whose_effects_all_executed_is_not_a_remainder(): void
    {
        $whole = new QueuedEffect(0, 's0-c03', 'OP17-016', 't0', 'on_play');
        $skipped = new QueuedEffect(1, 's1-c05', 'OP17-089', 't1', 'on_play');
        $report = self::report([
            EffectOutcome::executed($whole),
            EffectOutcome::executed($whole),
            EffectOutcome::skipped($skipped, EffectOutcome::CAUSE_AST, 'source d\'un `reveal` après un `look_at`'),
            EffectOutcome::notActivated($whole, '8.3.1.4'),
        ]);

        self::assertSame(['OP17-089'], array_keys($report['cards']));
        self::assertSame(['OP17-016'], $report['cardsExecutedInFull']);
    }

    public function test_skips_are_said_raw_and_by_distinct_effect_and_the_questions_come_first(): void
    {
        $leader = new QueuedEffect(0, 's0-c00', 'OP17-058', 't0', 'when_attacking');
        $question = RuleQuestions::NAMED[0];
        $outcomes = array_fill(0, 5, EffectOutcome::skipped($leader, EffectOutcome::CAUSE_ENGINE, $question));
        $report = self::report($outcomes, ['s1-c00' => 'OP09-106']);

        $entry = $report['byCause']['moteur']['missing'][0];
        self::assertSame([5, 1, ['OP17-058']], [$entry['raw'], $entry['distinct'], $entry['cards']]);
        self::assertSame($question, $report['questions'][0]['missing']);
        self::assertSame(RuleQuestions::UNKNOWN_POWER, $report['questions'][1]['missing']);
        self::assertSame(['OP09-106'], $report['questions'][1]['cards']);
        self::assertSame([$entry], $report['singletons']);
    }

    public function test_an_interference_names_the_card_in_play_that_caused_it(): void
    {
        $effect = new QueuedEffect(0, 's0-c07', 'OP17-086', 't0', 'on_play');
        $report = self::report([EffectOutcome::skipped(
            $effect,
            EffectOutcome::CAUSE_AST,
            'effet en jeu dont la catégorie n\'est pas lue',
            'OP12-081 t1',
        )]);

        $entry = $report['byCause']['ast']['missing'][0];
        self::assertSame(['OP12-081'], $entry['causedBy']);
        self::assertSame(['OP17-086'], $entry['cards']);
    }

    public function test_the_report_says_what_it_cannot_see(): void
    {
        self::assertSame(SkipReport::BLIND, self::report([])['blind']);
        self::assertStringContainsString('FAUX', SkipReport::BLIND[0]);
    }

    /**
     * @param list<EffectOutcome>   $outcomes
     * @param array<string, string> $powers
     *
     * @return array<string, mixed>
     */
    private static function report(array $outcomes, array $powers = []): array
    {
        $tally = new Tally(effects: $outcomes, unknownPowers: $powers);

        return SkipReport::of([['decks' => ['a', 'b'], 'seed' => 1, 'tally' => $tally, 'end' => 'outcome']]);
    }
}
