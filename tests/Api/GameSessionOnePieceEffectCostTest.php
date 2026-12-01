<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\DecisionOutcome;
use App\Plugin\OnePieceCardGame\Entity\OnePiecePaymentBufferRow;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Repository\OnePiecePaymentBufferRowRepository;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceSessionState;
use App\Repository\SessionDecisionRepository;
use App\Tests\Plugin\OnePieceCardGame\Game\Cost\CostGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * One-piece E5/4.24 — the cost of an EFFECT paid by a human through the Core's routes (ADR 0224, ADR 0363): the
 * buffer of the 4.11 opened by an activation (`activate_effect`) and by the « Yes » to a « You may … : » cost awaiting
 * in the resolution (`apply_effect`), its gestures — DON!! rested (①), returned (`DON!! −X`), cards of the cost
 * chosen —, `decline_cost`, and the rank of the fact paid: one rank, its moves said in full, its journal line.
 *
 * The board is the human's first `main` (seat 0, the red list, seed 7) re-dealt as a NEW rank, written by
 * `OnePieceSessionState` as `/advance` writes one: real cards of the decks of the protocol placed on the field or in
 * the hand (`CostGames`), and DON!! of the DON!! deck set active in the cost area. The four cards a real game refused
 * `payment_not_served` before this fiche — OP17-086, OP17-081, EB05-047, OP15-088, all « [On Play] You may … : » —
 * are played from that hand and answered « Yes ».
 */
final class GameSessionOnePieceEffectCostTest extends WebTestCase
{
    use OnePieceBattleRanks;
    use OnePieceSessions {
        tearDown as private rollBackSessions;
    }

    private const int SEED = 7;

    protected function tearDown(): void
    {
        $this->entityManager()->clear();
        $this->rollBackSessions();
    }

    /**
     * OP17-086 « [On Play] You may trash 1 {Elbaph} type card from your hand: Draw 2 cards » with two Elbaph cards in
     * the hand: « Yes » opens the buffer, its cards first (a `target` request), the card chosen pays — one rank, one
     * fact `respond_to_effect`, its move the card from the hand to the trash, the line deleted.
     */
    public function test_op17_086_yes_then_the_card_of_the_cost_chosen_pays_in_one_rank(): void
    {
        [$main, $ids] = $this->arranged(['OP17-086', 'OP17-081', 'EB05-047']);
        $asked = $this->asked($main, $ids[0]);
        $sequence = (int) $asked['sequence'];
        $opened = $this->act($sequence, 'apply_effect');
        self::assertSame($sequence, $opened['sequence'], 'opening writes no rank');
        self::assertSame(
            ['seat' => 0, 'for' => ['kind' => 'respond_to_effect', 'card' => $ids[0]],
            'due' => ['rest' => 0, 'return' => 0, 'cards' => 1], 'engaged' => [], 'returning' => [], 'chosen' => []],
            $opened['payment'],
        );
        self::assertSame('target', $opened['awaiting']['kind']);
        $choices = $this->ids($opened, 'choose_target:');
        sort($choices);
        $expected = [$ids[1], $ids[2]];
        sort($expected);
        self::assertSame($expected, $choices, 'only the Elbaph cards of the hand');
        self::assertSame($sequence, $this->row()?->getSequence());
        $this->example('op17-086-open', $sequence);

        $paid = $this->act($sequence, 'choose_target:' . $ids[2]);
        $this->assertPaid($sequence, $paid, 'respond_to_effect', 'apply_effect', 'choose_target:' . $ids[2]);
        $step = $this->step($sequence + 1, null);
        self::assertArrayNotHasKey('partial', $step);
        self::assertSame([['kind' => 'move', 'card' => $ids[2], 'from' => ['seat' => 0, 'zone' => 'hand'],
            'to' => ['seat' => 0, 'zone' => 'trash'], 'faceDown' => false]], self::others($step));
        // one-piece E5/4.24.1, ADR 0484 point 5: the cost first, then its `effect`
        self::assertSame(['move', 'effect'], array_column($step['moves'], 'kind'));
        $theirs = self::others($this->step($sequence + 1, 1));
        self::assertSame($ids[2], $theirs[0]['card'], 'a card trashed from the hand is revealed to the other seat');
        // ADR 0484 point 3: the line of the « Yes » paid
        $number = $this->state($sequence)->seat(0)->cardsById()[$ids[0]]->cardNumber;
        $this->assertLine($sequence + 1, 'effect.pay_cost', $number, [
            'Player 1 pay the cost of ',
            'Player 1 paie le coût de ',
        ]);
        $this->example('op17-086-paid', $sequence + 1);
    }

    /**
     * The question of OP17-086 names the cost that precedes its effect (ADR 0487, point 3, one-piece E5/4.24.1):
     * `awaiting.cost` — one card of the hand to trash, no DON!!.
     */
    public function test_the_question_names_the_cost_that_precedes_the_effect(): void
    {
        [$main, $ids] = $this->arranged(['OP17-086', 'OP17-081', 'EB05-047']);
        $asked = $this->asked($main, $ids[0]);
        self::assertSame(['due' => ['rest' => 0, 'return' => 0, 'cards' => 1], 'parts' => [['kind' => 'trash_hand',
            'count' => 1]]], $asked['awaiting']['cost']);
        $this->example('op17-086-asked', (int) $asked['sequence']);
    }

    /** OP17-081 and EB05-047 « You may trash 1 card from your hand: … » — the same buffer, any card of the hand. */
    public function test_op17_081_and_eb05_047_yes_then_any_card_of_the_hand_pays(): void
    {
        foreach (['OP17-081', 'EB05-047'] as $number) {
            [$main, $ids] = $this->arranged([$number, 'OP17-086', 'OP17-086']);
            $asked = $this->asked($main, $ids[0]);
            $sequence = (int) $asked['sequence'];
            $opened = $this->act($sequence, 'apply_effect');
            self::assertSame(['respond_to_effect', ['rest' => 0, 'return' => 0, 'cards' => 1]], [
                $opened['payment']['for']['kind'], $opened['payment']['due'],
            ], $number);
            $card = $this->ids($opened, 'choose_target:')[0];
            $paid = $this->act($sequence, 'choose_target:' . $card);
            $this->assertPaid($sequence, $paid, 'respond_to_effect', 'apply_effect', 'choose_target:' . $card);
            self::assertArrayNotHasKey('partial', $this->step($sequence + 1, null), $number);
        }
    }

    /**
     * OP15-088 « You may trash 3 cards from the top of your deck: … » — nothing to choose, no DON!!: « Yes » is the
     * payment, recorded at once, no buffer opened.
     */
    public function test_op15_088_yes_pays_at_once(): void
    {
        [$main, $ids] = $this->arranged(['OP15-088']);
        $asked = $this->asked($main, $ids[0]);
        $sequence = (int) $asked['sequence'];
        $paid = $this->act($sequence, 'apply_effect');
        self::assertSame($sequence + 1, $paid['sequence']);
        self::assertNull($paid['payment']);
        self::assertNull($this->row());
        $step = $this->step($sequence + 1, null);
        self::assertArrayNotHasKey('partial', $step);
        self::assertSame(['move', 'move', 'move'], array_column(self::others($step), 'kind'));
        $this->example('op15-088-paid', $sequence + 1);
    }

    /**
     * « Ne pas payer ce coût » while the buffer of OP17-086 asks its card (ADR 0484 points 4 and 6, one-piece
     * E5/4.24.1): offered beside `choose_nothing`, it IS the « No » — one rank, the line `effect.decline_cost`, the
     * buffer's line deleted, the journal row a CPU's (`decline_effect`, then the gesture).
     */
    public function test_decline_cost_while_the_card_of_the_cost_is_chosen_is_the_no_in_one_gesture(): void
    {
        [$main, $ids] = $this->arranged(['OP17-086', 'OP17-081', 'EB05-047']);
        $asked = $this->asked($main, $ids[0]);
        $sequence = (int) $asked['sequence'];
        $opened = $this->act($sequence, 'apply_effect');
        self::assertContains('decline_cost', array_column($opened['legalActions'], 'id'));
        self::assertContains('choose_nothing', array_column($opened['legalActions'], 'id'));

        $declined = $this->act($sequence, 'decline_cost');
        $this->assertPaid($sequence, $declined, 'respond_to_effect', 'decline_effect', 'decline_cost');
        self::assertSame(['effect'], array_column($this->step($sequence + 1, null)['moves'], 'kind'));
        $number = $this->state($sequence)->seat(0)->cardsById()[$ids[0]]->cardNumber;
        $this->assertLine($sequence + 1, 'effect.decline_cost', $number, [
            'Player 1 do not pay the cost of ',
            'Player 1 ne paie pas le coût de ',
        ]);
    }

    /**
     * « Ne rien choisir » while the buffer of OP17-086 asks its card empties it, as it did (one-piece E5/4.24): the
     * same rank, no journal line, the question again; « No » then writes the rank of the cost declined, its line
     * `effect.decline_cost`.
     */
    public function test_choosing_nothing_asks_again_and_no_writes_the_line_of_the_cost_not_paid(): void
    {
        [$main, $ids] = $this->arranged(['OP17-086', 'OP17-081', 'EB05-047']);
        $asked = $this->asked($main, $ids[0]);
        $sequence = (int) $asked['sequence'];
        $this->act($sequence, 'apply_effect');
        $back = $this->act($sequence, 'choose_nothing');
        self::assertSame($sequence, $back['sequence']);
        self::assertNull($back['payment']);
        self::assertNull($this->row());
        self::assertSame($asked['awaiting'], $back['awaiting']);
        self::assertSame($asked['journal'], $back['journal']);

        $declined = $this->act($sequence, 'decline_effect');
        self::assertSame($sequence + 1, $declined['sequence']);
        $number = $this->state($sequence)->seat(0)->cardsById()[$ids[0]]->cardNumber;
        $this->assertLine($sequence + 1, 'effect.decline_cost', $number, [
            'Player 1 do not pay the cost of ',
            'Player 1 ne paie pas le coût de ',
        ]);
    }

    /**
     * OP09-095 « [Activate: Main] You may rest 1 of your DON!! cards and this Character: … » — the activation opens
     * the buffer (①), `pay_cost` pays: one rank, `don` then `rest`, the line `main.activate`.
     */
    public function test_an_activation_paid_by_a_don_rested_writes_one_rank_and_main_activate(): void
    {
        [$main, , $field] = $this->arranged([], ['OP09-095']);
        $activate = $this->first($main, 'activate_effect:' . $field[0] . '=');
        $sequence = (int) $main['sequence'];
        $opened = $this->act($sequence, $activate);
        self::assertSame(['seat' => 0, 'for' => ['kind' => 'activate_effect', 'card' => $field[0]],
            'due' => ['rest' => 1, 'return' => 0, 'cards' => 0], 'engaged' => [], 'returning' => [],
            'chosen' => [$field[0]]], $opened['payment'], '« this Character » is a card the cost takes');
        self::assertSame(['pay', 0, 1], [$opened['awaiting']['kind'], $opened['awaiting']['seat'],
            $opened['awaiting']['amount']]);
        self::assertContains('decline_cost', array_column($opened['legalActions'], 'id'));
        $this->example('activation-rest-open', $sequence);
        $other = $this->projectionOf($sequence, 1);
        self::assertSame($opened['payment'], $other['payment'], 'a card of the field is public');

        $paid = $this->act($sequence, 'pay_cost');
        $this->assertPaid($sequence, $paid, 'activate_effect', $activate, 'pay_cost');
        $step = $this->step($sequence + 1, null);
        self::assertArrayNotHasKey('partial', $step);
        self::assertSame([
            ['kind' => 'don', 'seat' => 0, 'count' => 1, 'from' => 'active', 'to' => 'rested', 'card' => null],
            ['kind' => 'rest', 'seat' => 0, 'cards' => [$field[0]]],
        ], array_values(array_filter(self::others($step), static fn (array $move): bool => 'mark' !== $move['kind'])));
        $number = $this->state($sequence)->seat(0)->cardsById()[$field[0]]->cardNumber;
        $this->assertLine($sequence + 1, 'main.activate', $number, ['Player 1 activate ', 'Player 1 active ']);
        $this->example('activation-rest-paid', $sequence + 1);
    }

    /** OP17-063 « [Activate: Main] DON!! −1: … » — `return_don`, then `pay_cost`: one rank, its `don` to the deck. */
    public function test_an_activation_paid_by_a_don_returned_writes_one_rank(): void
    {
        [$main, , $field] = $this->arranged([], ['OP17-063']);
        $activate = $this->first($main, 'activate_effect:' . $field[0] . '=');
        self::assertNotSame('', $activate, (string) json_encode(array_column($main['legalActions'], 'id')));
        $sequence = (int) $main['sequence'];
        $opened = $this->act($sequence, $activate);
        self::assertSame(['rest' => 0, 'return' => 1, 'cards' => 0], $opened['payment']['due']);
        $don = $this->ids($opened, 'return_don:')[0];
        $engaged = $this->act($sequence, 'return_don:' . $don);
        self::assertSame([[], [$don]], [$engaged['payment']['engaged'], $engaged['payment']['returning']]);
        $this->example('activation-return-engaged', $sequence);

        $paid = $this->act($sequence, 'pay_cost');
        $this->assertPaid($sequence, $paid, 'activate_effect', $activate, 'pay_cost');
        $step = $this->step($sequence + 1, null);
        self::assertArrayNotHasKey('partial', $step);
        self::assertContains(
            ['kind' => 'don', 'seat' => 0, 'count' => 1, 'from' => 'active', 'to' => 'don_deck', 'card' => null],
            self::others($step),
        );
    }

    /**
     * OP09-081 « [Activate: Main] You may trash 1 card from your hand: … » — the card of the cost chosen pays (no
     * DON!! owed): one rank, the card from the hand to the trash; `choose_nothing` there is not paying.
     */
    public function test_an_activation_whose_cost_chooses_a_card_writes_one_rank(): void
    {
        [$main, , $field] = $this->arranged(['OP17-086', 'OP17-086'], ['OP09-081']);
        $activate = $this->first($main, 'activate_effect:' . $field[0] . '=');
        self::assertNotSame('', $activate, (string) json_encode(array_column($main['legalActions'], 'id')));
        $sequence = (int) $main['sequence'];
        $opened = $this->act($sequence, $activate);
        self::assertSame(['rest' => 0, 'return' => 0, 'cards' => 1], $opened['payment']['due']);
        self::assertSame('target', $opened['awaiting']['kind']);
        $card = $this->ids($opened, 'choose_target:')[0];
        $other = $this->projectionOf($sequence, 1);
        self::assertSame([null, []], [$other['awaiting'], $other['legalActions']]);

        $paid = $this->act($sequence, 'choose_target:' . $card);
        $this->assertPaid($sequence, $paid, 'activate_effect', $activate, 'choose_target:' . $card);
        $step = $this->step($sequence + 1, null);
        self::assertArrayNotHasKey('partial', $step);
        self::assertSame([$card], array_column(array_filter(
            self::others($step),
            static fn (array $move): bool => 'move' === $move['kind'],
        ), 'card'));
    }

    /** OP15-078 « [Main] DON!! −2 : … » — the Event played whose `[Principale]` owes its cost: served, no refusal. */
    public function test_an_event_whose_main_owes_its_cost_is_served(): void
    {
        [$main, $ids] = $this->arranged(['OP15-078']);
        $sequence = (int) $main['sequence'];
        $opened = $this->act($sequence, 'play_card:' . $ids[0]);
        self::assertSame($sequence, $opened['sequence']);
        self::assertSame('play_card', $opened['payment']['for']['kind']);
        self::assertSame(2, $opened['payment']['due']['return']);
        $back = $this->act($sequence, 'decline_play:' . $ids[0]);
        self::assertNull($back['payment']);
    }

    /** A rollback while the cost of an activation is being paid loses the buffer (ADR 0224). */
    public function test_a_rollback_during_the_payment_of_an_effect_loses_the_buffer(): void
    {
        [$main, , $field] = $this->arranged([], ['OP09-095']);
        $sequence = (int) $main['sequence'];
        $this->act($sequence, $this->first($main, 'activate_effect:' . $field[0] . '='));
        self::assertNotNull($this->row());
        $path = sprintf('/api/sessions/%d/rollback', $this->id);
        $body = $this->send($path, ['seq' => $sequence, 'target' => $sequence - 1]);
        self::assertTrue($body['success'] ?? false, (string) json_encode($body));
        self::assertNull($body['data']['projection']['payment']);
        self::assertNull($this->row());
    }

    /**
     * The human's first `main` re-dealt as a new rank: the numbers of `$field` placed on its field (the first cards
     * of the hand moved there), then the first cards of the hand renamed `$hand`, and six DON!! active.
     *
     * @param list<string> $hand
     * @param list<string> $field
     *
     * @return array{0: array<string, mixed>, 1: list<string>, 2: list<string>} the projection, the hand ids, the field
     */
    private function arranged(array $hand, array $field = []): array
    {
        $this->humanUntil(self::SEED, 'end_main_phase');
        $states = static::getContainer()->get(OnePieceSessionState::class);
        \assert($states instanceof OnePieceSessionState);
        [, $state] = $states->latest($this->session());
        $game = new LiveGame($state);
        $placed = [];
        foreach ($field as $number) {
            [$game, $placed[]] = CostGames::onField($game, 0, $number);
        }
        $game = CostGames::hand($game, 0, $hand);
        $game = PlayGames::arranged($game, 0, static function (array $data): array {
            $active = 0;
            foreach ($data['don'] as $index => $don) {
                $active += 'active' === $don['state'] ? 1 : 0;
                if ('deck' === $don['state'] && $active < 6) {
                    $data['don'][$index]['state'] = 'active';
                    ++$active;
                }
            }

            return $data;
        });
        $states->write($this->session(), $game->state);
        $states->commit($this->session(), $game->state);
        $ids = array_slice($game->state->seat(0)->zone(ZoneKind::Hand)->ids(), 0, count($hand));
        $this->entityManager()->clear();
        $this->client->request('GET', sprintf('/api/sessions/%d/state', $this->id));
        $content = (string) $this->client->getResponse()->getContent();
        $projection = ((array) json_decode($content, true, flags: JSON_THROW_ON_ERROR))['data']['projection'];
        self::assertSame(['main', 0], [$projection['awaiting']['kind'], $projection['awaiting']['seat']]);

        return [$projection, $ids, $placed];
    }

    /**
     * `$card` played and paid, then the game advanced until its effect asks the human the cost « You may … : ».
     *
     * @param array<string, mixed> $main
     *
     * @return array<string, mixed> the projection that asks
     */
    private function asked(array $main, string $card): array
    {
        $sequence = (int) $main['sequence'];
        $opened = $this->act($sequence, 'play_card:' . $card);
        $projection = null === $opened['payment'] ? $opened : $this->act($sequence, 'pay_cost');
        for ($moves = 0; $moves < 20 && $projection['advance']; ++$moves) {
            $body = $this->send(sprintf('/api/sessions/%d/advance', $this->id), ['seq' => $projection['sequence']]);
            $projection = $body['data']['projection'];
            $this->entityManager()->clear();
        }
        self::assertSame(['choice', 0], [$projection['awaiting']['kind'], $projection['awaiting']['seat']]);
        self::assertSame($card, $projection['awaiting']['source']['card']);
        self::assertSame(['apply_effect', 'decline_effect'], array_column($projection['legalActions'], 'id'));

        return $projection;
    }

    /**
     * The fact paid: one rank, its journal line a CPU's (the answer that opened the buffer as `action_id`,
     * `detail.answers` that answer then the gesture that paid), the line of the buffer deleted, `payment` null.
     *
     * @param array<string, mixed> $paid
     */
    private function assertPaid(int $sequence, array $paid, string $kind, string $opened, string $last): void
    {
        self::assertSame($sequence + 1, $paid['sequence']);
        self::assertNull($paid['payment']);
        self::assertNull($this->row());
        $rows = $this->decisions()->journalOf($this->session());
        $row = $rows[count($rows) - 1];
        self::assertSame(DecisionOutcome::Accepted, $row->getOutcome());
        self::assertSame([$kind, $opened, 'human'], [$row->getKind(), $row->getActionId(),
            $row->getController()->value]);
        self::assertSame([$opened, $last], $row->getDetail()['answers']);
        self::assertSame($sequence + 1, $row->getSnapshot()?->getSequence());
    }

    /**
     * The one line of rank `$rank` but those of its effects: its key, its card's number, its two sentences — the
     * card's name is the corpus's, which the database of these tests does not hold for a card outside the two lists.
     *
     * @param array{non-empty-string, non-empty-string} $starts the English then the French sentence, up to the name
     */
    private function assertLine(int $rank, string $key, string $number, array $starts): void
    {
        $switcher = static::getContainer()->get(LocaleSwitcher::class);
        \assert($switcher instanceof LocaleSwitcher);
        $mine = static fn (array $line): bool => !str_starts_with((string) $line['key'], 'effect.resolve');
        $english = array_values(array_filter($this->journalOf($rank), $mine));
        $french = array_values(array_filter($switcher->runWithLocale('fr', fn (): array => $this->journalOf(
            $rank,
        )), $mine));
        self::assertCount(1, $english, (string) json_encode($english));
        self::assertSame([$key, 'Player 1', $number], [$english[0]['key'], $english[0]['params']['subject'],
            $english[0]['params']['number']]);
        self::assertStringStartsWith($starts[0], (string) $english[0]['text']);
        self::assertStringStartsWith($starts[1], (string) $french[0]['text']);
    }

    /**
     * @param array<string, mixed> $step
     *
     * @return list<array<string, mixed>>
     */
    private static function others(array $step): array
    {
        return array_values(array_filter($step['moves'], static fn (array $move): bool => 'effect' !== $move['kind']));
    }

    /**
     * @param array<string, mixed> $projection
     *
     * @return list<string>
     */
    private function ids(array $projection, string $prefix): array
    {
        $ids = [];
        foreach (array_column($projection['legalActions'], 'id') as $action) {
            if (str_starts_with($action, $prefix)) {
                $ids[] = substr($action, strlen($prefix));
            }
        }

        return $ids;
    }

    private function row(): ?OnePiecePaymentBufferRow
    {
        $this->entityManager()->clear();
        $rows = static::getContainer()->get(OnePiecePaymentBufferRowRepository::class);
        \assert($rows instanceof OnePiecePaymentBufferRowRepository);

        return $rows->findOfSession($this->session());
    }

    private function decisions(): SessionDecisionRepository
    {
        $decisions = static::getContainer()->get(SessionDecisionRepository::class);
        \assert($decisions instanceof SessionDecisionRepository);

        return $decisions;
    }

    /** What the three readers are served at `$rank`, written only when asked (`ONEPIECE_PAYMENT_MEASURE=1`). */
    private function example(string $case, int $rank): void
    {
        if ('1' !== getenv('ONEPIECE_PAYMENT_MEASURE')) {
            return;
        }
        $served = [];
        foreach (['seat 0' => 0, 'seat 1' => 1, 'spectator' => null] as $reader => $seat) {
            $projection = $this->projectionOf($rank, $seat);
            $served[$reader] = ['sequence' => $projection['sequence'], 'payment' => $projection['payment'],
                'awaiting' => $projection['awaiting'], 'legalActions' => array_column($projection['legalActions'], 'id'),
                'step' => $projection['step'], 'journal' => array_values(array_filter(
                    $projection['journal'],
                    static fn (array $line): bool => $rank === $line['sequence'],
                ))];
        }
        $file = sprintf('%s/var/onepiece/effect-cost-%s.json', dirname(__DIR__, 2), $case);
        file_put_contents($file, json_encode($served, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");
    }
}
