<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use PHPUnit\Framework\TestCase;

/**
 * The verbs of the hand and the deck — cyberpunk E8/2.14: one game per verb, the instructions written as the CardAst
 * of the corpus prints them, played by the engine's loop.
 */
final class HandAndDeckVerbsTest extends TestCase
{
    private const array SEARCH3 = ['kind' => 'instruction', 'verb' => 'search', 'target' => [
        'quantifier' => 'the', 'count' => 3, 'types' => ['card'], 'zone' => 'deck', 'owner' => 'you',
        'position' => 'top', 'text' => 'the top 3 cards of your deck',
    ], 'text' => 'Search the top 3 cards of your deck'];

    public function test_a_rival_discards_the_card_they_choose_in_their_own_hand(): void
    {
        $state = EffectGames::state();
        $one = $state->seat(1)->withCards(ZoneKind::Hand, [
            new CardInstance('s1-m3', 'unit-2', 1),
            new CardInstance('s1-m4', 'gear-1', 1),
        ]);
        $state = $state->withSeat($one);
        $referee = EffectGames::referee($state, [LineAbilities::play(0, [[
            'kind' => 'instruction', 'verb' => 'discard',
            'actor' => ['quantifier' => 'a', 'players' => ['rival'], 'text' => 'A Rival'],
            'target' => ['count' => 1, 'text' => '1'], 'text' => 'A Rival discards 1',
        ]])]);

        [$after, $asked] = HandAndDeckGames::run($referee, $state, ['choose_targets:s1-m4']);

        self::assertSame(1, $asked[0][0] ?? null, '10.2.2: the Rival discards, so the Rival chooses');
        self::assertSame(['s1-m3'], HandAndDeckGames::zone($after, 1, ZoneKind::Hand), json_encode($asked) ?: '');
        self::assertSame(['s1-m4'], HandAndDeckGames::zone($after, 1, ZoneKind::Trash));
        self::assertTrue($after->seat(1)->cards(ZoneKind::Trash)[0]->faceUp);
    }

    public function test_trash_x_moves_the_top_cards_of_the_deck_one_at_a_time_as_many_as_there_are(): void
    {
        $state = EffectGames::state(2);
        $referee = EffectGames::referee($state, [LineAbilities::play(0, [[
            'kind' => 'instruction', 'verb' => 'trash', 'amount' => ['value' => 3], 'text' => 'Trash 3',
        ]])]);

        [$after] = HandAndDeckGames::run($referee, $state);

        self::assertSame([], HandAndDeckGames::zone($after, 0, ZoneKind::Deck));
        self::assertSame(['s0-m22', 's0-m21'], HandAndDeckGames::zone($after, 0, ZoneKind::Trash), '5.9.4: on top');
        self::assertNull($after->result, '10.2.1: trashing from a short deck loses nothing');
    }

    public function test_search_reveal_add_then_bottom_deck_the_rest(): void
    {
        $state = HandAndDeckGames::deck(EffectGames::state(0, [1]), ['unit-1', 'unit-2', 'gear-1', 'unit-5']);
        $referee = EffectGames::referee($state, [LineAbilities::play(0, [
            self::SEARCH3,
            ['kind' => 'instruction', 'verb' => 'reveal', 'target' => [
                'quantifier' => 'a', 'types' => ['gear'], 'text' => 'a Gear',
            ], 'source' => self::SEARCH3['target'], 'modality' => 'may', 'text' => 'Reveal a Gear'],
            ['kind' => 'instruction', 'verb' => 'add', 'target' => ['ref' => 'it', 'antecedent' => [
                'at' => 'effects.1.target', 'role' => 'target', 'verbs' => ['reveal'], 'text' => 'a Gear',
            ], 'text' => 'it'], 'to' => 'hand', 'link' => 'if_you_do', 'text' => 'add it to your hand'],
            ['kind' => 'instruction', 'verb' => 'bottom_deck', 'target' => ['ref' => 'the_rest', 'text' => 'the rest'],
                'order' => 'random', 'text' => 'Bottom-deck the rest'],
        ])]);

        [$after, $asked] = HandAndDeckGames::run($referee, $state, ['apply_effect']);

        self::assertContains('s0-m23', EffectGames::hand($after), json_encode($asked) ?: '');
        $deck = HandAndDeckGames::zone($after, 0, ZoneKind::Deck);
        self::assertSame('s0-m24', $deck[0], '11.17.2: the card not searched stays on top');
        self::assertEqualsCanonicalizing(['s0-m21', 's0-m22'], array_slice($deck, 1));
        self::assertSame(1, $after->randomDraws - $state->randomDraws, '11.15.1.3: one random order drawn');
    }

    public function test_an_empty_deck_searched_finds_nothing_and_loses_nothing(): void
    {
        $state = EffectGames::state(0);
        $referee = EffectGames::referee($state, [LineAbilities::play(0, [self::SEARCH3])]);

        [$after] = HandAndDeckGames::run($referee, $state);

        self::assertNull($after->result, '11.17.3: a search shows what there is, no game is lost');
        self::assertSame([], HandAndDeckGames::zone($after, 0, ZoneKind::Deck));
    }
}
