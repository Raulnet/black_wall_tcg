<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Command;

use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Command\RiftboundMeasureGameCommand;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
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

    /**
     * <a id="une-graine"></a>
     * **`--seed=N` rejoue UNE partie d'un relevé** (task-147, ⚖️ n°3) — sans défaut, parce que son
     * absence EST la réponse « les graines 1..N de `--runs` ».
     */
    public function test_a_single_seed_can_be_replayed(): void
    {
        $definition = $this->command()->getDefinition();

        self::assertTrue($definition->hasOption('seed'));
        self::assertNull($definition->getOption('seed')->getDefault());
        self::assertTrue($definition->getOption('seed')->isValueRequired());
    }

    /**
     * <a id="pourquoi-elle-sarrete"></a>
     * **Une partie non finie dit ce que son dernier plateau porte** — lu dans le payload, jamais
     * recalculé, dans l'ordre où `advance()` pose ses questions.
     *
     * @param array<string, mixed> $state
     */
    #[DataProvider('frozenStates')]
    public function test_an_unfinished_match_names_what_its_board_holds(array $state, string $expected): void
    {
        $why = new \ReflectionMethod(RiftboundMeasureGameCommand::class, 'whyItStopped');

        self::assertStringContainsString($expected, (string) $why->invoke(null, $state));
    }

    /**
     * <a id="le-budget-de-copies"></a>
     * **Deux lignes de plus** (E3/3.5.1, ADR 0174 point 4) : sous `deck_plan`, « aucune vue construite » ; sous la
     * chaîne, le nombre de décisions au budget et la distribution des copies — lues dans `detail.copies`, jamais ailleurs.
     */
    public function test_the_copy_budget_lines(): void
    {
        $tally = new \ReflectionMethod(RiftboundMeasureGameCommand::class, 'tallyCopies');
        $lines = new \ReflectionMethod(RiftboundMeasureGameCommand::class, 'copyLines');
        $copies = ['views' => [], 'exhausted' => 0];

        self::assertSame(
            ['Décisions au budget de copies : aucune vue construite', 'Copies par décision : aucune vue construite'],
            $lines->invoke(null, $copies),
        );

        $details = [
            ['phase' => 'main'],
            ['copies' => ['played' => 12, 'exhausted_at' => null]],
            ['copies' => ['played' => 211, 'exhausted_at' => 'loss_to_prevent']],
            ['copies' => ['played' => 6, 'exhausted_at' => null]],
            ['copies' => ['played' => 30, 'exhausted_at' => null]],
        ];
        foreach ($details as $detail) {
            $tally->invokeArgs(null, [$detail, &$copies]);
        }

        self::assertSame(
            [
                'Décisions au budget de copies : 1 sur 4 vues construites',
                'Copies par décision : min 6 / médiane 21 / max 211',
            ],
            $lines->invoke(null, $copies),
        );
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function frozenStates(): iterable
    {
        $item = ['instanceId' => 'p1:ogn-185-298:2', 'status' => 'finalized'];

        yield 'le gel de la graine 17' => [
            ['chain' => ['items' => [$item]], 'priority' => ['priority' => null, 'focus' => null]],
            'Chain non vide (1 item(s)), personne n’a Priority',
        ];
        yield 'une résolution suspendue' => [['continuations' => [['kind' => 'resolution']]], '420.3'];
        yield 'un lot à ordonner' => [['pendingTriggers' => [['event' => 'move_completed']]], '383.3.d'];
        yield 'rien du tout' => [['chain' => ['items' => []]], 'personne n’est attendu'];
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
