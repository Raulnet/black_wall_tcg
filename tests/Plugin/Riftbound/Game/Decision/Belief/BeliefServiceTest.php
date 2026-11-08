<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Belief;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Math\Hypergeometric;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Game\Decision\Belief\BeliefService;
use App\Plugin\Riftbound\Game\Decision\Belief\DrawProbabilityCalculator;
use App\Plugin\Riftbound\Game\Decision\Belief\OwnOutOfDeck;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFactsReader;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicStep;
use App\Plugin\Riftbound\Game\Decision\Belief\SeenCardsCounter;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckImporter;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundAdvanceSession;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionProjection;
use App\Plugin\Riftbound\Service\Simulation\RiftboundInMemoryStateWriter;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `BeliefService` (fiche 3.8) — **le test qui fonde la task** : sur une partie CPU contre CPU réellement jouée
 * (`Lux Proving Grounds` contre `Garen Proving Grounds`, graine 38, mulligans compris), pour TOUT rang n ≥ 1 et
 * pour les deux sièges, `rebuild(upTo(n))` égale `extend(rebuild(upTo(n-1)), pas n)` — comparaison structurelle
 * complète de la Connaissance (cases, faits publics, cartes vues, liste adverse, probabilités, plans, trace), et
 * stricte (`assertSame`) sur chaque probabilité. Deux jeux de cases : le niveau 2 entier, et le niveau 1 seul.
 *
 * La partie se joue comme le simulateur la joue (`RiftboundGameSimulator`) : en mémoire, par le second
 * `RiftboundAdvanceSession` du conteneur ; chaque pas d'historique est la projection du siège sur ce snapshot,
 * ce que `PublicHistoryFactory` (3.7) ferait d'une session persistée. Les listes sont importées dans une
 * transaction annulée à la fin, la forme de `ReplaysSession303`.
 */
final class BeliefServiceTest extends KernelTestCase
{
    private const SEED = 38;

    /** Assez de pas pour que des cartes soient jouées des deux côtés, assez peu pour un test. */
    private const STEPS = 160;

    /** @var array{0: PublicHistory, 1: PublicHistory, 2: RiftboundDeckComposition, 3: RiftboundDeckComposition}|null */
    private static ?array $game = null;

    public function testRebuildEqualsExtendAtEveryRankForBothSeatsOnBothBoxSets(): void
    {
        [$histories, $compositions] = $this->game();

        foreach ([InformationLevel::Two, InformationLevel::One] as $level) {
            $boxes = InformationBoxes::fromLevel($level, true);
            foreach ([0, 1] as $seat) {
                $history = $histories[$seat];
                $own = $compositions[$seat];
                $opponent = $compositions[1 - $seat];
                $first = $history->upTo($history->steps[0]->rank);
                $previous = $this->service()->rebuild($first, $boxes, $own, $opponent);
                foreach (\array_slice($history->steps, 1) as $step) {
                    $rebuilt = $this->service()->rebuild($history->upTo($step->rank), $boxes, $own, $opponent);
                    $extended = $this->service()->extend($previous, $step);
                    $where = sprintf('level %d, seat %d, rank %d', $level->value, $seat, $step->rank);

                    self::assertEquals($rebuilt, $extended, $where);
                    if ($rebuilt->has(InformationBox::DrawProbabilities)) {
                        self::assertSame($rebuilt->drawProbabilities()->own(), $extended->drawProbabilities()->own());
                        self::assertSame(
                            $rebuilt->drawProbabilities()->opponent(),
                            $extended->drawProbabilities()->opponent(),
                        );
                    }
                    $previous = $rebuilt;
                }
            }
        }
    }

    /** Le pli entier : étendre pas à pas depuis le rang 0 rend la Connaissance de l'historique complet. */
    public function testFoldingExtendFromTheFirstStepRendersTheFullRebuild(): void
    {
        [$histories, $compositions] = $this->game();
        $boxes = InformationBoxes::fromLevel(InformationLevel::Two, true);

        foreach ([0, 1] as $seat) {
            $history = $histories[$seat];
            $args = [$boxes, $compositions[$seat], $compositions[1 - $seat]];
            $knowledge = $this->service()->rebuild($history->upTo($history->steps[0]->rank), ...$args);
            foreach (\array_slice($history->steps, 1) as $step) {
                $knowledge = $this->service()->extend($knowledge, $step);
            }

            self::assertEquals($this->service()->rebuild($history, ...$args), $knowledge);
        }
    }

    /**
     * La fixture n'est pas triviale : des cartes adverses sont vues hors de la Legend et de la Champion Zone, des
     * cartes sont sorties de chaque deck, et les deux sièges ne croient pas la même chose.
     */
    public function testTheFixtureIsAPlayedGame(): void
    {
        [$histories, $compositions] = $this->game();
        $boxes = InformationBoxes::fromLevel(InformationLevel::Two, true);

        foreach ([0, 1] as $seat) {
            $knowledge = $this->service()
                ->rebuild($histories[$seat], $boxes, $compositions[$seat], $compositions[1 - $seat]);
            $zones = array_map(
                static fn ($card): ZoneId => $card->firstZone,
                $knowledge->seenCards()->of(1 - $seat),
            );
            $elsewhere = array_filter(
                $zones,
                static fn (ZoneId $zone): bool => !\in_array($zone, [ZoneId::LegendZone, ZoneId::ChampionZone], true),
            );

            self::assertCount(self::STEPS + 1, $histories[$seat], 'the game is still on after STEPS steps');
            self::assertGreaterThanOrEqual(3, $histories[$seat]->last()->projection['turn']['n'] ?? 0);
            self::assertNotEmpty($elsewhere, sprintf('seat %d saw opponent cards past legend and champion', $seat));
            self::assertCount(\count($compositions[$seat]->mainCards), $knowledge->drawProbabilities()->own());
            self::assertCount(\count($compositions[1 - $seat]->mainCards), $knowledge->drawProbabilities()->opponent());
            self::assertCount(3, $knowledge->opponentPlans());
        }
    }

    /** @return array{0: array<int, PublicHistory>, 1: array<int, RiftboundDeckComposition>} */
    private function game(): array
    {
        if (self::$game === null) {
            self::$game = $this->play();
        }

        return [[self::$game[0], self::$game[1]], [self::$game[2], self::$game[3]]];
    }

    /** @return array{0: PublicHistory, 1: PublicHistory, 2: RiftboundDeckComposition, 3: RiftboundDeckComposition} */
    private function play(): array
    {
        self::bootKernel();
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);
        $game = $games->findOneBy(['slug' => 'riftbound'])
            ?? self::markTestSkipped('No Riftbound game — `make db-test`.');
        $entityManager = $this->entityManager();
        $entityManager->beginTransaction();

        try {
            $decks = $this->import($game, 'lux_proving_grounds', 'garen_proving_grounds');
            $steps = $this->playedSteps($game, $decks);
            $histories = [new PublicHistory(0, $steps[0]), new PublicHistory(1, $steps[1])];
            $builder = new RiftboundDeckCompositionBuilder();

            return [$histories[0], $histories[1], $builder->build($decks[0]), $builder->build($decks[1])];
        } finally {
            $entityManager->rollback();
            $entityManager->clear();
        }
    }

    /**
     * La partie jouée, un pas après l'autre, et le masque de chaque siège sur chaque snapshot — relevé au fil du
     * jeu, parce que le writer en mémoire ne garde que le dernier (`RiftboundInMemoryStateWriter` `#sans-etat`).
     *
     * @param array{0: Deck, 1: Deck} $decks
     *
     * @return array{0: list<PublicStep>, 1: list<PublicStep>}
     */
    private function playedSteps(Game $game, array $decks): array
    {
        $projection = static::getContainer()->get(RiftboundSessionProjection::class);
        \assert($projection instanceof RiftboundSessionProjection);
        $advance = static::getContainer()->get('riftbound.simulation.advance_session');
        \assert($advance instanceof RiftboundAdvanceSession);
        $session = $this->openedSession($game, $decks);

        $steps = [[], []];
        $i = 0;
        do {
            $snapshot = $session->getSnapshots()->last();
            \assert($snapshot !== false);
            foreach ([0, 1] as $seat) {
                $steps[$seat][] = new PublicStep(
                    $snapshot->getSequence(),
                    $projection->project($session, $snapshot, $seat),
                );
            }
        } while (++$i <= self::STEPS && $advance->advance($session) !== null);

        return $steps;
    }

    /** @param array{0: Deck, 1: Deck} $decks */
    private function openedSession(Game $game, array $decks): GameSession
    {
        $setup = static::getContainer()->get(RiftboundGameSetup::class);
        \assert($setup instanceof RiftboundGameSetup);
        $writer = static::getContainer()->get(RiftboundInMemoryStateWriter::class);
        \assert($writer instanceof RiftboundInMemoryStateWriter);

        $board = $setup->setUp('m-belief-3-8', self::SEED, $decks[0], $decks[1])->game;
        $session = (new GameSession())->setGame($game)->setMode('1v1_duel')->setRngSeed(self::SEED)
            ->setStatus(SessionStatus::Setup);
        foreach ([0, 1] as $position) {
            $session->addSeat((new GameSessionSeat())->setPosition($position)->setController(SeatController::Cpu)
                ->setBehaviour('deck_plan')->setDeck($decks[$position]));
        }
        $writer->write($session, $board);

        return $session;
    }

    /** @return array{0: Deck, 1: Deck} */
    private function import(Game $game, string $deckOne, string $deckTwo): array
    {
        $projectDir = static::getContainer()->getParameter('kernel.project_dir');
        \assert(\is_string($projectDir));
        $root = $projectDir . '/src/Plugin/Riftbound/Resources/Decks/';
        $importer = static::getContainer()->get(RiftboundDeckImporter::class);
        \assert($importer instanceof RiftboundDeckImporter);
        $report = $importer->import([$root . $deckOne . '.txt', $root . $deckTwo . '.txt'], $game);
        self::assertSame([], $report->failures);
        $this->entityManager()->flush();

        $decks = [];
        foreach ([$deckOne, $deckTwo] as $slug) {
            $deck = $this->entityManager()->getRepository(Deck::class)->findOneBy([
                'game' => $game,
                'name' => (new RiftboundDeckListParser())->deckNameFromPath($slug . '.txt'),
            ]);
            self::assertInstanceOf(Deck::class, $deck, $slug);
            $decks[] = $deck;
        }

        return [$decks[0], $decks[1]];
    }

    private function service(): BeliefService
    {
        $counter = new SeenCardsCounter();

        return new BeliefService(
            $counter,
            new DrawProbabilityCalculator(new Hypergeometric()),
            new PublicFactsReader(),
            new OwnOutOfDeck($counter),
        );
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
