<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E5/4.18 — the sixth Character (3.7.6.1) in `projection.step` and `projection.journal`, through the Core's
 * routes. On a CPU game (seed `CPU_SEED`, the first of the demonstration pair that plays one) each sixth writes two
 * ranks: the `play_card` serves its payment alone and the line `main.play_character`, the card kept in the hand; the
 * `discard_character` serves the DON!! the discarded card held (given → rested), its `move` to the trash — no K.O. —,
 * then the card placed — by its identity for every reader, the card being public from its payment (E5/4.31, ADR 0429:
 * the three readers read it and the request from the first rank) —, and the line `main.discard_character` in English
 * and in French.
 * A human who fills its Character area answers the request by the routes and reads the same form.
 */
final class GameSessionOnePieceSixthCharacterTest extends WebTestCase
{
    use OnePieceSessions {
        tearDown as private rollBackSessions;
    }
    use OnePieceBattleRanks;

    /** The seed of the human's game, where it fills its Character area (the fiche's survey). */
    private const int SEED = 5;

    /**
     * The first seed of the demonstration pair whose CPU game plays a sixth Character: seed 5 (three, ranks 297 and 298
     * the first) until one-piece E5/4.24.1 moved the CPU's draws, seed 3 since (two, ranks 339 and 340 the first).
     */
    private const int CPU_SEED = 3;

    protected function tearDown(): void
    {
        $this->entityManager()->clear();
        $this->rollBackSessions();
    }

    public function test_every_sixth_character_of_a_cpu_game_serves_its_two_ranks_and_their_lines(): void
    {
        $last = $this->play(self::CPU_SEED);
        $seen = ['sixths' => 0, 'withDon' => 0];
        $before = $this->state(0);
        for ($rank = 1; $rank <= $last; ++$rank) {
            $after = $this->state($rank);
            if ('discard_character' === $this->step($rank, null)['kind']) {
                $this->sixthPlayed($rank - 1, $this->state($rank - 2), $before);
                $seen['withDon'] += $this->discarded($rank, $before, $after);
                ++$seen['sixths'];
            }
            $before = $after;
            $this->entityManager()->clear();
        }

        self::assertSame(['sixths' => 2, 'withDon' => 0], $seen, 'seed 3: two sixth Characters');
        self::assertSame('discard_character', $this->step(340, null)['kind'], 'ranks 339 and 340, as in E5/4.31');
    }

    /** A human fills its Character area and answers `discard_character` by the routes: the same two ranks. */
    public function test_a_human_answers_the_discard_through_the_routes_and_reads_the_same_form(): void
    {
        $projection = $this->humanUntil(self::SEED, 'end_main_phase', [self::LISTS[1], self::LISTS[0]]);
        for ($moves = 0; $moves < 1500 && null === $projection['outcome']; ++$moves) {
            $offered = $this->first($projection, 'discard_character:');
            if ('' !== $offered) {
                $sequence = (int) $projection['sequence'];
                $answered = $this->act($sequence, $offered);
                self::assertSame('discard_character', $answered['step']['kind']);
                $this->sixthPlayed($sequence, $this->state($sequence - 1), $this->state($sequence));
                $this->discarded($sequence + 1, $this->state($sequence), $this->state($sequence + 1));

                return;
            }
            $projection = $this->developing($projection);
        }

        self::fail('The human never filled its Character area.');
    }

    /** The `play_card` of a sixth: its payment alone, for every reader, and `main.play_character` naming the card. */
    private function sixthPlayed(int $rank, GameState $before, GameState $after): void
    {
        $at = sprintf('rank %d', $rank);
        $step = $this->step($rank, null);
        $seat = (int) $step['seat'];
        self::assertSame(['play_card', RequestKind::DiscardCharacter], [$step['kind'], $after->pending?->kind], $at);
        $card = (string) $after->pending?->about[0];
        $paid = count($after->seat($seat)->donsIn(DonState::Rested)) - count($before->seat($seat)->donsIn(
            DonState::Rested,
        ));
        $don = 0 === $paid ? [] : [['kind' => 'don', 'seat' => $seat, 'count' => $paid, 'from' => 'active',
            'to' => 'rested', 'card' => null]];
        self::assertArrayNotHasKey('partial', $step, $at);
        foreach ([null, 0, 1] as $viewer) {
            self::assertSame($don, $this->step($rank, $viewer)['moves'], $at);
        }
        $this->servedToEveryReader($rank, $after);
        $number = $before->seat($seat)->cardsById()[$card]->cardNumber;
        $this->assertOneLine(
            $rank,
            'main.play_character',
            ['subject' => sprintf('Player %d', $seat + 1), 'cost' => $paid, 'number' => $number],
            ['%s play %s (%d)', '%s joue %s (%d)'],
            [$paid],
        );
    }

    /**
     * One-piece E5/4.31 (ADR 0429) — at the rank of the payment, the three readers read the card by its identity in the
     * hand and the request in its public part (kind, seat, `about`); its answers go to the seat asked alone, and the
     * other cards of that hand stay hidden from the other seat.
     */
    private function servedToEveryReader(int $rank, GameState $after): void
    {
        $at = sprintf('rank %d', $rank);
        $pending = $after->pending;
        self::assertNotNull($pending, $at);
        [$seat, $card] = [$pending->seat, $pending->about[0] ?? ''];
        $hand = $after->seat($seat)->zone(ZoneKind::Hand);
        foreach ([null, 0, 1] as $viewer) {
            $projection = $this->projectionOf($rank, $viewer);
            self::assertSame($pending->toArray(), $projection['state']['pending'], $at);
            self::assertSame($pending->toArray(), $projection['awaiting'], $at);
            $answers = array_column($projection['legalActions'], 'id');
            self::assertSame($viewer === $seat, [] !== $answers, $at);
            foreach ($projection['state']['seats'][$seat]['zones']['hand'] as $place => $served) {
                $mine = $hand->cards[$place];
                $hidden = ['id' => sprintf('s%d-hand-%02d', $seat, $place), 'hidden' => true];
                $seen = null === $viewer || $viewer === $seat || $mine->id === $card;
                self::assertSame($seen ? $mine->toArray() : $hidden, $served, $at);
            }
        }
    }

    /**
     * The `discard_character`: the DON!! of the discarded card, its `move` to the trash, then the card placed —
     * by its identity for every reader (E5/4.31) —, and `main.discard_character`.
     *
     * @return int 1 when the discarded card held DON!!
     */
    private function discarded(int $rank, GameState $before, GameState $after): int
    {
        $at = sprintf('rank %d', $rank);
        $step = $this->step($rank, null);
        $seat = (int) $step['seat'];
        $card = (string) $before->pending?->about[0];
        $gone = array_values(array_diff(
            $before->seat($seat)->zone(ZoneKind::Character)->ids(),
            $after->seat($seat)->zone(ZoneKind::Character)->ids(),
        ))[0];
        $held = count($before->seat($seat)->donsGivenTo($gone));
        $moves = 0 === $held ? [] : [['kind' => 'don', 'seat' => $seat, 'count' => $held, 'from' => 'given',
            'to' => 'rested', 'card' => $gone]];
        $moves[] = ['kind' => 'move', 'card' => $gone, 'from' => ['seat' => $seat, 'zone' => 'character'],
            'to' => ['seat' => $seat, 'zone' => 'trash'], 'faceDown' => false];
        $placed = ['kind' => 'move', 'card' => $card, 'from' => ['seat' => $seat, 'zone' => 'hand'],
            'to' => ['seat' => $seat, 'zone' => 'character'], 'faceDown' => false];
        self::assertArrayNotHasKey('partial', $step, $at);
        self::assertSame([...$moves, $placed], $step['moves'], $at);
        // E5/4.31: the card was public from its payment — the other seat reads the placing by identity, no `revealed`.
        foreach ([$seat, 1 - $seat] as $viewer) {
            self::assertSame($step['moves'], $this->step($rank, $viewer)['moves'], $at);
        }
        foreach ([null, 0, 1] as $viewer) {
            $pending = $this->projectionOf($rank, $viewer)['state']['pending'];
            self::assertNotSame('discard_character', $pending['kind'] ?? null, $at);
        }
        $number = $before->seat($seat)->cardsById()[$gone]->cardNumber;
        $this->assertOneLine(
            $rank,
            'main.discard_character',
            ['subject' => sprintf('Player %d', $seat + 1), 'number' => $number],
            ['%s trash %s to make room', '%s défausse %s pour faire de la place'],
        );

        return 0 === $held ? 0 : 1;
    }

    /**
     * The human's next answer, or the CPU advanced: a `play_card` first when one is offered, then pay — `pay_cost`,
     * `pay_cost:{dons}`, or a card of a cost to choose while a payment asks one (one-piece E5/4.24) —, end the main
     * phase, decline a block or a counter, else the first action or the first answer an arrangement allows
     * (`ResolveGames::first()`) the routes accept.
     *
     * @param array<string, mixed> $projection
     *
     * @return array<string, mixed>
     */
    private function developing(array $projection): array
    {
        if ($projection['advance']) {
            $path = sprintf('/api/sessions/%d/advance', $this->id);

            return $this->send($path, ['seq' => $projection['sequence']])['data']['projection'];
        }
        $sequence = (int) $projection['sequence'];
        $path = sprintf('/api/sessions/%d/action', $this->id);
        foreach (array_column($projection['legalActions'], 'id') as $action) {
            if (str_starts_with($action, 'play_card:')) {
                $body = $this->send($path, ['seq' => $sequence, 'actionId' => $action]);
                if (true === ($body['success'] ?? false)) {
                    $this->entityManager()->clear();

                    return $body['data'];
                }
            }
        }
        $actions = [...array_column($projection['legalActions'], 'id'), ...array_map(
            static fn (array $one): string => $one['kind'] . ':' . implode(',', array_slice(
                $one['candidates'],
                0,
                $one['sizes'][0],
            )) . ($one['sides'] ? '=0' : ''),
            $projection['arrangements'] ?? [],
        )];
        self::assertNotSame([], $actions, (string) json_encode(array_diff_key($projection, ['state' => 0])));
        $paying = array_values(array_filter($actions, static fn (string $id): bool => str_starts_with($id, 'pay_cost')
            || (null !== ($projection['payment']['for'] ?? null) && str_starts_with($id, 'choose_target:'))));
        $passing = [...array_slice($paying, 0, 1), ...array_values(array_intersect(
            ['end_main_phase', 'no_block', 'no_counter'],
            $actions,
        ))];
        foreach ([...$passing, ...$actions] as $next) {
            $body = $this->send($path, ['seq' => $sequence, 'actionId' => $next]);
            if (true === ($body['success'] ?? false)) {
                $this->entityManager()->clear();

                return $body['data'];
            }
        }

        self::fail('No answer of the human accepted: ' . implode(', ', $actions));
    }
}
