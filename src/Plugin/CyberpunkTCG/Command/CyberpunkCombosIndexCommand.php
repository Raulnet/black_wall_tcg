<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboIndex;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:combos:index` — cyberpunk E17/2.6: the index of the combos rebuilt from the stored
 * syntheses, campaign by campaign; `document/engine/combos.md#reconstruire`. It plays nothing and reads no engine.
 *
 * - a campaign whose lines are already the right ones is not written again;
 * - **`--dry-run`** says what it would write, and writes nothing;
 * - **`--check`** writes nothing and exits `1` when the index is not what the syntheses give.
 *
 * A campaign whose studied list is gone cannot be derived: it is named, its lines stay as they are, and the exit is `1`.
 */
#[AsCommand(
    name: 'cyberpunk:combos:index',
    description: 'Rebuilds the index of the Cyberpunk TCG combos from the stored campaigns',
)]
final class CyberpunkCombosIndexCommand extends Command
{
    public function __construct(
        private readonly GameRepository $games,
        private readonly SimulationCampaignRepository $campaigns,
        private readonly ComboIndex $index,
        private readonly EntityManagerInterface $manager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Say what would be written, and write nothing')
            ->addOption('check', null, InputOption::VALUE_NONE, 'Write nothing; fail when the index is not up to date');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $game = $this->games->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (null === $game) {
            $io->error('Le jeu Cyberpunk TCG n\'est pas en base : `cyberpunk:game:create` d\'abord.');

            return Command::FAILURE;
        }
        $check = true === $input->getOption('check');
        $writes = !$check && true !== $input->getOption('dry-run');
        $table = $unreadable = [];
        $stale = 0;
        foreach (array_reverse(array_column($this->campaigns->summaries($game), 'id')) as $id) {
            $campaign = $this->campaigns->find($id) ?? throw new \LogicException('A campaign listed is stored.');
            try {
                $rows = $this->index->derived($campaign);
                $current = $this->index->holds($campaign, $rows);
                if (!$current && $writes) {
                    $this->index->write($campaign, $rows);
                }
                $stale += (int) !$current;
                if ([] !== $rows || !$current) {
                    $state = $current ? 'à jour' : ($writes ? 'écrite' : 'à écrire');
                    $table[] = [$id, $campaign->getSynthesis()['format'] ?? '—', \count($rows), $state];
                }
            } catch (\InvalidArgumentException $gone) {
                $unreadable[] = \sprintf('Campagne %d : %s', $id, $gone->getMessage());
            }
            // A synthesis weighs megabytes: one at a time.
            $this->manager->detach($campaign);
        }
        $io->table(['Campagne', 'Format', 'Lignes', 'Index'], $table);

        return self::conclude($io, $stale, $unreadable, $check, $writes);
    }

    /** @param list<string> $unreadable */
    private static function conclude(SymfonyStyle $io, int $stale, array $unreadable, bool $check, bool $writes): int
    {
        if ([] !== $unreadable) {
            $io->error(['Des campagnes ne se dérivent plus, leurs lignes n\'ont pas changé.', ...$unreadable]);
        }
        if ($check && 0 !== $stale) {
            $io->error(\sprintf(
                '%d campagne(s) dont l\'index n\'est pas ce que leur synthèse donne : `make cyberpunk-combos-index`.',
                $stale,
            ));

            return Command::FAILURE;
        }
        if ([] !== $unreadable) {
            return Command::FAILURE;
        }
        $io->success(match (true) {
            0 === $stale => 'L\'index est à jour.',
            $writes => \sprintf('%d campagne(s) indexée(s).', $stale),
            default => \sprintf('%d campagne(s) à indexer ; rien n\'est écrit (--dry-run).', $stale),
        });

        return Command::SUCCESS;
    }
}
