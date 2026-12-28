<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Core\Session\SeedFactory;
use App\Core\Simulation\CampaignProgress;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\Native\NativeGameEngineFailed;
use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Core\Simulation\PlayedCampaign;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\Service\SimulationCampaignLauncher;
use App\Core\Simulation\SimulationCampaignRefused;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Repository\GameRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:campaign:launch` — cyberpunk E14/3.3: plays the simulation campaign a JSON file describes
 * and stores it with its seed, the settings of the machine and its synthesis; `document/engine/campaign.md#lancer`.
 *
 * - **the file** is the configuration, and only that; `--seed` stands beside it, a random one when omitted, always
 *   printed and stored;
 * - **`--scenario=NAME`** stores the campaign under this scenario, with the others of the same name;
 * - **`--dry-run`** plays the campaign and writes nothing;
 * - **`--replay=ID`** plays a stored campaign again, its configuration and its seed, and says whether its synthesis is
 *   the same to the byte (`1` when it is not, a stored format the engine no longer writes being said as such); it writes
 *   nothing;
 * - **what it took** is printed at its end, `-v` or not, and never stored ({@see CampaignCost});
 * - **`-v`** asks the engine where it is and shows it ({@see CampaignProgressBar}), a campaign or a replay alike.
 *
 * Exit codes: `0`; `1` when the campaign is refused, fails, or replays to another synthesis; `2` for options that do
 * not go together.
 */
#[AsCommand(
    name: 'cyberpunk:campaign:launch',
    description: 'Plays a Cyberpunk TCG simulation campaign on the Rust engine and stores its synthesis',
)]
final class CyberpunkLaunchCampaignCommand extends Command
{
    /**
     * One hour, in seconds. The answer comes only at the end: at the 2 000 games per second a hot machine keeps on
     * twelve threads (`document/engine/speed.md#plafond`), it is some seven million games, 1.6 million on one thread.
     */
    private const string TIMEOUT = '3600';

    public function __construct(
        private readonly GameRepository $games,
        private readonly SimulationCampaignRepository $campaigns,
        private readonly SimulationCampaignLauncher $launcher,
        private readonly SeedFactory $seeds,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('configuration', InputArgument::OPTIONAL, 'The JSON file that describes the campaign')
            ->addOption('seed', null, InputOption::VALUE_REQUIRED, 'The campaign seed; a random one when omitted')
            ->addOption('scenario', null, InputOption::VALUE_REQUIRED, 'The scenario it belongs to; its own if omitted')
            ->addOption('replay', null, InputOption::VALUE_REQUIRED, 'Play this stored campaign again and compare')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Play the campaign and write nothing to the database')
            ->addOption(
                'timeout',
                null,
                InputOption::VALUE_REQUIRED,
                'How long to wait for the synthesis, in seconds',
                self::TIMEOUT,
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $misused = self::misused($input);
        if (null !== $misused) {
            $io->error($misused);

            return Command::INVALID;
        }
        $timeout = (float) $input->getOption('timeout');
        $replay = $input->getOption('replay');
        try {
            return null === $replay
                ? $this->launch($io, $input, $timeout)
                : $this->replay($io, (int) $replay, $timeout);
        } catch (SimulationCampaignRefused $refused) {
            $io->error('Campagne refusée.');
            foreach ($refused->violations as $violation) {
                $io->writeln(sprintf('  %s : %s', $violation['path'], $violation['message']));
            }
        } catch (\InvalidArgumentException|NativeGameEngineUnavailable|NativeGameEngineFailed $failed) {
            $io->error($failed->getMessage());
        }

        return Command::FAILURE;
    }

    /** Why these options make no sense together, `null` when they do. */
    private static function misused(InputInterface $input): ?string
    {
        $file = null !== $input->getArgument('configuration');
        $replay = $input->getOption('replay');
        $seed = $input->getOption('seed');
        $own = $file || null !== $seed || null !== $input->getOption('scenario');
        $timeout = $input->getOption('timeout');

        return match (true) {
            null === $replay && !$file => 'Un fichier de configuration, ou --replay=ID.',
            null !== $replay && $own => '--replay rejoue la configuration et la graine de la campagne : ni fichier, ni '
                . '--seed, ni --scenario.',
            null !== $replay && !ctype_digit($replay) => '--replay : l\'identifiant d\'une campagne.',
            null !== $seed && !ctype_digit($seed) => '--seed : un entier positif.',
            !is_numeric($timeout) || (float) $timeout <= 0 => '--timeout : un nombre de secondes.',
            default => null,
        };
    }

    /**
     * @throws SimulationCampaignRefused
     * @throws \InvalidArgumentException
     * @throws NativeGameEngineUnavailable
     * @throws NativeGameEngineFailed
     */
    private function launch(SymfonyStyle $io, InputInterface $input, float $timeout): int
    {
        $configuration = self::configuration((string) $input->getArgument('configuration'));
        $asked = $input->getOption('seed');
        $seed = $this->seeds->resolve(null === $asked ? null : (int) $asked);
        $game = $this->games->findOneBy(['slug' => CyberpunkGame::SLUG]) ?? throw new \InvalidArgumentException(
            'The game Cyberpunk TCG is not in the database: run `cyberpunk:game:create` first.',
        );
        $scenario = $input->getOption('scenario');
        $io->writeln(sprintf('Graine %d', $seed));
        if (true === $input->getOption('dry-run')) {
            $campaign = new SimulationCampaign($game, $configuration, $seed, $scenario);
            self::played(
                $io,
                fn (?CampaignProgress $progress) => $this->launcher->play($campaign, $timeout, $progress),
            );
            $io->success('Campagne jouée ; rien n\'est écrit (--dry-run).');

            return Command::SUCCESS;
        }
        $campaign = $this->launcher->create($game, $configuration, $seed, $scenario);
        $io->writeln(sprintf('Campagne %d créée', (int) $campaign->getId()));
        self::played($io, fn (?CampaignProgress $progress) => $this->launcher->run($campaign, $timeout, $progress));
        $io->writeln('Réglages : ' . json_encode($campaign->getSettings(), \JSON_THROW_ON_ERROR));
        $io->success(sprintf('Campagne %d finie et stockée.', (int) $campaign->getId()));

        return Command::SUCCESS;
    }

    /**
     * @throws \InvalidArgumentException no finished campaign of this game has this id
     * @throws SimulationCampaignRefused
     * @throws NativeGameEngineUnavailable
     * @throws NativeGameEngineFailed
     */
    private function replay(SymfonyStyle $io, int $id, float $timeout): int
    {
        $campaign = $this->campaigns->find($id);
        if (null === $campaign || CyberpunkGame::SLUG !== $campaign->getGame()->getSlug()) {
            throw new \InvalidArgumentException(sprintf('Aucune campagne %d de Cyberpunk TCG.', $id));
        }
        $stored = $campaign->getSynthesis() ?? throw new \InvalidArgumentException(sprintf(
            'La campagne %d n\'a pas de synthèse à comparer : elle est `%s`.',
            $id,
            $campaign->getStatus()->value,
        ));
        $io->writeln(sprintf('Campagne %d, graine %d', $id, $campaign->getSeed()));
        $played = self::played(
            $io,
            fn (?CampaignProgress $progress) => $this->launcher->play($campaign, $timeout, $progress),
        );
        if ($played->gives($stored)) {
            $io->success(sprintf('La campagne %d se rejoue à l\'octet ; rien n\'est écrit.', $id));

            return Command::SUCCESS;
        }
        if ($played->synthesis['format'] !== $stored['format']) {
            $io->error(sprintf(
                'La campagne %d est stockée au format %s, et le moteur écrit aujourd\'hui le format %s : les deux synthèses ne '
                . 'se comparent pas à l\'octet. Celle stockée ne change pas et se lit toujours.',
                $id,
                $stored['format'],
                $played->synthesis['format'],
            ));

            return Command::FAILURE;
        }
        $io->error(sprintf(
            'La campagne %d rend une autre synthèse que celle stockée, qui ne change pas : une liste, une carte ou le '
            . 'moteur a changé depuis.',
            $id,
        ));

        return Command::FAILURE;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws \InvalidArgumentException
     */
    private static function configuration(string $file): array
    {
        if (!is_file($file) || !is_readable($file)) {
            throw new \InvalidArgumentException(sprintf('Le fichier « %s » ne se lit pas.', $file));
        }
        try {
            $configuration = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $malformed) {
            throw new \InvalidArgumentException(sprintf(
                'Le fichier « %s » n\'est pas du JSON : %s.',
                $file,
                $malformed->getMessage(),
            ), previous: $malformed);
        }
        if (!\is_array($configuration)) {
            throw new \InvalidArgumentException(sprintf('Le fichier « %s » ne porte pas un objet JSON.', $file));
        }

        return $configuration;
    }

    /**
     * The campaign played, its results printed, then what it took.
     *
     * @param \Closure(?CampaignProgress): PlayedCampaign $play
     */
    private static function played(SymfonyStyle $io, \Closure $play): PlayedCampaign
    {
        $start = hrtime(true);
        $played = (new CampaignProgressBar($io))->during($play);
        $seconds = (hrtime(true) - $start) / 1e9;
        self::summarize($io, $played);
        foreach (CampaignCost::lines($played->engineMemory, memory_get_peak_usage(true), $seconds) as $line) {
            $io->writeln($line);
        }

        return $played;
    }

    /** The games and the results of the studied deck, by opponent signature and by position: counts, never a rate. */
    private static function summarize(SymfonyStyle $io, PlayedCampaign $played): void
    {
        $rows = [];
        foreach ($played->synthesis['opponents'] as $opponent) {
            foreach (['first' => 'premier', 'second' => 'second'] as $key => $position) {
                ['games' => $games, 'wins' => $wins, 'draws' => $draws] = $opponent[$key];
                $rows[] = [$opponent['signature'], \count($opponent['lists']), $position, $games, $wins, $draws];
            }
        }
        $io->writeln(sprintf('%d parties jouées', $played->games));
        $io->table(['Adversaire', 'Listes', 'Position', 'Parties', 'Victoires', 'Égalités'], $rows);
    }
}
