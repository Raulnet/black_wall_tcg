<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationSection;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Chain\GroupingResult;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionGrouper;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Service\GameSetup\MainPhaseViewFactory;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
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
            [$view, $lookup] = $this->offer($board);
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

    /** @return array{MainPhaseView, DeclaredCardLookup} */
    private function offer(Boardgame $board): array
    {
        $offers = static::getContainer()->get(RiftboundSeatOffer::class);
        \assert($offers instanceof RiftboundSeatOffer);
        $factory = static::getContainer()->get(MainPhaseViewFactory::class);
        \assert($factory instanceof MainPhaseViewFactory);
        $raw = $offers->legalActions($offers->of($board, self::SEAT));
        $cards = [];
        $targets = [];
        foreach ($raw as $action) {
            if (\is_string($action['instanceId'] ?? null) && \is_string($action['cardId'] ?? null)) {
                $cards[$action['instanceId']] = $action['cardId'];
            }
            $verb = RiftboundTurnActions::parse($action['id'])['verb'] ?? null;
            // un `activate:` porte `abilityIndex`, que la forme déclarée de `legalActions()` ne nomme pas
            /** @var array<string, mixed> $loose */
            $loose = $action;
            $ability = $loose['abilityIndex'] ?? null;
            if (null !== $verb) {
                $targets[$action['id']] = $verb;
            } elseif (\is_int($ability)) {
                $targets[$action['id']] = 'ability-' . $ability;
            }
        }

        return [$factory->build(self::SEAT, $raw), new DeclaredCardLookup($cards, [], $targets)];
    }

    private function dump(int $rank, MainPhaseView $view, GroupingResult $result): void
    {
        fwrite(\STDERR, sprintf("rank %d: %d actions, %d options\n", $rank, $view->count(), \count($result->options)));
        foreach ($result->options as $option) {
            fwrite(\STDERR, sprintf("  %s <- %s\n", $option->group->label(), implode(' | ', $option->actionIds)));
        }
        fwrite(\STDERR, '  report ' . json_encode($result->report->toArray()) . "\n");
    }

    private function classification(): ClassificationSection
    {
        $projectDir = static::getContainer()->getParameter('kernel.project_dir');
        \assert(\is_string($projectDir));
        $path = $projectDir . '/src/Plugin/Riftbound/Resources/Knowledge/InteractionIndex.json';
        self::assertFileExists($path);
        $payload = json_decode((string) file_get_contents($path), true, flags: \JSON_THROW_ON_ERROR);
        \assert(\is_array($payload));

        return ClassificationSection::ofIndex($payload);
    }
}
