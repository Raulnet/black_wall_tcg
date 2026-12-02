<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Declared;

use App\Plugin\OnePieceCardGame\Game\Declared\Declaration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/5.6 — the serialised form of a declaration (`Declaration#la-forme`): its two fields as they are, read
 * back identically, and refused when it would not be written back identically.
 */
final class DeclarationTest extends TestCase
{
    public function test_a_declaration_is_written_and_read_back_identically(): void
    {
        $declaration = Declaration::setup([], ['EB05-050'], 0)
            ->thenShuffled(['OP17-114', 'OP09-106'])
            ->answering(0, ['play_first', 'keep_hand'])
            ->answering(1, ['keep_hand', 'place_in_order:s1-c11,s1-c12']);
        $json = json_encode($declaration->toArray(), JSON_THROW_ON_ERROR);

        self::assertSame(
            '{"draws":[[],["EB05-050"],0,["OP17-114","OP09-106"]],'
            . '"answers":[["play_first","keep_hand"],["keep_hand","place_in_order:s1-c11,s1-c12"]]}',
            $json,
        );
        $read = Declaration::fromArray((array) json_decode($json, true, flags: JSON_THROW_ON_ERROR));
        self::assertEquals($declaration, $read);
        self::assertSame($json, json_encode($read->toArray(), JSON_THROW_ON_ERROR));
    }

    /** @return iterable<string, array{0: array<mixed>, 1: string}> */
    public static function refused(): iterable
    {
        $answers = [[], []];
        yield 'a key missing' => [['draws' => []], '"answers" and "draws"'];
        yield 'a key more' => [['draws' => [], 'answers' => $answers, 'seed' => 7], '"answers", "draws", "seed"'];
        yield 'draws not a list' => [['draws' => ['a' => 0], 'answers' => $answers], 'a list, by rank'];
        yield 'a rank of another kind' => [['draws' => [[], 'OP01-001'], 'answers' => $answers], 'Rank 1'];
        yield 'an order with a number' => [['draws' => [[1]], 'answers' => $answers], 'Rank 0'];
        yield 'one seat of answers' => [['draws' => [], 'answers' => [[]]], 'two lists'];
        yield 'an answer not a string' => [['draws' => [], 'answers' => [[3], []]], 'two lists'];
    }

    /** @param array<mixed> $data */
    #[DataProvider('refused')]
    public function test_a_form_it_would_not_write_back_is_refused(array $data, string $named): void
    {
        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage($named);

        Declaration::fromArray($data);
    }
}
