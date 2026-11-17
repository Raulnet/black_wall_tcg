<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Policy\CpuAnswers;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Turn\TurnGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.4.1, ADR 0251 — the automatic effect whose cost is `DON!! −X` with no « You may »: the ACTION is optional,
 * its cost is not. On the three `[On Play]` cards of the Kaido list, each with its three answers: done (the cost
 * settled in full by origin, then the effect), not done (8.3.1.4: not activated, nothing returned), and a cost that
 * cannot be settled in full (8.3.1.3: no request at all). Seat 0 plays Kaido, at turn 9 with ten DON!!.
 */
final class OptionalActionTest extends TestCase
{
    /**
     * OP17-061 « [On Play] DON!! −1: If your Leader has the {Animal Kingdom Pirates} type, add up to 1 card from the top
     * of your deck to the top of your Life cards. » — asked, done: one DON!! back to the DON!! deck, the top card of the
     * deck on top of the Life cards.
     */
    public function test_lead_performers_done_returns_one_don_and_adds_to_the_life(): void
    {
        [$asked, $card] = $this->asked('OP17-061');
        $deck = $asked->state->seat(0)->zone(ZoneKind::Deck)->ids();
        $life = $asked->state->seat(0)->zone(ZoneKind::Life)->ids();

        $choosing = $this->done($asked, $card, 1);
        self::assertSame(['choose_nothing', 'choose_target:' . $deck[0]], ResolveGames::ids($choosing), 'up to 1');
        $done = ResolveGames::answer($choosing, 'choose_target:' . $deck[0]);

        self::assertSame([$deck[0], ...$life], $done->state->seat(0)->zone(ZoneKind::Life)->ids(), 'on top (4.6.3)');
        $this->assertDeclinedAndUnpayable($asked, $card, 't0');
    }

    /**
     * OP17-065 « [On Play] DON!! −1: Draw 1 card, and up to 2 of your opponent's Characters with a cost of 5 or less
     * cannot attack until the end of your opponent's next End Phase. » — done: one card drawn, the two Characters
     * chosen kept from attacking, for the duration printed (the effect is produced during its player's turn: the
     * opponent's next End Phase is the next one, `Turn/TurnDurations`).
     */
    public function test_queen_done_draws_and_keeps_two_characters_from_attacking(): void
    {
        [$asked, $card, $robin] = $this->asked('OP17-065', 2);
        $hand = $asked->state->seat(0)->zone(ZoneKind::Hand)->count();

        $choosing = $this->done($asked, $card, 1);
        self::assertSame(RequestKind::Target, $choosing->state->pending?->kind, 'up to 2: the player chooses');
        $done = ResolveGames::answer($choosing, 'choose_target:' . implode(',', $robin));

        self::assertSame($hand + 1, $done->state->seat(0)->zone(ZoneKind::Hand)->count());
        $effect = $done->state->effects->toArray()[0] ?? [];
        self::assertSame([$robin, 'until_end_of_opponents_next_end_phase'], [$effect['cards'] ?? null,
            $effect['until'] ?? null]);
        $this->assertDeclinedAndUnpayable($asked, $card, 't1');
    }

    /**
     * EB04-030 « [On Play] DON!! −2: If your Leader has the {Animal Kingdom Pirates} type, this Character gains [Rush]
     * during this turn. Then, rest up to 1 of your opponent's Characters with a cost of 7 or less. » — the Leader is
     * Kaido (Animal Kingdom Pirates): done, two DON!! back, the Character may attack this turn, one Robin Character
     * rested. One `pay_cost` per distribution of the two DON!! over their origins.
     */
    public function test_kaido_done_returns_two_don_gains_rush_and_rests(): void
    {
        [$asked, $card, $robin] = $this->asked('EB04-030', 1);

        $choosing = $this->done($asked, $card, 2);
        self::assertSame(['choose_nothing', 'choose_target:' . $robin[0]], ResolveGames::ids($choosing), 'up to 1');
        $done = ResolveGames::answer($choosing, 'choose_target:' . $robin[0]);

        self::assertSame(Orientation::Rested, $done->state->seat(1)->cardsById()[$robin[0]]->orientation);
        self::assertContains('declare_attack:' . $card, ResolveGames::ids($done), '[Rush] (10.1.1)');
        $this->assertDeclinedAndUnpayable($asked, $card, 't1');
    }

    /**
     * The card played at turn 9 by seat 0 (Kaido), `$characters` Robin Characters on the field of seat 1 (EB04-018,
     * cost 4, whose only effect is an `[On Play]`); its `[On Play]` asks seat 0 whether to do the action.
     *
     * @return array{0: LiveGame, 1: string, 2: list<string>} the game asked, the card, the Robin Characters
     */
    private function asked(string $number, int $characters = 0): array
    {
        $game = TurnGames::turns(ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN), 4);
        $robin = [];
        for ($index = 0; $index < $characters; ++$index) {
            [$game, $robin[]] = CostGames::onField($game, 1, 'EB04-018');
        }
        [$game, $card] = ResolveGames::inHand($game, 0, $number);
        $asked = ResolveGames::play($game, $card);

        self::assertSame([RequestKind::Choice, 0, [$card]], [$asked->state->pending?->kind,
            $asked->state->pending?->seat, $asked->state->pending?->about]);
        self::assertSame(['apply_effect', 'decline_effect'], ResolveGames::ids($asked), 'do the action or not');
        self::assertNull($this->outcome($asked, $card), 'executed or not: the player decides');
        sort($robin);

        return [$asked, $card, $robin];
    }

    /**
     * « Yes »: the cost settled in full through the buffer — one `pay_cost` per origin —, the effect executed, and its
     * first instruction asking what it designates.
     */
    private function done(LiveGame $asked, string $card, int $x): LiveGame
    {
        $inDeck = count($asked->state->seat(0)->donsIn(DonState::Deck));
        $paying = ResolveGames::answer($asked, 'apply_effect');
        $offer = SetupGames::referee()->offer($paying);
        self::assertNotNull($offer);
        self::assertSame([RequestKind::Pay, 0, $x], [$offer->request->kind, $paying->buffer->dueRest,
            $paying->buffer->dueReturn]);
        $pays = array_values(array_filter(
            array_map(static fn ($action): string => $action->id, CpuAnswers::of($offer)->actions ?? []),
            static fn (string $id): bool => str_starts_with($id, 'pay_cost'),
        ));
        self::assertNotEmpty($pays);

        $done = ResolveGames::answer($paying, $pays[0]);

        $fact = $done->log->facts[count($done->log->facts) - 1]->toArray();
        self::assertSame(['respond_to_effect', 'apply', $x], [$fact['kind'], $fact['option'] ?? null,
            count($fact['payment']['return'] ?? [])]);
        self::assertCount($inDeck + $x, $done->state->seat(0)->donsIn(DonState::Deck), 'returned (8.3.1.6)');
        self::assertCount(10, $done->state->seat(0)->dons);
        self::assertSame(EffectOutcome::EXECUTED, $this->outcome($done, $card)?->status);
        self::assertSame(RequestKind::Target, $done->state->pending?->kind);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));

        return $done;
    }

    /**
     * « No » (8.3.1.4): not activated, no DON!! returned, nothing else changed. A cost that cannot be settled in full
     * (8.3.1.3): no request. Playing the card leaves at least its cost (7 or 9) in DON!! on the field (8.3.1.6 counts the
     * rested ones), so a game never reaches it: the window is opened here on a field whose DON!! are all in the deck.
     */
    private function assertDeclinedAndUnpayable(LiveGame $asked, string $card, string $effect): void
    {
        $declined = ResolveGames::answer($asked, 'decline_effect');
        self::assertSame([EffectOutcome::NOT_ACTIVATED, '8.3.1.4'], [$this->outcome($declined, $card)?->status,
            $this->outcome($declined, $card)?->missing]);
        self::assertSame(
            $asked->state->seat(0)->donsIn(DonState::Deck),
            $declined->state->seat(0)->donsIn(DonState::Deck),
            'nothing returned',
        );
        self::assertSame(RequestKind::Main, $declined->state->pending?->kind);

        $number = $asked->state->seat(0)->cardsById()[$card]->cardNumber;
        $emptied = PlayGames::arranged($declined, 0, static function (array $data): array {
            foreach (array_keys($data['don']) as $index) {
                $data['don'][$index] = ['id' => $data['don'][$index]['id'], 'state' => 'deck'];
            }

            return $data;
        })->state;
        $opened = StateResolution::replaced(
            $emptied->withPending(null),
            $emptied->resolution->queued(new QueuedEffect(0, $card, $number, $effect, 'on_play')),
        );
        $unpayable = SetupGames::referee()->start($opened);
        self::assertSame(RequestKind::Main, $unpayable->state->pending?->kind, 'no request (8.3.1.3)');
        self::assertSame([EffectOutcome::NOT_ACTIVATED, '8.3.1.3'], [$this->last($unpayable->state)?->status,
            $this->last($unpayable->state)?->missing]);
    }

    private function outcome(LiveGame $game, string $card): ?EffectOutcome
    {
        foreach ($game->state->resolution->outcomes as $outcome) {
            if ($outcome->card === $card && 'on_play' === $outcome->window) {
                return $outcome;
            }
        }

        return null;
    }

    private function last(GameState $state): ?EffectOutcome
    {
        $outcomes = $state->resolution->outcomes;

        return [] === $outcomes ? null : $outcomes[count($outcomes) - 1];
    }
}
