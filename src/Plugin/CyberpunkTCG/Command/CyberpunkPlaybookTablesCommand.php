<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Core\Deck\Playbook\PlaybookRefused;
use App\Plugin\CyberpunkTCG\Playbook\BookFiles;
use App\Plugin\CyberpunkTCG\Playbook\BookReader;
use App\Plugin\CyberpunkTCG\Playbook\Tables\BookPage;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:playbook:tables` — cyberpunk E17/5.1: rewrites `document/playbook/book.md` from the
 * library, its index and the playbooks `cyberpunk:playbook:derive` wrote. It reads neither the database nor the engine.
 *
 * `--check` writes nothing and fails when the tracked page is not what these files give.
 */
#[AsCommand(
    name: 'cyberpunk:playbook:tables',
    description: 'Rewrites the tables of the published Cyberpunk TCG book from its files',
)]
final class CyberpunkPlaybookTablesCommand extends Command
{
    public const string PAGE = 'src/Plugin/CyberpunkTCG/document/playbook/book.md';

    public function __construct(private readonly BookFiles $files, private readonly BookReader $book)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('check', null, InputOption::VALUE_NONE, 'Write nothing; fail when the tracked page differs');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        try {
            $library = $this->book->library();
            $index = $this->book->index();
            $playbooks = iterator_to_array($this->book->playbooks($library), false);
        } catch (PlaybookRefused $refused) {
            $io->error($refused->getMessage());

            return Command::FAILURE;
        }
        if ([] === $playbooks) {
            $io->error('Aucun playbook n\'est écrit : `make cyberpunk-playbook-derive` écrit le livre entier.');

            return Command::FAILURE;
        }
        $page = (new BookPage($library, $playbooks, $index))->page();
        if ($page === $this->files->text(self::PAGE)) {
            $io->success('La page est celle que le livre donne.');

            return Command::SUCCESS;
        }
        if (true === $input->getOption('check')) {
            $io->error(self::PAGE.' n\'est pas ce que le livre donne : `make cyberpunk-playbook-tables` la réécrit.');

            return Command::FAILURE;
        }
        $this->files->write(self::PAGE, $page);
        $io->success(self::PAGE.' est écrite.');

        return Command::SUCCESS;
    }
}
