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

        // Reported, never silent: collapsing a duplicate is the right output, but a corpus
        // that grew one is a fact about the source data worth seeing on the run that did it.
        foreach ($this->normalizer->duplicateSourceIds() as $id => $occurrences) {
            $output->writeln(sprintf(
                '<comment>Duplicate source id collapsed: %s appears %d times in cards.json</comment>',
                $id,
                $occurrences,
            ));
        }

        // Même raison, sur l'autre champ que la source peut mal remplir : un `effect` qui n'est
        // pas un texte (règle 136) est écarté plutôt que passé à la grammaire, et une carte qui
        // perd son Effect Text doit le dire — sinon elle se lit comme une carte qui n'en a pas.
        foreach ($this->normalizer->discardedEffectTexts() as $id => $body) {
            $output->writeln(sprintf(
                '<comment>Effect text discarded (not a text, rule 136): %s carries "%s" in cards.json</comment>',
                $id,
                $body,
            ));
        }

        // `RiftboundCardNormalizer#un-type-que-la-carte-dement` — a declared type the printed line contradicts.
        foreach ($this->normalizer->contradictedCardTypes() as $id => $types) {
            $output->writeln(sprintf(
                '<comment>Card type contradicted by the printed type line, removed: %s declares %s</comment>',
                $id,
                implode(', ', $types),
            ));
        }

        $output->writeln(sprintf(
            '<info>Riftbound cards normalized successfully. Output: %s</info>',
            $this->normalizer->getOutputPath(),
        ));
        return Command::SUCCESS;
    }
}
