<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Request;

use App\Core\Rule\Import\ParsedRule;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Service\RuleImport\CyberpunkRulebookParser;
use PHPUnit\Framework\TestCase;

/**
 * Each request and each answer cites a rule that exists, read in the rulebook by the plugin's own parser, and the
 * rule says the choice it is cited for (cyberpunk E8/1.2).
 */
final class RequestVocabularyTest extends TestCase
{
    private const string RULEBOOK
        = __DIR__ . '/../../../../../src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md';

    /** The words the rule must print for the value to be cited by it. */
    private const array WORDS = [
        'first_or_second' => 'whether they will go first or second',
        'mulligan' => 'opportunity to mulligan your opening hand',
        'go_first' => 'go first',
        'go_second' => 'or second',
        'keep_hand' => 'whether or not they will mulligan',
        'use_mulligan' => 'you may use your mulligan',
    ];

    /** @var array<string, string>|null */
    private ?array $rules = null;

    public function test_each_request_cites_a_rule_that_prints_its_choice(): void
    {
        foreach (RequestKind::cases() as $kind) {
            self::assertStringContainsString(self::WORDS[$kind->value], $this->text($kind->rule()), $kind->value);
        }
    }

    public function test_each_answer_cites_a_rule_that_prints_it(): void
    {
        foreach (ActionKind::cases() as $kind) {
            self::assertStringContainsString(self::WORDS[$kind->value], $this->text($kind->rule()), $kind->value);
        }
    }

    public function test_every_request_belongs_to_the_pre_game_setup(): void
    {
        foreach (RequestKind::cases() as $kind) {
            self::assertStringStartsWith('7.', $kind->rule(), '7.4: the pre-game setup is 7.5 → 7.9');
        }
    }

    public function test_each_request_has_two_answers_and_each_answer_one_request(): void
    {
        self::assertSame([ActionKind::GoFirst, ActionKind::GoSecond], RequestKind::FirstOrSecond->answers());
        self::assertSame([ActionKind::KeepHand, ActionKind::UseMulligan], RequestKind::Mulligan->answers());
        $answered = array_merge(...array_map(
            static fn (RequestKind $kind): array => $kind->answers(),
            RequestKind::cases(),
        ));
        self::assertSame(ActionKind::cases(), $answered);
    }

    public function test_no_answer_is_named_pass(): void
    {
        $neutral = '/\b(pass|passer|ok|skip|next|suivant|none|rien)\b/i';
        foreach (ActionKind::cases() as $kind) {
            self::assertDoesNotMatchRegularExpression($neutral, str_replace('_', ' ', $kind->value), $kind->value);
            self::assertDoesNotMatchRegularExpression($neutral, $kind->label(), $kind->value);
        }
    }

    public function test_the_labels_are_those_of_the_design_target(): void
    {
        self::assertSame('Premier ou second', RequestKind::FirstOrSecond->label());
        self::assertSame('Mulligan ou garder', RequestKind::Mulligan->label());
    }

    private function text(string $rule): string
    {
        if (null === $this->rules) {
            $contents = file_get_contents(self::RULEBOOK);
            self::assertIsString($contents);
            $parsed = (new CyberpunkRulebookParser())->parse($contents)->rules;
            $this->rules = array_combine(
                array_map(static fn (ParsedRule $one): string => $one->ruleIndex, $parsed),
                array_map(static fn (ParsedRule $one): string => $one->text, $parsed),
            );
        }
        self::assertArrayHasKey($rule, $this->rules, sprintf('Rule %s is not in the rulebook.', $rule));

        return $this->rules[$rule];
    }
}
