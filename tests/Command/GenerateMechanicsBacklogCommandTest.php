<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Core\Contract\MechanicsBacklogInterface;
use App\Core\Game\Entity\Game;
use App\Core\Mechanics\MechanicsBacklogService;
use App\Repository\GameRepository;
use App\Tests\Support\FixedMechanicsBacklog;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * **`app:mechanics:backlog`** (task-77, tranche 2) — la commande générique, éprouvée sur des
 * fournisseurs fabriqués et **aucun jeu réel** : ce qui est tenu ici est le contrat HTTP-libre de
 * la commande, pas le contenu du backlog Riftbound, qui a son propre garde.
 *
 * Quatre propriétés, chacune payée d'une façon de se tromper :
 *
 * - **un jeu sans implémentation sort en code non nul**, jamais avec un rapport vide ;
 * - **l'ordre est le plafond décroissant puis le premier refus** — les deux seules mesures ;
 * - **l'avertissement de plafond est en tête de CHAQUE rendu**, y compris du fichier écrit ;
 * - **le journal ne porte que des comptes** : le contrat de `var/effects-coverage-run.json`, qui
 *   refuse déjà de recopier mille identifiants dans un fichier que personne ne lit ligne à ligne.
 *
 * @phpstan-import-type BacklogRow from MechanicsBacklogInterface
 */
final class GenerateMechanicsBacklogCommandTest extends TestCase
{
    private string $projectDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/mechanics-backlog-' . bin2hex(random_bytes(6));
        mkdir($this->projectDir . '/var', 0o777, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->projectDir . '/var/*') ?: [] as $file) {
            unlink($file);
        }
        @rmdir($this->projectDir . '/var');
        @rmdir($this->projectDir);
    }

    public function test_a_game_without_implementation_fails_rather_than_writing_an_empty_report(): void
    {
        $tester = $this->tester(rows: null);

        $tester->execute(['--game' => 'un-jeu-sans-moteur']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        // Le message est enveloppé par `SymfonyStyle`, donc on l'affirme sur un fragment que le
        // retour à la ligne ne peut pas couper plutôt que sur la phrase entière.
        self::assertStringContainsString('n’a pas de backlog de mécaniques', $tester->getDisplay());
        self::assertFileDoesNotExist(
            $this->projectDir . '/var/mechanics-backlog-un-jeu-sans-moteur.md',
            'Un rapport vide se lirait « ce moteur ne refuse plus rien », qui est le contraire.',
        );
    }

    public function test_a_missing_game_option_is_refused(): void
    {
        $tester = $this->tester(rows: []);

        $tester->execute([]);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('--game est obligatoire', $tester->getDisplay());
    }

    public function test_the_table_carries_the_ceiling_warning(): void
    {
        $tester = $this->tester(rows: [$this->row('a', 3, 2, 1)]);

        $tester->execute(['--game' => 'jeu']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertStringContainsString('PLAFOND', $tester->getDisplay());
    }

    public function test_the_written_report_is_ordered_by_ceiling_then_first(): void
    {
        // La commande RESTITUE l'ordre que le plugin rend : c'est la mesure qui trie, jamais
        // l'affichage — un second tri ici en ferait deux à tenir d'accord.
        $tester = $this->tester(rows: [
            $this->row('haut', 10, 9, 1),
            $this->row('milieu', 20, 4, 16),
            $this->row('bas', 1, 0, 1),
        ]);

        $tester->execute(['--game' => 'jeu', '--format' => 'markdown']);

        $report = (string) file_get_contents($this->projectDir . '/var/mechanics-backlog-jeu.md');
        self::assertStringContainsString('PLAFOND', $report);
        self::assertLessThan(
            (int) strpos($report, '`famille:milieu`'),
            (int) strpos($report, '`famille:haut`'),
        );
        self::assertLessThan(
            (int) strpos($report, '`famille:bas`'),
            (int) strpos($report, '`famille:milieu`'),
        );
    }

    public function test_a_line_with_a_ceiling_lists_its_cards_and_a_line_without_does_not(): void
    {
        $tester = $this->tester(rows: [$this->row('avec', 3, 2, 1), $this->row('sans', 1, 0, 1)]);

        $tester->execute(['--game' => 'jeu', '--format' => 'markdown']);

        $report = (string) file_get_contents($this->projectDir . '/var/mechanics-backlog-jeu.md');
        self::assertStringContainsString('### `famille:avec` — 2 cartes au plafond', $report);
        self::assertStringNotContainsString('### `famille:sans`', $report);
    }

    public function test_the_journal_carries_counts_and_never_a_card_list(): void
    {
        $tester = $this->tester(rows: [$this->row('a', 3, 2, 1)]);

        $tester->execute(['--game' => 'jeu']);

        /** @var array{mechanics: list<array<string, mixed>>} $journal */
        $journal = json_decode(
            (string) file_get_contents($this->projectDir . '/var/mechanics-backlog-jeu-run.json'),
            true,
        );

        self::assertSame(['first' => 3, 'soleObstacle' => 2, 'shared' => 1], $journal['mechanics'][0]['cards']);
        self::assertArrayNotHasKey('soleObstacleCards', $journal['mechanics'][0]);
        self::assertArrayNotHasKey('sharedCards', $journal['mechanics'][0]);
    }

    /**
     * @return BacklogRow
     */
    private function row(string $name, int $first, int $sole, int $shared): array
    {
        return [
            'mechanic' => 'famille:' . $name,
            'family' => 'famille',
            'detail' => $name,
            'rule' => null,
            'cards' => ['first' => $first, 'soleObstacle' => $sole, 'shared' => $shared],
            'soleObstacleCards' => array_map(
                static fn (int $i): array => ['id' => $name . '-' . $i, 'name' => 'Carte ' . $i],
                range(1, max($sole, 1)),
            ),
            'sharedCards' => [],
        ];
    }

    /**
     * @param list<BacklogRow>|null $rows `null` = aucun fournisseur pour ce jeu
     */
    private function tester(?array $rows): CommandTester
    {
        $game = new Game();
        $game->setName('jeu');
        $game->setSlug('jeu');

        // Un STUB et non un mock : rien ici n'attend un appel, seule la réponse compte. Un
        // `createMock()` sans attente déclenche une notice PHPUnit, que ce dépôt fait échouer.
        $repository = $this->createStub(GameRepository::class);
        $repository->method('findOneBy')->willReturnCallback(
            static function (array $criteria) use ($game): Game {
                if ($criteria['slug'] === 'jeu') {
                    return $game;
                }

                $found = new Game();
                $found->setName((string) $criteria['slug']);
                $found->setSlug((string) $criteria['slug']);

                return $found;
            },
        );

        $providers = $rows === null ? [] : [new FixedMechanicsBacklog($rows)];

        $command = new \App\Command\GenerateMechanicsBacklogCommand(
            $repository,
            new MechanicsBacklogService($providers),
            $this->projectDir,
        );

        // `CommandTester` a besoin d'une application pour résoudre le helper set.
        $application = new Application();
        $application->addCommand($command);

        return new CommandTester($command);
    }
}
