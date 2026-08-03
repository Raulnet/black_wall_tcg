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
 * that deck's game, runs it, and stores the resulting `DeckAnalyse` as a **new version**.
 *
 * The split is deliberate (`.agent/architecture.md`): all the persistence lives here and
 * knows nothing about runes or mulligans, all the maths live in the plugin and know
 * nothing about Doctrine. Adding a game means adding a `DeckAnalyseInterface`
 * implementation — this class never changes.
 *
 * **Appending is the default, replacing is asked for.** Every call writes version `max + 1`,
 * which is plain log semantics: nothing is compared, nothing is guessed, and re-running on an
 * unchanged deck genuinely does produce a second row. `$replace` overwrites the newest
 * version in place instead — for the case where a run is being redone rather than repeated.
 * The alternative, "create a version only if something changed", was rejected: it would make
 * the service compare payloads it is not supposed to interpret, and the caller always knows
 * which of the two they meant.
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
     * @param bool                      $replace    overwrite the newest version instead of
     *                                              appending one; no-op on a deck that has
     *                                              none, which then gets version 1
     *
     * @throws UnsupportedDeckAnalyseException when the deck's game has no analyser
     */
    public function analyse(Deck $deck, ?array $parameters = null, bool $replace = false): DeckAnalyse
    {
        $analyser = $this->resolveAnalyser($deck);
        $result = $analyser->analyse($deck, $parameters ?? []);

        $analyse = $this->target($deck, $replace);
        $this->hydrate($analyse, $result, $analyser->algorithmVersion());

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
     * The row this run writes into: the newest version when replacing, a fresh one numbered
     * `max + 1` otherwise.
     *
     * The already-loaded inverse side is preferred over a query; the repository lookup only
     * covers a deck loaded without it. A deck that was never persisted skips both and starts
     * its history at version 1.
     */
    private function target(Deck $deck, bool $replace): DeckAnalyse
    {
        if ($replace) {
            $latest = $deck->getLatestAnalyse();
            if ($latest === null && $deck->getId() !== null) {
                $latest = $this->repository->findLatestByDeck($deck);
            }

            if ($latest !== null) {
                return $latest;
            }
        }

        $analyse = (new DeckAnalyse())->setVersion($this->repository->nextVersionFor($deck));
        $deck->addAnalyse($analyse);

        return $analyse;
    }

    private function hydrate(DeckAnalyse $analyse, DeckAnalyseResult $result, string $algorithmVersion): void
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
            ->setRemovalDensity($result->removalDensity)
            ->setTokenPressure($result->tokenPressure)
            ->setLegality($result->legality)
            ->setPointScoring($result->pointScoring)
            ->setRunePotential($result->runePotential)
            ->setMaxUses($result->maxUses)
            ->setCards($result->cards)
            ->setParameters($result->parameters)
            ->setAlgorithmVersion($algorithmVersion)
            ->setComputedAt(new \DateTimeImmutable())
        ;
    }
}