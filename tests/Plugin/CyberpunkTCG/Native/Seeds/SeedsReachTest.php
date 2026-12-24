<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Seeds;

use App\Plugin\CyberpunkTCG\Game\Effect\EffectStep;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityGames;
use App\Plugin\CyberpunkTCG\Native\Seeds\SeedsReach;
use PHPUnit\Framework\TestCase;

/**
 * The lot of every list and what a game reached of the cards (cyberpunk E12/5.2): a Gig stolen by an effect is SEEN,
 * so that a zero is a zero.
 */
final class SeedsReachTest extends TestCase
{
    /** A state whose effect is resolving, one of those the Rust engine's own tests read. */
    private const string RESOLVING = __DIR__ . '/../../../../../native/cyberpunk/tests/states/delayed-trigger.json';

    public function test_every_pair_of_the_29_lists_is_played_and_no_seed_twice(): void
    {
        $games = new ParityGames(\dirname(__DIR__, 5));
        $seeds = [];
        $pairs = [];
        foreach ($games->lists(CpuBehaviour::Baseline) as $game) {
            $seeds[] = $game->origin->seed;
            $pair = implode(',', array_column($game->play['decks'] ?? [], 'name'));
            $pairs[$pair] = ($pairs[$pair] ?? 0) + 1;
        }

        self::assertSame(range(ParityGames::LISTS_FROM, ParityGames::LISTS_FROM + 3 * 841 - 1), $seeds);
        self::assertCount(841, $pairs);
        self::assertSame([ParityGames::LISTS_TURNS], array_values(array_unique($pairs)));
        self::assertArrayHasKey('gig_control_ggy,triple-b-bbb', $pairs);
    }

    public function test_a_gig_that_changes_seat_by_an_effect_is_seen(): void
    {
        $before = self::resolving();
        $effect = $before->effects->resolving->effect ?? self::fail('No effect resolves.');
        $line = $effect->source->card . '#' . $effect->line;
        $gig = ['die' => 's1-d6', 'from' => 's1-gig', 'to' => 's0-gig'];

        self::assertSame([[$line], ['steal ' . $line]], self::gigs($before, 'steal', [$gig]));
        self::assertSame([[], ['swap ' . $line]], self::gigs($before, 'swap', [$gig]));
        self::assertSame([[], []], self::gigs($before, 'steal', []), '« steals 1 fewer Gig » moves none');
        self::assertSame([[], []], self::gigs($before, 'adjust', [['to' => 's1-gig'] + $gig]), 'adjusted in place');
    }

    public function test_an_effect_finished_is_kept_by_its_card_and_its_line(): void
    {
        $before = self::resolving();
        $effect = $before->effects->resolving->effect ?? self::fail('No effect resolves.');
        $reach = new SeedsReach();
        $reach->stepped($before, new StepTaken(EffectStep::FinishEffect, 0, $before));

        self::assertSame([$effect->source->card . '#' . $effect->line], array_keys($reach->seen['finished']));
        self::assertArrayHasKey($effect->source->card, $reach->seen['entered']);
    }

    /**
     * @param list<array<string, string>> $gigs
     *
     * @return array{list<string>, list<string>} the lines that stole, the instructions that moved a Gig
     */
    private static function gigs(GameState $before, string $verb, array $gigs): array
    {
        $reach = new SeedsReach();
        $revealed = ['verb' => $verb, 'gigs' => $gigs];
        $reach->stepped($before, new StepTaken(EffectStep::ResolveInstruction, 0, $before, $revealed));

        return [array_keys($reach->seen['stolen']), array_keys($reach->seen['moved'])];
    }

    private static function resolving(): GameState
    {
        $state = json_decode((string) file_get_contents(self::RESOLVING), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($state);

        return GameStateVersion::read(GameStateVersion::CURRENT, $state);
    }
}
