<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\EndCause;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.2 — the executor on REAL cards of the decks: `[On Play]` resolved instruction after instruction, the three
 * verbs, the « si », « jusqu'à », the effect skipped in full with its cause and what is missing (E5-8).
 */
final class ExecutorTest extends TestCase
{
    /** OP17-082 « [On Play] Draw 2 cards and trash 2 cards from your hand. » — draw, then a `target` request. */
    public function test_draw_two_then_trash_two_chosen_by_the_player(): void
    {
        [$game, $sanji] = ResolveGames::inHand(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0, 'OP17-082');
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();
        $deck = $game->state->seat(0)->zone(ZoneKind::Deck)->ids();

        $asked = ResolveGames::play($game, $sanji);

        self::assertSame(RequestKind::Target, $asked->state->pending?->kind);
        self::assertSame(0, $asked->state->pending->seat);
        self::assertSame([$sanji], $asked->state->pending->about);
        self::assertSame(2, $asked->state->pending->amount);
        $inHand = $asked->state->seat(0)->zone(ZoneKind::Hand)->ids();
        self::assertCount($hand - 1 + 2, $inHand);
        self::assertSame(array_slice($deck, 0, 2), array_slice($inHand, -2), 'the two top cards, drawn');
        self::assertSame($this->outcome($sanji, 'OP17-082', 't1'), $this->outcomes($asked));
        $offer = SetupGames::referee()->offer($asked);
        self::assertSame([], $offer?->actions, 'an exact number: nothing is not an answer');
        self::assertCount(1, $offer->arrangements, 'ADR 0310: one verified answer, not every pair in both orders');
        $arrangement = $offer->arrangements[0];
        self::assertSame([ActionKind::ChooseTarget, $inHand, [2], false], [$arrangement->kind, $arrangement->candidates,
            $arrangement->sizes, $arrangement->sides]);
        self::assertFalse(
            SetupGames::referee()->answer($asked, 0, 'choose_target:' . $inHand[0] . ',' . $inHand[0])
                ->verdict->isAccepted(),
            'a card selected twice is refused',
        );

        $chosen = [$inHand[3], $inHand[0]]; // ADR 0302: selected out of the hand's order, they stack as selected
        $done = ResolveGames::answer($asked, 'choose_target:' . implode(',', $chosen));

        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertTrue($done->state->resolution->isEmpty(), 'nothing outlives the resolution');
        self::assertCount($hand + 1 - 2, $done->state->seat(0)->zone(ZoneKind::Hand)->ids());
        self::assertSame(array_reverse($chosen), array_slice($done->state->seat(0)->zone(ZoneKind::Trash)->ids(), 0, 2));
        self::assertSame(['play_card', 'respond_to_effect'], $this->kinds($done));
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** A resolution interrupted by a request is part of the game: a rewind finds it, to the byte. */
    public function test_a_rewind_finds_the_resolution_where_it_stopped(): void
    {
        [$game, $sanji] = ResolveGames::inHand(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0, 'OP17-082');
        $asked = ResolveGames::play($game, $sanji);
        $done = ResolveGames::answer($asked, ResolveGames::ids($asked)[0]);

        $back = SetupGames::referee()->rewind($done, 1);

        self::assertSame(SetupGames::bytes($asked->state), SetupGames::bytes($back->state));
        self::assertSame(1, $back->state->resolution->current?->next, 'the draw done, the trash to come');
        self::assertSame(SetupGames::bytes($asked->state), SetupGames::bytes(GameState::fromArray(
            json_decode(SetupGames::bytes($asked->state), true, flags: JSON_THROW_ON_ERROR),
        )));
    }

    /**
     * OP11-083 « [On Play] Trash 2 cards from your hand. » — with two cards left, which cards is no choice, their order
     * is (3.1.7, ADR 0302): one verified answer asks it (ADR 0310), and the cards stack in the order of selection.
     */
    public function test_trash_from_a_hand_of_two_asks_only_the_order(): void
    {
        $game = ResolveGames::keep(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0, 'hand', 3);
        [$game, $caribou] = ResolveGames::inHand($game, 0, 'OP11-083');
        $left = array_values(array_diff($game->state->seat(0)->zone(ZoneKind::Hand)->ids(), [$caribou]));

        $asked = ResolveGames::play($game, $caribou);
        $selected = [$left[1], $left[0]];
        self::assertSame(['choose_target:' . implode(',', $left)], ResolveGames::ids($asked));
        self::assertSame([[2], $left], [ResolveGames::arrangements($asked)[0]->sizes,
            ResolveGames::arrangements($asked)[0]->candidates]);
        $done = ResolveGames::answer($asked, 'choose_target:' . implode(',', $selected));

        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame([], $done->state->seat(0)->zone(ZoneKind::Hand)->ids());
        self::assertSame(
            [$left[0], $left[1]],
            array_slice($done->state->seat(0)->zone(ZoneKind::Trash)->ids(), 0, 2),
            'the last selected on top',
        );
        self::assertTrue($done->state->resolution->isEmpty(), 'nothing outlives the resolution');
    }

    /** 1.3.2: trashing two cards from an empty hand is an impossible action — the effect is executed, nothing moves. */
    public function test_trash_from_an_empty_hand_is_executed_and_does_nothing(): void
    {
        $game = ResolveGames::keep(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0, 'hand', 1);
        [$game, $caribou] = ResolveGames::inHand($game, 0, 'OP11-083');
        $trash = $game->state->seat(0)->zone(ZoneKind::Trash)->ids();

        $done = ResolveGames::play($game, $caribou);

        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame($trash, $done->state->seat(0)->zone(ZoneKind::Trash)->ids());
        self::assertSame($this->outcome($caribou, 'OP11-083', 't1'), $this->outcomes($done));
    }

    /**
     * OP09-081 « Your [On Play] effects are negated. »: Caribou played beside it is NOT ACTIVATED, by the rule
     * (8.2.1.1, fiche 3.6.5) — and the same Leader does not touch the OPPONENT's `[On Play]`, which « your » does not
     * name.
     */
    public function test_a_negation_in_play_skips_its_seat_s_on_play_and_only_them(): void
    {
        [$game, $caribou] = ResolveGames::inHand(ResolveGames::atTurnFive(ResolveGames::TEACH, ResolveGames::ROBIN), 0, 'OP11-083');
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();

        $done = ResolveGames::play($game, $caribou);

        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame($hand - 1, $done->state->seat(0)->zone(ZoneKind::Hand)->count(), 'nothing trashed');
        self::assertSame([['seat' => 0, 'card' => $caribou, 'number' => 'OP11-083', 'effect' => 't1',
            'window' => 'on_play', 'status' => 'not_activated', 'missing' => '8.2.1.1']], $this->outcomes($done));

        [$other, $sanji] = ResolveGames::inHand(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::TEACH), 0, 'OP17-082');
        self::assertSame(RequestKind::Target, ResolveGames::play($other, $sanji)->state->pending?->kind);
    }

    /**
     * An effect in play whose category the AST did not read: what it does is unknown, every effect is skipped. No card
     * of the decks has one since E4/5.1.2 — `OP12-081` `t1`, the Koala Leader's « This effect can be activated when … »,
     * is automatic —, so the gap is proved on that artefact with its category taken out (`UncategorisedTexts`); on the
     * real one, OP17-082 « [On Play] Draw 2 cards and trash 2 cards from your hand. » draws two and asks the two to trash.
     */
    public function test_an_unread_effect_in_play_skips_with_the_cause_ast(): void
    {
        [$game, $sanji] = ResolveGames::inHand(ResolveGames::atTurnFive(ResolveGames::KOALA, ResolveGames::ROBIN), 0, 'OP17-082');
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();

        $read = ResolveGames::play($game, $sanji);
        self::assertSame($hand + 1, $read->state->seat(0)->zone(ZoneKind::Hand)->count(), 'two drawn');
        self::assertSame([RequestKind::Target, 0], [$read->state->pending?->kind, $read->state->pending?->seat]);
        self::assertSame(2, $read->state->pending?->amount, 'two to trash');

        $uncategorised = DraftRules::referee(SetupGames::corpus(), new UncategorisedTexts('OP12-081', 't1'));
        $done = ResolveGames::play($game, $sanji, $uncategorised);

        self::assertSame($hand - 1, $done->state->seat(0)->zone(ZoneKind::Hand)->count(), 'not one card drawn');
        $outcome = $this->outcomes($done)[0];
        self::assertSame('skipped', $outcome['status']);
        self::assertSame('ast', $outcome['cause']);
        self::assertSame('effet en jeu dont la catégorie n\'est pas lue', $outcome['missing']);
        self::assertSame('OP12-081 t1', $outcome['node']);
    }

    /** EB04-058 « [On Play] If you have 2 or less Life cards, add up to 1 card from the top of your deck to the top
     * of your Life cards. » — the « si » read on the Life, « jusqu'à » asked as a number, the card on TOP of the Life. */
    public function test_add_up_to_one_card_to_the_top_of_the_life_under_a_condition(): void
    {
        $game = ResolveGames::keep(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0, 'life', 2);
        [$game, $borsalino] = ResolveGames::inHand($game, 0, 'EB04-058');
        $top = $game->state->seat(0)->zone(ZoneKind::Deck)->ids()[0];
        $life = $game->state->seat(0)->zone(ZoneKind::Life)->ids();

        $asked = ResolveGames::play($game, $borsalino);

        self::assertSame(['choose_nothing', 'choose_target:' . $top], ResolveGames::ids($asked));
        self::assertSame(1, $asked->state->pending?->amount);
        $done = ResolveGames::answer($asked, 'choose_target:' . $top);
        self::assertSame([$top, ...$life], $done->state->seat(0)->zone(ZoneKind::Life)->ids());
        self::assertFalse($done->state->seat(0)->zone(ZoneKind::Life)->cards[0]->faceUp, 'face down (3.10.2)');
        $none = ResolveGames::answer($asked, 'choose_nothing');
        self::assertSame($life, $none->state->seat(0)->zone(ZoneKind::Life)->ids(), '« jusqu\'à » goes from 0');

        [$full, $other] = ResolveGames::inHand(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0, 'EB04-058');
        $unmet = ResolveGames::play($full, $other);
        self::assertSame(RequestKind::Main, $unmet->state->pending?->kind, 'four Life cards: the « si » fails');
        self::assertSame($full->state->seat(0)->zone(ZoneKind::Life)->ids(), $unmet->state->seat(0)->zone(ZoneKind::Life)->ids());
        self::assertSame($this->outcome($other, 'EB04-058', 't1'), $this->outcomes($unmet), 'executed, by the rules');
    }

    /** EB05-055 « [Your Turn] [On Play] If your Leader has the <Wisdom> attribute, add up to 1 card … to the top of your
     * Life cards. » — the Robin Leader is <Wisdom>, the Kaido Leader is not. */
    public function test_a_condition_on_the_leader_s_attribute(): void
    {
        [$game, $nami] = ResolveGames::inHand(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0, 'EB05-055');
        self::assertSame(RequestKind::Target, ResolveGames::play($game, $nami)->state->pending?->kind);

        [$other, $nami] = ResolveGames::inHand(ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN), 0, 'EB05-055');
        $done = ResolveGames::play($other, $nami);
        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame($other->state->seat(0)->zone(ZoneKind::Life)->ids(), $done->state->seat(0)->zone(ZoneKind::Life)->ids());
    }

    /** OP17-074 « [On Play] Add up to 1 DON!! card as rested from your DON!! deck. » — to the cost area, rested. */
    public function test_add_up_to_one_don_rested(): void
    {
        [$game, $yamato] = ResolveGames::inHand(ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN), 0, 'OP17-074');
        $inDeck = $game->state->seat(0)->donsIn(DonState::Deck);

        $asked = ResolveGames::play($game, $yamato);

        self::assertSame(['choose_nothing', 'choose_target:' . $inDeck[0]->id], ResolveGames::ids($asked));
        $done = ResolveGames::answer($asked, 'choose_target:' . $inDeck[0]->id);
        $don = array_values(array_filter($done->state->seat(0)->dons, static fn ($d): bool => $d->id === $inDeck[0]->id));
        self::assertSame(DonState::Rested, $don[0]->state);
        self::assertCount(count($inDeck) - 1, $done->state->seat(0)->donsIn(DonState::Deck));
    }

    /**
     * OP16-048 « [On Play] If your Leader has the {Impel Down} type, draw 1 card and play up to 1 [Prisoner of Impel
     * Down] card from your hand »: the `play` of a « card » is no gap any more (ADR 0254), and its own second effect is
     * read since E4/5.1.2 (« This effect can be activated when your opponent attacks », automatic): the effect runs,
     * and with the Robin Leader (no {Impel Down} type) the « If » holds neither the draw nor the play — the [Prisoner
     * of Impel Down] in hand stays there. OP17-086's cost
     * (« You may trash 1 {Elbaph} type card from your hand »), with no such card in hand: not activated (8.3.1.3).
     */
    public function test_a_verb_or_a_cost_the_engine_does_not_execute_is_skipped_whole(): void
    {
        $turnFive = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $buggy] = ResolveGames::inHand($turnFive, 0, 'OP16-048');
        $game = PlayGames::arranged($game, 0, static function (array $data): array {
            $data['zones']['hand'][1]['card'] = 'OP16-042'; // [Prisoner of Impel Down]

            return $data;
        });
        $prisoner = $game->state->seat(0)->zone(ZoneKind::Hand)->cards[1]->id;
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();
        $done = ResolveGames::play($game, $buggy);
        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame($hand - 1, $done->state->seat(0)->zone(ZoneKind::Hand)->count(), 'nothing drawn');
        self::assertContains($prisoner, $done->state->seat(0)->zone(ZoneKind::Hand)->ids(), 'nothing played');
        self::assertSame($this->outcome($buggy, 'OP16-048', 't0'), $this->outcomes($done), 'executed, by the rules');

        [$game, $nami] = ResolveGames::inHand(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0, 'OP17-086');
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();
        $done = ResolveGames::play($game, $nami);
        self::assertSame($hand - 1, $done->state->seat(0)->zone(ZoneKind::Hand)->count(), 'no card drawn');
        self::assertSame(['not_activated', '8.3.1.3'], [$this->outcomes($done)[0]['status'] ?? null,
            $this->outcomes($done)[0]['missing'] ?? null]);
    }

    /**
     * An Event's `[Main]` joins the queue (fiche 3.4) and resolves from the trash — OP16-058 « [Main] If you have 10
     * DON!! cards on your field, all of your [Prisoner of Impel Down] cards' base power becomes 7000 during this
     * turn. », a value FIXED that the engine reads since fiche 3.6.11 (`FixedValueTest`): ten DON!! on the field, it is
     * played, its effect resolves from the trash; five, its head « si » is false: the Event is offered, said idle (ADR
     * 0309, fiche 3.6.16).
     */
    public function test_an_event_s_main_effect_resolves_from_the_trash(): void
    {
        [$game, $event] = ResolveGames::inHand(ResolveGames::atTurnFive(ResolveGames::TEACH, ResolveGames::ROBIN), 0, 'OP16-058');
        self::assertContains('play_card:' . $event, ResolveGames::idle($game), 'five DON!!: offered, idle');
        $game = FieldGames::allDon($game, 0);

        $done = ResolveGames::play($game, $event);

        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame($event, $done->state->seat(0)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertSame(['main', 'executed'], [$this->outcomes($done)[0]['window'] ?? null,
            $this->outcomes($done)[0]['status'] ?? null]);
    }

    /** 9.1.2, 1.3.2: drawing two from a deck of one draws one; the empty deck ends the game before the next clause. */
    public function test_the_rule_processing_runs_between_two_instructions(): void
    {
        $game = ResolveGames::keep(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0, 'deck', 1);
        [$game, $sanji] = ResolveGames::inHand($game, 0, 'OP17-082');
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();

        $done = ResolveGames::play($game, $sanji);

        self::assertSame(EndCause::EmptyDeck, $done->state->outcome?->cause);
        self::assertSame(1, $done->state->outcome->winner);
        self::assertNull($done->state->pending, 'no trash asked: the game is over');
        self::assertSame($hand - 1 + 1, $done->state->seat(0)->zone(ZoneKind::Hand)->count());
    }

    /** 8.1.2 — « You may » asks a `choice`, refused by what it refuses; declined, the clause is not applied. */
    public function test_you_may_is_a_choice_and_declining_skips_the_clause(): void
    {
        $referee = DraftRules::referee(SetupGames::corpus(), new OptionalTexts('OP17-082', 't1.i0'));
        [$game, $sanji] = ResolveGames::inHand(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0, 'OP17-082');
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();

        $asked = ResolveGames::play($game, $sanji, $referee);

        self::assertSame(RequestKind::Choice, $asked->state->pending?->kind);
        self::assertSame(['apply_effect', 'decline_effect'], ResolveGames::ids($asked, $referee));
        $declined = ResolveGames::answer($asked, 'decline_effect', $referee);
        self::assertSame(RequestKind::Target, $declined->state->pending?->kind, 'the trash comes, no card drawn');
        self::assertSame($hand - 1, $declined->state->seat(0)->zone(ZoneKind::Hand)->count());
        $applied = ResolveGames::answer($asked, 'apply_effect', $referee);
        self::assertSame($hand + 1, $applied->state->seat(0)->zone(ZoneKind::Hand)->count());
    }

    /** @return list<array<string, int|string>> */
    private function outcomes(LiveGame $game): array
    {
        return array_map(static fn (EffectOutcome $outcome): array => $outcome->toArray(), $game->state->resolution->outcomes);
    }

    /** @return list<array<string, int|string>> one effect executed */
    private function outcome(string $card, string $number, string $effect): array
    {
        return [['seat' => 0, 'card' => $card, 'number' => $number, 'effect' => $effect, 'window' => 'on_play',
            'status' => 'executed']];
    }

    /** @return list<string> */
    private function kinds(LiveGame $game): array
    {
        return array_map(static fn ($fact): string => $fact->kind->value, $game->log->facts);
    }
}
