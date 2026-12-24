<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Policy;

use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Policy\PolicyAnswer;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Tests\Plugin\CyberpunkTCG\Game\State\States;
use PHPUnit\Framework\TestCase;

/**
 * The behaviour `random` (cyberpunk E12/2.3): a legal action drawn from the seed and the state. Whole games of it, and
 * their equality with the Rust engine, are the vector's (`native/cyberpunk/tests/decide-vector.php`) and the harness's.
 */
final class RandomTest extends TestCase
{
    public function test_the_draw_is_a_function_of_the_seed_and_of_the_state(): void
    {
        $answers = [];
        foreach (range(0, 39) as $seed) {
            $state = self::seeded($seed);
            $answer = CpuBehaviour::Random->answer($state, self::mulligan());
            self::assertSame($answer->actionId, CpuBehaviour::Random->answer($state, self::mulligan())->actionId);
            self::assertSame('random_legal_action', $answer->decidedBy);
            self::assertTrue($answer->isDecision());
            $answers[$answer->actionId][] = $seed;
        }
        self::assertEqualsCanonicalizing(['keep_hand', 'use_mulligan'], array_keys($answers), 'both are drawn');

        $drawn = [];
        foreach (range(0, 39) as $draws) {
            $state = self::seeded(7)->withRandomDraws($draws);
            $drawn[CpuBehaviour::Random->answer($state, self::mulligan())->actionId] = true;
        }
        self::assertCount(2, $drawn, 'one seed, other states: other draws');
    }

    /** The key, written out: a change of its prefix, of the state's print or of the generator reddens here. */
    public function test_the_key_is_the_prefix_the_seed_and_the_print_of_the_state(): void
    {
        $state = self::seeded(7);
        $key = hash('sha256', 'random:7:' . hash('sha256', (string) json_encode($state->toArray())), true);
        $place = (new \Random\Randomizer(new \Random\Engine\Xoshiro256StarStar($key)))->getInt(0, 1);

        self::assertSame(
            self::mulligan()->actions[$place]->id,
            CpuBehaviour::Random->answer($state, self::mulligan())->actionId,
        );
    }

    public function test_an_offer_of_one_action_is_not_drawn(): void
    {
        $offer = new Offer(new PendingRequest(0, RequestKind::Mulligan), [new LegalAction(ActionKind::KeepHand)]);

        $answer = CpuBehaviour::Random->answer(self::seeded(7), $offer);

        self::assertSame(['keep_hand', PolicyAnswer::ONLY_LEGAL_ACTION], [$answer->actionId, $answer->decidedBy]);
        self::assertFalse($answer->isDecision());
    }

    public function test_a_game_without_a_seed_is_refused(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('draws from the seed of the game, and this game has none (ADR 0665)');

        CpuBehaviour::Random->answer(self::seeded(null), self::mulligan());
    }

    public function test_random_has_no_profile_of_policies(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('The behaviour `random` has no profile of policies');

        CpuBehaviour::Random->profile();
    }

    /** `baseline` answers what its profile answers: it is still handed the offer alone. */
    public function test_baseline_answers_by_its_profile_whatever_the_state(): void
    {
        foreach ([null, 7] as $seed) {
            $answer = CpuBehaviour::Baseline->answer(self::seeded($seed), self::mulligan());
            self::assertSame(['keep_hand', 'keep_hand'], [$answer->actionId, $answer->decidedBy]);
        }
    }

    private static function seeded(?int $seed): GameState
    {
        return GameState::fromArray(['seed' => $seed] + States::placed()->toArray());
    }

    private static function mulligan(): Offer
    {
        return new Offer(new PendingRequest(0, RequestKind::Mulligan), [
            new LegalAction(ActionKind::KeepHand),
            new LegalAction(ActionKind::UseMulligan),
        ]);
    }
}
