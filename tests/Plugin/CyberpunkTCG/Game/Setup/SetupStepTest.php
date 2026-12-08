<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Setup;

use App\Core\Rule\Import\ParsedRule;
use App\Plugin\CyberpunkTCG\Game\Setup\SetupStep;
use App\Plugin\CyberpunkTCG\Service\RuleImport\CyberpunkRulebookParser;
use PHPUnit\Framework\TestCase;

/** Each imposed step cites numbered rules that exist and print what the step does (cyberpunk E8/2.3). */
final class SetupStepTest extends TestCase
{
    private const string RULEBOOK
        = __DIR__ . '/../../../../../src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md';

    /** For each rule cited, the words it must print. */
    private const array WORDS = [
        '7.5.1' => 'randomly choose a player',
        '7.6.1' => 'You may shuffle',
        '7.7.1' => 'Shuffle and randomize your 3 Legend cards',
        '7.7.4' => 'spends their 2 left-most Legends',
        '7.9.1' => 'Draw 6 cards from the top of your deck',
        '7.9.3.2' => 'Return your full opening hand to your deck, then shuffle',
        '7.9.3.3' => 'Draw 6 cards',
        '8.2.1' => 'begin your turn after both players have completed Pre-Game Setup',
    ];

    public function test_each_step_cites_rules_that_print_what_it_does(): void
    {
        $contents = file_get_contents(self::RULEBOOK);
        self::assertIsString($contents);
        $parsed = (new CyberpunkRulebookParser())->parse($contents)->rules;
        $rules = array_combine(
            array_map(static fn (ParsedRule $one): string => $one->ruleIndex, $parsed),
            array_map(static fn (ParsedRule $one): string => $one->text, $parsed),
        );
        $cited = [];
        foreach (SetupStep::cases() as $step) {
            foreach ($step->rules() as $rule) {
                self::assertArrayHasKey($rule, $rules, $step->value);
                self::assertStringContainsString(self::WORDS[$rule], $rules[$rule], $step->value . ' ' . $rule);
                $cited[] = $rule;
            }
        }
        self::assertSame(array_keys(self::WORDS), $cited);
    }
}
