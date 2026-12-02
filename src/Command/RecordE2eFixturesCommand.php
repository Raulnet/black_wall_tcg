<?php

declare(strict_types=1);

namespace App\Command;

use App\Core\Session\Fixture\E2eFixtureFile;
use App\Core\Session\Fixture\E2eFixtureRecorder;
use App\Core\Session\Fixture\E2eFixtureRefused;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `app:e2e:fixture:record` — joue chaque partie de fixture déclarée et réécrit son enregistrement (task 242,
 * livrables 2 et 5 ; `E2eFixtureRecorder#enregistrer`). Sous `APP_ENV=test` : une partie déclarée ne se crée que là
 * (ADR 0495, 0498), sur la base de `make e2e-fixtures`. Un point qui ne tient plus arrête la commande et laisse le
 * fichier intact.
 */
#[AsCommand(
    name: 'app:e2e:fixture:record',
    description: 'Plays the declared e2e fixture games and records their named points',
)]
final class RecordE2eFixturesCommand extends Command
{
    public const string FIXTURES = 'tests/js/e2e/fixtures';

    public function __construct(
        private readonly E2eFixtureRecorder $recorder,
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('fixture', null, InputOption::VALUE_REQUIRED, 'Record only this fixture slug')
            ->addOption('revision', null, InputOption::VALUE_REQUIRED, 'The revision the record is made on', 'unknown');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $only = $input->getOption('fixture');
        $files = array_values(array_filter(
            E2eFixtureFile::in($this->projectDir . '/' . self::FIXTURES),
            static fn (string $file): bool => !\is_string($only) || '' === $only || basename($file, '.json') === $only,
        ));
        if ([] === $files) {
            $io->error('Aucune fixture à enregistrer.');

            return Command::FAILURE;
        }
        $rows = [];
        foreach ($files as $path) {
            try {
                $revision = (string) $input->getOption('revision');
                $recorded = $this->recorder->record(E2eFixtureFile::read($path), $revision);
            } catch (E2eFixtureRefused $e) {
                $io->error($e->getMessage());

                return Command::FAILURE;
            }
            file_put_contents($path, $recorded->encoded());
            $record = (array) $recorded->data['record'];
            $rows[] = [$recorded->slug, implode(', ', array_column((array) $record['points'], 'name')),
                $record['provenance']['lastRank'] ?? '—', $record['sizes']['points'], $record['sizes']['allRanks'],
                (string) filesize($path)];
        }
        $io->table(['Fixture', 'Points', 'Dernier rang', 'Octets points', 'Octets tous rangs', 'Fichier'], $rows);

        return Command::SUCCESS;
    }
}
