<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Coverage\RuleQuestions;
use App\Plugin\OnePieceCardGame\Game\Resolve\CardFilters;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectActivation;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectCheck;
use App\Plugin\OnePieceCardGame\Game\Resolve\IsConditions;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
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
     * OP16-025 Bunkov « [When Attacking] If you have [Antlerkov], play up to 1 Character card … » and OP16-058
     * « [Counter] Up to 1 of your [Buggy] gains +4000 power during this battle. » — a card designated by its name
     * alone: 2.1.2 says which cards, not where. An open question of rule, the effect skipped.
     */
    public function test_a_card_named_alone_is_a_question_of_rule(): void
    {
        $check = self::check();
        foreach (['OP16-025' => 't0', 'OP16-058' => 't1'] as $number => $id) {
            $gap = $check->gap(self::effect($number, $id));
            self::assertNotNull($gap);
            self::assertSame([EffectOutcome::CAUSE_ENGINE, CardFilters::NAME_ONLY], [$gap->cause, $gap->missing]);
            self::assertTrue(RuleQuestions::isQuestion($gap->missing));
        }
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

    /**
     * OP16-118 « Look at 5 cards from the top of your deck; reveal up to 1 [Monkey.D.Luffy] or up to 1 card with a
     * type including "Whitebeard Pirates" and add it to your hand. … » — the alternative's branches are read: its
     * first `reveal` has its source since E4/5.1.2 (`refersTo` the cards looked at), and the engine's own gap on that
     * branch is named — a `reveal` inside an alternative is not the search `Search` applies, and its target, a card
     * name with no category, is read as a target of the field.
     */
    public function test_an_alternative_is_read_branch_by_branch(): void
    {
        $gap = self::check()->gap(self::effect('OP16-118', 't1'));

        self::assertSame(
            [EffectOutcome::CAUSE_ENGINE, 'cible `` hors du terrain', 't1.i1.o0.i0'],
            [$gap?->cause, $gap?->missing, $gap?->node],
        );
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
