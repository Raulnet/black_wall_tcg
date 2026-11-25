<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceHiddenCards;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E5/4.18 — the sixth Character (3.7.6.1) in `projection.step` and `projection.journal`, through the Core's
 * routes. On a CPU game (seed `SEED`, the first of the demonstration pair that plays one) each sixth writes two ranks:
 * the `play_card` serves its payment alone and the line `main.play_character`, the card kept in the hand; the
 * `discard_character` serves the DON!! the discarded card held (given → rested), its `move` to the trash — no K.O. —,
 * then the card placed, `revealed` for the other seat, and the line `main.discard_character` in English and in French.
 * A human who fills its Character area answers the request by the routes and reads the same form.
 */
final class GameSessionOnePieceSixthCharacterTest extends WebTestCase
{
    use OnePieceSessions {
        tearDown as private rollBackSessions;
    }
    use OnePieceBattleRanks;

    /** The first seed of the demonstration pair whose CPU game plays a sixth Character (the fiche's survey). */
    private const int SEED = 5;

    protected function tearDown(): void
    {
        $this->entityManager()->clear();
        $this->rollBackSessions();
    }

    public function test_every_sixth_character_of_a_cpu_game_serves_its_two_ranks_and_their_lines(): void
    {
        $last = $this->play(self::SEED);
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

        self::assertSame(['sixths' => 3, 'withDon' => 0], $seen, 'seed 5: three sixth Characters');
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
     * The `discard_character`: the DON!! of the discarded card, its `move` to the trash, then the card placed —
     * `revealed` for the other seat —, and `main.discard_character`.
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
        self::assertSame($step['moves'], $this->step($rank, $seat)['moves'], $at);
        $place = OnePieceHiddenCards::for($before, 1 - $seat)->name($card);
        self::assertMatchesRegularExpression(sprintf('/^s%d-hand-\d\d$/', $seat), $place, $at);
        self::assertSame(
            [...$moves, ['kind' => 'move', 'card' => $card, 'revealed' => $place, ...array_slice($placed, 2)]],
            $this->step($rank, 1 - $seat)['moves'],
            $at,
        );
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
     * The human's next answer, or the CPU advanced: a `play_card` first when one is offered (paid by `pay_cost`, a
     * payment the routes refuse skipped), then pay, end the main phase, decline a block or a counter, else the first
     * action or the first answer an arrangement allows (`ResolveGames::first()`) the routes accept — an effect's
     * payment they do not serve yet is skipped.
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
        $passing = array_values(array_intersect(['pay_cost', 'end_main_phase', 'no_block', 'no_counter'], $actions));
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
