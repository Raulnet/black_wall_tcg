<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Simulation\Values\CyberpunkValuesReading;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\DeckCurvesPage;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\StudyCampaign;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\StudyCampaigns;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\StudyCurves;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\StudyOverview;
use App\Repository\GameRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:values:study` — cyberpunk E16/5.2: reads the nine stored campaigns of the study of the
 * values, one per list, and rewrites its tables under `document/study/values/`: `tables.md`, then one page per list.
 *
 * It plays nothing. `--check` writes nothing and fails when a tracked page differs. Without the nine campaigns in the
 * database it fails and names what is missing; `make cyberpunk-values-study-play` plays them.
 */
#[AsCommand(
    name: 'cyberpunk:values:study',
    description: 'Rewrites the tables of the Cyberpunk TCG study of the values from its stored campaigns',
)]
final class CyberpunkValuesStudyCommand extends Command
{
    private const string OVERVIEW = 'tables.md';

    public function __construct(
        private readonly string $projectDir,
        private readonly GameRepository $games,
        private readonly StudyCampaigns $campaigns,
        private readonly CyberpunkValuesReading $reading,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('check', null, InputOption::VALUE_NONE, 'Write nothing; fail when a tracked page differs');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        try {
            $game = $this->games->findOneBy(['slug' => CyberpunkGame::SLUG]) ?? throw new \InvalidArgumentException(
                'The game Cyberpunk TCG is not in the database: run `cyberpunk:game:create` first.',
            );
            $pages = $this->pages($this->campaigns->stored($game));
        } catch (\InvalidArgumentException $missing) {
            $io->error($missing->getMessage());

            return Command::FAILURE;
        }
        $directory = $this->projectDir.'/src/Plugin/CyberpunkTCG/document/study/values/';
        $differing = [];
        foreach ($pages as $name => $page) {
            if (is_file($directory.$name) && file_get_contents($directory.$name) === $page) {
                continue;
            }
            $differing[] = $name;
            if (true !== $input->getOption('check')) {
                file_put_contents($directory.$name, $page);
            }
        }
        if (true === $input->getOption('check') && [] !== $differing) {
            $io->error('Ne correspondent pas aux campagnes en base : '.implode(', ', $differing));

            return Command::FAILURE;
        }
        $io->success([] === $differing
            ? sprintf('Les %d pages correspondent aux campagnes en base.', \count($pages))
            : 'Écrites : '.implode(', ', $differing));

        return Command::SUCCESS;
    }

    /**
     * @param non-empty-array<string, StudyCampaign> $campaigns
     *
     * @return array<string, string> the pages, by file name
     */
    private function pages(array $campaigns): array
    {
        $syntheses = array_map(static fn (StudyCampaign $of): array => $of->synthesis, $campaigns);
        $pages = [];
        $readings = [];
        foreach ($syntheses as $deck => $synthesis) {
            $others = array_values(array_diff_key($syntheses, [$deck => true]));
            $readings[$deck] = $this->reading->read($synthesis, $others) ?? throw new \InvalidArgumentException(
                sprintf('La campagne de %s ne porte pas ses values.', $deck),
            );
            $pages[$deck.'.md'] = DeckCurvesPage::of($deck, $readings[$deck]);
        }

        return [self::OVERVIEW => (new StudyOverview(new StudyCurves($readings), $campaigns))->page()] + $pages;
    }
}
