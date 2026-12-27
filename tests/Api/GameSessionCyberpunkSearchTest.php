<?php

declare(strict_types=1);

namespace App\Tests\Api;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * A session whose CPU seats play `mcts` — cyberpunk E15/3.1: no budget, no game; with one, what a line keeps of a search,
 * and what the rival reads of it. The budgets are this test's own, never the defaults.
 */
final class GameSessionCyberpunkSearchTest extends WebTestCase
{
    use PlaysCyberpunkSessions;

    private const int PLAYOUTS = 6;

    public function test_a_seat_that_searches_is_refused_without_a_budget(): void
    {
        $game = $this->open('human', 7, behaviour: 'mcts');

        $error = $game->creation['error'];
        self::assertSame([422, 0], [$game->status(), $game->created()]);
        self::assertSame('ADR 0913', $game->creation['meta']['rule']);
        self::assertStringContainsString('`search.playouts` is null', $error['message']);
    }

    /** `cyberpunk:game:init --seat2=cpu:mcts`, the same service as the route: opened with a budget, refused without. */
    public function test_the_command_opens_a_game_on_the_same_terms(): void
    {
        foreach ([[null, 1, '`search.playouts` is null'], [self::PLAYOUTS, 0, 'cpu:mcts']] as [$playouts, $exit, $said]) {
            $this->open('cpu', 7, playouts: $playouts);
            $kernel = self::$kernel ?? throw new \LogicException('No kernel.');
            $command = new CommandTester((new Application($kernel))->find('cyberpunk:game:init'));
            $command->execute([
                '--deck1' => 'gig control GGY', '--deck2' => 'Hanako Control BBG', '--seat2' => 'cpu:mcts', '--dry-run' => true,
            ]);
            $display = (string) preg_replace('/\s+/', ' ', $command->getDisplay());
            self::assertSame($exit, $command->getStatusCode(), $display);
            self::assertStringContainsString($said, $display);
        }
    }

    public function test_a_search_leaves_its_budget_and_a_score_for_each_action_offered(): void
    {
        $game = $this->open('cpu', 7, behaviour: 'mcts', playouts: self::PLAYOUTS);
        self::assertSame(201, $game->status(), (string) json_encode($game->creation));
        $searched = $this->searched($game, 5);

        foreach ($searched as $row) {
            self::assertSame('mcts:' . self::PLAYOUTS, $row['decidedBy']);
            $scores = $row['detail']['scores'];
            self::assertEqualsCanonicalizing(array_column($row['alternatives'], 'id'), array_keys($scores));
            self::assertSame(self::PLAYOUTS, array_sum(array_column($scores, 'score')));
            foreach ($scores as $score) {
                self::assertSame(['score', 'decisive', 'wins', 'draws', 'losses'], array_keys($score));
                self::assertNull($score['decisive']);
                self::assertLessThanOrEqual($scores[$row['actionId']]['score'], $score['score'], 'the most tried is played');
                self::assertSame($score['score'], $score['wins'] + $score['draws'] + $score['losses']);
            }
            $this->assertSearchServed($row);
        }
        $lines = $game->read('journal')['data'];
        $alone = array_filter($lines, static fn (array $row): bool => 'only_legal_action' === $row['decidedBy']);
        foreach ($alone as $row) {
            self::assertArrayNotHasKey('scores', $row['detail']);
            self::assertArrayNotHasKey('search', $row);
        }
    }

    /**
     * What the screen copies of a search (E15/4.2): a sentence for each action offered, the one of the line for the action
     * played, no identifier, and the counts as they are kept.
     *
     * @param array<string, mixed> $row
     */
    private function assertSearchServed(array $row): void
    {
        self::assertSame(self::PLAYOUTS, $row['search']['playouts']);
        $offers = $row['search']['offers'];
        self::assertSame(
            array_map(static fn (array $offer): int => $row['detail']['scores'][$offer['id']]['score'], $row['alternatives']),
            array_column($offers, 'playouts'),
        );
        $played = array_values(array_filter($offers, static fn (array $offer): bool => $offer['played']));
        // The line says the face a die gave; the offer, written before the roll, cannot.
        $said = preg_replace('/^(Roll in : lance le d\d+) .*$/', '$1', $row['text']);
        self::assertSame([$said], array_column($played, 'text'));
        foreach ($offers as $offer) {
            self::assertSame($offer['playouts'], $offer['wins'] + $offer['draws'] + $offer['losses']);
            self::assertDoesNotMatchRegularExpression('/\bs[01]-|^\w+:/', $offer['text']);
        }
    }

    /** The scores name the actions offered, so the cards of the hand: the human seat reads `null`. */
    public function test_the_rival_does_not_read_the_scores(): void
    {
        $game = $this->open('human', 7, behaviour: 'mcts', playouts: self::PLAYOUTS);
        self::assertSame(201, $game->status(), (string) json_encode($game->creation));

        foreach ($this->searched($game, 2) as $row) {
            self::assertArrayHasKey('scores', $row['detail']);
            self::assertNull($row['detail']['scores']);
            self::assertSame(['playouts' => self::PLAYOUTS, 'offers' => null], $row['search']);
            self::assertNull($row['alternatives']);
            self::assertTrue($row['masked']);
        }
    }

    public function test_a_budget_taken_away_stops_the_game_and_writes_nothing(): void
    {
        $game = $this->open('cpu', 7);
        while ('first_or_second' !== ($game->advance()['data']['projection']['awaiting']['kind'] ?? null)) {
            self::assertSame(200, $game->status());
        }
        $game->renameBehaviour(0, 'mcts');
        $game->renameBehaviour(1, 'mcts');
        $before = $game->stored();
        $error = $game->advance()['error'];

        self::assertSame([422, 'no_search_budget', 'ADR 0913'], [$game->status(), $error['code'], $error['rule']]);
        self::assertSame($before, $game->stored());
    }

    /**
     * The game advanced until `$count` answers of its searches are kept; a human seat takes its first action.
     *
     * @return list<array<string, mixed>> their lines, as the journal serves them
     */
    private function searched(CyberpunkSessionGame $game, int $count): array
    {
        $lines = [];
        for ($steps = 0; \count($lines) < $count; ++$steps) {
            self::assertLessThan(200, $steps, 'Too few searches.');
            $projection = $game->advance()['data']['projection'];
            self::assertSame(200, $game->status());
            if (0 === ($projection['awaiting']['seat'] ?? null) && [] !== $projection['legalActions']) {
                $game->act($projection['legalActions'][0]['id']);
                self::assertSame(200, $game->status());
            }
            $lines = array_values(array_filter(
                $game->read('journal')['data'],
                static fn (array $row): bool => str_starts_with((string) $row['decidedBy'], 'mcts:'),
            ));
        }

        return $lines;
    }
}
