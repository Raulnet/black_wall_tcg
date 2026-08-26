<?php

declare(strict_types=1);

namespace App\Tests\Core\Optimizer;

use App\Core\AI\Entity\AiProfile;
use App\Core\AI\WeightProvenance;
use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Optimizer\EvaluatedCandidate;
use App\Core\Optimizer\OptimizerOutcome;
use App\Core\Optimizer\OptimizerSettings;
use App\Core\Optimizer\Service\WeightUpdater;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Le zéro bouge** — et c'est le seul endroit du dépôt où `provenance: measured` s'écrit.
 *
 * <a id="ce-quil-tient"></a>
 * `.agent/database.md` publiait « *ZÉRO `measured`* » et {@see WeightProvenance::Measured} écrivait
 * « *la seule qui n'ait aucun producteur aujourd'hui* ». Ce fichier est ce qui rend la phrase
 * fausse, donc il tient les quatre propriétés qui empêchent l'étiquette de mentir : le vecteur est
 * écrit **une ligne par lecture**, la **trace** (graine, réglages, paire) l'accompagne, la
 * **courbe** est gardée génération par génération, et rejouer le même nom **remplace** au lieu de
 * dupliquer.
 */
final class WeightUpdaterTest extends KernelTestCase
{
    private const RUN = '__test_run__';

    /**
     * **Chaque poids porte `measured`, et le run qui le fonde est écrit avec lui.**
     *
     * Les deux moitiés comptent : un poids `measured` sans run serait exactement le seuil choisi
     * que la colonne existe pour rendre visible.
     */
    public function test_it_writes_measured_weights_with_the_run_that_founds_them(): void
    {
        [$game, $deckOne, $deckTwo] = $this->fixture();

        $run = $this->updater()->apply(
            $game,
            self::RUN,
            new OptimizerSettings(population: 4, generations: 2, seedsPerCandidate: 3, elites: 2, seed: 99),
            new OptimizerOutcome([
                new EvaluatedCandidate(['might' => 0.5, 'on_board' => -1.5], 1, 3, 21.0, [11, 22, 33]),
                new EvaluatedCandidate(['might' => 2.0, 'on_board' => -0.5], 2, 3, 19.0, [44, 55, 66]),
            ]),
            $deckOne,
            $deckTwo,
            12.5,
        );

        self::assertSame(99, $run->getSeed());
        self::assertSame(self::RUN, $run->getName());
        self::assertEqualsWithDelta(2 / 3, $run->getBestFitness(), 1.0e-9);
        // La paire est PORTÉE, parce qu'un vecteur réglé contre une liste n'est pas un verdict sur
        // le jeu (`OptimizerRun` `#la-paire-est-portee`).
        self::assertSame($deckTwo->getName(), $run->getDeckTwoName());

        $profile = $run->getProfile();
        self::assertInstanceOf(AiProfile::class, $profile);

        $written = [];
        foreach ($profile->getWeights() as $weight) {
            self::assertSame(WeightProvenance::Measured, $weight->getProvenance());
            $written[(string) $weight->getFeature()] = $weight->getWeight();
        }

        // Le MEILLEUR des générations, et non la dernière (`OptimizerOutcome::best()`).
        self::assertSame(['might' => 2.0, 'on_board' => -0.5], $written);
    }

    /**
     * **La courbe est gardée, une ligne par génération** — ce qui distingue « il a trouvé » de « il
     * n'a rien trouvé et le premier tirage était le meilleur »
     * ({@see \App\Core\Optimizer\Entity\HeuristicSnapshot} `#la-courbe-et-pas-larchive`).
     *
     * Les **graines** y sont recopiées parce que deux générations n'en jouent pas les mêmes, donc
     * deux taux ne se comparent pas sans elles.
     */
    public function test_it_keeps_every_generation_with_its_seeds(): void
    {
        [$game, $deckOne, $deckTwo] = $this->fixture();

        $run = $this->updater()->apply(
            $game,
            self::RUN,
            new OptimizerSettings(population: 4, generations: 2, seedsPerCandidate: 3, elites: 2, seed: 5),
            new OptimizerOutcome([
                new EvaluatedCandidate(['might' => 1.0], 1, 3, 21.0, [11, 22, 33]),
                new EvaluatedCandidate(['might' => 2.0], 3, 3, 19.0, [44, 55, 66]),
            ]),
            $deckOne,
            $deckTwo,
            1.0,
        );

        $curve = $run->getSnapshots()->toArray();
        self::assertCount(2, $curve);
        self::assertSame([11, 22, 33], array_values($curve)[0]->getSeeds());
        self::assertSame(3, array_values($curve)[1]->getWins());
        self::assertSame(19.0, array_values($curve)[1]->getAverageTurns());
    }

    /**
     * **Rejouer le même nom REMPLACE** — le profil, ses poids et la courbe entière.
     *
     * Deux profils de même nom rendraient ambigu ce qu'une partie a joué
     * (`game_session_seats.behaviour`), et une courbe qui mélangerait deux runs décrirait un chemin
     * que ni l'un ni l'autre n'a parcouru.
     */
    public function test_running_the_same_name_again_replaces_rather_than_duplicates(): void
    {
        [$game, $deckOne, $deckTwo] = $this->fixture();
        $settings = new OptimizerSettings(population: 4, generations: 1, seedsPerCandidate: 1, elites: 2, seed: 7);

        $this->updater()->apply(
            $game,
            self::RUN,
            $settings,
            new OptimizerOutcome([new EvaluatedCandidate(['might' => 1.0, 'exhausted' => 4.0], 1, 1, 20.0, [1])]),
            $deckOne,
            $deckTwo,
            1.0,
        );

        $run = $this->updater()->apply(
            $game,
            self::RUN,
            $settings,
            new OptimizerOutcome([new EvaluatedCandidate(['might' => -3.0], 0, 1, 25.0, [2])]),
            $deckOne,
            $deckTwo,
            1.0,
        );

        $profile = $run->getProfile();
        self::assertInstanceOf(AiProfile::class, $profile);

        $written = [];
        foreach ($profile->getWeights() as $weight) {
            $written[(string) $weight->getFeature()] = $weight->getWeight();
        }

        // `exhausted` a disparu : un poids qui survivrait à sa mesure se lirait comme un poids
        // courant, le défaut que `riftbound:playbook:derive` a payé une fois.
        self::assertSame(['might' => -3.0], $written);
        self::assertCount(1, $run->getSnapshots());
    }

    protected function tearDown(): void
    {
        // Le run de test est retiré : il porte des poids `measured`, et un test qui en laisserait
        // ferait rougir la garde qui compte les provenances de la base
        // (`RiftboundImportAiProfilesCommandTest`).
        $entityManager = $this->entityManager();
        foreach ($entityManager->getRepository(\App\Core\Optimizer\Entity\OptimizerRun::class)
            ->findBy(['name' => self::RUN]) as $run) {
            $entityManager->remove($run);
        }
        foreach ($entityManager->getRepository(AiProfile::class)->findBy(['name' => self::RUN]) as $profile) {
            $entityManager->remove($profile);
        }
        $entityManager->flush();

        parent::tearDown();
    }

    /** @return array{0: Game, 1: Deck, 2: Deck} */
    private function fixture(): array
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('Aucun jeu Riftbound en base — lancer `make db-test`.');
        }

        return [$game, $this->deck($game, 'un'), $this->deck($game, 'deux')];
    }

    private function deck(Game $game, string $suffix): Deck
    {
        $deck = (new Deck())
            ->setName(sprintf('Updater test %s %s', $suffix, uniqid()))
            ->setGame($game)
        ;
        $this->entityManager()->persist($deck);
        $this->entityManager()->flush();

        return $deck;
    }

    private function updater(): WeightUpdater
    {
        $updater = static::getContainer()->get(WeightUpdater::class);
        \assert($updater instanceof WeightUpdater);

        return $updater;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
