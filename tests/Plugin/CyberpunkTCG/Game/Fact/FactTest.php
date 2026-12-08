<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Fact;

use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Fact\FactApplier;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Tests\Plugin\CyberpunkTCG\Game\State\States;
use PHPUnit\Framework\TestCase;

/**
 * What an accepted answer leaves, and the facts since the origin, serialise and re-read strictly; the log replays
 * through an applier (cyberpunk E8/1.2). The applier here is a test's — the setup's is fiche 2.3.
 */
final class FactTest extends TestCase
{
    public function test_a_fact_carries_seat_kind_option_and_action_identifier(): void
    {
        $fact = new Fact(1, RequestKind::FirstOrSecond, new LegalAction(ActionKind::GoSecond));

        self::assertSame(
            [
                'seat' => 1,
                'kind' => 'first_or_second',
                'option' => 'go_second',
                'designates' => [],
                'actionId' => 'go_second',
            ],
            $fact->toArray(),
        );
        self::assertSame('7.5.2', $fact->rule());
    }

    public function test_a_fact_reads_back_identical_through_json(): void
    {
        $fact = new Fact(0, RequestKind::Mulligan, new LegalAction(ActionKind::UseMulligan));

        self::assertEquals($fact, Fact::fromArray($this->decode(json_encode($fact->toArray(), JSON_THROW_ON_ERROR))));
    }

    public function test_an_identifier_its_option_does_not_make_is_refused(): void
    {
        $data = (new Fact(0, RequestKind::Mulligan, new LegalAction(ActionKind::KeepHand)))->toArray();
        $data['actionId'] = 'use_mulligan';

        $this->expectException(\InvalidArgumentException::class);
        Fact::fromArray($data);
    }

    public function test_an_option_that_does_not_answer_the_request_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Fact(0, RequestKind::Mulligan, new LegalAction(ActionKind::GoFirst));
    }

    public function test_an_unknown_key_is_refused(): void
    {
        $data = (new Fact(0, RequestKind::Mulligan, new LegalAction(ActionKind::KeepHand)))->toArray();
        $data['decidedBy'] = 'keep_hand';

        $this->expectException(\InvalidArgumentException::class);
        Fact::fromArray($data);
    }

    public function test_the_log_reads_back_identical_and_replays_in_order(): void
    {
        $origin = States::placed(7)->withRequest(new PendingRequest(1, RequestKind::FirstOrSecond));
        $log = (new FactLog($origin))
            ->append(new Fact(1, RequestKind::FirstOrSecond, new LegalAction(ActionKind::GoSecond)))
            ->append(new Fact(0, RequestKind::Mulligan, new LegalAction(ActionKind::KeepHand)))
            ->append(new Fact(1, RequestKind::Mulligan, new LegalAction(ActionKind::UseMulligan)));

        $read = FactLog::fromArray($this->decode(json_encode($log->toArray(), JSON_THROW_ON_ERROR)));
        $state = $read->replay($this->applier());

        self::assertEquals($log, $read);
        self::assertSame(3, $read->count());
        self::assertSame(0, $state->firstPlayer);
        self::assertNull($state->request);
        self::assertSame(3, $state->randomDraws, 'each fact applied once, in order');
    }

    /** A stand-in for the setup of fiche 2.3: it moves from request to request, and counts what it applied. */
    private function applier(): FactApplier
    {
        return new class () implements FactApplier {
            public function apply(GameState $state, Fact $fact): GameState
            {
                $state = $state->withRandomDraws($state->randomDraws + 1);
                if (RequestKind::FirstOrSecond === $fact->kind) {
                    $first = ActionKind::GoFirst === $fact->action->kind ? $fact->seat : 1 - $fact->seat;

                    return $state->withFirstPlayer($first)
                        ->withRequest(new PendingRequest($first, RequestKind::Mulligan));
                }

                return $state->withRequest($fact->seat === $state->firstPlayer
                    ? new PendingRequest(1 - $fact->seat, RequestKind::Mulligan)
                    : null);
            }
        };
    }

    /** @return array<mixed> */
    private function decode(string $json): array
    {
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }
}
