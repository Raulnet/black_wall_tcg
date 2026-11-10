<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicStep;
use App\Plugin\Riftbound\Game\Decision\Evaluation\FlowReader;
use App\Plugin\Riftbound\Game\Decision\Evaluation\FlowWindow;
use App\Plugin\Riftbound\Game\Decision\Evaluation\StockReader;
use PHPUnit\Framework\TestCase;

/**
 * **`FlowReader`** (task E3/2.2) — la variation de chaque stock sur une fenêtre, puis sa classe contre la fenêtre
 * précédente de même longueur ; la fenêtre d'un tour trouvée dans les faits publics.
 *
 * L'historique de fixture, construit à la main : cinq tours, deux pas par tour (le début, puis un pas de milieu),
 * rangs 0 à 9 ; le siège 0 joue les tours impairs, le siège 1 les pairs. Les stocks du siège 0 (ceux du siège 1 ne
 * bougent pas) :
 *
 * | rang | tour | runes | main | points | Might des unités |
 * |---|---|---|---|---|---|
 * | 0, 1 | 1 (siège 0) | 0, 2 | 4, 5 | 0, 0 | —, — |
 * | 2, 3 | 2 (siège 1) | 2, 2 | 5, 4 | 0, 0 | 2, 2 |
 * | 4, 5 | 3 (siège 0) | 2, 4 | 4, 5 | 3, 3 | 2, 2 |
 * | 6, 7 | 4 (siège 1) | 4, 4 | 5, 6 | 3, 3 | 2, 2 |
 * | 8, 9 | 5 (siège 0) | 4, 6 | 6, 7 | 4, 4 | 2+3, 2+3+4 |
 *
 * Lu au rang 9, la fenêtre d'un tour du siège 0 va du début du tour 3 (rang 4) au début du tour 5 (rang 8) :
 * runes +2, main +2, points +1, Might +3 ; la précédente, du rang 0 au rang 4 : +2, 0, +3, +2.
 */
final class FlowReaderTest extends TestCase
{
    private const SOURCE = __DIR__
        . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Evaluation/FlowReader.php';

    /** @var list<array{int, int, int, list<?int>}> runes, main, points, Might — par rang */
    private const STOCKS = [
        [0, 4, 0, []], [2, 5, 0, []],
        [2, 5, 0, [2]], [2, 4, 0, [2]],
        [2, 4, 3, [2]], [4, 5, 3, [2]],
        [4, 5, 3, [2]], [4, 6, 3, [2]],
        [4, 6, 4, [2, 3]], [6, 7, 4, [2, 3, 4]],
    ];

    private const FLOWS = ['rune_income', 'cards_drawn', 'points_flow', 'might_placed'];

    public function testTheOneTurnWindowRunsFromMyLastCompleteTurnToTheStartOfThisOne(): void
    {
        $reader = new FlowReader();

        self::assertSame([4, 8], $reader->windowOneTurn($this->history(), 0)?->ranks);
        // pendant le tour de l'adversaire, elle va jusqu'à maintenant
        self::assertSame([4, 7], $reader->windowOneTurn($this->history()->upTo(7), 0)?->ranks);
        self::assertSame([6, 9], $reader->windowOneTurn($this->history(), 1)?->ranks);
        self::assertSame('one_turn', $reader->windowOneTurn($this->history(), 0)?->kind());
    }

    public function testTheTurnIsReadFromThePublicFactsNotFromANumberWrittenDown(): void
    {
        // la même partie, numérotée à partir du tour 7 : la fenêtre ne bouge pas
        $reader = new FlowReader();

        self::assertSame([4, 8], $reader->windowOneTurn($this->history([], 6), 0)?->ranks);
        self::assertSame(
            $this->classes($reader->readOneTurn($this->history(), 0)),
            $this->classes($reader->readOneTurn($this->history([], 6), 0)),
        );
    }

    public function testEachClassIsReachedAndStableIsEquality(): void
    {
        $terms = (new FlowReader())->readOneTurn($this->history(), 0);

        self::assertSame([
            'rune_income:one_turn' => 'stable',
            'cards_drawn:one_turn' => 'accelerating',
            'points_flow:one_turn' => 'slowing',
            'might_placed:one_turn' => 'accelerating',
        ], $this->classes($terms));
        foreach (array_keys($this->classes($terms)) as $name) {
            self::assertSame($name, $terms[$name]->name);
            self::assertSame(TermStatus::Measured, $terms[$name]->status, $name);
        }
    }

    public function testTheDeltasAreTheRawVariationOverTheWindow(): void
    {
        $terms = (new FlowReader())->readOneTurn($this->history(), 0);

        self::assertSame([
            'rune_income:one_turn:delta' => 2,
            'cards_drawn:one_turn:delta' => 2,
            'points_flow:one_turn:delta' => 1,
            'might_placed:one_turn:delta' => 3,
        ], $this->deltas($terms));
        foreach (array_keys($this->deltas($terms)) as $name) {
            self::assertSame('difference', $terms[$name]->scale, $name);
        }
        self::assertCount(8, $terms);
    }

    public function testAWindowReadDuringTheOpponentsTurnIsComparedToMyPreviousCycle(): void
    {
        $terms = (new FlowReader())->readOneTurn($this->history()->upTo(7), 0);

        self::assertSame([
            'rune_income:one_turn' => 'stable',
            'cards_drawn:one_turn' => 'accelerating',
            'points_flow:one_turn' => 'slowing',
            'might_placed:one_turn' => 'slowing',
        ], $this->classes($terms));
        self::assertSame([2, 2, 0, 0], array_values($this->deltas($terms)));
    }

    public function testWithoutAPreviousWindowTheClassIsUnavailableButTheDeltaIsMeasured(): void
    {
        $terms = (new FlowReader())->readOneTurn($this->history()->upTo(5), 0);

        foreach (self::FLOWS as $flow) {
            self::assertSame(TermStatus::Unavailable, $terms[$flow . ':one_turn']->status, $flow);
            self::assertSame(FlowReader::WINDOW_TOO_SHORT, $terms[$flow . ':one_turn']->reason, $flow);
            self::assertSame(TermStatus::Measured, $terms[$flow . ':one_turn:delta']->status, $flow);
        }
        self::assertSame([2, 0, 3, 2], array_values($this->deltas($terms)));
    }

    public function testBeforeAFirstCompleteTurnThereIsNoWindow(): void
    {
        $reader = new FlowReader();

        self::assertNull($reader->windowOneTurn($this->history()->upTo(1), 0));
        self::assertNull($reader->windowOneTurn($this->history()->upTo(3), 1));
        $terms = $reader->readOneTurn($this->history()->upTo(3), 1);
        self::assertCount(8, $terms);
        foreach ($terms as $name => $term) {
            self::assertSame(TermStatus::Unavailable, $term->status, $name);
            self::assertSame(FlowReader::NO_PREVIOUS_TURN, $term->reason, $name);
        }
    }

    public function testTwoWindowsAreReadSideBySideAndNeverMerged(): void
    {
        $reader = new FlowReader();
        $history = $this->history();
        $oneTurn = $reader->readOneTurn($history, 0);
        $keyTurns = $reader->read($history, 0, FlowWindow::keyTurns('play-a', [4, 6, 8]));

        self::assertSame([], array_intersect_key($oneTurn, $keyTurns));
        $both = [...$oneTurn, ...$keyTurns];
        self::assertCount(16, $both);
        // les tours clés [4, 8] : la fenêtre précédente a le même écart de rangs, de 0 à 4
        self::assertSame('stable', $both['rune_income:key_turns']->value);
        self::assertSame('accelerating', $both['cards_drawn:key_turns']->value);
        self::assertSame('slowing', $both['points_flow:key_turns']->value);
        self::assertSame(3, $both['might_placed:key_turns:delta']->value);
        self::assertSame('stable', $both['rune_income:one_turn']->value);
    }

    public function testAKeyTurnsWindowWithoutRoomBeforeItIsTooShort(): void
    {
        $terms = (new FlowReader())->read($this->history(), 0, FlowWindow::keyTurns('play-a', [2, 8]));

        self::assertSame(FlowReader::WINDOW_TOO_SHORT, $terms['rune_income:key_turns']->reason);
        self::assertSame(2, $terms['rune_income:key_turns:delta']->value);
    }

    public function testAMightNotServedMakesThePlacedMightUnavailableOnly(): void
    {
        $terms = (new FlowReader())->readOneTurn($this->history([8 => [4, 6, 4, [2, null]]]), 0);

        foreach (['might_placed:one_turn', 'might_placed:one_turn:delta'] as $name) {
            self::assertSame(TermStatus::Unavailable, $terms[$name]->status, $name);
            self::assertSame(StockReader::MIGHT_NOT_SERVED, $terms[$name]->reason, $name);
        }
        self::assertSame('stable', $terms['rune_income:one_turn']->value);
        self::assertSame('slowing', $terms['points_flow:one_turn']->value);
    }

    public function testAWindowPastTheHistoryIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new FlowReader())->read($this->history()->upTo(5), 0, FlowWindow::oneTurn(4, 8));
    }

    public function testItImportsNothingOfGameOutsideDecisionNorAnythingOutsideTheEvaluationCore(): void
    {
        preg_match_all('/^use ([^;]+);/m', (string) file_get_contents(self::SOURCE), $uses);

        self::assertNotEmpty($uses[1]);
        foreach ($uses[1] as $use) {
            self::assertMatchesRegularExpression(
                '/^App\\\\(Plugin\\\\Riftbound\\\\Game\\\\Decision\\\\|Core\\\\Evaluation\\\\)/',
                $use,
            );
        }
    }

    public function testNoNumericLiteral(): void
    {
        $source = str_replace('declare(strict_types=1);', '', (string) file_get_contents(self::SOURCE));
        $literals = [];
        foreach (token_get_all($source) as $token) {
            if (\is_array($token) && \in_array($token[0], [T_LNUMBER, T_DNUMBER], true)) {
                $literals[] = $token[1];
            }
        }

        self::assertSame([], $literals);
    }

    /**
     * @param array<string, Term> $terms
     *
     * @return array<string, int|float|string|bool|null>
     */
    private function classes(array $terms): array
    {
        return array_map(
            static fn (Term $term): int|float|string|bool|null => $term->value,
            array_filter($terms, static fn (Term $term): bool => 'flow_class' === $term->scale),
        );
    }

    /**
     * @param array<string, Term> $terms
     *
     * @return array<string, int|float|string|bool|null>
     */
    private function deltas(array $terms): array
    {
        return array_map(
            static fn (Term $term): int|float|string|bool|null => $term->value,
            array_filter($terms, static fn (string $name): bool => str_ends_with($name, ':delta'), ARRAY_FILTER_USE_KEY),
        );
    }

    /**
     * @param array<int, array{int, int, int, list<?int>}> $replaced stocks du siège 0 remplacés, par rang
     */
    private function history(array $replaced = [], int $turnOffset = 0): PublicHistory
    {
        $steps = [];
        foreach (array_replace(self::STOCKS, $replaced) as $rank => $stocks) {
            $turn = intdiv($rank, 2) + 1;
            $steps[] = new PublicStep($rank, [
                'turn' => ['n' => $turn + $turnOffset, 'player' => ($turn + 1) % 2, 'phase' => 'main'],
                'battlefields' => [],
                'seats' => [$this->seat(0, ...$stocks), $this->seat(1, 3, 5, 1, [4])],
            ]);
        }

        return new PublicHistory(0, $steps);
    }

    /**
     * @param list<?int> $might
     *
     * @return array<string, mixed>
     */
    private function seat(int $index, int $runes, int $hand, int $points, array $might): array
    {
        $permanents = [];
        foreach ($might as $n => $value) {
            $permanents[] = [
                'cardId' => 'ogn-unit',
                'instanceId' => sprintf('u%d.%d', $index, $n),
                'types' => ['unit'],
                'might' => $value,
            ];
        }
        $runeCards = [];
        for ($n = 0; $n < $runes; ++$n) {
            $runeCards[] = ['cardId' => 'ogn-rune', 'instanceId' => sprintf('r%d.%d', $index, $n), 'exhausted' => false];
        }

        return [
            'index' => $index,
            'points' => $points,
            'handCount' => $hand,
            'runes' => $runeCards,
            'permanents' => $permanents,
        ];
    }
}
