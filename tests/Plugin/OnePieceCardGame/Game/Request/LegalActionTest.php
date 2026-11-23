<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Request;

use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\NewGameState;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The shape of a legal action and of a request: a derived identifier, identities only, a strict re-read. */
final class LegalActionTest extends TestCase
{
    public function test_the_identifier_is_derived_from_the_content(): void
    {
        self::assertSame('no_block', (new LegalAction(ActionKind::NoBlock))->id);
        self::assertSame('block:s1-c04', (new LegalAction(ActionKind::Block, ['s1-c04']))->id);
        self::assertSame('give_don:s0-d03,s0-c00', (new LegalAction(ActionKind::GiveDon, ['s0-d03', 's0-c00']))->id);
        self::assertSame('choose_option=2', (new LegalAction(ActionKind::ChooseOption, [], 2))->id);
        self::assertSame(
            (new LegalAction(ActionKind::Block, ['s1-c04']))->id,
            (new LegalAction(ActionKind::Block, ['s1-c04']))->id,
        );
    }

    public function test_the_serialised_shape_carries_every_key(): void
    {
        self::assertSame(
            ['id' => 'block:s1-c04', 'kind' => 'block', 'label' => 'Bloquer avec cette carte',
                'designates' => ['s1-c04'], 'value' => null],
            (new LegalAction(ActionKind::Block, ['s1-c04']))->toArray(),
        );
        self::assertSame(
            ['id' => 'no_counter', 'kind' => 'no_counter', 'label' => 'Ne pas contrer', 'designates' => [],
                'value' => null],
            (new LegalAction(ActionKind::NoCounter))->toArray(),
        );
    }

    /** @return iterable<string, array{list<mixed>}> */
    public static function notIdentities(): iterable
    {
        yield 'a card number' => [['OP09-099']];
        yield 'a seat out of range' => [['s2-c01']];
        yield 'twice the same' => [['s0-d01', 's0-d01']];
        yield 'not a string' => [[3]];
    }

    /** @param list<mixed> $designates */
    #[DataProvider('notIdentities')]
    public function test_an_action_designates_identities_only(array $designates): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new LegalAction(ActionKind::DiscardCharacter, $designates);
    }

    public function test_a_request_round_trips_inside_the_state(): void
    {
        $request = new PendingRequest(1, RequestKind::Trigger, ['s1-c17']);
        self::assertSame(
            ['kind' => 'trigger', 'seat' => 1, 'about' => ['s1-c17'], 'amount' => null],
            $request->toArray(),
        );
        $pay = new PendingRequest(0, RequestKind::Pay, ['s0-c12'], 4);
        self::assertEquals($pay, PendingRequest::fromArray($pay->toArray()));

        $state = NewGameState::from(42, 'no-artefacts', 'OP01-001', [], 'OP01-002', [])->withPending($request);
        $encoded = json_encode($state->toArray(), JSON_THROW_ON_ERROR);
        $reread = GameState::fromArray(json_decode($encoded, true, 512, JSON_THROW_ON_ERROR));
        self::assertSame($encoded, json_encode($reread->toArray(), JSON_THROW_ON_ERROR));
    }

    /** @return iterable<string, array{array<mixed>, class-string<\Throwable>}> */
    public static function brokenRequests(): iterable
    {
        yield 'unknown kind' => [['kind' => 'none', 'seat' => 1, 'about' => [], 'amount' => null], \ValueError::class];
        yield 'missing about' => [['kind' => 'block', 'seat' => 1, 'amount' => null], \InvalidArgumentException::class];
        yield 'missing amount' => [['kind' => 'block', 'seat' => 1, 'about' => []], \InvalidArgumentException::class];
        yield 'a card number' => [
            ['kind' => 'trigger', 'seat' => 1, 'about' => ['OP01-001'], 'amount' => null],
            \InvalidArgumentException::class,
        ];
        yield 'a third seat' => [['kind' => 'main', 'seat' => 2, 'about' => [], 'amount' => null],
            \InvalidArgumentException::class];
    }

    /**
     * @param array<mixed>             $data
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('brokenRequests')]
    public function test_a_request_re_read_throws_on_what_it_cannot_carry(array $data, string $exception): void
    {
        $this->expectException($exception);
        PendingRequest::fromArray($data);
    }
}
