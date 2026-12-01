<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Policy;

use App\Plugin\OnePieceCardGame\Game\Policy\CpuAnswers;
use App\Plugin\OnePieceCardGame\Game\Policy\NotForNothing;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyChance;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyName;
use App\Plugin\OnePieceCardGame\Game\Policy\RandomLegalAction;
use App\Plugin\OnePieceCardGame\Game\Policy\RandomLegalKind;
use App\Plugin\OnePieceCardGame\Game\Policy\SeatPolicy;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use PHPUnit\Framework\TestCase;

/**
 * `random_legal` in its two draws (E5-9), its own chance, the closed vocabulary of the policy names, and the rule of
 * the CPU contract during a payment (ADR 0224) — on offers built by hand, no game needed.
 */
final class SeatPolicyTest extends TestCase
{
    public function test_both_draws_answer_an_identifier_of_the_offer_and_move_their_own_chance(): void
    {
        $offer = self::mainOffer();
        $ids = array_map(static fn (LegalAction $action): string => $action->id, $offer->actions);
        foreach ([new RandomLegalAction(), new RandomLegalKind()] as $policy) {
            $chance = new PolicyChance(7, 0);
            for ($i = 0; $i < 50; ++$i) {
                $answer = $policy->choose($offer, $chance);
                self::assertContains($answer->actionId, $ids);
                self::assertGreaterThan($chance->picks, $answer->chance->picks);
                $chance = $answer->chance;
            }
        }
    }

    public function test_the_same_seed_seat_and_counter_give_the_same_decisions(): void
    {
        foreach ([new RandomLegalAction(), new RandomLegalKind()] as $policy) {
            self::assertSame(self::draws($policy, 11, 1, 200), self::draws($policy, 11, 1, 200));
            self::assertNotSame(self::draws($policy, 11, 0, 200), self::draws($policy, 11, 1, 200));
        }
    }

    /** Uniform over WHAT: 60 `give_don` beside one end of the phase. */
    public function test_uniform_over_the_actions_is_not_uniform_over_the_kinds(): void
    {
        $byAction = array_count_values(self::kinds(new RandomLegalAction(), 2000));
        $byKind = array_count_values(self::kinds(new RandomLegalKind(), 2000));

        self::assertLessThan(100, $byAction['end_main_phase'] ?? 0);
        self::assertGreaterThan(800, $byKind['end_main_phase'] ?? 0);
        self::assertGreaterThan(800, $byKind['give_don'] ?? 0);
    }

    public function test_the_policy_names_are_a_closed_vocabulary_with_a_named_default(): void
    {
        self::assertSame(PolicyName::RandomLegalKind, PolicyName::fromOption('random_legal'));
        self::assertSame(PolicyName::RandomLegalAction, PolicyName::fromOption('random_legal:action'));
        self::assertSame(PolicyName::RandomLegalKind, PolicyName::fromOption('random_legal:kind'));
        self::assertSame(PolicyName::NotForNothing, PolicyName::fromOption('not_for_nothing:kind'));
        self::assertSame(PolicyName::NotForNothing, PolicyName::default(), 'ADR 0309: the Draft plays it by default');
        foreach (PolicyName::drawing() as $name) {
            self::assertSame($name, $name->policy()->name());
        }
        self::assertSame([PolicyName::Declared], array_values(array_filter(
            PolicyName::cases(),
            static fn (PolicyName $name): bool => !in_array($name, PolicyName::drawing(), true),
        )), 'one-piece E5/5.4: `declared` alone is built from its declaration, not by name');
        try {
            PolicyName::fromOption('declared');
            self::fail('No option names the declared policy (ADR 0495).');
        } catch (\InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }
        $this->expectException(\InvalidArgumentException::class);
        PolicyName::fromOption('best_score');
    }

    /**
     * ADR 0309, ADR 0065 — `not_for_nothing:kind` never chooses an action the offer says idle, although the rule offers
     * it: an `[Activate: Main]` whose head « si » is false beside the end of the phase; then « Appliquer cet effet »
     * of a cost asked for nothing, beside its refusal. An offer of idle actions only is drawn whole.
     */
    public function test_not_for_nothing_never_activates_nor_pays_for_nothing(): void
    {
        $main = new Offer(new PendingRequest(0, RequestKind::Main), [
            new LegalAction(ActionKind::ActivateEffect, ['s0-c00'], 0, true),
            new LegalAction(ActionKind::ActivateEffect, ['s0-c05'], 1),
            new LegalAction(ActionKind::EndMainPhase),
        ]);
        $choice = new Offer(new PendingRequest(0, RequestKind::Choice, ['s0-c05']), [
            new LegalAction(ActionKind::ApplyEffect, [], null, true),
            new LegalAction(ActionKind::DeclineEffect),
        ]);
        $policy = new NotForNothing();
        self::assertSame(PolicyName::NotForNothing, $policy->name());
        foreach ([$main, $choice] as $offer) {
            $drawn = array_unique(self::answers($policy, $offer, 300));
            sort($drawn);
            $purposeful = array_map(static fn (LegalAction $action): string => $action->id, array_filter(
                $offer->actions,
                static fn (LegalAction $action): bool => !$action->idle,
            ));
            sort($purposeful);
            self::assertSame($purposeful, $drawn, 'every other action drawn, never the idle one');
        }
        $idleOnly = new Offer(new PendingRequest(0, RequestKind::Choice, ['s0-c05']), [
            new LegalAction(ActionKind::ApplyEffect, [], null, true),
        ]);
        self::assertSame(['apply_effect'], array_unique(self::answers($policy, $idleOnly, 5)));
    }

    /** @return list<string> */
    private static function answers(SeatPolicy $policy, Offer $offer, int $count): array
    {
        $chance = new PolicyChance(3, 0);
        $answers = [];
        for ($i = 0; $i < $count; ++$i) {
            $answer = $policy->choose($offer, $chance);
            $answers[] = $answer->actionId;
            $chance = $answer->chance;
        }

        return $answers;
    }

    /** ADR 0224: a CPU answers `pay_cost` or declines, never a gesture of the buffer. */
    public function test_a_cpu_seat_is_never_offered_a_gesture_of_the_buffer(): void
    {
        $pay = new Offer(new PendingRequest(0, RequestKind::Pay, ['s0-c12'], 3), [
            new LegalAction(ActionKind::EngageDon, ['s0-d01']),
            new LegalAction(ActionKind::EngageDon, ['s0-d02']),
            new LegalAction(ActionKind::DisengageDon, ['s0-d03']),
            new LegalAction(ActionKind::PayCost),
            new LegalAction(ActionKind::DeclinePlay, ['s0-c12']),
        ]);
        $cpu = CpuAnswers::of($pay);

        self::assertNotNull($cpu);
        self::assertSame(['decline_play:s0-c12', 'pay_cost'], array_map(
            static fn (LegalAction $action): string => $action->id,
            $cpu->actions,
        ));
        self::assertSame($pay->request, $cpu->request);
        $onlyGestures = new Offer($pay->request, [new LegalAction(ActionKind::EngageDon, ['s0-d01'])]);
        self::assertNull(CpuAnswers::of($onlyGestures));
        $main = self::mainOffer();
        self::assertSame($main->actions, CpuAnswers::of($main)?->actions);
    }

    /** E5-9, ADR 0065: the policy reads neither the state nor the rules — no class of them is named in `Policy/`. */
    public function test_no_rule_and_no_state_is_named_by_a_policy(): void
    {
        $forbidden = '/^App\\\\Plugin\\\\OnePieceCardGame\\\\Game\\\\(Setup|Turn|Play|GiveDon|Move|Procedure|State|Fact'
            . '|Card|Run|Console|Chance|Referee|LiveGame|DraftRules|PaymentBuffer)\b/';
        $directory = dirname(__DIR__, 5) . '/src/Plugin/OnePieceCardGame/Game/Policy';
        $files = glob($directory . '/*.php') ?: [];
        self::assertNotEmpty($files);
        $offenders = [];
        foreach ($files as $file) {
            foreach (\PhpToken::tokenize((string) file_get_contents($file)) as $token) {
                if ($token->is([T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED])
                    && preg_match($forbidden, ltrim($token->text, '\\'))) {
                    $offenders[] = basename($file) . ': ' . $token->text;
                }
            }
        }

        self::assertSame([], $offenders);
    }

    private static function mainOffer(): Offer
    {
        $actions = [new LegalAction(ActionKind::EndMainPhase)];
        foreach (['s0-c00', 's0-c07', 's0-c12', 's0-c20', 's0-c33', 's0-c41'] as $receiver) {
            for ($n = 1; $n <= 10; ++$n) {
                $actions[] = new LegalAction(ActionKind::GiveDon, [$receiver], $n);
            }
        }

        return new Offer(new PendingRequest(0, RequestKind::Main), $actions);
    }

    /** @return list<string> */
    private static function draws(SeatPolicy $policy, int $seed, int $seat, int $count): array
    {
        $chance = new PolicyChance($seed, $seat);
        $ids = [];
        for ($i = 0; $i < $count; ++$i) {
            $answer = $policy->choose(self::mainOffer(), $chance);
            $ids[] = $answer->actionId;
            $chance = $answer->chance;
        }

        return $ids;
    }

    /** @return list<string> */
    private static function kinds(SeatPolicy $policy, int $count): array
    {
        return array_map(
            static fn (string $id): string => explode(':', explode('=', $id)[0])[0],
            self::draws($policy, 3, 0, $count),
        );
    }
}
