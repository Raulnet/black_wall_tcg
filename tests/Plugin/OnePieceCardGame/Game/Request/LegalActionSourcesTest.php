<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Request;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSources;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\EndCause;
use App\Plugin\OnePieceCardGame\Game\State\GameOutcome;
use App\Plugin\OnePieceCardGame\Game\State\NewGameState;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use PHPUnit\Framework\TestCase;

/**
 * The contract: one request, the seat that answers it, the complete list of its actions composed from several
 * sources — and one definition of legal, membership in that list.
 */
final class LegalActionSourcesTest extends TestCase
{
    public function test_two_sources_of_one_request_compose_in_a_stable_order(): void
    {
        $attack = new FixedSource(RequestKind::Main, [
            new LegalAction(ActionKind::DeclareAttack, ['s0-c03']),
            new LegalAction(ActionKind::DeclareAttack, ['s0-c00']),
        ]);
        $end = new FixedSource(RequestKind::Main, [new LegalAction(ActionKind::EndMainPhase)]);
        $other = new FixedSource(RequestKind::Block, [new LegalAction(ActionKind::NoBlock)]);
        $game = $this->game(new PendingRequest(0, RequestKind::Main));

        $expected = ['declare_attack:s0-c00', 'declare_attack:s0-c03', 'end_main_phase'];
        foreach ([[$attack, $end, $other], [$other, $end, $attack]] as $sources) {
            $offer = (new LegalActionSources($sources))->offer($game);
            self::assertNotNull($offer);
            self::assertSame($expected, array_map(static fn (LegalAction $a): string => $a->id, $offer->actions));
        }
    }

    public function test_the_serialised_offer_is_the_request_and_its_actions(): void
    {
        $sources = new LegalActionSources([new FixedSource(RequestKind::Block, [
            new LegalAction(ActionKind::NoBlock),
            new LegalAction(ActionKind::Block, ['s1-c04']),
        ])]);
        $offer = $sources->offer($this->game(new PendingRequest(1, RequestKind::Block)));
        self::assertNotNull($offer);
        self::assertSame([
            'awaiting' => ['kind' => 'block', 'seat' => 1, 'about' => [], 'amount' => null],
            'legalActions' => [
                ['id' => 'block:s1-c04', 'kind' => 'block', 'label' => 'Bloquer avec cette carte',
                    'designates' => ['s1-c04'], 'value' => null],
                ['id' => 'no_block', 'kind' => 'no_block', 'label' => 'Ne pas bloquer', 'designates' => [],
                    'value' => null],
            ],
            'arrangements' => [],
        ], $offer->toArray());
    }

    public function test_an_action_in_the_offer_is_accepted_and_any_other_refused_with_the_rule(): void
    {
        $sources = new LegalActionSources([new FixedSource(RequestKind::Block, [
            new LegalAction(ActionKind::NoBlock),
            new LegalAction(ActionKind::Block, ['s1-c04']),
        ])]);
        $game = $this->game(new PendingRequest(1, RequestKind::Block));

        $accepted = $sources->judge($game, 1, 'block:s1-c04');
        self::assertTrue($accepted->isAccepted());
        self::assertSame(ActionKind::Block, $accepted->action?->kind);

        $stranger = $sources->judge($game, 1, 'block:s1-c05');
        self::assertFalse($stranger->isAccepted());
        self::assertSame('7.1.2.1', $stranger->rule);
        self::assertSame('"block:s1-c05" is not a legal action of the `block` request.', $stranger->reason);

        $wrongSeat = $sources->judge($game, 0, 'no_block');
        self::assertFalse($wrongSeat->isAccepted());
        self::assertSame('7.1.2.1', $wrongSeat->rule);
    }

    public function test_nothing_pending_is_no_offer_and_an_action_then_is_refused_by_the_end(): void
    {
        $sources = new LegalActionSources([]);
        $over = new LiveGame(NewGameState::from(42, 'no-artefacts', 'OP01-001', [], 'OP01-002', [])
            ->withOutcome(GameOutcome::victory(0, EndCause::Concession)));
        self::assertNull($sources->offer($over));
        $verdict = $sources->judge($over, 1, 'no_block');
        self::assertFalse($verdict->isAccepted());
        self::assertSame(EndCause::Concession->rule(), $verdict->rule);
    }

    public function test_a_request_no_source_answers_is_a_missing_producer(): void
    {
        $this->expectExceptionMessage('No source answers the `trigger` request yet (10.1.5.1).');
        (new LegalActionSources([new FixedSource(RequestKind::Block, [])]))
            ->offer($this->game(new PendingRequest(1, RequestKind::Trigger, ['s1-c17'])));
    }

    /** @return iterable<string, array{list<LegalAction>, string}> */
    public static function brokenOffers(): iterable
    {
        yield 'empty' => [[], 'offers no action'];
        yield 'twice' => [[new LegalAction(ActionKind::NoBlock), new LegalAction(ActionKind::NoBlock)], 'twice'];
        yield 'stray' => [[new LegalAction(ActionKind::NoCounter)], 'answers a `counter` request, not `block`'];
    }

    /** @param list<LegalAction> $actions */
    #[\PHPUnit\Framework\Attributes\DataProvider('brokenOffers')]
    public function test_an_offer_refuses_what_no_seat_could_answer(array $actions, string $message): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage($message);
        (new LegalActionSources([new FixedSource(RequestKind::Block, $actions)]))
            ->offer($this->game(new PendingRequest(1, RequestKind::Block)));
    }

    private function game(PendingRequest $request): LiveGame
    {
        $state = NewGameState::from(42, 'no-artefacts', 'OP01-001', [], 'OP01-002', []);

        return new LiveGame($state->withPending($request));
    }
}
