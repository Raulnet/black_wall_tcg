<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Cost\Restrictions;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\Effect\EffectKeyword;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectActivation;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectCheck;
use App\Plugin\OnePieceCardGame\Game\Resolve\FieldTargets;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Cost\CostGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Turn\TurnGames;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.9 — the name alone read on the field (ADR 0256), and what the second slice of the AST of the decks
 * unmasked, on REAL cards of the decks and their REAL artefacts: « choose one: » (OP17-112), a `play` of a list of
 * names (OP17-061), a DON!! added as active (OP17-073), « negate the effect of » a Character and « this Character was
 * played on this turn » (OP17-063, OP09-093), the reach of a « si » that changes nothing (OP16-021).
 */
final class SecondSliceTest extends TestCase
{
    private const string ACE_LIST = 'demonstration-ace-rouge';
    private const string LUFFY_LIST = 'demonstration-luffy-vert-bleu';
    private const string BUGGY = 'OP16-048';      // a Character named Buggy
    private const string LINLIN = 'OP17-112';     // [On Play] Draw 1 card, then choose one: • … • …
    private const string PERFORMERS = 'OP17-061'; // [Activate: Main] You may trash this Character: Play … [King] …
    private const string KING = 'EB04-031';
    private const string QUEEN = 'OP17-065';
    private const string HAWKINS = 'OP17-073';    // [On Play] … add up to 1 DON!! card as active from your DON!! deck.
    private const string KAIDO = 'OP17-063';      // [Activate: Main] … negate the effect of up to 1 …, and K.O. it.
    private const string AUGUR = 'OP09-083';      // cost 5, [On K.O.] Draw 1 card.
    private const string KUZAN = 'ST27-003';      // [Blocker], [On K.O.] …
    private const string MOBY_DICK = 'OP16-021';  // [On Play] If your Leader has the {Whitebeard Pirates} type, look …

    /**
     * ADR 0256 — OP16-058 « [Counter] Up to 1 of your [Buggy] gains +4000 power during this battle. »: the name alone
     * designates the cards of that name on its player's field, of any category; a Buggy in the hand is not offered.
     */
    public function test_a_name_alone_as_a_target_designates_the_field(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::TEACH, ResolveGames::ROBIN);
        [$game, $onField] = FieldGames::place($game, 0, self::BUGGY);
        [$game] = FieldGames::place($game, 1, self::BUGGY);
        [$game] = ResolveGames::inHand($game, 0, self::BUGGY);
        $effect = self::effect('OP16-058', 't1');
        $target = $effect->instructions()[0]->node('target');
        self::assertNotNull($target);
        self::assertNull(FieldTargets::gap($target, 'gains'));

        $current = new ResolvingEffect(new QueuedEffect(0, 's0-c00', 'OP16-058', 't1', 'counter'));
        $pick = (new FieldTargets(FieldGames::readers()->filters))->pick($game->state, $current, $target, 'gains');

        self::assertSame([$onField], $pick->candidates, 'its own field only, never the hand');
    }

    /** @return iterable<string, array{0: int}> */
    public static function options(): iterable
    {
        yield 'the top of the deck to the top of the Life' => [0];
        yield 'the top of the opponent\'s Life to its owner\'s hand' => [1];
    }

    /**
     * 8.4.4 « choisissez » — OP17-112 « [On Play] Draw 1 card, then choose one: • Add up to 1 card from the top of your
     * deck to the top of your Life cards. • Add up to 1 card from the top of your opponent's Life cards to the owner's
     * hand. »: one card drawn, the player asked which bullet (`choose_option`), then that bullet's « up to 1 »; the
     * other is not applied. Its own first effect, a permanent the AST does not read, is left out
     * (`WithoutEffectTexts`).
     */
    #[DataProvider('options')]
    public function test_choose_one_asks_the_bullet_then_applies_it_alone(int $option): void
    {
        $referee = DraftRules::referee(SetupGames::corpus(), new WithoutEffectTexts(self::LINLIN, 't0'));
        $game = TurnGames::heldTurns(ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN), 4);
        $game = FieldGames::allDon($game, 0);
        [$game, $linlin] = ResolveGames::inHand($game, 0, self::LINLIN);
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();
        $deck = $game->state->seat(0)->zone(ZoneKind::Deck)->ids();
        $myLife = $game->state->seat(0)->zone(ZoneKind::Life)->ids();
        $theirLife = $game->state->seat(1)->zone(ZoneKind::Life)->ids();
        $theirHand = $game->state->seat(1)->zone(ZoneKind::Hand)->ids();

        $asked = ResolveGames::play($game, $linlin, $referee);
        $pending = $asked->state->pending;
        self::assertSame([RequestKind::Choice, [$linlin]], [$pending?->kind, $pending?->about]);
        self::assertSame(['choose_option=0', 'choose_option=1'], ResolveGames::ids($asked, $referee));
        self::assertSame($hand, $asked->state->seat(0)->zone(ZoneKind::Hand)->count(), 'played one, drew one');

        $choosing = ResolveGames::answer($asked, 'choose_option=' . $option, $referee);
        $top = 0 === $option ? $deck[1] : $theirLife[0];
        self::assertSame(['choose_nothing', 'choose_target:' . $top], ResolveGames::ids($choosing, $referee));
        $done = ResolveGames::answer($choosing, 'choose_target:' . $top, $referee);

        $mine = $done->state->seat(0)->zone(ZoneKind::Life)->ids();
        $theirs = $done->state->seat(1);
        self::assertSame(0 === $option ? [$top, ...$myLife] : $myLife, $mine);
        self::assertSame(0 === $option ? $theirLife : array_slice($theirLife, 1), $theirs->zone(ZoneKind::Life)->ids());
        self::assertSame(0 === $option ? $theirHand : [...$theirHand, $top], $theirs->zone(ZoneKind::Hand)->ids());
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes($referee->replay($done->log)));
    }

    /**
     * 2.1.2, 10.2.1.3 — OP17-061 « [Activate: Main] You may trash this Character: Play up to 1 [King], [Queen], or
     * [Jack] from your hand. »: the cost trashes the card (not a K.O.: no window opens); the cards of the hand bearing
     * ONE of the names are offered, of any category, the others not; the one chosen is played without its cost.
     */
    public function test_a_play_of_a_list_of_names_offers_the_cards_bearing_one_of_them(): void
    {
        $game = TurnGames::heldTurns(ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN), 4);
        [$game, $performers] = CostGames::onField($game, 0, self::PERFORMERS);
        $others = array_fill(0, $game->state->seat(0)->zone(ZoneKind::Hand)->count(), self::HAWKINS);
        $game = CostGames::hand($game, 0, [0 => self::KING, 1 => self::QUEEN] + $others);
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->ids();

        $choosing = ResolveGames::answer($game, 'activate_effect:' . $performers . '=1');

        self::assertSame($performers, $choosing->state->seat(0)->zone(ZoneKind::Trash)->ids()[0], 'its cost');
        self::assertSame([], array_filter(
            $choosing->state->resolution->outcomes,
            static fn (EffectOutcome $outcome): bool => 'on_ko' === $outcome->window,
        ), 'trashed by its cost, not K.O.\'d');
        $offered = ['choose_nothing', 'choose_target:' . $hand[0], 'choose_target:' . $hand[1]];
        sort($offered);
        self::assertSame($offered, ResolveGames::ids($choosing));
        $done = ResolveGames::answer($choosing, 'choose_target:' . $hand[1]);
        self::assertContains($hand[1], $done->state->seat(0)->zone(ZoneKind::Character)->ids());
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * 3.9.3 — OP17-073 « [On Play] You may trash 1 card from your hand: If your Leader has the {Animal Kingdom
     * Pirates} type, add up to 1 DON!! card as active from your DON!! deck. »: the cost paid, one DON!! of the DON!!
     * deck to the cost area, ACTIVE.
     */
    public function test_a_don_added_as_active(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN);
        [$game, $hawkins] = ResolveGames::inHand($game, 0, self::HAWKINS);
        $asked = ResolveGames::play($game, $hawkins);
        self::assertSame(['apply_effect', 'decline_effect'], ResolveGames::ids($asked));
        $paying = ResolveGames::answer($asked, 'apply_effect');
        $choice = array_values(array_filter(
            ResolveGames::ids($paying),
            static fn (string $id): bool => str_starts_with($id, 'choose_target:'),
        ));
        $paid = ResolveGames::answer($paying, $choice[0]);
        if (RequestKind::Pay === ResolveGames::offerKind($paid)) {
            $paid = ResolveGames::answer($paid, 'pay_cost');
        }
        $deck = $paid->state->seat(0)->donsIn(DonState::Deck);
        $active = count($paid->state->seat(0)->donsIn(DonState::Active));
        self::assertSame(['choose_nothing', 'choose_target:' . $deck[0]->id], ResolveGames::ids($paid));

        $done = ResolveGames::answer($paid, 'choose_target:' . $deck[0]->id);

        self::assertCount(count($deck) - 1, $done->state->seat(0)->donsIn(DonState::Deck));
        self::assertCount($active + 1, $done->state->seat(0)->donsIn(DonState::Active));
        self::replayed($done);
    }

    /**
     * 8.2.1.1, 3.7.3 — OP17-063 « [Activate: Main] [Once Per Turn] DON!! −1: If this Character was played on this
     * turn, negate the effect of up to 1 of your opponent's Characters with a cost of 6 or less during this turn, and
     * K.O. it. »: played this turn, Van Augur (cost 5, « [On K.O.] Draw 1 card. ») is negated then K.O.'d — its
     * `[On K.O.]` is not activated (8.2.1.1), nothing drawn. On the field since an earlier turn, the head « si » is
     * false, but the effect prints a cost before it: it is proposed (ADR 0264), its DON!! −1 paid, its
     * `[Once Per Turn]` retained (10.2.13.1) — and its « si », read after the cost, still false: nothing negated,
     * nothing K.O.'d.
     *
     * @return iterable<string, array{0: bool}>
     */
    public static function arrivals(): iterable
    {
        yield 'played this turn' => [true];
        yield 'on the field since an earlier turn' => [false];
    }

    #[DataProvider('arrivals')]
    public function test_negate_the_effect_of_a_character_then_ko_it(bool $thisTurn): void
    {
        $game = TurnGames::heldTurns(ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::TEACH), 4);
        $game = FieldGames::allDon($game, 0);
        [$game, $augur] = CostGames::onField($game, 1, self::AUGUR);
        if ($thisTurn) {
            [$game, $kaido] = ResolveGames::inHand($game, 0, self::KAIDO);
            $game = ResolveGames::play($game, $kaido);
        } else {
            [$game, $kaido] = CostGames::onField($game, 0, self::KAIDO);
        }
        $theirHand = $game->state->seat(1)->zone(ZoneKind::Hand)->count();
        $inDeck = count($game->state->seat(0)->donsIn(DonState::Deck));
        $paying = ResolveGames::answer($game, 'activate_effect:' . $kaido . '=1');
        $pay = array_values(array_filter(
            ResolveGames::ids($paying),
            static fn (string $id): bool => str_starts_with($id, 'pay_cost'),
        ));
        $activated = ResolveGames::answer($paying, $pay[0]);
        if (!$thisTurn) { // ADR 0264: the cost proposed and paid, the « si » read after it — false, nothing applies
            self::assertSame(RequestKind::Main, $activated->state->pending?->kind);
            self::assertCount($inDeck + 1, $activated->state->seat(0)->donsIn(DonState::Deck), 'the DON!! −1 paid');
            self::assertContains($augur, $activated->state->seat(1)->zone(ZoneKind::Character)->ids());
            self::assertSame([], $activated->state->effects->toArray(), 'nothing negated');
            self::assertSame([['card' => $kaido, 'effect' => 't1']], $activated->state->resolution->activated);
            self::assertNotContains('activate_effect:' . $kaido . '=1', ResolveGames::ids($activated), '10.2.13');
            self::replayed($activated);

            return;
        }
        self::assertSame(['choose_nothing', 'choose_target:' . $augur], ResolveGames::ids($activated));

        $done = ResolveGames::answer($activated, 'choose_target:' . $augur);

        self::assertContains($augur, $done->state->seat(1)->zone(ZoneKind::Trash)->ids());
        self::assertSame($theirHand, $done->state->seat(1)->zone(ZoneKind::Hand)->count(), 'its [On K.O.] invalid');
        $augurs = array_values(array_filter(
            $done->state->resolution->outcomes,
            static fn (EffectOutcome $outcome): bool => self::AUGUR === $outcome->number,
        ));
        self::assertSame([[EffectOutcome::NOT_ACTIVATED, '8.2.1.1']], array_map(
            static fn (EffectOutcome $outcome): array => [$outcome->status, $outcome->missing],
            $augurs,
        ));
        self::assertSame([], $done->state->effects->toArray(), 'the invalidation fell with the card (3.1.6)');
        self::replayed($done);
    }

    /**
     * 8.2.1.1, 8.2.4 — a Character whose effects an effect in progress invalidates: its carried [Blocker] is off, and
     * every effect of it reads 8.2.1.1 (`Restrictions::failed()`, the one reading); a keyword another card grants it
     * stays (8.2.4).
     */
    public function test_a_card_negated_loses_its_own_effects_not_what_it_is_given(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::TEACH);
        [$game, $kuzan] = CostGames::onField($game, 1, self::KUZAN);
        $readers = FieldGames::readers();
        $card = $game->state->seat(1)->cardsById()[$kuzan];
        self::assertTrue($readers->keywords->has($game->state, 1, $card, EffectKeyword::Blocker));

        $negated = self::with($game->state, ['modifies' => 'negate', 'window' => 'all'], $kuzan);
        self::assertFalse($readers->keywords->has($negated, 1, $card, EffectKeyword::Blocker));
        foreach (self::texts()->effects(self::KUZAN) as $effect) {
            self::assertSame('8.2.1.1', Restrictions::failed($negated, 1, $kuzan, $effect->node));
        }
        $granted = self::with($negated, ['modifies' => 'keyword', 'keyword' => 'blocker'], $kuzan);
        self::assertTrue($readers->keywords->has($granted, 1, $card, EffectKeyword::Blocker), '8.2.4');
    }

    /**
     * OP09-093 « … negate the effect of up to 1 of your opponent's Characters and that Character cannot attack until
     * the end of your opponent's next turn. »: the duration printed once after « and » is carried by both instructions
     * since E4/5.1.3 (decided by Fable) — the `ast` gap this test pinned is gone; and since fiche 3.6.11 (second
     * slice), the reach of the « si » of its first clause (4.10.2) is moot: « that Character », the actor of the
     * prohibition, is an anaphora of the Character the « Then » clause designates (`ThatCharacterTest`) — no gap.
     */
    public function test_a_duration_printed_once_after_and_is_no_gap_any_more(): void
    {
        $effect = self::effect('OP09-093', 't1');
        $gap = self::check()->gap($effect);

        self::assertSame(['until_end_of_opponents_next_turn', 'until_end_of_opponents_next_turn'], array_map(
            static fn ($instruction): ?string => $instruction->string('duration'),
            array_slice($effect->instructions(), 1),
        ));
        self::assertNull($gap);
    }

    /**
     * 4.10.1, 4.10.2 — OP16-021 « [On Play] If your Leader has the {Whitebeard Pirates} type, look at 3 cards … and add
     * up to 1 card to your hand. Then, place the rest at the bottom of your deck in any order. »: beyond the clause
     * after the « si », only « the rest » of the cards looked at — none when the « si » fails —, so the two readings of
     * the reach give the same state: read in full. Under a Leader of another type, nothing is looked at, nothing asked.
     * Under the Whitebeard Leader, the three looked at, one added, two placed.
     */
    public function test_the_reach_of_a_si_that_changes_nothing_is_read(): void
    {
        self::assertNull(self::check()->gap(self::effect(self::MOBY_DICK, 't0')));

        $other = ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN);
        [$other, $stage] = ResolveGames::inHand($other, 0, self::MOBY_DICK);
        $deck = $other->state->seat(0)->zone(ZoneKind::Deck)->ids();
        $played = ResolveGames::play($other, $stage);
        self::assertSame(RequestKind::Main, $played->state->pending?->kind, 'nothing asked');
        self::assertSame($deck, $played->state->seat(0)->zone(ZoneKind::Deck)->ids());

        $whitebeard = ResolveGames::atTurnFive(self::ACE_LIST, self::LUFFY_LIST);
        [$whitebeard, $stage] = ResolveGames::inHand($whitebeard, 0, self::MOBY_DICK);
        $looked = array_slice($whitebeard->state->seat(0)->zone(ZoneKind::Deck)->ids(), 0, 3);
        $adding = ResolveGames::play($whitebeard, $stage);
        $offered = ['choose_nothing', ...array_map(static fn (string $id): string => 'choose_target:' . $id, $looked)];
        sort($offered);
        self::assertSame($offered, ResolveGames::ids($adding));
        $placing = ResolveGames::answer($adding, 'choose_target:' . $looked[1]);
        self::assertContains($looked[1], $placing->state->seat(0)->zone(ZoneKind::Hand)->ids());
        $done = ResolveGames::answer($placing, 'place_in_order:' . $looked[0] . ',' . $looked[2]);
        self::assertSame([$looked[0], $looked[2]], array_slice($done->state->seat(0)->zone(ZoneKind::Deck)->ids(), -2));
    }

    /** @param array<string, string> $modification */
    private static function with(GameState $state, array $modification, string $card): GameState
    {
        $data = $state->toArray();
        $data['effects'][] = ['seat' => 0, 'source' => ['card' => 's0-c00', 'effect' => 't0.i0']] + $modification
            + ['cards' => [$card], 'until' => 'this_turn'];

        return GameState::fromArray($data);
    }

    private static function check(): EffectCheck
    {
        return new EffectCheck(FieldGames::readers()->conditions, new EffectActivation(self::texts()));
    }

    private static function texts(): ArtefactFiles
    {
        return new ArtefactFiles();
    }

    private static function effect(string $number, string $id): CompiledEffect
    {
        foreach (self::texts()->effects($number) as $effect) {
            if ($id === $effect->id()) {
                return $effect;
            }
        }

        self::fail(sprintf('%s has no effect %s.', $number, $id));
    }

    /** The replay of a game's facts gives its state, byte for byte. */
    private static function replayed(LiveGame $game): void
    {
        self::assertSame(SetupGames::bytes($game->state), SetupGames::bytes(SetupGames::referee()->replay($game->log)));
    }
}
