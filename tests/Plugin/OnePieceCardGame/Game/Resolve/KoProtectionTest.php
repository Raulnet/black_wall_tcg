<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.5 — what PROTECTS a Character from a K.O. (1.3.3, 8.1.3.4, 4.11.2, 10.2.1.3), read at the K.O. itself, on
 * REAL cards of the decks: a replacement asked of its player, applied or declined; a prohibition whose cause is an
 * opponent's effect, which forbids that K.O. and not a battle's.
 */
final class KoProtectionTest extends TestCase
{
    /**
     * EB04-031 King « If this Character would be K.O.'d, you may return 1 DON!! card from your field to your DON!! deck
     * instead. » — no cause: it holds in a battle. King attacked and losing: its player is asked, once per ORIGIN of
     * the DON!! it may return (the cost area, the DON!! given to King) and « Ne pas appliquer ce remplacement ».
     * « Oui »: King stays on the field, rested, the DON!! goes back to the DON!! deck, nothing opens.
     */
    public function test_king_losing_a_battle_asks_and_applied_stays_on_the_field(): void
    {
        [$asked, $king, $given] = self::kingAttacked();
        self::assertSame(RequestKind::Choice, $asked->state->pending?->kind);
        self::assertSame(1, $asked->state->pending->seat, 'the player of the replacement is asked (8.1.3.4.1)');
        self::assertContains($king, $asked->state->seat(1)->zone(ZoneKind::Character)->ids(), 'not K.O.\'d yet');
        $ids = ResolveGames::ids($asked);
        self::assertSame('decline_replacement', $ids[count($ids) - 1]);
        self::assertContains(sprintf('apply_replacement:%s,%s=0', $king, $given), $ids, 'the DON!! given to King');
        self::assertCount(3, $ids, 'two origins — the cost area and King — and the refusal');

        $cost = (string) current(array_filter($ids, static fn (string $id): bool => !str_contains($id, ',' . $given)));
        self::assertStringStartsWith('apply_replacement:' . $king . ',', $cost, 'a DON!! of the cost area');
        $done = ResolveGames::answer($asked, $cost);

        $side = $done->state->seat(1);
        self::assertContains($king, $side->zone(ZoneKind::Character)->ids(), 'the K.O. did not happen');
        self::assertSame(Orientation::Rested, $side->cardsById()[$king]->orientation);
        $returned = substr($cost, (int) strrpos($cost, ',') + 1, -2);
        self::assertSame(DonState::Deck, self::don($done, 1, $returned)->state);
        self::assertSame([['EB04-031', 'replacement', EffectOutcome::EXECUTED]], self::outcomes($done));
        self::assertNull($done->state->battle);
        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** « Non » (8.1.3.4.1): the replacement is not activated, and King is K.O.'d. */
    public function test_king_declined_is_knocked_out(): void
    {
        [$asked, $king] = self::kingAttacked();

        $done = ResolveGames::answer($asked, 'decline_replacement');

        self::assertSame($king, $done->state->seat(1)->zone(ZoneKind::Trash)->ids()[0]);
        $outcome = $done->state->resolution->outcomes[0];
        self::assertSame(['EB04-031', EffectOutcome::NOT_ACTIVATED, '8.1.3.4.1'], [$outcome->number,
            $outcome->status, $outcome->missing]);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** 8.1.3.4.5 — no DON!! on its player's field: the replacement cannot be applied, King is K.O.'d, no request. */
    public function test_king_without_a_don_on_the_field_is_knocked_out_without_a_request(): void
    {
        [$game, $king] = self::kingInPlay();
        $game = PlayGames::arranged($game, 1, static function (array $data): array {
            foreach ($data['don'] as $index => $don) {
                $data['don'][$index] = ['id' => $don['id'], 'state' => 'deck'];
            }

            return $data;
        });

        $done = BattleGames::attack($game, 's0-c00', $king);

        self::assertSame($king, $done->state->seat(1)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
    }

    /**
     * OP09-086 Jesus Burgess « This Character cannot be K.O.'d by your opponent's effects. » — a battle is not an
     * effect (10.2.1.3): attacked and losing, it is K.O.'d, and nothing is written for its prohibition.
     */
    public function test_cannot_be_knocked_out_by_effects_is_knocked_out_in_a_battle(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $burgess] = FieldGames::place($game, 1, 'OP09-086', 'rested');
        $game = BattleGames::withoutCounters($game, 1);

        $done = BattleGames::attack($game, 's0-c00', $burgess); // 5000 against 5000: the attacker wins (7.1.4.1)

        self::assertSame($burgess, $done->state->seat(1)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertNotContains('OP09-086', array_column(self::outcomes($done), 0));
    }

    /**
     * The same OP09-086 K.O.'d by an OPPONENT's effect: ST27-005 Teach « K.O. up to 1 Character with a cost of 3 or
     * less » after OP09-083 Van Augur gave it −3 cost. Teach's effect is OFFERED and executes (`Interference` no longer
     * skips it), OP09-086 can be designated, and the K.O. is not done (1.3.2, 1.3.3): the prohibition is written
     * executed, the Character stays.
     */
    public function test_cannot_be_knocked_out_by_opponents_effects_forbids_that_ko(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::TEACH, ResolveGames::KAIDO);
        [$game, $teach] = FieldGames::place($game, 0, 'ST27-005');
        [$game, $augur] = FieldGames::place($game, 0, 'OP09-083');
        [$game, $burgess] = FieldGames::place($game, 1, 'OP09-086');

        $lowering = ResolveGames::answer($game, 'activate_effect:' . $augur . '=0');
        $lowered = ResolveGames::answer($lowering, 'choose_target:' . $burgess);
        self::assertContains('activate_effect:' . $teach . '=0', ResolveGames::ids($lowered));
        $asked = ResolveGames::answer($lowered, 'activate_effect:' . $teach . '=0');
        self::assertContains('choose_target:' . $burgess, ResolveGames::ids($asked), 'it can be designated');

        $done = ResolveGames::answer($asked, 'choose_target:' . $burgess);
        self::assertContains($burgess, $done->state->seat(1)->zone(ZoneKind::Character)->ids());
        self::assertContains(['ST27-005', 'activate_main', EffectOutcome::EXECUTED], self::outcomes($asked));
        self::assertContains(['OP09-086', 'permanent', EffectOutcome::EXECUTED], self::outcomes($done));
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * OP17-015 Marco « If one of your Characters would be removed from the field by your opponent's effect, you may
     * K.O. this Character instead. » — ST27-005 Teach K.O.s OP17-016 Rakuyo, one of Marco's side: Marco's player is
     * asked; applied, Marco is K.O.'d in its place (by its own player's effect, 8.1.3.4.7) and Rakuyo stays.
     */
    public function test_marco_replaces_the_removal_of_one_of_his_characters_by_his_own_ko(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::TEACH, ResolveGames::KAIDO);
        [$game, $teach] = FieldGames::place($game, 0, 'ST27-005');
        [$game, $marco] = FieldGames::place($game, 1, 'OP17-015');
        [$game, $rakuyo] = FieldGames::place($game, 1, 'OP17-016');

        $asked = ResolveGames::answer(
            ResolveGames::answer($game, 'activate_effect:' . $teach . '=0'),
            'choose_target:' . $rakuyo,
        );
        self::assertSame(1, $asked->state->pending?->seat);
        self::assertSame(['apply_replacement:' . $marco . '=0', 'decline_replacement'], ResolveGames::ids($asked));

        $done = ResolveGames::answer($asked, 'apply_replacement:' . $marco . '=0');
        $side = $done->state->seat(1);
        self::assertContains($rakuyo, $side->zone(ZoneKind::Character)->ids());
        self::assertSame($marco, $side->zone(ZoneKind::Trash)->ids()[0]);
        self::assertContains(['OP17-015', 'replacement', EffectOutcome::EXECUTED], self::outcomes($done));
    }

    /**
     * Fiche 3.6.10 — OP17-095 Zoro « If one of your Characters would be removed from the field by your opponent's
     * effect, you may place 3 cards from your trash at the bottom of your deck in any order instead. », against
     * OP17-016 Rakuyo « [On Play] K.O. up to 2 of your opponent's Characters with 2000 base power or less » (Zoro,
     * 2000, chosen): the replacement in SUCCESSIVE requests, the K.O. waiting all along — (a) apply it or not, one answer
     * each (`choice`); (b) each of the 3 cards, one `target` request per card among the trash not chosen yet (5, 4,
     * 3 answers); (c) their order, one verified answer (ADR 0310). Done: the 3 cards at the bottom of the deck in that
     * order, the last chosen the bottom card, Zoro still on the field, the replacement executed.
     */
    public function test_zoro_places_three_cards_of_the_trash_in_three_requests_instead_of_the_ko(): void
    {
        [$asked, $zoro] = self::zoroTargeted(5);
        self::assertSame([RequestKind::Choice, 1], [$asked->state->pending?->kind, $asked->state->pending?->seat]);
        self::assertSame(['apply_replacement:' . $zoro . '=1', 'decline_replacement'], ResolveGames::ids($asked));
        $trash = $asked->state->seat(1)->zone(ZoneKind::Trash)->ids();

        $game = ResolveGames::answer($asked, 'apply_replacement:' . $zoro . '=1');
        $offered = [];
        foreach ([$trash[3], $trash[0], $trash[4]] as $card) {
            self::assertSame(RequestKind::Target, $game->state->pending?->kind);
            self::assertSame($zoro, $game->state->resolution->knockOut?->card, 'the K.O. waits');
            $offered[] = count(ResolveGames::ids($game));
            $game = ResolveGames::answer($game, 'choose_target:' . $card);
        }
        self::assertSame([5, 4, 3], $offered);
        $arrangements = ResolveGames::arrangements($game);
        self::assertCount(1, $arrangements, '3.1.7: one verified answer for the order');
        self::assertSame([$trash[3], $trash[0], $trash[4]], $arrangements[0]->candidates);
        $order = [$trash[4], $trash[3], $trash[0]];
        $done = ResolveGames::answer($game, 'place_in_order:' . implode(',', $order));

        self::assertSame($order, array_slice($done->state->seat(1)->zone(ZoneKind::Deck)->ids(), -3));
        self::assertSame([$trash[1], $trash[2]], $done->state->seat(1)->zone(ZoneKind::Trash)->ids());
        self::assertContains($zoro, $done->state->seat(1)->zone(ZoneKind::Character)->ids(), 'not K.O.\'d');
        self::assertNull($done->state->resolution->knockOut);
        self::assertContains(['OP17-095', 'replacement', EffectOutcome::EXECUTED], self::outcomes($done));
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** 8.1.3.4.5 — two cards in the trash: the replacement cannot be done in full, nothing is asked, Zoro is K.O.'d. */
    public function test_zoro_with_fewer_than_three_cards_in_the_trash_is_not_asked(): void
    {
        [$game, $zoro] = self::zoroTargeted(2);

        self::assertNotSame(RequestKind::Choice, $game->state->pending?->kind);
        self::assertContains($zoro, $game->state->seat(1)->zone(ZoneKind::Trash)->ids(), 'K.O.\'d');
    }

    /**
     * Zoro on seat 1's field with `$trash` cards in its trash; Rakuyo played by seat 0, Zoro chosen.
     *
     * @return array{0: LiveGame, 1: string}
     */
    private static function zoroTargeted(int $trash): array
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $zoro] = FieldGames::place($game, 1, 'OP17-095');
        $hand = $game->state->seat(1)->zone(ZoneKind::Hand)->count();
        $game = ResolveGames::keep($game, 1, 'hand', $hand - $trash);
        self::assertCount($trash, $game->state->seat(1)->zone(ZoneKind::Trash)->ids());
        [$game, $rakuyo] = ResolveGames::inHand($game, 0, 'OP17-016');
        $played = ResolveGames::play($game, $rakuyo);
        if (RequestKind::Target === $played->state->pending?->kind) {
            $played = ResolveGames::answer($played, 'choose_target:' . $zoro);
        }

        return [$played, $zoro];
    }

    /** @return array{0: LiveGame, 1: string} King on seat 1, rested, no Counter on its side; seat 0's Leader 7000 */
    private static function kingInPlay(): array
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $king] = FieldGames::place($game, 1, 'EB04-031', 'rested');
        $game = BattleGames::withoutCounters($game, 1);
        [$game] = FieldGames::give($game, 0, 's0-c00');
        [$game] = FieldGames::give($game, 0, 's0-c00'); // 7000 against 7000: the attacker wins (7.1.4.1)

        return [$game, $king];
    }

    /** @return array{0: LiveGame, 1: string, 2: string} King attacked, its K.O. awaiting; King; its DON!! given */
    private static function kingAttacked(): array
    {
        [$game, $king] = self::kingInPlay();
        [$game, $given] = FieldGames::give($game, 1, $king);

        return [BattleGames::attack($game, 's0-c00', $king), $king, $given];
    }

    private static function don(LiveGame $game, int $seat, string $id): DonCard
    {
        foreach ($game->state->seat($seat)->dons as $don) {
            if ($don->id === $id) {
                return $don;
            }
        }
        self::fail('No DON!! ' . $id);
    }

    /** @return list<array{0: string, 1: string, 2: string}> number, window and status of the last fact's outcomes */
    private static function outcomes(LiveGame $game): array
    {
        return array_map(
            static fn (EffectOutcome $outcome): array => [$outcome->number, $outcome->window, $outcome->status],
            $game->state->resolution->outcomes,
        );
    }
}
