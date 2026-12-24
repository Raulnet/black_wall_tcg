<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Declared;

use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclarationRefused;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredGame;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredPile;
use App\Tests\Plugin\CyberpunkTCG\Game\Engine\Setups;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * An incoherent declaration is refused with its key and its reason — cyberpunk E8/2.4: its shape by `Declaration`,
 * what only the decks can judge by `DeclaredGame::of()`.
 */
final class DeclarationTest extends TestCase
{
    /** @return iterable<string, array{array<string, mixed>, string, string}> */
    public static function shapes(): iterable
    {
        yield 'no throw' => [['answers' => [[], []]], 'rolls', 'one throw or more'];
        yield 'a last throw tied' => [['rolls' => [[7, 7]]], 'rolls.0', 'the last throw is a tie'];
        yield 'a throw re-thrown without a tie' => [['rolls' => [[3, 9], [9, 3]]], 'rolls.0', 'only a tie'];
        yield 'a d20 over 20' => [['rolls' => [[21, 3]]], 'rolls.0', 'two d20'];
        yield 'a d20 of zero' => [['rolls' => [[0, 3]]], 'rolls.0', 'two d20'];
        yield 'three dice in a throw' => [['rolls' => [[1, 2, 3]]], 'rolls.0', 'two d20'];
        yield 'an unknown key' => [['rolls' => [[2, 1]], 'cut' => []], 'cut', 'nothing else'];
        yield 'a third seat' => [['rolls' => [[2, 1]], 'decks' => [2 => ['x']]], 'decks', 'per seat'];
        yield 'an answer not a string' => [['rolls' => [[2, 1]], 'answers' => [[3], []]], 'answers.0', 'string'];
        yield 'an empty card key' => [['rolls' => [[2, 1]], 'legends' => [[''], []]], 'legends.0', 'string'];
    }

    /** @param array<string, mixed> $data */
    #[DataProvider('shapes')]
    public function test_a_declaration_of_the_wrong_shape_is_refused_with_its_key_and_reason(
        array $data,
        string $where,
        string $why,
    ): void {
        try {
            Declaration::fromArray($data);
            self::fail('The declaration was read.');
        } catch (DeclarationRefused $refused) {
            self::assertSame($where, $refused->where);
            self::assertStringContainsString($why, $refused->getMessage());
        }
    }

    /** @return iterable<string, array{array<string, mixed>, string, string}> */
    public static function cards(): iterable
    {
        yield 'a card the list does not have' => [
            ['decks' => [['zetatech-wallet'], []]],
            'decks.0',
            'no card "zetatech-wallet"',
        ];
        yield 'a fourth copy' => [
            ['decks' => [['corpo-security', 'corpo-security', 'corpo-security', 'corpo-security'], []]],
            'decks.0',
            'more times than the main deck of seat 0 holds copies of it (3)',
        ];
        yield 'an identity and the key of the same copies' => [
            ['mulligans' => [['s0-m01', 's0-m02', 's0-m03', 'corpo-security'], []]],
            'mulligans.0',
            'holds copies of it (3)',
        ];
        yield 'an identity named twice' => [['decks' => [[], ['s1-m04', 's1-m04']]], 'decks.1', 'named 2 times'];
        yield 'an identity of the other seat' => [
            ['decks' => [['s1-m04'], []]],
            'decks.0',
            'not a card of the main deck of seat 0',
        ];
        yield 'a main deck card among the Legends' => [
            ['legends' => [['corpo-security'], []]],
            'legends.0',
            'Legends of seat 0 has no card',
        ];
        yield 'a Legend in the main deck' => [['decks' => [['s0-l1'], []]], 'decks.0', 'not a card of the main deck'];
    }

    /** @param array<string, mixed> $data */
    #[DataProvider('cards')]
    public function test_a_declaration_the_decks_cannot_hold_is_refused_with_its_key_and_reason(
        array $data,
        string $where,
        string $why,
    ): void {
        $declaration = Declaration::fromArray($data + ['rolls' => [[2, 1]]]);
        try {
            DeclaredGame::of(Setups::origin('gig_control_ggy.txt', 'hanako_control_bbg.txt', null), $declaration);
            self::fail('The declaration was accepted.');
        } catch (DeclarationRefused $refused) {
            self::assertSame($where, $refused->where);
            self::assertStringContainsString($why, $refused->getMessage());
        }
    }

    public function test_a_game_with_a_seed_takes_no_declaration(): void
    {
        $this->expectException(DeclarationRefused::class);
        $this->expectExceptionMessage('ADR 0665');

        DeclaredGame::of(Setups::origin('gig_control_ggy.txt', 'hanako_control_bbg.txt', 7), Declaration::of([[2, 1]]));
    }

    public function test_a_declaration_names_its_piles_and_never_a_rank(): void
    {
        $declaration = Declaration::of([[5, 5], [2, 1]], decks: [1 => ['s1-m07']]);

        self::assertSame(['s1-m07'], $declaration->order(DeclaredPile::Deck, 1));
        self::assertSame([], $declaration->order(DeclaredPile::Deck, 0));
        self::assertSame(0, $declaration->chooser());
        $json = '{"rolls":[[5,5],[2,1]],"decks":[[],["s1-m07"]],"legends":[[],[]],"mulligans":[[],[]],'
            . '"answers":[[],[]],"gigs":[[],[]]}';
        self::assertSame($json, json_encode($declaration->toArray()));
    }
}
