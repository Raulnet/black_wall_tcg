<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Command;

use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * **La PORTE du simulateur**, et rien de plus — la stance de
 * {@see RiftboundMeasureGameCommandTest} `#ce-qu-il-ne-fait-pas`.
 *
 * Ce fichier ne déroule aucune partie : trente manches prennent vingt secondes, ce qui n'a pas
 * davantage sa place dans `make test` que les deux minutes de son aînée. Ce que la boucle rend est
 * tenu ailleurs, là où c'est mesurable — `RiftboundGameSimulatorTest` compare les deux chemins sur
 * une graine, et la mesure à trente graines est publiée dans le dossier de la task.
 *
 * **Ce que la porte doit tenir est le refus** : un run se lance et on ne le regarde plus, donc une
 * faute de frappe dans un nom de profil doit coûter une seconde et pas vingt.
 */
final class RiftboundSimulateGameCommandTest extends KernelTestCase
{
    /** Le défaut ne bouge pas — une ligne sans options simule ce que la mesure mesure. */
    public function test_both_profiles_default_to_the_plugin_default(): void
    {
        $definition = $this->command()->getDefinition();

        foreach (['behaviour1', 'behaviour2'] as $option) {
            self::assertTrue($definition->hasOption($option));
            self::assertSame(
                RiftboundSeatPolicyResolver::DEFAULT,
                $definition->getOption($option)->getDefault(),
            );
        }
    }

    /** Un profil inconnu échoue **avant** la première partie, et le message dit ce qui existe. */
    public function test_an_unknown_profile_is_refused_before_any_match_is_simulated(): void
    {
        $tester = new CommandTester($this->command());
        $status = $tester->execute(['--behaviour1' => 'a_profile_nobody_declared', '--runs' => '1']);

        self::assertSame(Command::FAILURE, $status);
        self::assertStringContainsString('a_profile_nobody_declared', $tester->getDisplay());
        self::assertStringContainsString(RiftboundSeatPolicyResolver::DEFAULT, $tester->getDisplay());
    }

    /**
     * **La liste acceptée est celle de l'écran de création**, comme pour la mesure : un simulateur
     * qui jouerait un profil qu'une partie réelle refuserait rendrait les deux incomparables.
     */
    public function test_the_scored_profile_is_accepted(): void
    {
        $tester = new CommandTester($this->command());
        $tester->execute([
            '--behaviour1' => RiftboundSeatPolicyResolver::SCORED . SeatWeights::UNIFORM,
            '--deck1' => 'a deck that does not exist',
        ]);

        // Il échoue sur le DECK et non sur le profil : la preuve que le profil est passé.
        self::assertStringNotContainsString(SeatWeights::UNIFORM . ' » inconnu', $tester->getDisplay());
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

        return (new Application($kernel))->find('riftbound:game:simulate');
    }
}
