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
 * rule says the choice it is cited for (cyberpunk E8/1.2; the turn's by E8/1.5; the effects' by E8/1.8).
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
        'roll_in' => 'Choose a Gig from your fixer area',
        'main_phase' => 'you may take valid Main phase actions in any order',
        'react' => 'the defending player has an opportunity to react',
        'steal' => 'select all the Gigs the actor steals',
        'roll_gig' => 'Choose a Gig from your fixer area',
        'sell_for_turn' => 'Sell for Turn',
        'call_legend' => 'Call a Legend as an action during your main phase',
        'play_unit' => 'To play a Unit',
        'play_gear' => 'To play a Gear',
        'play_program' => 'To play a Program',
        'play_legend' => 'play a Legend from the Legends area to the field',
        'attack' => 'you must declare the attack',
        'pass_turn' => 'pass your turn',
        'react_call_legend' => 'Call a Legend as a reaction',
        'end_react_step' => 'choose to end the React Step',
        'steal_gig' => 'choose the Gigs one at a time',
        'activate' => 'as an action during your Main Phase',
        'go_solo' => "Pay this Legend's cost to play it as a ready Unit",
        'block' => 'You may activate the {BLOCKER} effect on a ready Unit as a reaction',
        'react_play_program' => 'you may play that Program as a reaction',
        'react_activate' => 'You may activate any effects with the {QUICK} keyword as a reaction',
        'optional_effect' => 'you may choose not to resolve that part of the effect',
        'apply_effect' => 'you may choose not to resolve that part of the effect',
        'decline_effect' => 'you may choose not to resolve that part of the effect',
        'choose_targets' => 'you must choose that number of targets',
        'choose_no_target' => 'you can choose none or 0',
        'choose_option' => 'or otherwise make a choice',
        'choose_number' => 'must choose a non-negative whole number',
        'order_effects' => 'you may resolve them in any order',
        'resolve_effect' => 'you may resolve them in any order',
        'order_replacements' => 'chooses which one to apply',
        'apply_replacement' => 'chooses which one to apply',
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

    public function test_the_requests_of_the_setup_belong_to_it_the_effects_to_theirs_and_the_others_to_the_turn(): void
    {
        foreach (RequestKind::cases() as $kind) {
            if ($kind->isSetup()) {
                self::assertStringStartsWith('7.', $kind->rule(), '7.4: the pre-game setup is 7.5 → 7.9');
            } elseif ($kind->isEffect()) {
                self::assertMatchesRegularExpression('/^(2|10)\./', $kind->rule(), 'the golden rules, the effects');
            } else {
                self::assertMatchesRegularExpression('/^(8|9|11)\./', $kind->rule(), 'the turn: 8, 9 and 11');
            }
        }
        self::assertSame(
            [RequestKind::FirstOrSecond, RequestKind::Mulligan],
            array_values(array_filter(RequestKind::cases(), static fn (RequestKind $kind): bool => $kind->isSetup())),
        );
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

    /**
     * One exception, the rule's own word: 8.9 lets the turn player « pass your turn », and that gesture is `pass_turn`
     * (E8/1.5) — the rule that founds it must print it.
     */
    public function test_no_answer_is_named_pass(): void
    {
        $neutral = '/\b(pass|passer|ok|skip|next|suivant|none|rien)\b/i';
        foreach (ActionKind::cases() as $kind) {
            if (ActionKind::PassTurn === $kind) {
                self::assertStringContainsString('pass your turn', $this->text($kind->rule()));
                continue;
            }
            self::assertDoesNotMatchRegularExpression($neutral, str_replace('_', ' ', $kind->value), $kind->value);
            self::assertDoesNotMatchRegularExpression($neutral, $kind->label(), $kind->value);
        }
    }

    public function test_the_labels_are_those_of_the_design_target(): void
    {
        self::assertSame('Premier ou second', RequestKind::FirstOrSecond->label());
        self::assertSame('Mulligan ou garder', RequestKind::Mulligan->label());
        self::assertSame('React Step', RequestKind::React->label());
        self::assertSame('Clore le React Step', ActionKind::EndReactStep->label());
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
