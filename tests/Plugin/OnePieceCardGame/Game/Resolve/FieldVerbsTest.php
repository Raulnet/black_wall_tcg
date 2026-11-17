<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Effect\EffectKeyword;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6, first slice — the verbs that act on a card of the FIELD, on REAL cards of the decks: who chooses, which
 * side, how many, which filter, for how long. Each test names the English text it plays.
 */
final class FieldVerbsTest extends TestCase
{
    /**
     * OP17-016 « [On Play] K.O. up to 2 of your opponent's Characters with 2000 base power or less. » — only the
     * opponent's Characters of base power 2000 or less are offered; the one chosen goes to its owner's trash, its DON!!
     * back rested (6.5.5.4), its effects in progress gone (3.1.6).
     */
    public function test_ko_up_to_two_of_the_opponent_s_characters_by_base_power(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $small] = FieldGames::place($game, 1, 'OP17-016');
        [$game, $big] = FieldGames::place($game, 1, 'EB04-018');
        [$game, $don] = FieldGames::give($game, 1, $small);
        [$game, $mine] = FieldGames::place($game, 0, 'OP17-016');
        [$game, $rakuyo] = ResolveGames::inHand($game, 0, 'OP17-016');

        $asked = ResolveGames::play($game, $rakuyo);

        self::assertSame(RequestKind::Target, $asked->state->pending?->kind);
        self::assertSame(0, $asked->state->pending->seat, 'the player of the effect chooses (8.4.4.3)');
        self::assertSame(['choose_nothing', 'choose_target:' . $small], ResolveGames::ids($asked));
        self::assertSame(EffectOutcome::EXECUTED, $asked->state->resolution->outcomes[0]->status ?? null);
        $done = ResolveGames::answer($asked, 'choose_target:' . $small);

        self::assertSame($small, $done->state->seat(1)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertContains($big, $done->state->seat(1)->zone(ZoneKind::Character)->ids());
        self::assertContains($mine, $done->state->seat(0)->zone(ZoneKind::Character)->ids(), 'never your own');
        $back = array_values(array_filter($done->state->seat(1)->dons, static fn ($d): bool => $d->id === $don));
        self::assertSame(DonState::Rested, $back[0]->state);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * ST27-005 « [Activate: Main] You may rest this Character: K.O. up to 1 Character with a cost of 3 or less. » — no
     * owner: the Characters of BOTH fields. Its Leader OP09-081 negates « Your [On Play] effects » only: an
     * `[Activate: Main]` is not concerned (8.2.1.1), while an `[On Play]` of the same seat stays skipped.
     */
    public function test_ko_with_no_owner_designates_both_fields(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::TEACH, ResolveGames::ROBIN);
        [$game, $teach] = FieldGames::place($game, 0, 'ST27-005');
        [$game, $caribou] = FieldGames::place($game, 0, 'OP11-083');
        [$game, $rakuyo] = FieldGames::place($game, 1, 'OP17-016');
        [$game] = FieldGames::place($game, 1, 'EB05-055');

        $asked = ResolveGames::answer($game, 'activate_effect:' . $teach . '=0');

        self::assertSame(
            ['choose_nothing', 'choose_target:' . $caribou, 'choose_target:' . $rakuyo],
            ResolveGames::ids($asked),
        );
        $done = ResolveGames::answer($asked, 'choose_target:' . $caribou);
        self::assertSame($caribou, $done->state->seat(0)->zone(ZoneKind::Trash)->ids()[0], 'its owner\'s trash');

        [$other, $card] = ResolveGames::inHand(ResolveGames::atTurnFive(ResolveGames::TEACH, ResolveGames::ROBIN), 0, 'OP11-083');
        $negated = ResolveGames::play($other, $card);
        self::assertSame('8.2.1.1', $negated->state->resolution->outcomes[0]->missing ?? null, 'not activated');
    }

    /**
     * EB04-018 « [On Play] You may rest this Character: K.O. up to 1 of your opponent's rested Characters with 8000
     * power or less. » — the filters `state` and `power`; a power printed « - » is 0 (ADR 0253): « 8000 power or less » holds it.
     */
    public function test_ko_filtered_by_state_and_current_power(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN);
        [$game, $rested] = FieldGames::place($game, 1, 'OP17-016', 'rested');
        [$game] = FieldGames::place($game, 1, 'EB05-055');
        [$game, $teach] = FieldGames::place($game, 1, 'ST27-005', 'rested');
        [$game, $olvia] = FieldGames::place($game, 1, 'OP09-106', 'rested');
        [$game, $megalo] = ResolveGames::inHand($game, 0, 'EB04-018');

        $cost = ResolveGames::play($game, $megalo);
        self::assertSame(RequestKind::Choice, $cost->state->pending?->kind, 'the cost is asked (8.3.1.4)');
        $asked = ResolveGames::answer($cost, 'apply_effect');

        self::assertEqualsCanonicalizing(
            ['choose_nothing', 'choose_target:' . $rested, 'choose_target:' . $teach, 'choose_target:' . $olvia],
            ResolveGames::ids($asked),
            'rested, 8000 or less: not the active one; the one printed « - » at 0',
        );
        $done = ResolveGames::answer($asked, 'choose_target:' . $teach);
        self::assertSame($teach, $done->state->seat(1)->zone(ZoneKind::Trash)->ids()[0]);
    }

    /**
     * EB05-010 « [Activate: Main] [Once Per Turn] Set up to 1 of your Characters with the <Wisdom> attribute and 6000
     * power or less as active. » — the filters `attribute` and `power`; the one chosen is set active.
     */
    public function test_set_active_by_attribute_and_power(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $ripley] = FieldGames::place($game, 0, 'EB05-047', 'rested');
        [$game, $nami] = FieldGames::place($game, 0, 'EB05-055', 'rested');
        [$game] = FieldGames::place($game, 0, 'OP17-016', 'rested');
        [$game] = FieldGames::place($game, 1, 'EB04-018', 'rested');
        $leader = $game->state->seat(0)->zone(ZoneKind::Leader)->cards[0]->id;

        $asked = ResolveGames::answer($game, 'activate_effect:' . $leader . '=1');

        self::assertEqualsCanonicalizing(
            ['choose_nothing', 'choose_target:' . $ripley, 'choose_target:' . $nami],
            ResolveGames::ids($asked),
        );
        $done = ResolveGames::answer($asked, 'choose_target:' . $nami);
        self::assertSame(Orientation::Active, $done->state->seat(0)->cardsById()[$nami]->orientation);
        self::assertSame(Orientation::Rested, $done->state->seat(0)->cardsById()[$ripley]->orientation);
        self::assertNotContains('activate_effect:' . $leader . '=1', ResolveGames::ids($done), 'once per turn');
    }

    /**
     * ST04-017 « [Activate: Main] You may rest this Stage: If your Leader has the {Animal Kingdom Pirates} type, add up
     * to 1 DON!! card from your DON!! deck and rest it. » — `rest` on an anaphora: the DON!! added, rested.
     */
    public function test_rest_the_don_just_added(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN);
        [$game, $island] = FieldGames::place($game, 0, 'ST04-017', 'active', 'stage');
        $inDeck = $game->state->seat(0)->donsIn(DonState::Deck)[0]->id;

        $asked = ResolveGames::answer($game, 'activate_effect:' . $island . '=0');
        self::assertSame(['choose_nothing', 'choose_target:' . $inDeck], ResolveGames::ids($asked));
        $done = ResolveGames::answer($asked, 'choose_target:' . $inDeck);

        $don = array_values(array_filter($done->state->seat(0)->dons, static fn ($d): bool => $d->id === $inDeck));
        self::assertSame(DonState::Rested, $don[0]->state);
        self::assertSame(Orientation::Rested, $done->state->seat(0)->cardsById()[$island]->orientation, 'its cost');
        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
    }

    /**
     * OP17-022 « [On Play] Set up to 2 of your DON!! cards as active. Then, rest all of your opponent's Characters. »
     * — DON!! by number (3.9.2), then `all`: no choice, already rested ones unchanged (1.3.2.1).
     */
    public function test_set_don_active_then_rest_all_of_the_opponent_s_characters(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $a] = FieldGames::place($game, 1, 'OP17-016');
        [$game, $b] = FieldGames::place($game, 1, 'EB04-018', 'rested');
        [$game, $shanks] = ResolveGames::inHand($game, 0, 'OP17-022');

        $asked = ResolveGames::play($game, $shanks);

        $rested = $asked->state->seat(0)->donsIn(DonState::Rested);
        self::assertCount(10, $rested, 'the cost: ten DON!! rested');
        self::assertSame(
            ['choose_nothing', 'choose_target:' . $rested[0]->id, 'choose_target:' . $rested[0]->id . ',' . $rested[1]->id],
            ResolveGames::ids($asked),
        );
        $done = ResolveGames::answer($asked, 'choose_target:' . $rested[0]->id . ',' . $rested[1]->id);

        self::assertCount(2, $done->state->seat(0)->donsIn(DonState::Active));
        self::assertSame(Orientation::Rested, $done->state->seat(1)->cardsById()[$a]->orientation);
        self::assertSame(Orientation::Rested, $done->state->seat(1)->cardsById()[$b]->orientation);
        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
    }

    /**
     * OP09-083 « [Activate: Main] You may rest this Character: If your Leader has the {Blackbeard Pirates} type, give
     * up to 1 of your opponent's Characters −3 cost during this turn. » — an effect in progress `cost` −3, `this_turn`,
     * the seat's, read by the cost; it ends in the End phase (6.6.1.2).
     */
    public function test_give_minus_three_cost_during_this_turn(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::TEACH, ResolveGames::ROBIN);
        [$game, $augur] = FieldGames::place($game, 0, 'OP09-083');
        [$game, $nami] = FieldGames::place($game, 1, 'EB05-055');

        $asked = ResolveGames::answer($game, 'activate_effect:' . $augur . '=0');
        $done = ResolveGames::answer($asked, 'choose_target:' . $nami);

        self::assertSame([['seat' => 0, 'source' => ['card' => $augur, 'effect' => 't0.i0'], 'modifies' => 'cost',
            'amount' => -3, 'cards' => [$nami], 'until' => 'this_turn']], $done->state->effects->toArray());
        $card = $done->state->seat(1)->cardsById()[$nami];
        self::assertSame(2, FieldGames::readers()->cost->of($done->state, $card));
        $ended = ResolveGames::answer($done, 'end_main_phase');
        self::assertSame([], $ended->state->effects->toArray(), 'this turn is over');
    }

    /**
     * OP17-087 « [On Play] If there is a Character with a cost of 12 or more, give up to 1 of your opponent's
     * Characters −3000 power during this turn. » with its permanent « If there is a Character with a cost of 12 or
     * more, this Character gains +3000 power. » — the existence reads the CURRENT cost of either field (3.1.2.1):
     * EB05-047 « This Character gains +12 cost. » on the OPPONENT's field makes it hold.
     */
    public function test_an_existence_on_either_field_reads_the_permanent_cost(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$unmet, $robin] = ResolveGames::inHand($game, 0, 'OP17-087');
        $none = ResolveGames::play($unmet, $robin);
        self::assertSame(RequestKind::Main, $none->state->pending?->kind, 'no cost of 12: the « si » fails');
        $readers = FieldGames::readers();
        self::assertSame(2000, $readers->power->of($none->state, 0, $none->state->seat(0)->cardsById()[$robin]));

        [$game, $ripley] = FieldGames::place($game, 1, 'EB05-047');
        self::assertSame(16, $readers->cost->of($game->state, $game->state->seat(1)->cardsById()[$ripley]));
        [$game, $robin] = ResolveGames::inHand($game, 0, 'OP17-087');
        $asked = ResolveGames::play($game, $robin);
        self::assertSame(['choose_nothing', 'choose_target:' . $ripley], ResolveGames::ids($asked));
        $done = ResolveGames::answer($asked, 'choose_target:' . $ripley);

        $state = $done->state;
        self::assertSame(1000, $readers->power->of($state, 1, $state->seat(1)->cardsById()[$ripley]), '4000 − 3000');
        self::assertSame(5000, $readers->power->of($state, 0, $state->seat(0)->cardsById()[$robin]), 'its permanent');
    }

    /**
     * OP09-106 « [On Play] Up to 1 of your [Nico Robin] Leader gains +3000 power during this turn. » — the filter
     * `name` on the English name; the Robin Leader is offered, +3000.
     */
    public function test_gains_power_on_the_named_leader(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        $leader = $game->state->seat(0)->zone(ZoneKind::Leader)->cards[0];
        [$game, $olvia] = ResolveGames::inHand($game, 0, 'OP09-106');

        $asked = ResolveGames::play($game, $olvia);
        self::assertSame(['choose_nothing', 'choose_target:' . $leader->id], ResolveGames::ids($asked));
        $done = ResolveGames::answer($asked, 'choose_target:' . $leader->id);

        self::assertSame(8000, FieldGames::readers()->power->of($done->state, 0, $leader));
    }

    /**
     * OP17-084 « [On Play] If there is a Character with a cost of 12 or more, up to 1 of your Characters gains
     * [Unblockable] during this turn. » — a keyword GRANTED (`grants`): an effect in progress `keyword`.
     */
    public function test_gains_a_keyword_during_this_turn(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $ripley] = FieldGames::place($game, 0, 'EB05-047');
        [$game, $chopper] = ResolveGames::inHand($game, 0, 'OP17-084');

        $asked = ResolveGames::play($game, $chopper);
        self::assertEqualsCanonicalizing(
            ['choose_nothing', 'choose_target:' . $ripley, 'choose_target:' . $chopper],
            ResolveGames::ids($asked),
        );
        $done = ResolveGames::answer($asked, 'choose_target:' . $ripley);

        $keywords = FieldGames::readers()->keywords;
        $card = $done->state->seat(0)->cardsById()[$ripley];
        self::assertTrue($keywords->has($done->state, 0, $card, EffectKeyword::Unblockable));
        self::assertSame('keyword', $done->state->effects->toArray()[0]['modifies']);
    }

    /**
     * Permanents (8.1.3.3): OP17-083 « If there is a Character with a cost of 12 or more, this Character gains
     * [Blocker] and +3000 power. », OP09-086 « If your Leader has the {Blackbeard Pirates} type, this Character gains
     * +1000 power for every 4 cards in your trash. » (a Count, 1.3.6) — read while their condition holds.
     */
    public function test_permanents_are_read_while_their_condition_holds(): void
    {
        $readers = FieldGames::readers();
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $jinbe] = FieldGames::place($game, 0, 'OP17-083');
        $card = $game->state->seat(0)->cardsById()[$jinbe];
        self::assertSame(2000, $readers->power->of($game->state, 0, $card));
        self::assertFalse($readers->keywords->has($game->state, 0, $card, EffectKeyword::Blocker));
        [$game] = FieldGames::place($game, 1, 'OP17-089');
        self::assertSame(5000, $readers->power->of($game->state, 0, $card));
        self::assertTrue($readers->keywords->has($game->state, 0, $card, EffectKeyword::Blocker));

        $teach = ResolveGames::keep(ResolveGames::atTurnFive(ResolveGames::TEACH, ResolveGames::ROBIN), 0, 'deck', 30);
        [$teach, $burgess] = FieldGames::place($teach, 0, 'OP09-086');
        $trash = $teach->state->seat(0)->zone(ZoneKind::Trash)->count();
        self::assertGreaterThanOrEqual(4, $trash);
        $power = $readers->power->of($teach->state, 0, $teach->state->seat(0)->cardsById()[$burgess]);
        self::assertSame(5000 + intdiv($trash, 4) * 1000, $power);
    }

    /**
     * OP16-003 « [Your Turn] Your Leader gains [Double Attack] and +2000 power. » — a permanent on `your` `leader`,
     * valid during its seat's turn only (10.2.11.1).
     */
    public function test_a_permanent_on_your_leader_during_your_turn(): void
    {
        $readers = FieldGames::readers();
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game] = FieldGames::place($game, 0, 'OP16-003');
        [$game] = FieldGames::place($game, 1, 'OP16-003');
        $mine = $game->state->seat(0)->zone(ZoneKind::Leader)->cards[0];
        $theirs = $game->state->seat(1)->zone(ZoneKind::Leader)->cards[0];

        self::assertSame(7000, $readers->power->of($game->state, 0, $mine));
        self::assertTrue($readers->keywords->has($game->state, 0, $mine, EffectKeyword::DoubleAttack));
        self::assertSame(5000, $readers->power->of($game->state, 1, $theirs), 'not its turn');
        self::assertFalse($readers->keywords->has($game->state, 1, $theirs, EffectKeyword::DoubleAttack));
    }

    /**
     * OP09-106 « [Trigger] If your Leader is [Nico Robin], draw 3 cards and trash 2 cards from your hand. » — the
     * condition `is` on the Leader's English name: the Robin Leader is, the Kaido Leader is not.
     */
    public function test_a_condition_on_the_leader_s_name(): void
    {
        $condition = null;
        foreach ((new ArtefactFiles())->effects('OP09-106') as $effect) {
            if ('g0' === $effect->id()) {
                $condition = $effect->instructions()[0]->node('condition');
            }
        }
        self::assertNotNull($condition);
        $conditions = FieldGames::readers()->conditions;
        self::assertNull($conditions->gap($condition));
        $robin = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO)->state;
        self::assertTrue($conditions->holds($robin, 0, $condition));
        self::assertFalse($conditions->holds($robin, 1, $condition));
    }

    /**
     * What another card in play does to a K.O. is evaluated at the K.O. (fiche 3.6.5): OP09-086 « This Character
     * cannot be K.O.'d by your opponent's effects. » no longer skips OP17-016 Rakuyo's « K.O. up to 2 of your
     * opponent's Characters with 2000 base power or less » — it executes. OP17-095's « If one of your Characters
     * would be removed from the field by your opponent's effect, you may place 3 cards from your trash at the bottom
     * of your deck in any order instead » (a K.O. leaves the field, 4.11.2) is a replacement whose action is not
     * applied: the effect is still skipped, named.
     */
    public function test_a_prohibition_of_a_ko_is_evaluated_a_replacement_not_applied_skips(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$guarded] = FieldGames::place($game, 1, 'OP09-086');
        [$guarded, $rakuyo] = ResolveGames::inHand($guarded, 0, 'OP17-016');
        $played = ResolveGames::play($guarded, $rakuyo);
        self::assertSame(EffectOutcome::EXECUTED, $played->state->resolution->outcomes[0]->status);

        [$replaced] = FieldGames::place($game, 1, 'OP17-095');
        [$replaced, $rakuyo] = ResolveGames::inHand($replaced, 0, 'OP17-016');
        self::assertSame(
            'remplacement `would leave` : action `place` de 3 cartes de la Défausse dans l\'ordre choisi, le choix des '
                . 'cartes puis de leur ordre n\'est pas écrit (8.4.4.1, 3.1.7)',
            $this->missing(ResolveGames::play($replaced, $rakuyo)),
        );
    }

    private function missing(LiveGame $game): ?string
    {
        return $game->state->resolution->outcomes[0]->missing ?? null;
    }
}
