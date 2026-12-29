<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignLists;
use App\Repository\GameRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:campaign:list` — the stored simulation campaigns of the game, by ascending id: the id
 * `cyberpunk:campaign:launch --from=ID` takes; `document/engine/campaign.md#par-id`. It writes nothing and asks the
 * engine nothing.
 *
 * - **the games** are those stored, else those the configuration announces ({@see CyberpunkCampaignLists::games()});
 * - past {@see NAMED} opponents the table counts them; **`-v`** names them all;
 * - **`--format=json`** gives every opponent, and the date in full.
 *
 * @phpstan-import-type Summary from SimulationCampaignRepository
 *
 * @phpstan-type Row array{id: int, status: string, scenario: string|null, deck: string,
 *     opponents: array{lists?: list<string>, signature?: string}, behaviours: array{deck: string, opponent: string},
 *     games: int|null, seed: int, createdAt: string}
 */
#[AsCommand(
    name: 'cyberpunk:campaign:list',
    description: 'Lists the stored Cyberpunk TCG simulation campaigns, by id',
)]
final class CyberpunkListCampaignsCommand extends Command
{
    /** How many opponents the table names before it counts them. */
    private const int NAMED = 2;

    private const string NONE = '—';

    public function __construct(
        private readonly GameRepository $games,
        private readonly SimulationCampaignRepository $campaigns,
        private readonly CyberpunkCampaignLists $lists,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('format', null, InputOption::VALUE_REQUIRED, 'table or json', 'table');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $format = $input->getOption('format');
        if (!\in_array($format, ['table', 'json'], true)) {
            $io->error('--format : table ou json.');

            return Command::INVALID;
        }
        $game = $this->games->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (null === $game) {
            $io->error('Le jeu Cyberpunk TCG n\'est pas en base : `cyberpunk:game:create` d\'abord.');

            return Command::FAILURE;
        }
        $rows = array_map($this->row(...), array_reverse($this->campaigns->summaries($game)));
        if ('json' === $format) {
            $flags = \JSON_THROW_ON_ERROR | \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES;
            $output->writeln(json_encode($rows, $flags), OutputInterface::OUTPUT_RAW);

            return Command::SUCCESS;
        }
        if ([] === $rows) {
            $io->writeln('Aucune campagne stockée.');

            return Command::SUCCESS;
        }
        $io->table(
            ['Id', 'État', 'Scénario', 'Deck', 'Adversaires', 'Comportements', 'Parties', 'Graine', 'Créée le'],
            array_map(static fn (array $row): array => self::cells($row, $output->isVerbose()), $rows),
        );

        return Command::SUCCESS;
    }

    /**
     * @param Summary $campaign
     *
     * @return Row
     */
    private function row(array $campaign): array
    {
        $configuration = $campaign['configuration'];

        return [
            'id' => $campaign['id'],
            'status' => $campaign['status']->value,
            'scenario' => $campaign['scenario'],
            'deck' => $configuration['deck'],
            'opponents' => $configuration['opponents'],
            'behaviours' => $configuration['behaviours'],
            'games' => $campaign['games'] ?? $this->lists->games($configuration),
            'seed' => $campaign['seed'],
            'createdAt' => $campaign['createdAt']->format(\DATE_ATOM),
        ];
    }

    /**
     * @param Row $row
     *
     * @return list<int|string>
     */
    private static function cells(array $row, bool $all): array
    {
        $lists = $row['opponents']['lists'] ?? [];

        return [
            $row['id'],
            $row['status'],
            $row['scenario'] ?? self::NONE,
            $row['deck'],
            match (true) {
                isset($row['opponents']['signature']) => 'signature '.$row['opponents']['signature'],
                $all || \count($lists) <= self::NAMED => implode("\n", $lists),
                default => \sprintf('%d listes', \count($lists)),
            },
            $row['behaviours']['deck'].' / '.$row['behaviours']['opponent'],
            $row['games'] ?? self::NONE,
            $row['seed'],
            (new \DateTimeImmutable($row['createdAt']))->format('Y-m-d H:i'),
        ];
    }
}
