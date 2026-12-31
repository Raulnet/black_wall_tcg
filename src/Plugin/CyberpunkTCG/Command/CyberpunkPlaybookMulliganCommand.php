<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Core\Deck\Playbook\PlaybookRefused;
use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Playbook\BookReader;
use App\Plugin\CyberpunkTCG\Playbook\StoredLibraryCampaigns;
use App\Plugin\CyberpunkTCG\Playbook\Trial\DealtHands;
use App\Plugin\CyberpunkTCG\Playbook\Trial\MulliganTrials;
use App\Plugin\CyberpunkTCG\Playbook\Trial\TrialTables;
use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;
use App\Repository\GameRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:playbook:mulligan yyr_river` — cyberpunk E18/3.3: the answer to a mulligan the written
 * playbook gives, confronted with what the stored campaigns it cites measured ({@see MulliganTrials});
 * `document/playbook/README.md#confronter`. Without a list, the counts of every one that has its hands; with one, its
 * hands too, one by one.
 *
 * It writes nothing, plays nothing and reads no engine. A disagreement is no failure: it exits `0`.
 */
#[AsCommand(
    name: 'cyberpunk:playbook:mulligan',
    description: 'Confronts the mulligan answers of the Cyberpunk TCG playbooks with the stored campaigns, read only',
)]
final class CyberpunkPlaybookMulliganCommand extends Command
{
    public function __construct(
        private readonly GameRepository $games,
        private readonly StoredLibraryCampaigns $campaigns,
        private readonly BookReader $book,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('list', InputArgument::OPTIONAL, 'A list of Resources/Decks/: its hands too, one by one')
            ->addOption('opponent', null, InputOption::VALUE_REQUIRED, 'With a list, this signature only: `bbg`');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $list = $input->getArgument('list');
        $opponent = $input->getOption('opponent');
        if (null === $list && null !== $opponent) {
            $io->error('`--opponent` va avec une liste.');

            return Command::INVALID;
        }
        try {
            $library = $this->book->library();
            $playbooks = null === $list ? $this->book->playbooks($library) : [$this->book->playbook($list)];
            $shown = 0;
            foreach ($playbooks as $playbook) {
                if (isset($playbook['hands'])) {
                    self::against($playbook, $opponent);
                    $this->show($io, $playbook, $this->tables($playbook, $library), null !== $list, $opponent);
                    ++$shown;
                }
            }
        } catch (\InvalidArgumentException|PlaybookRefused $refused) {
            $io->error($refused->getMessage());

            return Command::FAILURE;
        }
        if (0 === $shown) {
            $io->error('Aucune main de départ dans ce livre : seule la seconde passe de la série la relève '
                .'(document/playbook/README.md#main-derivee).');

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    /**
     * @param array<string, mixed> $playbook
     * @param array<string, mixed> $library
     */
    private function tables(array $playbook, array $library): TrialTables
    {
        $dealt = DealtHands::of($playbook, $this->stored($library));

        return new TrialTables($playbook, new MulliganTrials($playbook, $dealt));
    }

    /**
     * @param array<string, mixed> $library the campaigns of the scenarios it cites are read, one at a time
     *
     * @return iterable<SimulationCampaign>
     *
     * @throws \InvalidArgumentException the game is not in the database
     */
    private function stored(array $library): iterable
    {
        $game = $this->games->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            throw new \InvalidArgumentException(
                'Le jeu Cyberpunk TCG n\'est pas en base : `cyberpunk:game:create` d\'abord.',
            );
        }
        foreach (array_unique(array_column($library['campaigns'], 'scenario')) as $scenario) {
            yield from $this->campaigns->ofScenario($game, (string) $scenario);
        }
    }

    /** @param array<string, mixed> $playbook */
    private function show(
        SymfonyStyle $io,
        array $playbook,
        TrialTables $tables,
        bool $hands,
        ?string $opponent,
    ): void {
        $io->title(\sprintf('Le mulligan de %s, calculé et mesuré', $playbook['deck']['list']));
        foreach (CampaignCombos::POSITIONS as $position) {
            $io->writeln($tables->played($opponent, $position));
        }
        $io->section('L\'accord : garder ou changer');
        $io->writeln([
            '« du livre » : la main a servi aux poids qui la jugent. « sans elle » : ses parties en sont retirées.',
            'La mesure compare une main à la SEULE main que sa graine donne en échange, pas à une repioche moyenne.',
            'Même si aucune carte ne changeait rien, « du livre » s\'accorderait près de deux fois sur trois '
            .'(document/playbook/README.md#confronter-hasard).',
        ]);
        $io->table(TrialTables::AGREEMENT, $tables->agreement($opponent));
        $io->section('L\'accord, avec ou sans doublon');
        $io->table(TrialTables::AGREEMENT, $tables->repeats($opponent));
        $io->section('La valeur prédite et la valeur mesurée, en points');
        $io->writeln([
            'Prédite : la somme des poids moins la repioche.',
            'Mesurée : ses victoires moins celles de toutes les mains changées.',
            'Biais : prédite moins mesurée. Écart sans les poids : celui qu\'on aurait en disant zéro de chaque main.',
            'Les mains reçues n\'ont servi à aucun poids.',
        ]);
        $io->table(TrialTables::GAPS, $tables->gaps($opponent));
        foreach ($hands ? CampaignCombos::POSITIONS : [] as $position) {
            $io->section('Main par main, '.($opponent ?? 'tous adversaires').', '.TrialTables::POSITIONS[$position]);
            $io->writeln($tables->hands($opponent, $position));
        }
    }

    /**
     * @param array<string, mixed> $playbook
     *
     * @throws \InvalidArgumentException a signature it has not
     */
    private static function against(array $playbook, ?string $opponent): void
    {
        $signatures = array_column($playbook['hands']['matchups'], 'signature');
        if (null !== $opponent && !\in_array($opponent, $signatures, true)) {
            throw new \InvalidArgumentException(\sprintf(
                'Aucune campagne n\'a joué cette liste contre `%s`. Elle a joué contre : %s.',
                $opponent,
                implode(', ', $signatures),
            ));
        }
    }
}
