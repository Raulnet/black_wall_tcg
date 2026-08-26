<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Command;

use App\Core\Game\Entity\Game;
use App\Core\Optimizer\OptimizerSettings;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * **La PORTE de l'optimiseur** — ce qu'il refuse avant de brûler six minutes.
 *
 * Il ne lance aucun run, la stance de {@see RiftboundMeasureGameCommandTest} `#ce-qu-il-ne-fait-pas`
 * et de son voisin `RiftboundSimulateGameCommandTest` : un run par défaut coûte 576 parties, et
 * `make test` n'a pas à les payer. Ce que la boucle produit est tenu ailleurs —
 * `GeneticOptimizerTest` sur l'algorithme, `WeightUpdaterTest` sur ce qu'il écrit — et le run réel
 * est publié dans le dossier de la task.
 *
 * Ce que la porte doit tenir est le **refus d'écrire sans nom** : un poids `measured` que rien ne
 * relie à sa mesure est exactement le seuil choisi que la colonne existe pour rendre visible.
 */
final class RiftboundOptimizeCommandTest extends KernelTestCase
{
    /** Les cinq réglages sont exposés — un run publie ce qui l'a produit, donc deux runs se comparent. */
    public function test_every_setting_is_an_option_with_its_documented_default(): void
    {
        $definition = $this->command()->getDefinition();

        $expected = [
            'population' => OptimizerSettings::DEFAULT_POPULATION,
            'generations' => OptimizerSettings::DEFAULT_GENERATIONS,
            'seeds' => OptimizerSettings::DEFAULT_SEEDS,
            'elites' => OptimizerSettings::DEFAULT_ELITES,
        ];

        foreach ($expected as $option => $default) {
            self::assertTrue($definition->hasOption($option), $option);
            self::assertSame((string) $default, $definition->getOption($option)->getDefault());
        }

        self::assertTrue($definition->hasOption('seed'), 'la graine, sans laquelle un run ne se refait pas');
    }

    /**
     * **Un run qui écrit doit se nommer.** Le nom est celui du profil `best_score:` qu'il produit,
     * donc l'omettre écrirait un poids `measured` sous un nom que personne ne peut jouer.
     */
    public function test_a_writing_run_is_refused_without_a_name(): void
    {
        $tester = new CommandTester($this->command());
        $status = $tester->execute(['--generations' => '1', '--population' => '2', '--elites' => '1', '--seeds' => '1']);

        self::assertSame(Command::FAILURE, $status);
        self::assertStringContainsString('--name', $tester->getDisplay());
    }

    /**
     * **Un réglage incohérent est refusé AVANT la première partie**, et par le constructeur qui le
     * connaît : la commande ne recopie aucune borne ({@see OptimizerSettings::__construct()}).
     *
     * Un run qui corrigerait ses propres réglages publierait autre chose que ce qu'on lui a demandé.
     */
    public function test_an_impossible_setting_is_refused_before_any_match(): void
    {
        $tester = new CommandTester($this->command());
        $status = $tester->execute([
            '--name' => 'nope',
            // Quatre élites pour deux individus : il ne resterait aucune place pour un enfant.
            '--population' => '2',
            '--elites' => '4',
        ]);

        self::assertSame(Command::FAILURE, $status);
        self::assertStringContainsString('Elites', $tester->getDisplay());
    }

    /** Un deck inconnu échoue lui aussi avant la boucle. */
    public function test_an_unknown_deck_is_refused_before_any_match(): void
    {
        $tester = new CommandTester($this->command());
        $status = $tester->execute(['--name' => 'nope', '--deck1' => 'a deck that does not exist']);

        self::assertSame(Command::FAILURE, $status);
        self::assertStringContainsString('Deck introuvable', $tester->getDisplay());
    }

    private function command(): Command
    {
        $kernel = self::bootKernel();

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        if (!$entityManager->getRepository(Game::class)->findOneBy(['slug' => 'riftbound']) instanceof Game) {
            self::markTestSkipped('corpus absent : `riftbound:game:create` n’a pas tourné sur cette base');
        }

        return (new Application($kernel))->find('riftbound:ai:optimize');
    }
}
