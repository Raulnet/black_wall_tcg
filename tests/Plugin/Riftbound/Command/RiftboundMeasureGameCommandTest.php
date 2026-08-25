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
 * **La mesure sait opposer DEUX profils** — la surface de `--behaviour1/2`, et le refus qui la garde.
 *
 * <a id="ce-qu-il-ne-fait-pas"></a>
 * Ce fichier ne déroule **aucune** partie, et c'est délibéré : trente parties écrivent ~24 000
 * snapshots et prennent deux minutes, ce qui n'a rien à faire dans `make test`. Ce qu'un test peut
 * tenir ici est la **porte** — les deux options existent, leur défaut est le profil par défaut du
 * plugin, et un profil inconnu est refusé **avant** la première partie plutôt qu'au premier pas de
 * la trentième.
 *
 * La mesure elle-même est un geste explicite, sur une base jetable, et son résultat se publie dans
 * `docs/tasks/task-31-card-scorer.md` — c'est la discipline de `riftbound:game:measure`
 * (`#base-jetable`) et non une lacune de couverture.
 */
final class RiftboundMeasureGameCommandTest extends KernelTestCase
{
    /**
     * **Le défaut ne bouge pas**, et c'est ce qui garde comparables les huit remesures déjà
     * publiées : une ligne de commande sans ces options mesure exactement ce qu'elle mesurait avant.
     */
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

    /**
     * **Un profil inconnu échoue AVANT la première partie.** C'est la stance de
     * `GameSessionController::assertBehavioursExist()` transposée à une ligne de commande — « pendant
     * que le client est encore devant son formulaire » —, et le message nomme ce qui est disponible
     * plutôt que de laisser deviner.
     */
    public function test_an_unknown_profile_is_refused_before_any_match_is_played(): void
    {
        $tester = new CommandTester($this->command());
        $status = $tester->execute(['--behaviour1' => 'a_profile_nobody_declared', '--runs' => '1']);

        self::assertSame(Command::FAILURE, $status);
        self::assertStringContainsString('a_profile_nobody_declared', $tester->getDisplay());
        self::assertStringContainsString(RiftboundSeatPolicyResolver::DEFAULT, $tester->getDisplay());
    }

    /**
     * **Ce que la mesure accepte est ce que l'écran de création offre** — la même liste fermée, donc
     * une mesure ne peut pas jouer un profil qu'une partie réelle refuserait.
     */
    public function test_the_scored_profile_is_accepted(): void
    {
        $tester = new CommandTester($this->command());
        // `--runs=0` est borné à 1 en entrée, donc le refus (ou son absence) se lit sans dérouler
        // trente parties : ce qu'on éprouve est la porte, pas la boucle (`#ce-qu-il-ne-fait-pas`).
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

        return (new Application($kernel))->find('riftbound:game:measure');
    }
}
