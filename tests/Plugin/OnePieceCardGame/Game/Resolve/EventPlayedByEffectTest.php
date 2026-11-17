<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Play\PlayedEvents;
use App\Plugin\OnePieceCardGame\Game\Play\PlayEffects;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.6 — ADR 0254 (« play 1 card » designates a card of any category) and ADR 0255 (playing an Event engages
 * the cost of the effect played), on REAL cards of the decks: OP17-012 Blenheim « [On K.O.] Play up to 1 card with a
 * cost of 1 and a type including "Whitebeard Pirates" from your hand. », and OP15-078 Mamaragan « [Main] DON!! −2:
 * Draw 1 card. Then, rest up to 1 of your opponent's Characters with 5000 power or less. ».
 */
final class EventPlayedByEffectTest extends TestCase
{
    private const string BLENHEIM = 'OP17-012';
    private const string IZO = 'OP16-002';
    private const string NOT_TIME = 'OP17-019';
    private const string GA_HA = 'OP17-017';
    private const string MAMARAGAN = 'OP15-078';
    private const string NOJIKO = 'EB05-057';
    private const string NAMI = 'EB05-055';
    private const string OTHER = 'OP14-108';   // <Slash>, {Former Roger Pirates}: no « Whitebeard Pirates »

    /**
     * Blenheim K.O.'d in a battle, its owner holding OP16-002 Izo (a Character), OP17-019 (an Event `[Main]`) and
     * OP17-017 (an Event `[Counter]`), all of cost 1 and « Whitebeard Pirates »: the three are offered, beside « ne
     * rien choisir », and nothing else of the hand.
     */
    public function test_a_play_of_any_card_offers_a_character_and_both_events(): void
    {
        [$asked, $hand] = self::blenheimKnockedOut();

        self::assertSame([RequestKind::Target, 1], [$asked->state->pending?->kind, $asked->state->pending?->seat]);
        sort($hand);
        $expected = ['choose_nothing', ...array_map(static fn (string $id): string => 'choose_target:' . $id, $hand)];
        self::assertSame($expected, ResolveGames::ids($asked), 'in the order of the identities');
    }

    /**
     * OP17-019 chosen: activated without paying its cost (ADR 0252) — on top of the trash, no DON!! moved — and its
     * `[Main]` resolves outside the Main phase (10.2.3.1.1) in the window `played_by_effect`: « Look at 5 cards from
     * the top of your deck; reveal up to 1 card with a type including "Whitebeard Pirates" and add it to your hand.
     * Then, place the rest at the bottom of your deck in any order. » — EXECUTED since the AST writes the source of
     * its `reveal` (E4/5.1.2): the five top cards looked at, only the « Whitebeard Pirates » one offered, added to the
     * hand, the four others at the bottom in the order chosen.
     */
    public function test_an_event_main_chosen_goes_to_the_trash_and_its_effect_searches_the_deck(): void
    {
        [$asked, [, $notTime]] = self::blenheimKnockedOut();
        $asked = self::deckTop($asked, 1, [self::OTHER, self::IZO, self::OTHER, self::OTHER, self::OTHER]);
        $looked = array_slice($asked->state->seat(1)->zone(ZoneKind::Deck)->ids(), 0, 5);
        $dons = self::dons($asked);

        $searching = ResolveGames::answer($asked, 'choose_target:' . $notTime);

        self::assertSame($notTime, $searching->state->seat(1)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertNotContains($notTime, $searching->state->seat(1)->zone(ZoneKind::Hand)->ids());
        self::assertSame($dons, self::dons($searching), 'its cost is not paid (ADR 0252)');
        self::assertSame([RequestKind::Target, 1], [$searching->state->pending?->kind, $searching->state->pending?->seat]);
        self::assertSame($looked, $searching->state->resolution->current?->designated['t0.i0.target']);
        self::assertSame(['choose_nothing', 'choose_target:' . $looked[1]], ResolveGames::ids($searching));

        $ordering = ResolveGames::answer($searching, 'choose_target:' . $looked[1]);
        self::assertContains($looked[1], $ordering->state->seat(1)->zone(ZoneKind::Hand)->ids(), 'revealed, added');
        $rest = [$looked[0], $looked[2], $looked[3], $looked[4]];
        $done = ResolveGames::answer($ordering, 'place_in_order:' . implode(',', $rest));

        self::assertSame($rest, array_slice($done->state->seat(1)->zone(ZoneKind::Deck)->ids(), -4));
        self::assertSame([], self::outcomes($done), 'what the last fact opened: nothing');
        self::assertContains(
            [self::NOT_TIME, PlayEffects::BY_EFFECT, EffectOutcome::EXECUTED, null, null],
            self::outcomes($searching),
            'written by the fact that played it',
        );
        self::replayed($done);
    }

    /** @param list<string> $numbers the top cards of `$seat`'s deck renamed, top first */
    private static function deckTop(LiveGame $game, int $seat, array $numbers): LiveGame
    {
        return PlayGames::arranged($game, $seat, static function (array $data) use ($numbers): array {
            foreach ($numbers as $position => $number) {
                $data['zones']['deck'][$position]['card'] = $number;
            }

            return $data;
        });
    }

    /**
     * OP17-017 chosen outside a Counter step: it goes to the trash and its `[Counter]` is not activated — its window
     * is not met (10.2.4.1), and an effect that plays a card never activates a `[Contre]` (10.2.4.1.2).
     */
    public function test_an_event_counter_chosen_outside_a_counter_step_goes_to_the_trash_without_effect(): void
    {
        [$asked, [, , $gaHa]] = self::blenheimKnockedOut();

        $done = ResolveGames::answer($asked, 'choose_target:' . $gaHa);

        self::assertSame($gaHa, $done->state->seat(1)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertContains(
            [self::GA_HA, PlayEffects::BY_EFFECT, EffectOutcome::NOT_ACTIVATED, null, '10.2.4.1'],
            self::outcomes($done),
        );
        self::replayed($done);
    }

    /**
     * Fiche 3.6.8 — OP17-017 played by an effect DURING its player's Counter step: its `[Counter]` is not activated,
     * by 10.2.4.1.2 (« [Contre] ne peut pas être activé par un effet autre qu'un effet indiquant
     * « activez [Contre] » », ADR 0254, its last consequence) — no question any more, nothing resolved. The place
     * is called on the battle of the game moved to its Counter step: no game of the decks plays a card by an effect
     * at that step.
     */
    public function test_an_event_counter_played_by_an_effect_during_a_counter_step_is_not_activated_by_the_rule(): void
    {
        [$asked, [, , $gaHa]] = self::blenheimKnockedOut();
        $battle = $asked->state->battle;
        self::assertNotNull($battle);
        $countering = $asked->state->withBattle($battle->withStep(BattleStep::Counter));

        $texts = new ArtefactFiles();
        $cards = SetupGames::corpus();
        $events = new PlayedEvents($texts, $cards, Readers::of($cards, $texts)->filters);
        $played = (new PlayEffects($texts, $events))->playedByEffect($countering, 1, $gaHa);

        $outcomes = array_map(
            static fn (EffectOutcome $outcome): array => [$outcome->number, $outcome->status, $outcome->missing],
            array_slice($played->resolution->outcomes, count($countering->resolution->outcomes)),
        );
        self::assertSame([[self::GA_HA, EffectOutcome::NOT_ACTIVATED, '10.2.4.1.2']], $outcomes);
        self::assertSame($countering->resolution->queue, $played->resolution->queue, 'nothing queued');
    }

    /** Izo chosen: a Character, placed active in the Character area as before (3.7.3). */
    public function test_a_character_chosen_is_placed(): void
    {
        [$asked, [$izo]] = self::blenheimKnockedOut();

        $done = ResolveGames::answer($asked, 'choose_target:' . $izo);

        self::assertContains($izo, $done->state->seat(1)->zone(ZoneKind::Character)->ids());
        self::replayed($done);
    }

    /**
     * Mamaragan played from the hand with exactly 2 DON!! on the field: the play owes its `[Main]`'s `DON!! −2` with
     * its cost of 0 (ADR 0255) — one `pay` request, no « régler ou non » —, ONE `play_card` fact returning both to the
     * DON!! deck; then 1 card drawn and the opponent's EB05-057 Nojiko, printed « - » (0, ADR 0253), rested — not
     * EB05-055 Nami, 6000.
     */
    public function test_mamaragan_main_returns_two_don_draws_and_rests_a_character_of_5000_or_less(): void
    {
        [$game, $card, $nojiko, $nami] = self::mamaragan(2);
        self::assertContains('play_card:' . $card, PlayGames::ids($game));
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();
        $facts = $game->log->count();

        $asked = PlayGames::answer($game, 'play_card:' . $card);
        self::assertSame([RequestKind::Pay, 0, 2], [PlayGames::kind($asked), $asked->buffer->dueRest,
            $asked->buffer->dueReturn]);
        self::assertNotContains('decline_cost', PlayGames::ids($asked), 'the play is the action: no second question');
        $pay = array_values(array_filter(
            PlayGames::ids($asked),
            static fn (string $id): bool => str_starts_with($id, 'pay_cost:'),
        ));
        self::assertCount(1, $pay, 'two DON!! of one origin: one distribution');
        $paid = PlayGames::answer($asked, $pay[0]);

        $fact = $paid->log->facts[$facts]->toArray();
        self::assertSame(['play_card', 0, 2], [$fact['kind'], $fact['payment']['rest'],
            count($fact['payment']['return'])]);
        self::assertCount(10, $paid->state->seat(0)->donsIn(DonState::Deck), 'both back to the DON!! deck');
        self::assertSame($hand, $paid->state->seat(0)->zone(ZoneKind::Hand)->count(), 'Mamaragan out, 1 drawn');
        self::assertSame(['choose_nothing', 'choose_target:' . $nojiko], ResolveGames::ids($paid));

        $done = ResolveGames::answer($paid, 'choose_target:' . $nojiko);

        $characters = $done->state->seat(1)->zone(ZoneKind::Character)->cards;
        $orientations = [];
        foreach ($characters as $character) {
            $orientations[$character->id] = $character->orientation;
        }
        self::assertSame([$nojiko => Orientation::Rested, $nami => Orientation::Active], $orientations);
        self::assertSame($card, $done->state->seat(0)->zone(ZoneKind::Trash)->ids()[0]);
        self::replayed($done);
    }

    /** One DON!! on the field: its `[Main]`'s `DON!! −2` is unpayable, Mamaragan is not offered (8.3.1.3). */
    public function test_mamaragan_is_not_offered_for_its_main_with_one_don(): void
    {
        [$game, $card] = self::mamaragan(1);

        self::assertNotContains('play_card:' . $card, PlayGames::ids($game));
    }

    /**
     * Turn 5, Robin (seat 0) attacks Blenheim (seat 1, rested) with a DON!! on its Leader; seat 1's hand is Izo,
     * OP17-019, OP17-017, then cards of no « Whitebeard Pirates » type: Blenheim is K.O.'d, its `[On K.O.]` asks.
     *
     * @return array{0: LiveGame, 1: list<string>} the game asked, and Izo, OP17-019, OP17-017
     */
    private static function blenheimKnockedOut(): array
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::TEACH);
        [$game, $blenheim] = FieldGames::place($game, 1, self::BLENHEIM, 'rested');
        $game = BattleGames::withoutCounters($game, 1);
        $game = PlayGames::arranged($game, 1, static function (array $data): array {
            foreach ([self::IZO, self::NOT_TIME, self::GA_HA] as $number) {
                $card = array_shift($data['zones']['deck']);
                $card['card'] = $number;
                $data['zones']['hand'][] = $card;
            }

            return $data;
        });
        $hand = $game->state->seat(1)->zone(ZoneKind::Hand)->ids();
        [$game] = FieldGames::give($game, 0, 's0-c00');

        $declared = PlayGames::answer($game, 'declare_attack:s0-c00');
        $asked = BattleGames::declined(PlayGames::answer($declared, 'attack_target:' . $blenheim));
        self::assertContains($blenheim, $asked->state->seat(1)->zone(ZoneKind::Trash)->ids());

        return [$asked, $hand];
    }

    /**
     * Turn 5, Kaido (seat 0) asked `main` with `$dons` active DON!! — the others in its DON!! deck — and Mamaragan in
     * hand; seat 1 holds EB05-057 Nojiko and EB05-055 Nami, active.
     *
     * @return array{0: LiveGame, 1: string, 2: string, 3: string} the game, Mamaragan, Nojiko, Nami
     */
    private static function mamaragan(int $dons): array
    {
        $game = ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN);
        [$game, $nojiko] = FieldGames::place($game, 1, self::NOJIKO);
        [$game, $nami] = FieldGames::place($game, 1, self::NAMI);
        [$game, $card] = ResolveGames::inHand($game, 0, self::MAMARAGAN);
        $game = PlayGames::arranged($game, 0, static function (array $data) use ($dons): array {
            foreach ($data['don'] as $index => $don) {
                $data['don'][$index] = ['id' => $don['id'], 'state' => $index < $dons ? 'active' : 'deck'];
            }

            return $data;
        });

        return [$game, $card, $nojiko, $nami];
    }

    /** @return array<string, string> each DON!! of both seats and its state */
    private static function dons(LiveGame $game): array
    {
        $dons = [];
        foreach ([0, 1] as $seat) {
            foreach ($game->state->seat($seat)->dons as $don) {
                $dons[$don->id] = $don->state->value . ($don->holder ?? '');
            }
        }

        return $dons;
    }

    /** @return list<array{0: string, 1: string, 2: string, 3: string|null, 4: string|null}> the last fact's outcomes */
    private static function outcomes(LiveGame $game): array
    {
        return array_map(
            static fn (EffectOutcome $outcome): array => [$outcome->number, $outcome->window, $outcome->status,
                $outcome->cause, $outcome->missing],
            $game->state->resolution->outcomes,
        );
    }

    private static function replayed(LiveGame $game): void
    {
        self::assertSame([], GameStateInvariants::violations($game->state));
        self::assertSame(SetupGames::bytes($game->state), SetupGames::bytes(SetupGames::referee()->replay($game->log)));
    }
}
