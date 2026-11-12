<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Chain\GroupingReport;
use App\Plugin\Riftbound\Game\Decision\Chain\GroupingResult;
use App\Plugin\Riftbound\Game\Decision\Chain\Option;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionGrouper;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Phase;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **`OptionGrouper` sur une partie réelle** (E3/2.12) — `PlayedSessionFixture` (Lux contre Garen, graine 38, 80 pas) :
 * à chaque rang où le siège 0 tient sa Main Phase, l'offre que `RiftboundSeatOffer` construit, traduite par
 * `MainPhaseViewFactory`, regroupée avec la classification réelle (`InteractionIndex.json`) et **sans index** (Lux et
 * Garen n'en ont pas). La carte de chaque instance vient de l'offre brute, qui la porte (`cardId`) ; c'est ce que la
 * 3.6 lira de la copie. La partition tient à chaque rang, les gestes de rune écartés et comptés (E3/2.12.1, ADR 0175) ;
 * la table rang → actions → écartés → options et le rang publié dans la fiche sont figés ici.
 */
final class OptionGrouperPlayedSessionTest extends KernelTestCase
{
    use PlayedSessionFixture;
    use PlayedMainPhaseOffer;

    private const STEPS = 80;

    private const SEAT = 0;

    private const RANK = 37;

    /** rang => [actions de l'offre, gestes de rune écartés, options] — `#mesures-2-12-1` */
    private const TABLE = [
        7 => [6, 4, 2],
        8 => [6, 4, 2],
        9 => [6, 4, 2],
        10 => [6, 4, 2],
        11 => [3, 2, 1],
        36 => [12, 8, 4],
        37 => [14, 8, 6],
        38 => [14, 8, 6],
        39 => [14, 8, 6],
        40 => [14, 8, 6],
        41 => [6, 5, 1],
        42 => [6, 5, 1],
        43 => [6, 5, 1],
        44 => [6, 5, 1],
        45 => [8, 5, 3],
        46 => [6, 5, 1],
        47 => [6, 5, 1],
        48 => [6, 5, 1],
        49 => [6, 5, 1],
        50 => [6, 5, 1],
    ];

    public function testTheRealOfferIsPartitionedAtEveryMainPhaseOfSeatZero(): void
    {
        $session = $this->playedSession(self::STEPS);
        $classification = $this->classification();
        $seen = [];
        $table = [];
        foreach ($session->getSnapshots() as $snapshot) {
            $board = Boardgame::fromArray($snapshot->getState());
            if (Phase::Main !== $board->currentPhase() || self::SEAT !== $board->turnPlayerIndex()) {
                continue;
            }
            [$view, $lookup] = $this->offer($board, self::SEAT);
            $result = (new OptionGrouper())->group($view, $lookup, null, $classification, []);

            // `GroupingResult#partition` — groupée ou écartée (ADR 0175), aucune action de l'offre n'est perdue
            self::assertSame($view->count(), $result->actionCount() + $result->report->excludedCount());
            $gestures = array_map(static fn (Option $o): ?string => $o->group->key['gesture'] ?? null, $result->options);
            self::assertSame([], array_intersect(['add', 'undo'], $gestures), 'no option is a rune gesture');
            self::assertSame(\count($result->options), array_sum($result->report->optionsByLevel));
            self::assertSame(0, $result->report->optionsByLevel['play_step']);
            self::assertFalse($result->report->indexRead);
            $seen[$snapshot->getSequence()] = [$view, $result];
            $table[$snapshot->getSequence()] = [
                $view->count(),
                $result->report->excluded[GroupingReport::RUNE_GESTURES],
                \count($result->options),
            ];
            if (false !== getenv('OPTION_GROUPER_DUMP')) {
                $this->dump($snapshot->getSequence(), $view, $result);
            }
        }

        // vingt rangs de Main Phase du siège 0 (7 → 11, 36 → 50) : 157 actions, 108 gestes de rune écartés (ADR 0175),
        // 49 options — la table de la 2.12 (111 options) refaite par la 2.12.1 (`#mesures-2-12-1`)
        self::assertSame(157, array_sum(array_column($table, 0)));
        self::assertSame(108, array_sum(array_column($table, 1)));
        self::assertSame(49, array_sum(array_column($table, 2)));
        self::assertSame(self::TABLE, $table);

        // le rang publié (fiche 2.12, `#partie-reelle-2-12`) : 14 actions, 8 gestes de rune écartés, 6 options
        [$view, $result] = $seen[self::RANK];
        self::assertSame(14, $view->count());
        self::assertCount(6, $result->options);
        self::assertSame(
            ['mechanical_equivalence' => 2, 'play_step' => 0, 'classification' => 2, 'unclassified' => 1, 'pass' => 1],
            $result->report->optionsByLevel,
        );
        self::assertSame([GroupingReport::RUNE_GESTURES => 8], $result->report->excluded);
        self::assertSame(['ogn-084-298' => 'unclassified'], $result->report->unclassifiedCards);
    }

    private function dump(int $rank, MainPhaseView $view, GroupingResult $result): void
    {
        fwrite(\STDERR, sprintf("rank %d: %d actions, %d options\n", $rank, $view->count(), \count($result->options)));
        foreach ($result->options as $option) {
            fwrite(\STDERR, sprintf("  %s <- %s\n", $option->group->label(), implode(' | ', $option->actionIds)));
        }
        fwrite(\STDERR, '  report ' . json_encode($result->report->toArray()) . "\n");
    }
}
