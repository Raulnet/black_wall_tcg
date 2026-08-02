<?php

declare(strict_types=1);

namespace App\Core\Deck\Service;

use App\Core\Contract\DeckAnalyseInterface;
use App\Core\Deck\Analysis\DeckAnalyseResult;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckAnalyse;
use App\Core\Deck\Exception\UnsupportedDeckAnalyseException;
use App\Repository\DeckAnalyseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * The generic entry point of the deck analysis: given a `Deck`, it finds the analyser of
 * that deck's game, runs it, and upserts the resulting `DeckAnalyse`.
 *
 * The split is deliberate (`.agent/architecture.md`): all the persistence lives here and
 * knows nothing about runes or mulligans, all the maths live in the plugin and know
 * nothing about Doctrine. Adding a game means adding a `DeckAnalyseInterface`
 * implementation — this class never changes.
 */
final class DeckAnalyseService
{
    /**
     * @param iterable<DeckAnalyseInterface> $analysers one per game, tagged by the
     *                                                  `AutoconfigureTag` on the interface
     */
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly DeckAnalyseRepository $repository,
        #[AutowireIterator('app.deck_analyse')]
        private readonly iterable $analysers,
    ) {
    }

    /**
     * @param array<string, mixed>|null $parameters overrides passed to the game analyser;
     *                                              null keeps its defaults
     *
     * @throws UnsupportedDeckAnalyseException when the deck's game has no analyser
     */
    public function analyse(Deck $deck, ?array $parameters = null): DeckAnalyse
    {
        $result = $this->resolveAnalyser($deck)->analyse($deck, $parameters ?? []);

        $analyse = $this->findOrCreate($deck);
        $this->hydrate($analyse, $result);

        $this->entityManager->persist($analyse);
        $this->entityManager->flush();

        return $analyse;
    }

    /**
     * @throws UnsupportedDeckAnalyseException
     */
    private function resolveAnalyser(Deck $deck): DeckAnalyseInterface
    {
        $game = $deck->getGame();
        if ($game !== null) {
            foreach ($this->analysers as $analyser) {
                if ($analyser->supports($game)) {
                    return $analyser;
                }
            }
        }

        throw UnsupportedDeckAnalyseException::forDeck($deck);
    }

    /**
     * The already-loaded inverse side is preferred over a query; the repository lookup
     * only covers a deck loaded without it. A deck that was never persisted skips both.
     */
    private function findOrCreate(Deck $deck): DeckAnalyse
    {
        $analyse = $deck->getAnalyse();
        if ($analyse === null && $deck->getId() !== null) {
            $analyse = $this->repository->findOneByDeck($deck);
        }

        return $analyse ?? (new DeckAnalyse())->setDeck($deck);
    }

    private function hydrate(DeckAnalyse $analyse, DeckAnalyseResult $result): void
    {
        $analyse
            ->setOpeningHandProbabilities($result->openingHandProbabilities)
            ->setCumulativeDrawProbabilityByTurn($result->cumulativeDrawProbabilityByTurn)
            ->setMulliganGain($result->mulliganGain)
            ->setRuneConsistencyByTurn($result->runeConsistencyByTurn)
            ->setRedundancyThresholds($result->redundancyThresholds)
            ->setComboProbabilities($result->comboProbabilities)
            ->setFloodRisk($result->floodRisk)
            ->setScrewRisk($result->screwRisk)
            ->setRoleDensity($result->roleDensity)
            ->setPlayability($result->playability)
            ->setOpeningHandKeep($result->openingHandKeep)
            ->setDeckExhaustion($result->deckExhaustion)
            ->setDrawPotential($result->drawPotential)
            ->setCostCurve($result->costCurve)
            ->setDomainBalance($result->domainBalance)
            ->setRuneEconomy($result->runeEconomy)
            ->setPowerBalance($result->powerBalance)
            ->setBoardPressure($result->boardPressure)
            ->setBattlefieldSelection($result->battlefieldSelection)
            ->setInteractionSpeed($result->interactionSpeed)
            ->setCombatModifiers($result->combatModifiers)
            ->setLegendProfile($result->legendProfile)
            ->setMaxUses($result->maxUses)
            ->setParameters($result->parameters)
            ->setComputedAt(new \DateTimeImmutable())
        ;
    }
}