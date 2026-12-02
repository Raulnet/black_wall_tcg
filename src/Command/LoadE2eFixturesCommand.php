<?php

declare(strict_types=1);

namespace App\Command;

use App\Core\Session\Fixture\E2eFixtureFile;
use App\Core\Session\Fixture\E2eFixtureLoader;
use App\Core\Session\Fixture\E2eFixtureRefused;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `app:e2e:fixture:load` — recopie chaque partie de fixture dans la base de l'e2e, une copie par worker, et écrit le
 * manifeste que `tests/js/e2e/_fixture.js` lit (task 242, livrable 3 ; `E2eFixtureLoader#charger`). Lancée par
 * `make db-e2e` ; la porte de copie d'un jeu la refuse hors de la base de l'e2e.
 */
#[AsCommand(
    name: 'app:e2e:fixture:load',
    description: 'Copies the recorded e2e fixture games into the e2e database, one per worker',
)]
final class LoadE2eFixturesCommand extends Command
{
    private const string MANIFEST = 'var/e2e-fixtures.json';

    public function __construct(
        private readonly E2eFixtureLoader $loader,
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('copies', null, InputOption::VALUE_REQUIRED, 'One copy per Playwright worker', '4');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $copies = max(1, (int) $input->getOption('copies'));
        $manifest = ['copies' => $copies, 'fixtures' => []];
        $rows = [];
        foreach (E2eFixtureFile::in($this->projectDir . '/' . RecordE2eFixturesCommand::FIXTURES) as $path) {
            try {
                $file = E2eFixtureFile::read($path);
                $manifest['fixtures'][$file->slug] = $this->loader->load($file, $copies);
            } catch (E2eFixtureRefused $e) {
                $io->error($e->getMessage());

                return Command::FAILURE;
            }
            foreach ($manifest['fixtures'][$file->slug]['points'] as $name => $point) {
                $rows[] = [$file->slug, $name, $point['rank'], implode(', ', $point['sessions'])];
            }
        }
        $target = $this->projectDir . '/' . self::MANIFEST;
        file_put_contents($target, json_encode($manifest, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE
            | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR) . "\n");
        $io->table(['Fixture', 'Point', 'Rang enregistré', 'Sessions (une par worker)'], $rows);
        $io->success(sprintf('Manifeste écrit dans %s', self::MANIFEST));

        return Command::SUCCESS;
    }
}
