<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Declared;

use App\Plugin\Riftbound\Exception\NoDeclaredAnswer;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredAnswers;
use App\Plugin\Riftbound\Game\Decision\Mulligan\DeclaredMulliganPolicy;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Les réponses déclarées d'un siège (fiche 1.9, guideline §9.1) : une file par genre d'attente, un refus nommé
 * quand la déclaration se tait, et un nom qui porte le contenu comme celui de `DeclaredMulliganPolicy`.
 */
final class DeclaredAnswersTest extends TestCase
{
    public function test_each_kind_answers_in_its_declared_order_independently_of_the_others(): void
    {
        $answers = new DeclaredAnswers([
            'discretionary' => ['play:a', 'pass'],
            'reaction' => ['pass'],
        ]);

        self::assertSame('play:a', $answers->next(AwaitingKind::Discretionary));
        self::assertSame('pass', $answers->next(AwaitingKind::Reaction));
        self::assertSame('pass', $answers->next(AwaitingKind::Discretionary));
    }

    public function test_an_exhausted_kind_is_refused_by_kind_and_rank(): void
    {
        $answers = new DeclaredAnswers(['discretionary' => ['pass']]);
        $answers->next(AwaitingKind::Discretionary);

        try {
            $answers->next(AwaitingKind::Discretionary);
            self::fail('An exhausted declaration must refuse, never invent an answer.');
        } catch (NoDeclaredAnswer $refusal) {
            self::assertSame(AwaitingKind::Discretionary, $refusal->kind);
            self::assertSame(1, $refusal->rank);
            self::assertStringContainsString('"discretionary" at rank 1', $refusal->getMessage());
        }
    }

    public function test_a_kind_the_declaration_never_mentions_is_refused_at_rank_zero(): void
    {
        $this->expectException(NoDeclaredAnswer::class);
        $this->expectExceptionMessage('"target" at rank 0');

        (new DeclaredAnswers(['discretionary' => ['pass']]))->next(AwaitingKind::Target);
    }

    public function test_a_refusal_does_not_consume_anything(): void
    {
        $answers = new DeclaredAnswers([]);
        foreach ([1, 2] as $attempt) {
            try {
                $answers->next(AwaitingKind::Pay);
            } catch (NoDeclaredAnswer $refusal) {
                self::assertSame(0, $refusal->rank, sprintf('attempt %d', $attempt));
            }
        }
    }

    public function test_remaining_decreases_as_the_kind_is_asked(): void
    {
        $answers = new DeclaredAnswers(['showdown' => ['pass', 'play:b'], 'reaction' => ['pass']]);

        self::assertSame(2, $answers->remaining(AwaitingKind::Showdown));
        $answers->next(AwaitingKind::Showdown);
        self::assertSame(1, $answers->remaining(AwaitingKind::Showdown));
        $answers->next(AwaitingKind::Showdown);
        self::assertSame(0, $answers->remaining(AwaitingKind::Showdown));
        self::assertSame(1, $answers->remaining(AwaitingKind::Reaction));
        self::assertSame(0, $answers->remaining(AwaitingKind::Choice));
    }

    /**
     * Le nom est celui de la déclaration ENTIÈRE et ne bouge pas en la consommant : deux déclarations
     * différentes ne partagent jamais une étiquette.
     */
    public function test_the_name_carries_the_declared_content_and_does_not_move_when_consumed(): void
    {
        $answers = new DeclaredAnswers(['discretionary' => ['play:a', 'pass']]);

        self::assertSame('declared:play:a,pass', $answers->nameFor(AwaitingKind::Discretionary));
        $answers->next(AwaitingKind::Discretionary);
        self::assertSame('declared:play:a,pass', $answers->nameFor(AwaitingKind::Discretionary));
        self::assertNotSame(
            $answers->nameFor(AwaitingKind::Discretionary),
            (new DeclaredAnswers(['discretionary' => ['pass', 'play:a']]))->nameFor(AwaitingKind::Discretionary),
        );
    }

    /** La sérialisation est celle de `DeclaredMulliganPolicy`, pour que `decided_by` se lise pareil. */
    public function test_the_name_is_serialised_like_the_declared_mulligan(): void
    {
        $answers = new DeclaredAnswers(['mulligan' => ['0', '2']]);

        self::assertSame((new DeclaredMulliganPolicy([0, 2]))->name(), $answers->nameFor(AwaitingKind::Mulligan));
        self::assertSame((new DeclaredMulliganPolicy([]))->name(), $answers->nameFor(AwaitingKind::Reaction));
        self::assertSame('declared:none', $answers->nameFor(AwaitingKind::Reaction));
    }

    /**
     * @return iterable<string, array{array<mixed>}>
     */
    public static function invalidDeclarations(): iterable
    {
        yield 'empty identifier' => [['discretionary' => ['play:a', '']]];
        yield 'blank identifier' => [['reaction' => ['  ']]];
        yield 'non-string identifier' => [['reaction' => [3]]];
        yield 'unknown kind' => [['main_phase' => ['pass']]];
        yield 'the kind that awaits nobody' => [['none' => ['pass']]];
        yield 'not a list' => [['pay' => ['first' => 'pay:a']]];
        yield 'not an array' => [['pay' => 'pay:a']];
    }

    /**
     * @param array<mixed> $declaration
     */
    #[DataProvider('invalidDeclarations')]
    public function test_an_invalid_declaration_is_refused_at_construction(array $declaration): void
    {
        $this->expectException(InvalidArgumentException::class);

        new DeclaredAnswers($declaration);
    }
}
