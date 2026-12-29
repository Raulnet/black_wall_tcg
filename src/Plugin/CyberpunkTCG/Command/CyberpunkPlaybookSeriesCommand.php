<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\CampaignProgress;
use App\Core\Simulation\Native\NativeGameEngineFailed;
use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\Service\SimulationCampaignLauncher;
use App\Core\Simulation\SimulationCampaignRefused;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Plugin\CyberpunkTCG\Native\NativeEngineUnavailable;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignLists;
use App\Plugin\CyberpunkTCG\Simulation\PlaybookSeries\BookPlays;
use App\Plugin\CyberpunkTCG\Simulation\PlaybookSeries\SeriesCampaign;
use App\Plugin\CyberpunkTCG\Simulation\PlaybookSeries\SeriesPass;
use App\Plugin\CyberpunkTCG\Simulation\PlaybookSeries\SeriesPlan;
use App\Repository\GameRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Service\ResetInterface;

/**
 * `php bin/console cyberpunk:playbook:series --seeds=1` — cyberpunk E17/4.3: plays the campaigns the playbook is made of
 * ({@see SeriesPlan}), those the database lacks, one after the other with a rest between two. Stopped, it resumes at the
 * campaign it was playing. `--dry-run` names what is left and plays none.
 *
 * - **`--seeds` has no default**: the volume is a choice of who launches it;
 * - **`--pass=weighing`** names to each campaign the plays of the book its list has access to ({@see BookPlays});
 * - **`--seed`** plays another series, which adds up with the first. A seed whose games are already stored under another
 *   configuration is refused before anything is played: the same games are never added twice.
 *
 * Everything a campaign leaves in this process is let go before the next, as {@see CyberpunkSearchStudyCommand} does. Its
 * document is `document/study/playbook/README.md`.
 */
#[AsCommand(
    name: 'cyberpunk:playbook:series',
    description: 'Plays the campaigns the Cyberpunk TCG playbook is made of, and resumes where it stopped',
)]
final class CyberpunkPlaybookSeriesCommand extends Command
{
    /** Four hours, in seconds: the answer of a campaign comes only at its end. */
    private const string TIMEOUT = '14400';

    /** The seconds the service has to say its settings: a campaign it is playing keeps it silent. */
    private const float SETTINGS = 10;

    public function __construct(
        private readonly GameRepository $games,
        private readonly SimulationCampaignRepository $campaigns,
        private readonly SimulationCampaignLauncher $launcher,
        private readonly CyberpunkCampaignLists $lists,
        private readonly BookPlays $book,
        private readonly NativeEngineClient $engine,
        #[Autowire(service: 'services_resetter')]
        private readonly ResetInterface $services,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('seeds', null, InputOption::VALUE_REQUIRED, 'Seeds against each opponent list, required')
            ->addOption('pass', null, InputOption::VALUE_REQUIRED, '`discovery` or `weighing`', 'discovery')
            ->addOption('seed', null, InputOption::VALUE_REQUIRED, 'The first campaign seed; 31, or 1001 to weigh')
            ->addOption('deck', null, InputOption::VALUE_REQUIRED, 'This studied list only')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'At most this many campaigns')
            ->addOption('pause', null, InputOption::VALUE_REQUIRED, 'Seconds between two campaigns', '60')
            ->addOption('timeout', null, InputOption::VALUE_REQUIRED, 'Seconds to wait for a campaign', self::TIMEOUT)
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Name the campaigns left to play, play none');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $misused = self::misused($input);
        if (null !== $misused) {
            $io->error($misused);

            return Command::INVALID;
        }
        try {
            $plan = SeriesPlan::of(
                $this->engine->machine(self::SETTINGS),
                $this->studied(),
                (int) $input->getOption('seeds'),
            );
            $left = $this->left($plan, $this->asked($input, $plan));
            $limit = $input->getOption('limit');
            $left = \array_slice($left, 0, null === $limit ? null : (int) $limit);
            $this->announce($io, $plan, $left);
            if (true === $input->getOption('dry-run')) {
                $io->writeln(array_map(
                    static fn (SeriesCampaign $campaign): string => \sprintf(
                        '%s : %d parties',
                        $campaign->label(),
                        $campaign->games(),
                    ),
                    $left,
                ));

                return Command::SUCCESS;
            }
            $this->play($io, $input, $plan, $left);

            return Command::SUCCESS;
        } catch (SimulationCampaignRefused $refused) {
            $io->error(['Campagne refusée.', ...array_map(
                static fn (array $of): string => $of['path'].' : '.$of['message'],
                $refused->violations,
            )]);
        } catch (
            \InvalidArgumentException|NativeEngineUnavailable|NativeGameEngineUnavailable|NativeGameEngineFailed $failed
        ) {
            $io->error($failed->getMessage());
        }

        return Command::FAILURE;
    }

    /** Why these options make no sense, `null` when they do. */
    private static function misused(InputInterface $input): ?string
    {
        $whole = static fn (string $name): bool => null === $input->getOption($name)
            || ctype_digit((string) $input->getOption($name));
        $timeout = $input->getOption('timeout');

        return match (true) {
            null === $input->getOption('seeds') => '--seeds : combien de graines par matchup. Le volume se choisit, '
                .'il n\'a pas de défaut : son coût est dans document/study/playbook/README.md#cout.',
            !$whole('seeds') || 0 === (int) $input->getOption('seeds') => '--seeds : un nombre de graines, au moins 1.',
            null === SeriesPass::tryFrom((string) $input->getOption('pass')) => '--pass : discovery ou weighing.',
            !$whole('seed') => '--seed : une graine de campagne.',
            !$whole('limit') => '--limit : un nombre de campagnes.',
            !$whole('pause') => '--pause : un nombre de secondes.',
            !is_numeric($timeout) || (float) $timeout <= 0 => '--timeout : un nombre de secondes.',
            default => null,
        };
    }

    /** @return list<string> the tracked lists, those of the community left out */
    private function studied(): array
    {
        return array_values(array_filter(
            $this->lists->names(),
            static fn (string $name): bool => !str_contains($name, '/'),
        ));
    }

    /**
     * Every campaign the options ask for, in the order they are played.
     *
     * @return list<SeriesCampaign>
     *
     * @throws \InvalidArgumentException a list that is not studied, or no library to weigh
     */
    private function asked(InputInterface $input, SeriesPlan $plan): array
    {
        $deck = $input->getOption('deck');
        if (null !== $deck && !\in_array($deck, $plan->decks, true)) {
            throw new \InvalidArgumentException(\sprintf(
                '« %s » n\'est pas une liste de la série : %s.',
                $deck,
                implode(', ', $plan->decks),
            ));
        }
        $pass = SeriesPass::from($input->getOption('pass'));
        $seed = (int) ($input->getOption('seed') ?? $pass->seed());
        $book = SeriesPass::Weighing === $pass ? $this->book->all() : null;
        $asked = [];
        foreach (null === $deck ? $plan->decks : [$deck] as $studied) {
            $plays = null === $book ? null : $this->book->accessible($book, $this->lists->read($studied)['list']);
            array_push($asked, ...$plan->campaigns($studied, $seed, $plays));
        }

        return $asked;
    }

    /**
     * @param list<SeriesCampaign> $asked
     *
     * @return list<SeriesCampaign> those the database lacks
     *
     * @throws \InvalidArgumentException one would play again the games of a stored campaign
     */
    private function left(SeriesPlan $plan, array $asked): array
    {
        $stored = $this->campaigns->summaries($this->game());
        $left = [];
        foreach ($asked as $campaign) {
            $same = array_filter($stored, static fn (array $of): bool => $plan->sameGames($campaign, $of));
            if ([] === $same) {
                $left[] = $campaign;
            } elseif ([] === array_filter($same, static fn (array $of): bool => $plan->played($campaign, $of))) {
                throw new \InvalidArgumentException(\sprintf(
                    '%s : la campagne %d a déjà joué ces parties, sous une autre configuration ou d\'autres limites. '
                    .'Les mêmes parties ne s\'additionnent pas : `--seed=` en choisit d\'autres. Rien n\'est joué.',
                    $campaign->label(),
                    reset($same)['id'],
                ));
            }
        }

        return $left;
    }

    /** @param list<SeriesCampaign> $left */
    private function announce(SymfonyStyle $io, SeriesPlan $plan, array $left): void
    {
        $io->writeln([
            \sprintf(
                '%d campagne(s) à jouer, %d parties, scénario %s',
                \count($left),
                array_sum(array_map(static fn (SeriesCampaign $of): int => $of->games(), $left)),
                $plan->scenario(),
            ),
            \sprintf(
                '%d graine(s) par matchup, %d tirages par décision, %d chaînes et %d counters gardés',
                $plan->seeds,
                $plan->search['playouts'],
                $plan->limit,
                $plan->counters,
            ),
        ]);
    }

    /**
     * @param list<SeriesCampaign> $left
     *
     * @throws SimulationCampaignRefused
     * @throws NativeGameEngineUnavailable
     * @throws NativeGameEngineFailed
     */
    private function play(SymfonyStyle $io, InputInterface $input, SeriesPlan $plan, array $left): void
    {
        foreach ($left as $rank => $of) {
            if (0 !== $rank) {
                // The searching threads heat the machine.
                sleep((int) $input->getOption('pause'));
            }
            $start = microtime(true);
            $campaign = $this->launcher->create($this->game(), $of->configuration, $of->seed, $plan->scenario());
            $io->writeln(
                \sprintf('Campagne %d sur %d : %s', $rank + 1, \count($left), $of->label()),
                OutputInterface::VERBOSITY_VERBOSE,
            );
            $played = (new CampaignProgressBar($io))->during(fn (?CampaignProgress $progress) => $this->launcher->run(
                $campaign,
                (float) $input->getOption('timeout'),
                $progress,
            ));
            $io->writeln(\sprintf(
                '%s : campagne %d, %d parties, %.1f s',
                $of->label(),
                (int) $campaign->getId(),
                $played->games,
                microtime(true) - $start,
            ));
            unset($campaign, $played);
            $this->services->reset();
        }
    }

    /** Read again each time: {@see play()} lets go of everything between two campaigns. */
    private function game(): Game
    {
        return $this->games->findOneBy(['slug' => CyberpunkGame::SLUG]) ?? throw new \InvalidArgumentException(
            'The game Cyberpunk TCG is not in the database: run `cyberpunk:game:create` first.',
        );
    }
}
