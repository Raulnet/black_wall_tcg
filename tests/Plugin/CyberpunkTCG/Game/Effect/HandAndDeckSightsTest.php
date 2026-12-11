<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Effect\Sights;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSeatMask;
use PHPUnit\Framework\TestCase;

/**
 * Who sees what an effect looks at, searches or reveals — cyberpunk E8/2.14, séquence B12: the controller alone for a
 * look or a search, both seats for a reveal, while the effect resolves and never after (5.7.4.3).
 */
final class HandAndDeckSightsTest extends TestCase
{
    public function test_a_look_at_a_face_down_legend_does_not_leak_to_the_rival(): void
    {
        $lines = [LineAbilities::play(0, [['kind' => 'instruction', 'verb' => 'look_at', 'target' => [
            'quantifier' => 'a', 'allegiance' => 'friendly', 'states' => ['face_down'], 'types' => ['legend'],
            'text' => 'a friendly face-down Legend',
        ], 'text' => 'Look at a friendly face-down Legend']])];
        $looked = $this->resolvedOnce($lines, EffectGames::state());
        $abilities = new LineAbilities([EffectGames::CARD => $lines]);

        self::assertSame(['s0-l1' => [0]], Sights::of($looked, $abilities));
        self::assertSame('legend-x-sell', self::legend(CyberpunkSeatMask::state($looked, 0, $abilities), 's0-l1'));
        self::assertNull(self::legend(CyberpunkSeatMask::state($looked, 1, $abilities), 's0-l1'), 'never the rival');
        self::assertNull(self::legend(CyberpunkSeatMask::state($looked, 0), 's0-l1'), 'no sight without the CardAst');

        $finished = EffectGames::settle(EffectGames::referee($looked, $lines), $looked)[1];
        self::assertSame([], Sights::of($finished, $abilities), '5.7.4.3: not once the effect has resolved');
        self::assertNull(self::legend(CyberpunkSeatMask::state($finished, 0, $abilities), 's0-l1'));
    }

    public function test_a_revealed_card_is_seen_by_both_seats_and_a_searched_one_by_its_player(): void
    {
        $top = ['quantifier' => 'the', 'count' => 1, 'types' => ['card'], 'zone' => 'deck', 'owner' => 'you',
            'position' => 'top', 'text' => 'the top card of your deck'];
        foreach (['search' => [0], 'reveal' => [0, 1]] as $verb => $seats) {
            $lines = [LineAbilities::play(0, [['kind' => 'instruction', 'verb' => $verb, 'target' => $top,
                'text' => $verb]])];
            $shown = $this->resolvedOnce($lines, EffectGames::state());

            self::assertSame(['s0-m21' => $seats], Sights::of($shown, new LineAbilities([EffectGames::CARD => $lines])));
        }
    }

    /**
     * Plays `unit-0-play` and takes the imposed steps until its first instruction has resolved — the effect still
     * resolving.
     *
     * @param list<array<string, mixed>> $lines
     */
    private function resolvedOnce(array $lines, GameState $state): GameState
    {
        $referee = EffectGames::referee($state, $lines);
        $state = EffectGames::play($referee, $state)->state;
        for ($guard = 0; $guard < 10; ++$guard) {
            $offer = null === $state->request ? null : $referee->offer($state);
            $step = null === $offer ? $referee->advance($state) : null;
            if (null === $step) {
                self::assertNotNull($offer);
                $state = $referee->answer($state, (int) $state->request?->seat, $offer->actions[0]->id)->state;
                continue;
            }
            $state = $step->state;
            if ('resolve_instruction' === $step->step->value) {
                return $state;
            }
        }
        self::fail('the instruction never resolved');
    }

    /** @param array<string, mixed> $view */
    private static function legend(array $view, string $id): ?string
    {
        foreach ($view['seats'][0]['zones']['legends'] as $card) {
            if (($card['id'] ?? null) === $id) {
                return $card['card'] ?? null;
            }
        }

        return null;
    }
}
