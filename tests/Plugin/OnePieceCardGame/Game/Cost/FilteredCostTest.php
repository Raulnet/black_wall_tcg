<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.2 — the costs of effects the 3.4 skipped, one test per form and per filter, on REAL cards of the decks: a
 * choice of cards in the hand by a printed `[Trigger]` (10.1.5), by an exact power (2.6) and by a type (2.4); a cost
 * that reveals (11.2.2); a cost that returns a Character to its owner's hand (3.1.6, 6.5.5.4); and `add` from the
 * trash (3.5.2). Where the rest of the effect is something the engine does not execute yet (a `play`, a duration with
 * no rule), its instructions are replaced by « Draw 1 card » (`PatchedTexts`), and the test says so.
 */
final class FilteredCostTest extends TestCase
{
    private const string ACE = 'demonstration-ace-rouge';
    private const string LUFFY = 'demonstration-luffy-vert-bleu';
    private const array NO_TRIGGER = ['EB04-018', 'OP17-112', 'OP17-022', 'EB04-058', 'EB05-010', 'EB04-018'];

    /**
     * OP17-109 « [On Play] You may trash 1 card with a [Trigger] from your hand: Draw 3 cards. » — only the cards that
     * print a `[Trigger]` are offered; the one chosen is trashed, ONE fact carries it.
     */
    public function test_trash_a_card_with_a_trigger_from_the_hand(): void
    {
        $triggers = ['EB05-050', 'OP09-106'];
        [$game, $pudding] = $this->inHand(ResolveGames::ROBIN, ResolveGames::KAIDO, 'OP17-109', $triggers);
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->ids();
        $asked = ResolveGames::play($game, $pudding);
        self::assertSame(RequestKind::Choice, $asked->state->pending?->kind);

        $choosing = ResolveGames::answer($asked, 'apply_effect');

        self::assertSame(RequestKind::Target, ResolveGames::offerKind($choosing));
        $choices = ['choose_target:' . $hand[1], 'choose_target:' . $hand[2]];
        sort($choices);
        self::assertSame(['choose_nothing', ...$choices, 'decline_cost'], ResolveGames::ids($choosing));
        $done = ResolveGames::answer($choosing, 'choose_target:' . $hand[2]);

        self::assertSame([$hand[2]], $this->last($done)->payment->cards);
        self::assertSame($hand[2], $done->state->seat(0)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertSame(count($hand) - 2 + 3, $done->state->seat(0)->zone(ZoneKind::Hand)->count());
        self::assertSame(EffectOutcome::EXECUTED, $done->state->resolution->outcomes[0]->status ?? null);
        $this->replays($done);
    }

    /** 8.3.1.3 — with no card printing a `[Trigger]` in the hand, the cost cannot be paid: not activated. */
    public function test_no_card_with_a_trigger_in_the_hand_does_not_activate_the_effect(): void
    {
        [$game, $pudding] = $this->inHand(ResolveGames::ROBIN, ResolveGames::KAIDO, 'OP17-109', []);

        $done = ResolveGames::play($game, $pudding);

        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame(['not_activated', '8.3.1.3'], [$done->state->resolution->outcomes[0]->status,
            $done->state->resolution->outcomes[0]->missing]);
    }

    /**
     * EB05-056 « [On Play] You may trash 1 card with a [Trigger] from your hand: If your Leader is [Nico Robin], draw
     * 2 cards. » — one card possible: no `target`, the payment names it; the Leader is Nico Robin, two cards drawn.
     */
    public function test_one_card_with_a_trigger_is_taken_without_a_target(): void
    {
        [$game, $olvia] = $this->inHand(ResolveGames::ROBIN, ResolveGames::KAIDO, 'EB05-056', ['OP17-109']);
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->ids();

        $done = ResolveGames::answer(ResolveGames::play($game, $olvia), 'apply_effect');

        self::assertSame([$hand[1]], $this->last($done)->payment->cards);
        self::assertSame(count($hand) - 2 + 2, $done->state->seat(0)->zone(ZoneKind::Hand)->count());
        self::assertSame(EffectOutcome::EXECUTED, $done->state->resolution->outcomes[0]->status ?? null);
        $this->replays($done);
    }

    /**
     * OP16-002 « [On Play] You may reveal 1 Character card with 8000 power from your hand: Draw 1 card. » — exactly
     * 8000 printed: Curiel (8000), never Newgate (10000) nor an Event (no power). The card revealed STAYS in the hand,
     * the state keeps nothing of the reveal (11.2.2), and the payment names it — what the opponent saw.
     */
    public function test_reveal_a_character_with_8000_power_from_the_hand(): void
    {
        [$game, $izo] = $this->inHand(self::ACE, self::LUFFY, 'OP16-002', ['OP16-004', 'OP16-004', 'OP16-003',
            'OP17-017']);
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->ids();
        $choosing = ResolveGames::answer(ResolveGames::play($game, $izo), 'apply_effect');
        $choices = ['choose_target:' . $hand[1], 'choose_target:' . $hand[2]];
        sort($choices);
        self::assertSame(['choose_nothing', ...$choices, 'decline_cost'], ResolveGames::ids($choosing));
        $trash = $choosing->state->seat(0)->zone(ZoneKind::Trash)->ids();

        $done = ResolveGames::answer($choosing, 'choose_target:' . $hand[1]);

        self::assertSame([$hand[1]], $this->last($done)->payment->cards);
        self::assertContains($hand[1], $done->state->seat(0)->zone(ZoneKind::Hand)->ids(), 'revealed, not moved');
        self::assertSame($trash, $done->state->seat(0)->zone(ZoneKind::Trash)->ids());
        self::assertSame(count($hand) - 1 + 1, $done->state->seat(0)->zone(ZoneKind::Hand)->count());
        self::assertSame(EffectOutcome::EXECUTED, $done->state->resolution->outcomes[0]->status ?? null);
        $this->replays($done);
    }

    /**
     * OP16-010 « [On Play] You may reveal 1 Character card with 8000 power from your hand: K.O. up to 1 of your
     * opponent's Characters with 2000 base power or less. » — the reveal, then the K.O. chosen.
     */
    public function test_reveal_then_ko(): void
    {
        [$game, $namule] = $this->inHand(self::ACE, self::LUFFY, 'OP16-010', ['OP16-004', 'OP16-003']);
        [$game, $jinbe] = FieldGames::place($game, 1, 'OP16-027');
        $curiel = $game->state->seat(0)->zone(ZoneKind::Hand)->ids()[1];

        $ko = ResolveGames::answer(ResolveGames::play($game, $namule), 'apply_effect');

        self::assertSame([$curiel], $this->last($ko)->payment->cards);
        self::assertSame(['choose_nothing', 'choose_target:' . $jinbe], ResolveGames::ids($ko));
        $done = ResolveGames::answer($ko, 'choose_target:' . $jinbe);
        self::assertSame($jinbe, $done->state->seat(1)->zone(ZoneKind::Trash)->ids()[0]);
        $this->replays($done);
    }

    /**
     * OP16-003 « [On Play] You may reveal 2 Character cards with 8000 power from your hand: Give up to 1 of your
     * opponent's Characters −6000 power during this turn. » — the two Curiel, one choice: no `target`.
     */
    public function test_reveal_two_cards(): void
    {
        [$game, $newgate] = $this->inHand(self::ACE, self::LUFFY, 'OP16-003', ['OP16-004', 'OP16-004', 'OP16-002']);
        $game = FieldGames::allDon($game, 0);
        [$game, $jinbe] = FieldGames::place($game, 1, 'OP16-046');
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->ids();

        $give = ResolveGames::answer(ResolveGames::play($game, $newgate), 'apply_effect');

        self::assertSame([$hand[1], $hand[2]], $this->last($give)->payment->cards);
        $done = ResolveGames::answer($give, 'choose_target:' . $jinbe);
        self::assertSame(-6000, $done->state->effects->on($jinbe)[0]->amount);
        $this->replays($done);
    }

    /**
     * OP16-009 « [On Play] You may trash 1 Character card with 8000 power from your hand: This Character gains [Rush]
     * and +2000 power until the end of your opponent's next End Phase. » — the duration has no rule here, so the
     * instructions are replaced by « Draw 1 card » (`PatchedTexts`); the cost node is the card's own.
     */
    public function test_trash_a_character_with_8000_power(): void
    {
        $referee = CostGames::referee(new PatchedTexts('OP16-009', 't0'));
        [$game, $jil] = $this->inHand(self::ACE, self::LUFFY, 'OP16-009', ['OP16-004', 'OP16-003', 'OP17-017']);
        $curiel = $game->state->seat(0)->zone(ZoneKind::Hand)->ids()[1];

        $done = ResolveGames::answer(ResolveGames::play($game, $jil, $referee), 'apply_effect', $referee);

        self::assertSame([$curiel], $this->last($done)->payment->cards);
        self::assertSame($curiel, $done->state->seat(0)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertSame(EffectOutcome::EXECUTED, $done->state->resolution->outcomes[0]->status ?? null);
        $this->replays($done, $referee);
    }

    /**
     * OP16-045 « [On Play] You may return 1 of your Characters with a cost of 2 or more to the owner's hand: Play up
     * to 1 {Impel Down} type Character card … » — the `play` is an open question (3.6.1), so the instructions are
     * replaced by « Draw 1 card » (`PatchedTexts`). The Characters of cost 2 or more are offered, Crocodile itself
     * included; the one returned leaves its DON!! rested in the cost area (6.5.5.4).
     */
    public function test_return_one_of_your_characters_to_the_hand(): void
    {
        $referee = CostGames::referee(new PatchedTexts('OP16-045', 't1'));
        $game = ResolveGames::keep(ResolveGames::atTurnFive(self::LUFFY, self::ACE), 0, 'character', 0);
        [$game, $bunkov] = FieldGames::place($game, 0, 'OP16-025');
        [$game, $arlong] = FieldGames::place($game, 0, 'OP16-023');
        [$game, $crocodile] = ResolveGames::inHand(FieldGames::allDon($game, 0), 0, 'OP16-045');
        [$game, $don] = FieldGames::give($game, 0, $bunkov);
        $choosing = ResolveGames::answer(ResolveGames::play($game, $crocodile, $referee), 'apply_effect', $referee);
        $choices = ['choose_target:' . $bunkov, 'choose_target:' . $crocodile];
        sort($choices);
        self::assertSame(['choose_nothing', ...$choices, 'decline_cost'], ResolveGames::ids($choosing, $referee));
        self::assertNotContains('choose_target:' . $arlong, ResolveGames::ids($choosing, $referee), 'cost 1');

        $done = ResolveGames::answer($choosing, 'choose_target:' . $bunkov, $referee);

        self::assertSame([$bunkov], $this->last($done)->payment->cards);
        self::assertContains($bunkov, $done->state->seat(0)->zone(ZoneKind::Hand)->ids());
        self::assertSame(DonState::Rested, $this->don($done->state, $don));
        self::assertSame(EffectOutcome::EXECUTED, $done->state->resolution->outcomes[0]->status ?? null);
        $this->replays($done, $referee);

        $itself = ResolveGames::answer($choosing, 'choose_target:' . $crocodile, $referee);
        self::assertSame([$crocodile], $this->last($itself)->payment->cards, 'the card of the effect may pay it');
        self::assertContains($crocodile, $itself->state->seat(0)->zone(ZoneKind::Hand)->ids());
        $this->replays($itself, $referee);
    }

    /**
     * OP17-081 « [On Play] You may trash 1 card from your hand: Add up to 1 Character card with a cost of 8 or less
     * other than [Gerd] from your trash to your hand. » — the trash is open (3.5.2): among a Chopper (cost 1), a Gerd,
     * an Event and a Linlin (cost 10), only the Chopper is offered. Played on a Robin board: the Koala Leader of its
     * own list is a card the compiler did not read, which keeps every effect of its seat from executing.
     */
    public function test_add_a_character_from_the_trash_to_the_hand(): void
    {
        [$game, $gerd] = $this->inHand(ResolveGames::ROBIN, ResolveGames::KAIDO, 'OP17-081', ['OP17-098']);
        $game = ResolveGames::keep($game, 0, 'hand', 2);
        $trashed = $game->state->seat(0)->zone(ZoneKind::Hand)->ids()[1];
        [$game, $trash] = $this->trash($game, ['OP17-084', 'OP17-081', 'OP17-098', 'OP17-112']);

        $adding = ResolveGames::answer(ResolveGames::play($game, $gerd), 'apply_effect');

        self::assertSame([$trashed], $this->last($adding)->payment->cards);
        self::assertSame(['choose_nothing', 'choose_target:' . $trash[0]], ResolveGames::ids($adding));
        $done = ResolveGames::answer($adding, 'choose_target:' . $trash[0]);
        self::assertSame([$trash[0]], $done->state->seat(0)->zone(ZoneKind::Hand)->ids());
        self::assertSame(array_slice($trash, 1), array_slice($done->state->seat(0)->zone(ZoneKind::Trash)->ids(), 1));
        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        $this->replays($done);
    }

    /**
     * The first card of seat 0's hand becomes `$number`, the next ones `$others`, the rest cards that print no
     * `[Trigger]`; turn 5 of the two lists.
     *
     * @param list<string> $others
     *
     * @return array{0: LiveGame, 1: string}
     */
    private function inHand(string $list0, string $list1, string $number, array $others): array
    {
        [$game, $id] = ResolveGames::inHand(ResolveGames::atTurnFive($list0, $list1), 0, $number);
        $game = ResolveGames::keep($game, 1, 'character', 0);
        $size = $game->state->seat(0)->zone(ZoneKind::Hand)->count();
        $numbers = [];
        for ($position = 1; $position < $size; ++$position) {
            $numbers[$position] = $others[$position - 1] ?? self::NO_TRIGGER[($position - 1) % 6];
        }

        return [CostGames::hand($game, 0, $numbers), $id];
    }

    /**
     * The first cards of seat 0's deck become `$numbers` and go to its trash, in that order from the top.
     *
     * @param list<string> $numbers
     *
     * @return array{0: LiveGame, 1: list<string>}
     */
    private function trash(LiveGame $game, array $numbers): array
    {
        $ids = [];
        $game = PlayGames::arranged($game, 0, static function (array $data) use ($numbers, &$ids): array {
            $moved = [];
            foreach ($numbers as $number) {
                $card = array_shift($data['zones']['deck']);
                $card['card'] = $number;
                $moved[] = $card;
                $ids[] = $card['id'];
            }
            $data['zones']['deck'] = [...$data['zones']['deck'], ...$data['zones']['trash']];
            $data['zones']['trash'] = $moved;

            return $data;
        });

        return [$game, $ids];
    }

    private function last(LiveGame $game): Fact
    {
        return $game->log->facts[$game->log->count() - 1];
    }

    private function don(GameState $state, string $id): DonState
    {
        foreach ($state->seat(0)->dons as $don) {
            if ($don->id === $id) {
                return $don->state;
            }
        }

        throw new \LogicException('No DON!! ' . $id);
    }

    private function replays(LiveGame $game, ?Referee $referee = null): void
    {
        $referee ??= SetupGames::referee();
        self::assertSame(SetupGames::bytes($game->state), SetupGames::bytes($referee->replay($game->log)));
    }
}
