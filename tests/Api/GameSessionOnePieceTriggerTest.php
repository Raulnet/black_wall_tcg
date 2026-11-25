<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E5/4.26 — the `[Déclenchement]` in `projection.step` and `projection.journal`, on the CPU games played
 * through the Core's routes and read rank by rank: the demonstration pair, seed 14 (a `[Déclenchement]` declined) and
 * seed 11 (one activated) — the relevé of the fiche. A damage that asks one writes three ranks: the comparison
 * (`clash` alone, the request posed), the answer (a fact), the Damage step resumed then the End.
 *
 * Declined, the three read, for the other seat and without a seat, as ONE simple damage of the same game: no step kind
 * says a question was asked, the moves end to end are a simple damage's to the identity of the card, one line
 * `battle.damage`, the same counts. Activated, the card is revealed into no zone and `battle.trigger` written; the rank
 * where its effect applies stays `partial` (ADR 0419), the move of the card to the trash read in its difference.
 */
final class GameSessionOnePieceTriggerTest extends WebTestCase
{
    use OnePieceSessions {
        tearDown as private rollBackSessions;
    }
    use OnePieceBattleRanks;

    private const int DECLINED = 14;
    private const int ACTIVATED = 11;

    protected function tearDown(): void
    {
        $this->entityManager()->clear();
        $this->rollBackSessions();
    }

    public function test_a_declined_trigger_reads_as_a_simple_damage_to_the_other_seat_and_without_one(): void
    {
        $last = $this->play(self::DECLINED);
        [$simple, $asked] = $this->damages($last);
        self::assertNotSame([], $simple, 'the game has simple damages');
        self::assertCount(1, $asked, 'seed 14: one [Déclenchement], declined');
        $examples = [];
        foreach ($asked as $rank => $defender) {
            $fact = $this->step($rank + 1, $defender);
            self::assertSame(['respond_to_trigger', $defender], [$fact['kind'], $fact['seat']], 'the seat asked');
            $plain = $this->state($simple[0])->activeSeat;
            foreach ([1 - $defender, null] as $viewer) {
                $read = $this->read([$rank, $rank + 1, $rank + 2], $viewer);
                $reference = $this->read([$simple[0]], null === $viewer ? null : (int) $plain);
                self::assertSame(['imposed'], $read['kinds'], 'no kind says a question was asked');
                self::assertSame($reference['moves'], $read['moves'], sprintf('rank %d, viewer %s', $rank, $viewer));
                self::assertSame($reference['keys'], $read['keys']);
                $examples[$rank][null === $viewer ? 'spectator' : 'seat' . $viewer] = array_map(
                    fn (int $one): array => $this->step($one, $viewer),
                    [$rank, $rank + 1, $rank + 2],
                );
            }
            $this->assertCounts($this->state($rank - 1), $this->state($rank + 2), $defender);
            $this->assertDamageLine($rank + 1, $defender);
        }
        $this->writeExample('trigger-declined-example.json', $examples);
    }

    public function test_an_activated_trigger_reveals_its_card_and_its_effect_stays_partial(): void
    {
        $last = $this->play(self::ACTIVATED);
        [, $asked] = $this->damages($last);
        self::assertCount(1, $asked, 'seed 11: one [Déclenchement], activated');
        $rank = (int) array_key_first($asked);
        $defender = $asked[$rank];
        $card = (string) $this->state($rank)->pending?->about[0];
        $examples = [];
        foreach ([null, 0, 1] as $viewer) {
            $step = $this->step($rank + 1, $viewer);
            self::assertArrayNotHasKey('partial', $step);
            self::assertSame(['respond_to_trigger', $defender], [$step['kind'], $step['seat']]);
            $move = $step['moves'][0];
            self::assertCount(1, $step['moves']);
            self::assertSame([$card, 'life', 'outside', false], [$move['card'], $move['from']['zone'],
                $move['to']['zone'], $move['faceDown']]);
            self::assertSame(1 - $defender === $viewer, isset($move['revealed']), 'revealed to the other seat only');
            $after = $this->step($rank + 2, $viewer);
            self::assertTrue($after['partial'] ?? false, 'its effect applies: partial (ADR 0419)');
            self::assertContains([$card, 'outside', 'trash'], array_map(static fn (array $one): array => [
                $one['card'] ?? null, $one['from']['zone'] ?? null, $one['to']['zone'] ?? null], $after['moves']));
            $examples[null === $viewer ? 'spectator' : 'seat' . $viewer] = [$this->step($rank, $viewer), $step, $after];
        }
        $number = $this->state($rank)->seat($defender)->cardsById()[$card]->cardNumber;
        $subject = sprintf('Player %d', $defender + 1);
        $this->assertOneLine($rank + 1, 'battle.trigger', ['subject' => $subject, 'number' => $number], [
            '%s activate the [Trigger] of %s',
            '%s active le [Déclenchement] de %s',
        ]);
        self::assertSame($defender, $this->journalOf($rank + 1)[0]['seat']);
        $examples['journal'] = $this->journalOf($rank + 1);
        $this->writeExample('trigger-activated-example.json', $examples);
    }

    /**
     * The ranks of the game that damage a Leader: the simple ones (a Life card to the hand in the rank of the `clash`)
     * and those that ask a `[Déclenchement]`, with the seat asked.
     *
     * @return array{list<int>, array<int, int>}
     */
    private function damages(int $last): array
    {
        [$simple, $asked] = [[], []];
        for ($rank = 1; $rank <= $last; ++$rank) {
            $step = $this->step($rank, null);
            $state = $this->state($rank);
            if (RequestKind::Trigger === $state->pending?->kind) {
                $asked[$rank] = $state->pending->seat;
            } elseif ('clash' === ($step['moves'][0]['kind'] ?? null) && 'life' === ($step['moves'][1]['from']['zone']
                ?? null) && 2 === count(array_filter($step['moves'], static fn (array $move): bool
                    => 'expire' !== $move['kind']))) {
                $simple[] = $rank;
            }
            $this->entityManager()->clear();
        }

        return [$simple, $asked];
    }

    /**
     * What `$viewer` reads of a run of ranks, the identity of the cards and the values of the battle aside: the kind of
     * each step, its moves end to end (kind, zones, hidden — the `expire` aside: they depend on the Counters played),
     * the keys of its lines.
     *
     * @param list<int> $ranks
     *
     * @return array{kinds: list<string>, moves: list<list<mixed>>, keys: list<string>}
     */
    private function read(array $ranks, ?int $viewer): array
    {
        $read = ['kinds' => [], 'moves' => [], 'keys' => []];
        foreach ($ranks as $rank) {
            $step = $this->step($rank, $viewer);
            self::assertArrayNotHasKey('partial', $step, sprintf('rank %d', $rank));
            $read['kinds'][] = $step['kind'];
            foreach ($step['moves'] as $move) {
                if ('expire' !== $move['kind']) {
                    $read['moves'][] = [$move['kind'], $move['from']['zone'] ?? null, $move['to']['zone'] ?? null,
                        $move['hidden'] ?? false, isset($move['revealed'])];
                }
            }
            $read['keys'] = [...$read['keys'], ...array_column($this->journalOf($rank), 'key')];
        }
        $read['kinds'] = array_values(array_unique($read['kinds']));

        return $read;
    }

    /** The counts of the three ranks: the defender's hand one more, its Life one less — a damage's, nothing else. */
    private function assertCounts(GameState $before, GameState $after, int $defender): void
    {
        $side = [$before->seat($defender), $after->seat($defender)];
        self::assertSame($side[0]->zone(ZoneKind::Hand)->count() + 1, $side[1]->zone(ZoneKind::Hand)->count());
        self::assertSame($side[0]->zone(ZoneKind::Life)->count() - 1, $side[1]->zone(ZoneKind::Life)->count());
        self::assertSame($side[0]->zone(ZoneKind::Trash)->count(), $side[1]->zone(ZoneKind::Trash)->count());
    }

    private function assertDamageLine(int $rank, int $defender): void
    {
        $subject = sprintf('Player %d', $defender + 1);
        $this->assertOneLine($rank, 'battle.damage', ['subject' => $subject], ['%s take 1 damage', '%s subit 1 dégât']);
        self::assertSame($defender, $this->journalOf($rank)[0]['seat']);
    }
}
