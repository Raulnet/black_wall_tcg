<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Coverage\RuleQuestions;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectActivation;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectCheck;
use App\Plugin\OnePieceCardGame\Game\Resolve\IsConditions;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.7 — the conditions and the alternative that remained, on REAL cards of the decks: what is read, at both
 * bounds of its threshold, and what stays skipped with a gap more precise than before.
 */
final class ConditionsTest extends TestCase
{
    /**
     * OP12-081 Koala « When this Leader attacks your opponent's Leader, if you have 2 or more Characters with a cost of
     * 8 or more, draw 1 card. » — counted: the Characters of ITS player's Character area (2.2.4.1) whose CURRENT cost is
     * 8 or more (`CardFilters`). Two hold (exactly at the threshold); one does not; a cost 7 is not counted; the
     * opponent's Characters are not counted.
     */
    public function test_a_counted_selector_with_a_filter_at_both_bounds(): void
    {
        $condition = self::instruction('OP12-081', 't0', 0)->node('condition');
        self::assertNotNull($condition);
        $readers = FieldGames::readers();
        $conditions = $readers->conditions;
        self::assertNull($conditions->gap($condition));
        self::assertNull(self::check()->gap(self::effect('OP12-081', 't0')));

        $game = ResolveGames::atTurnFive(ResolveGames::KOALA, ResolveGames::ROBIN);
        [$game, $first] = FieldGames::place($game, 0, 'OP17-093');
        [$game, $seven] = FieldGames::place($game, 0, 'ST27-005');
        [$game] = FieldGames::place($game, 1, 'OP17-093');
        [$game] = FieldGames::place($game, 1, 'OP17-093');
        $mine = $game->state->seat(0)->cardsById();
        self::assertSame(8, $readers->cost->of($game->state, $mine[$first]));
        self::assertSame(7, $readers->cost->of($game->state, $mine[$seven]));
        self::assertFalse($conditions->holds($game->state, 0, $condition), 'one of cost 8, one of 7: below');
        self::assertTrue($conditions->holds($game->state, 1, $condition), 'the opponent\'s two, for its own seat');

        [$game] = FieldGames::place($game, 0, 'OP17-093');
        self::assertTrue($conditions->holds($game->state, 0, $condition), 'two of cost 8: at the threshold');
    }

    /**
     * ADR 0256, 3.1.2 — OP16-025 Bunkov « [When Attacking] If you have [Antlerkov], play up to 1 Character card … »:
     * a card designated by its name alone is had ON THE FIELD. Antlerkov (OP16-029) in the hand: not had; on the
     * opponent's field: not « you »; on its player's field: had. No question any more, the effect read in full.
     */
    public function test_a_card_named_alone_is_had_on_the_field(): void
    {
        foreach (['OP16-025' => 't0', 'OP16-058' => 't1'] as $number => $id) {
            self::assertNull(self::check()->gap(self::effect($number, $id)), $number);
        }
        $condition = self::instruction('OP16-025', 't0', 0)->node('condition');
        self::assertNotNull($condition);
        $conditions = FieldGames::readers()->conditions;
        $game = ResolveGames::atTurnFive(ResolveGames::TEACH, ResolveGames::ROBIN);

        [$inHand] = ResolveGames::inHand($game, 0, 'OP16-029');
        self::assertFalse($conditions->holds($inHand->state, 0, $condition), 'in the hand: not on the field');
        [$theirs] = FieldGames::place($game, 1, 'OP16-029');
        self::assertFalse($conditions->holds($theirs->state, 0, $condition), 'on the opponent\'s field');
        [$mine] = FieldGames::place($game, 0, 'OP16-029');
        self::assertTrue($conditions->holds($mine->state, 0, $condition), 'on its player\'s field');
        self::assertFalse($conditions->holds($mine->state, 1, $condition));
    }

    /**
     * OP16-022 « [Activate: Main] [Once Per Turn] If the only Characters on your field are {Impel Down} type
     * Characters, set up to 2 of your DON!! cards as active. » — what « the only » says of an empty field is open.
     */
    public function test_the_only_characters_is_a_question_of_rule(): void
    {
        $gap = self::check()->gap(self::effect('OP16-022', 't0'));

        self::assertSame([IsConditions::ONLY, 't0.i0.c'], [$gap?->missing, $gap?->node]);
        self::assertTrue(RuleQuestions::isQuestion(IsConditions::ONLY));
    }

    private static function check(): EffectCheck
    {
        return new EffectCheck(FieldGames::readers()->conditions, new EffectActivation(new ArtefactFiles()));
    }

    private static function effect(string $number, string $id): CompiledEffect
    {
        foreach ((new ArtefactFiles())->effects($number) as $effect) {
            if ($id === $effect->id()) {
                return $effect;
            }
        }

        self::fail(sprintf('%s has no effect %s.', $number, $id));
    }

    private static function instruction(string $number, string $id, int $index): Node
    {
        return self::effect($number, $id)->instructions()[$index];
    }
}
