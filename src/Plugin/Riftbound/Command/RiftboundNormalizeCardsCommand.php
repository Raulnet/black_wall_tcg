<?php

namespace App\Plugin\Riftbound\Command;

use App\Plugin\Riftbound\Analyzer\RiftboundCardNormalizer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:riftbound:cards:normalize', description: 'Normalize Riftbound cards and write cards.normalized.json (does not overwrite cards.json)')]
class RiftboundNormalizeCardsCommand extends Command
{
    public function __construct(private readonly RiftboundCardNormalizer $normalizer)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $this->normalizer->normalizeAll();
        } catch (\Throwable $e) {
            $output->writeln('<error>Failed to normalize cards: ' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }

        $outputPath = \dirname(__DIR__) . '/Plugin/Riftbound/Resources/Cards/cards.normalized.json';
        $output->writeln(sprintf('<info>Riftbound cards normalized successfully. Output: %s</info>', $outputPath));
        return Command::SUCCESS;
    }
}
