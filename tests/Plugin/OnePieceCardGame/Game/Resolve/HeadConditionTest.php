<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\Conditions;
use App\Plugin\OnePieceCardGame\Game\Resolve\HeadCondition;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiches 3.6.13 and 3.6.16, ADR 0309 (which replaces ADR 0263) — an effect whose head « si » is false may be activated:
 * it is offered, its cost paid, nothing applied for the clause the « si » governs; the offer says it idle
 * (`LegalAction::$idle`), for a policy to decline (`Policy/NotForNothing`). The `[Activate: Main]` bounds are in
 * `OnlyCharactersTest` (OP16-022), `ThatCharacterTest` (OP09-093) and `NamesAndClauseTest` (EB04-031); an Event's
 * `[Main]` in `ExecutorTest` and `FixedValueTest` (OP16-058). Here: an Event's `[Counter]`, a « Then, if … » that is
 * not idle, an automatic effect whose head « si » is false, and « false » kept apart from « unreadable ».
 */
final class HeadConditionTest extends TestCase
{
    private const string FRIGHTEN = 'OP14-118'; // « [Counter] If you have 2 or less Life cards, up to 1 of … »
    private const string DRAW_THEN_IF = 'OP07-096'; // « [Main] Draw 1 card. Then, if you have 10 or more cards in … »
    private const string KAIDO_ON_PLAY = 'OP17-073'; // « [On Play] You may trash 1 card …: If your Leader …

    /**
     * OP14-118 at the Counter step: offered with two Life cards and with three (ADR 0309); with three its head « si »
     * is false, the action idle — activated, the card and its cost are spent and no Character is kept from attacking.
     */
    public function test_a_counter_whose_head_if_is_false_is_offered_and_idle(): void
    {
        foreach ([2 => false, 3 => true] as $life => $idle) {
            [$asked, $card] = self::counterStep($life);
            self::assertSame(RequestKind::Counter, PlayGames::kind($asked), 'a Character counter in hand');
            $action = self::action($asked, 'counter_event:' . $card);
            self::assertNotNull($action, $life . ' Life cards: offered');
            self::assertSame($idle, $action->idle, $life . ' Life cards');
        }

        $done = PlayGames::answer($asked, 'counter_event:' . $card);
        if (RequestKind::Pay === PlayGames::kind($done)) {
            $done = PlayGames::answer($done, 'pay_cost');
        }
        self::assertContains($card, $done->state->seat(1 - BattleGames::active($done))->zone(ZoneKind::Trash)->ids());
        self::assertSame([], $done->state->effects->effects, 'activated for nothing (ADR 0309)');
    }

    /**
     * OP07-096 « [Main] Draw 1 card. Then, if you have 10 or more cards in your trash, give … −3 cost … »: the « si »
     * opens the SECOND clause (`link: then`), not the effect — offered with an empty trash, it draws, and the « Then »
     * clause applies nothing (4.10.1, ADR 0259).
     */
    public function test_a_then_if_stays_proposed_and_its_first_clause_applies(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::TEACH, ResolveGames::ROBIN), 0);
        [$game, $event] = ResolveGames::inHand($game, 0, self::DRAW_THEN_IF);
        $game = ResolveGames::keep($game, 0, 'trash', 0);
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();
        self::assertNull(HeadCondition::of(self::effect(self::DRAW_THEN_IF)));
        self::assertContains('play_card:' . $event, ResolveGames::ids($game));

        $done = ResolveGames::play($game, $event);

        self::assertSame($hand, $done->state->seat(0)->zone(ZoneKind::Hand)->count(), 'one played, one drawn');
        self::assertSame([], $done->state->effects->effects, 'no −3 cost: the « Then, if » clause is blocked');
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * OP17-073 « [On Play] You may trash 1 card from your hand: If your Leader has the {Animal Kingdom Pirates} type,
     * add up to 1 DON!! card as active … », played under Robin's Leader (no {Animal Kingdom Pirates}): an AUTOMATIC
     * effect with a cost before its « si » (8.1.3.1, ADR 0264): its cost is asked whatever the condition, the « si »
     * read after it.
     */
    public function test_an_automatic_effect_whose_head_if_is_false_still_asks_its_cost(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $card] = ResolveGames::inHand($game, 0, self::KAIDO_ON_PLAY);
        $deck = count($game->state->seat(0)->donsIn(DonState::Deck));

        $asked = ResolveGames::play($game, $card);

        self::assertSame(RequestKind::Choice, $asked->state->pending?->kind, 'the « You may » cost, asked');
        self::assertSame([$card], $asked->state->pending->about);
        self::assertContains('apply_effect', ResolveGames::ids($asked));
        self::assertNotNull(HeadCondition::of(self::effect(self::KAIDO_ON_PLAY)));
        self::assertCount($deck, $asked->state->seat(0)->donsIn(DonState::Deck));
    }

    /**
     * « False » is not « unreadable »: OP16-022's « the only Characters on your field » read with no field reader is a
     * gap of `Conditions`, never a false « si » — and read with one, on a field with no Character, it is false.
     */
    public function test_an_unreadable_head_if_is_never_false(): void
    {
        $game = ResolveGames::atTurnFive('demonstration-luffy-vert-bleu', 'demonstration-ace-rouge');
        $effect = self::effect('OP16-022');
        self::assertSame([], $game->state->seat(0)->zone(ZoneKind::Character)->cards);

        $blind = new HeadCondition(new Conditions(SetupGames::corpus()));
        $read = new HeadCondition(FieldGames::readers()->conditions);

        self::assertFalse($blind->fails($game->state, 0, 's0-c00', $effect));
        self::assertTrue($read->fails($game->state, 0, 's0-c00', $effect));
    }

    private static function action(LiveGame $game, string $id): ?LegalAction
    {
        foreach (SetupGames::referee()->offer($game)->actions ?? [] as $action) {
            if ($id === $action->id) {
                return $action;
            }
        }

        return null;
    }

    private static function effect(string $number): CompiledEffect
    {
        return (new ArtefactFiles())->effects($number)[0];
    }

    /**
     * Kaido's attack on Robin's Leader at turn 3, the defender holding OP14-118 and a Character with a Counter, its
     * Life kept to `$life`: the `counter` request.
     *
     * @return array{0: \App\Plugin\OnePieceCardGame\Game\LiveGame, 1: string}
     */
    private static function counterStep(int $life): array
    {
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);
        $defender = 1 - $attacker;
        [$game, $card] = ResolveGames::inHand($game, $defender, self::FRIGHTEN);
        $game = ResolveGames::keep($game, $defender, 'life', $life);
        $declared = PlayGames::answer($game, 'declare_attack:' . sprintf('s%d-c00', $attacker));
        $asked = BattleGames::leaderActionDeclined(
            PlayGames::answer($declared, 'attack_target:' . sprintf('s%d-c00', $defender)),
        );
        while (RequestKind::Block === PlayGames::kind($asked)) {
            $asked = PlayGames::answer($asked, 'no_block');
        }

        return [$asked, $card];
    }
}
