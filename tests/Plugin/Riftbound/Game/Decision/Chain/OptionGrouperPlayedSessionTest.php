<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Chain\GroupingResult;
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
 * 3.6 lira de la copie. La partition tient à chaque rang ; le rang publié dans la fiche est figé ici.
 */
final class OptionGrouperPlayedSessionTest extends KernelTestCase
{
    use PlayedSessionFixture;
    use PlayedMainPhaseOffer;

    private const STEPS = 80;

    private const SEAT = 0;

    private const RANK = 37;

    public function testTheRealOfferIsPartitionedAtEveryMainPhaseOfSeatZero(): void
    {
        $session = $this->playedSession(self::STEPS);
        $classification = $this->classification();
        $seen = [];
        foreach ($session->getSnapshots() as $snapshot) {
            $board = Boardgame::fromArray($snapshot->getState());
            if (Phase::Main !== $board->currentPhase() || self::SEAT !== $board->turnPlayerIndex()) {
                continue;
            }
            [$view, $lookup] = $this->offer($board, self::SEAT);
            $result = (new OptionGrouper())->group($view, $lookup, null, $classification, []);

            self::assertSame($view->count(), $result->actionCount());
            self::assertSame(\count($result->options), array_sum($result->report->optionsByLevel));
            self::assertSame(0, $result->report->optionsByLevel['play_step']);
            self::assertFalse($result->report->indexRead);
            $seen[$snapshot->getSequence()] = [$view, $result];
            if (false !== getenv('OPTION_GROUPER_DUMP')) {
                $this->dump($snapshot->getSequence(), $view, $result);
            }
        }

        // vingt rangs de Main Phase du siège 0 (7 → 11, 36 → 50) : 157 actions, 111 options
        self::assertCount(20, $seen);
        self::assertSame(157, array_sum(array_map(static fn (array $pair): int => $pair[0]->count(), $seen)));
        self::assertSame(111, array_sum(array_map(static fn (array $pair): int => \count($pair[1]->options), $seen)));

        // le rang publié (fiche 2.12, `#partie-reelle-2-12`) : 14 actions, 10 options, les quatre niveaux hors Play
        [$view, $result] = $seen[self::RANK];
        self::assertSame(14, $view->count());
        self::assertCount(10, $result->options);
        self::assertSame(
            ['mechanical_equivalence' => 6, 'play_step' => 0, 'classification' => 2, 'unclassified' => 1, 'pass' => 1],
            $result->report->optionsByLevel,
        );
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
