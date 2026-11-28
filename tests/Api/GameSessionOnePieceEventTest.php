<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E5/4.25 — the fact `play_card` of an Event in `projection.step` and `projection.journal`, on the CPU game
 * of seed 5 played through the Core's routes (the relevé of the fiche: two Events played, one whose `[Principale]`
 * applies nothing) and on a human's game paid through the buffer (E5/4.11, the cost of the card alone): the payment
 * (`don`), then `move` from the hand to the trash, `revealed` to the other seat, without `partial`; one line
 * `main.play_event` in English and in French. The rank where its effect applies stays `partial` (ADR 0419); the one
 * where it applies nothing is served by its `effect` move alone and the line `effect.nothing` (E5/4.19). The Event
 * `[Contre]`: `GameSessionOnePieceCounterTest`.
 */
final class GameSessionOnePieceEventTest extends WebTestCase
{
    use OnePieceSessions {
        tearDown as private rollBackSessions;
    }
    use OnePieceBattleRanks;

    private const int SEED = 5;
    private const array TEXTS = ['%s play %s (%d)', '%s joue %s (%d)'];

    /** The Event of the demonstration list of seat 0 with a `[Principale]` of no cost of its own (« … avorton … »). */
    private const string ACE_EVENT = 'OP17-019';

    protected function tearDown(): void
    {
        $this->entityManager()->clear();
        $this->rollBackSessions();
    }

    public function test_every_event_of_the_cpu_game_serves_its_moves_and_its_line(): void
    {
        $last = $this->play(self::SEED);
        $seen = ['events' => 0, 'idle' => 0, 'applied' => 0];
        $examples = [];
        for ($rank = 1; $rank <= $last; ++$rank) {
            $step = $this->step($rank, null);
            $before = $this->state($rank - 1);
            $played = 'play_card' === $step['kind'];
            $card = $played ? $this->trashed($before, $this->state($rank), (int) $step['seat']) : null;
            if (null !== $card) {
                ++$seen['events'];
                $this->event($rank, $step, $before, $card);
                $next = $this->step($rank + 1, null);
                self::assertSame('imposed', $next['kind']);
                $idle = !($next['partial'] ?? false) && null === $this->state($rank + 1)->resolution->current;
                ++$seen[$idle ? 'idle' : 'applied'];
                if ($idle) {
                    $effect = ['kind' => 'effect', 'seat' => (int) $step['seat'], 'card' => $card, 'effect' => 't0',
                        'window' => 'main', 'outcome' => 'executed'];
                    foreach ([null, 0, 1] as $viewer) {
                        self::assertSame([$effect], $this->step($rank + 1, $viewer)['moves'], 'its effect alone');
                    }
                    self::assertSame(
                        ['effect.nothing'],
                        array_column($this->journalOf($rank + 1), 'key'),
                        'nothing happens (E5/4.19)',
                    );
                }
                $examples[$idle ? 'idle' : 'applied'] ??= $this->example($rank);
            }
            $this->entityManager()->clear();
        }

        self::assertSame(['events' => 2, 'idle' => 1, 'applied' => 1], $seen, 'seed 5: two Events, one idle');
        $this->writeExample('event-example.json', $examples);
    }

    /** A human plays an Event by `/action`, its cost paid through the buffer: the same moves and line as a CPU's. */
    public function test_a_human_event_paid_through_the_buffer_serves_the_form_of_a_cpu_event(): void
    {
        [$projection, $card] = $this->humanUntilEvent(self::SEED);
        $offered = ['play_card:' . $card];
        $paying = $this->act((int) $projection['sequence'], $offered[0]);
        self::assertSame(['play_card', $card], [$paying['payment']['for']['kind'], $paying['payment']['for']['card']]);
        $paid = $this->act((int) $paying['sequence'], 'pay_cost');
        $rank = $this->rankOf($paid);
        $step = $this->step($rank, 0);
        self::assertSame(['play_card', 0], [$step['kind'], $step['seat']]);
        $this->event($rank, $step, $this->state($rank - 1), $card);
    }

    /**
     * A human at seat 0, a CPU at seat 1, played on until the human is offered to play the Event `ACE_EVENT`: the CPU
     * advanced, any other request of the human answered by its passing action, else its first.
     *
     * @return array{array<string, mixed>, string} the projection that offers it, and the Event
     */
    private function humanUntilEvent(int $seed): array
    {
        $body = $this->post([
            ['deck' => $this->decks[self::LISTS[0]], 'controller' => 'human'],
            ['deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu'],
        ], $seed);
        self::assertResponseStatusCodeSame(201);
        $this->id = (int) $body['data']['sessionId'];
        $this->client->loginUser($this->player());
        $this->client->request('GET', sprintf('/api/sessions/%d/state', $this->id));
        $content = (string) $this->client->getResponse()->getContent();
        $projection = ((array) json_decode($content, true, flags: JSON_THROW_ON_ERROR))['data']['projection'];
        for ($moves = 0; $moves < 900 && null === $projection['outcome']; ++$moves) {
            if ($projection['advance']) {
                $body = $this->send(sprintf('/api/sessions/%d/advance', $this->id), ['seq' => $projection['sequence']]);
                $projection = $body['data']['projection'];
                continue;
            }
            $actions = array_column($projection['legalActions'], 'id');
            $hand = $this->state((int) $projection['sequence'])->seat(0)->cardsById();
            foreach ($actions as $action) {
                $card = substr($action, strlen('play_card:'));
                if (str_starts_with($action, 'play_card:') && self::ACE_EVENT === ($hand[$card] ?? null)?->cardNumber) {
                    return [$projection, $card];
                }
            }
            $next = array_values(array_intersect(['pay_cost', 'end_main_phase', 'no_block', 'no_counter'], $actions))[0]
                ?? $actions[0];
            $projection = $this->act((int) $projection['sequence'], $next);
            $this->entityManager()->clear();
        }

        self::fail(sprintf('No %s offered to the human.', self::ACE_EVENT));
    }

    /**
     * One Event played: the `don` of its payment then its `move` to the trash, the same for the spectator and its
     * seat, with `revealed` for the other; one line `main.play_event` in English and in French.
     *
     * @param array<string, mixed> $step
     */
    private function event(int $rank, array $step, GameState $before, string $card): void
    {
        $at = sprintf('rank %d', $rank);
        $seat = (int) $step['seat'];
        $after = $this->state($rank);
        $paid = count($after->seat($seat)->donsIn(DonState::Rested)) - count($before->seat($seat)->donsIn(
            DonState::Rested,
        ));
        $move = ['kind' => 'move', 'card' => $card, 'from' => ['seat' => $seat, 'zone' => 'hand'],
            'to' => ['seat' => $seat, 'zone' => 'trash'], 'faceDown' => false];
        $don = ['kind' => 'don', 'seat' => $seat, 'count' => $paid, 'from' => 'active', 'to' => 'rested',
            'card' => null];
        self::assertArrayNotHasKey('partial', $step, $at);
        self::assertSame(0 === $paid ? [$move] : [$don, $move], $step['moves'], $at);
        self::assertSame($step['moves'], $this->step($rank, $seat)['moves'], $at);
        $position = array_search($card, $before->seat($seat)->zone(ZoneKind::Hand)->ids(), true);
        $place = sprintf('s%d-hand-%02d', $seat, (int) $position);
        $opponent = $this->step($rank, 1 - $seat)['moves'];
        self::assertSame(['kind' => 'move', 'card' => $card, 'revealed' => $place, ...array_slice($move, 2)], end(
            $opponent,
        ), $at);
        $number = $before->seat($seat)->cardsById()[$card]->cardNumber;
        $subject = (string) $this->journalOf($rank)[0]['params']['subject'];
        $params = ['subject' => $subject, 'cost' => $paid, 'number' => $number];
        $this->assertOneLine($rank, 'main.play_event', $params, self::TEXTS, [$paid]);
    }

    /** The ONE card of `$seat`'s hand on top of its trash after, else null — an Event played. */
    private function trashed(GameState $before, GameState $after, int $seat): ?string
    {
        $trashed = array_values(array_intersect(
            $before->seat($seat)->zone(ZoneKind::Hand)->ids(),
            $after->seat($seat)->zone(ZoneKind::Trash)->ids(),
        ));

        return 1 === count($trashed) ? $trashed[0] : null;
    }

    /** @return array<int, array<string, mixed>> the rank of the Event and the next one, for each reader, and lines */
    private function example(int $rank): array
    {
        $read = [];
        foreach ([$rank, $rank + 1] as $one) {
            foreach (['spectator' => null, 'seat0' => 0, 'seat1' => 1] as $name => $viewer) {
                $read[$one][$name] = $this->step($one, $viewer);
            }
            $read[$one]['journal'] = $this->journalOf($one);
        }

        return $read;
    }

    /** @param array<string, mixed> $projection the rank the human's payment wrote, at most the projection served */
    private function rankOf(array $projection): int
    {
        for ($rank = (int) $projection['sequence']; $rank > 0; --$rank) {
            if ('play_card' === $this->step($rank, null)['kind']) {
                return $rank;
            }
        }

        self::fail('No rank play_card.');
    }
}
