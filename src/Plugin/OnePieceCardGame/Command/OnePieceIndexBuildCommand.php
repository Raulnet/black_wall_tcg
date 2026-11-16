<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Ast\Generation\CardSetIndex;
use App\Plugin\OnePieceCardGame\Ast\Index\EffectIndexBuilder;
use App\Plugin\OnePieceCardGame\Ast\Report\ArtifactShelf;
use App\Plugin\OnePieceCardGame\Ast\Report\CompleteRun;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `php bin/console onepiece:index:build` (one-piece E4/5.2, ⚖️ E4-8) — writes the effect index by family
 * ({@see EffectIndexBuilder}) to `Resources/Knowledge/EffectIndex.json`, **generated and ignored by git** like the
 * artifacts it is derived from (⚖️ E4-3): tracking it would be a second source of truth that diverges at the first
 * `onepiece:ast:generate`. Read only from the artifacts of ONE complete run, as the tracked coverage: a partial run, a
 * dry-run or no run log is refused (`INVALID`), and nothing is written.
 *
 * It prints the count per family; the counts per Set are in the file. No threshold: a count is a measure.
 */
#[AsCommand(
    name: 'onepiece:index:build',
    description: 'Builds the One Piece effect index by family from the CardAst artifacts',
)]
final class OnePieceIndexBuildCommand extends Command
{
    public const OUTPUT = '/src/Plugin/OnePieceCardGame/Resources/Knowledge/EffectIndex.json';

    public function __construct(
        private readonly string $projectDir,
        private readonly CardSetIndex $sets,
        private readonly EffectIndexBuilder $builder,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dir', null, InputOption::VALUE_REQUIRED, 'The artifact directory read')
            ->addOption('output', null, InputOption::VALUE_REQUIRED, 'The index file written');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $dir = $input->getOption('dir');
        $file = $input->getOption('output');
        $file = \is_string($file) ? $file : $this->projectDir . self::OUTPUT;
        try {
            $shelf = ArtifactShelf::open(\is_string($dir) ? $dir : $this->projectDir
                . OnePieceAstGenerateCommand::OUTPUT_DIR);
            CompleteRun::assert($shelf);
        } catch (\InvalidArgumentException $e) {
            $output->writeln("<error>{$e->getMessage()}</error>");

            return Command::INVALID;
        }
        $document = $this->builder->build($shelf, $this->sets->bySet());
        $bytes = EffectIndexBuilder::encode($document);
        $changed = !is_file($file) || file_get_contents($file) !== $bytes;
        if ($changed) {
            if (!is_dir(\dirname($file))) {
                mkdir(\dirname($file), 0o775, true);
            }
            file_put_contents($file, $bytes);
        }
        $this->summary($output, $file, $changed, $document);

        return Command::SUCCESS;
    }

    /** @param array<string, mixed> $document */
    private function summary(OutputInterface $output, string $file, bool $changed, array $document): void
    {
        /**
         * @var array{numbers: int, artifacts: int, withEffects: int, apart: int,
         *     byFamily: array<string, array<string, int>>} $total
         */
        $total = $document['total'];
        $output->writeln(\sprintf(
            '%s %s : %d numéros, %d artefacts, %d avec un effet, %d listés à part (un effet non résolu).',
            $changed ? 'Écrit' : 'Inchangé',
            $file,
            $total['numbers'],
            $total['artifacts'],
            $total['withEffects'],
            $total['apart'],
        ));
        foreach ($total['byFamily'] as $family => $count) {
            $output->writeln(\sprintf(
                '  %-12s %5d cartes, %5d effets ; au grain de l\'effet, %5d cartes',
                $family,
                $count['cards'],
                $count['effects'],
                $count['cardsAtEffectGrain'],
            ));
        }
    }
}
