<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Contract\CampaignInterface;
use App\Core\Contract\CampaignReportFormatterInterface;
use App\Core\Contract\PairParserInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'riftbound:game:campagne',
    description: 'Lance une campagne sur plusieurs paires de decks et publie un rapport agrégé (débit PHP inclus).',
)]
final class RiftboundCampaignCommand extends Command
{
    public function __construct(
        private PairParserInterface $pairParser,
        private CampaignInterface $campaign,
        private CampaignReportFormatterInterface $formatter,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('paire', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Paire "deck1,deck2" — répétable')
            ->addOption('runs', null, InputOption::VALUE_REQUIRED, 'Nombre de parties par paire (graines 1..N)', '30')
            ->addOption('with-snapshots', null, InputOption::VALUE_NONE, 'Mode measure (snapshots écrits) au lieu de simulate')
            ->addOption('output', null, InputOption::VALUE_REQUIRED, 'Fichier de sortie du rapport markdown')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $rawPairs = $input->getOption('paire');
        if ($rawPairs === []) {
            $io->error('Aucune paire fournie. Utilisez --paire="deck1,deck2" (répétable).');
            return Command::INVALID;
        }

        try {
            $pairs = $this->pairParser->parse($rawPairs);
        } catch (\InvalidArgumentException $e) {
            $io->error($e->getMessage());
            return Command::INVALID;
        }

        $runs = (int) $input->getOption('runs');
        $withSnapshots = (bool) $input->getOption('with-snapshots');

        $io->info(sprintf('Campagne : %d paires × %d parties', count($pairs), $runs));

        $report = $this->campaign->run($pairs, $runs, $withSnapshots);

        $markdown = $this->formatter->formatMarkdown($report);
        $outputPath = $input->getOption('output');
        if (is_string($outputPath) && $outputPath !== '') {
            file_put_contents($outputPath, $markdown);
            // stocke aussi le JSON pour la homepage (4.3)
            $jsonPath = dirname($outputPath) . '/campaign-latest.json';
            file_put_contents($jsonPath, $this->formatter->formatJson($report));
            $io->success(sprintf('Rapport écrit dans %s', $outputPath));
        }

        $io->writeln($markdown);

        return Command::SUCCESS;
    }
}
