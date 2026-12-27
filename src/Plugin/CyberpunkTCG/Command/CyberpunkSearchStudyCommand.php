<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\CampaignProgress;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\Native\NativeGameEngineFailed;
use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\Service\SimulationCampaignLauncher;
use App\Core\Simulation\SimulationCampaignRefused;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Plugin\CyberpunkTCG\Native\NativeEngineUnavailable;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignLists;
use App\Plugin\CyberpunkTCG\Simulation\SearchStudy\StudyCampaigns;
use App\Plugin\CyberpunkTCG\Simulation\SearchStudy\StudyListPage;
use App\Plugin\CyberpunkTCG\Simulation\SearchStudy\StudyOverview;
use App\Plugin\CyberpunkTCG\Simulation\SearchStudy\StudyPlan;
use App\Plugin\CyberpunkTCG\Simulation\SearchStudy\StudyScenario;
use App\Repository\GameRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Service\ResetInterface;

/**
 * `php bin/console cyberpunk:search:study play|replay|tables` — cyberpunk E15/5.1: the study of the search, its three
 * scenarios on the same lists and the same seed ({@see StudyPlan}), at the volume and the budget the service read.
 *
 * - **`play`** plays the campaigns the database lacks, one after the other with a rest between two, a list's three
 *   scenarios together: stopped, it resumes at the campaign it was playing. `--dry-run` names them and plays none;
 * - **`replay`** plays stored campaigns again and compares them to the byte; a replay lasts what the campaign lasted;
 * - **`tables`** rewrites `document/study/search/*.md` from the stored campaigns, a hole for what is missing;
 *   `--check` writes nothing and fails when a page differs.
 *
 * <a id="memoire"></a>
 * **Everything a campaign leaves in this process is let go before the next** (`services_resetter`, as the Messenger
 * worker does between two messages): a synthesis weighs megabytes, and in debug mode Doctrine and the log keep each one
 * they wrote.
 *
 * **`-v`** says which campaign it plays, of how many, and how far it is ({@see CampaignProgressBar}).
 *
 * `--deck` and `--opponent` narrow `play` and `replay` to a list, or to a pair. Its document is
 * `document/study/search/README.md`.
 */
#[AsCommand(
    name: 'cyberpunk:search:study',
    description: 'Plays, replays or tabulates the Cyberpunk TCG study of the search in its three scenarios',
)]
final class CyberpunkSearchStudyCommand extends Command
{
    private const string PAGES = '/src/Plugin/CyberpunkTCG/document/study/search/';

    /** Four hours, in seconds: the answer of a campaign comes only at its end, and this one searches. */
    private const string TIMEOUT = '14400';

    /** The seconds the service has to say its settings: a campaign it is playing keeps it silent. */
    private const float SETTINGS = 10;

    public function __construct(
        private readonly string $projectDir,
        private readonly GameRepository $games,
        private readonly SimulationCampaignRepository $campaigns,
        private readonly StudyCampaigns $study,
        private readonly SimulationCampaignLauncher $launcher,
        private readonly CyberpunkCampaignLists $lists,
        private readonly NativeEngineClient $engine,
        #[Autowire(service: 'services_resetter')]
        private readonly ResetInterface $services,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('action', InputArgument::REQUIRED, '`play`, `replay` or `tables`')
            ->addOption('deck', null, InputOption::VALUE_REQUIRED, 'play, replay: this studied list only')
            ->addOption('opponent', null, InputOption::VALUE_REQUIRED, 'play, replay: against this list only')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'play, replay: at most this many campaigns')
            ->addOption('pause', null, InputOption::VALUE_REQUIRED, 'play, replay: seconds between two campaigns', '60')
            ->addOption('timeout', null, InputOption::VALUE_REQUIRED, 'Seconds to wait for a campaign', self::TIMEOUT)
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'play: name the campaigns to play, play none')
            ->addOption('check', null, InputOption::VALUE_NONE, 'tables: write nothing, fail when a page differs');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $action = $input->getArgument('action');
        $misused = self::misused($input);
        if (null !== $misused) {
            $io->error($misused);

            return Command::INVALID;
        }
        try {
            $plan = StudyPlan::of($this->engine->machine(self::SETTINGS), $this->studied());

            return match ($action) {
                'play' => $this->play($io, $input, $plan),
                'replay' => $this->replay($io, $input, $plan),
                default => $this->tables($io, $plan, true === $input->getOption('check')),
            };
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
        $limit = $input->getOption('limit');
        $timeout = $input->getOption('timeout');

        return match (true) {
            !\in_array($input->getArgument('action'), ['play', 'replay', 'tables'], true) => 'play, replay ou tables.',
            null !== $limit && !ctype_digit($limit) => '--limit : un nombre de campagnes.',
            !ctype_digit((string) $input->getOption('pause')) => '--pause : un nombre de secondes.',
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
     * @throws SimulationCampaignRefused
     * @throws NativeGameEngineUnavailable
     * @throws NativeGameEngineFailed
     */
    private function play(SymfonyStyle $io, InputInterface $input, StudyPlan $plan): int
    {
        $missing = array_values(array_filter(
            $this->asked($input, $plan),
            fn (array $of): bool => null === $this->study->played($this->game(), $plan, ...$of),
        ));
        $missing = \array_slice($missing, 0, self::limit($input));
        $io->writeln(sprintf(
            '%d campagne(s) à jouer, %d partie(s) par paire, %d tirages par décision',
            \count($missing),
            $plan->gamesPerPair,
            $plan->playouts,
        ));
        foreach ($missing as $rank => [$scenario, $configuration]) {
            if (true === $input->getOption('dry-run')) {
                $io->writeln(sprintf(
                    '%s, %s : %d parties',
                    $configuration['deck'],
                    $scenario->value,
                    \count($configuration['opponents']['lists']) * $plan->gamesPerPair,
                ));
                continue;
            }
            self::rest($input, $rank);
            $start = microtime(true);
            $campaign = $this->launcher->create($this->game(), $configuration, StudyPlan::SEED, $scenario->value);
            self::announce($io, $rank, \count($missing), $campaign);
            $played = (new CampaignProgressBar($io))->during(fn (?CampaignProgress $progress) => $this->launcher->run(
                $campaign,
                (float) $input->getOption('timeout'),
                $progress,
            ));
            $io->writeln(sprintf(
                '%s, %s : campagne %d, %d partie(s), %.1f s',
                $configuration['deck'],
                $scenario->value,
                (int) $campaign->getId(),
                $played->games,
                microtime(true) - $start,
            ));
            unset($campaign, $played);
            $this->services->reset();
        }

        return Command::SUCCESS;
    }

    /**
     * @throws SimulationCampaignRefused
     * @throws NativeGameEngineUnavailable
     * @throws NativeGameEngineFailed
     */
    private function replay(SymfonyStyle $io, InputInterface $input, StudyPlan $plan): int
    {
        $stored = array_filter(array_map(
            fn (array $of): ?int => $this->study->played($this->game(), $plan, ...$of),
            $this->asked($input, $plan),
        ));
        if ([] === $stored) {
            throw new \InvalidArgumentException('Aucune campagne à rejouer : `make cyberpunk-search-study-play` d\'abord.');
        }
        $status = Command::SUCCESS;
        $chosen = \array_slice(array_values($stored), 0, self::limit($input));
        foreach ($chosen as $rank => $id) {
            self::rest($input, $rank);
            $campaign = $this->campaigns->find($id) ?? throw new \LogicException(sprintf('No campaign %d.', $id));
            self::announce($io, $rank, \count($chosen), $campaign);
            $same = (new CampaignProgressBar($io))->during(fn (?CampaignProgress $progress) => $this->launcher->play(
                $campaign,
                (float) $input->getOption('timeout'),
                $progress,
            ))->gives($campaign->getSynthesis() ?? []);
            $io->writeln(sprintf(
                '%s, %s : campagne %d %s',
                $campaign->getConfiguration()['deck'],
                (string) $campaign->getScenario(),
                $id,
                $same ? 'rejouée à l\'octet' : 'rend une AUTRE synthèse : une liste, une carte ou le moteur a changé',
            ));
            $status = $same ? $status : Command::FAILURE;
            unset($campaign);
            $this->services->reset();
        }

        return $status;
    }

    /**
     * Every campaign the options ask for, in the order they are played.
     *
     * @return list<array{StudyScenario, array<string, mixed>}> the scenario and the configuration
     *
     * @throws \InvalidArgumentException a list that is not studied
     */
    private function asked(InputInterface $input, StudyPlan $plan): array
    {
        $deck = $input->getOption('deck');
        $opponent = $input->getOption('opponent');
        foreach (array_filter([$deck, $opponent]) as $named) {
            if (!\in_array($named, $plan->decks, true)) {
                throw new \InvalidArgumentException(sprintf(
                    '« %s » n\'est pas une liste de l\'étude : %s.',
                    $named,
                    implode(', ', $plan->decks),
                ));
            }
        }
        $asked = [];
        foreach (null === $deck ? $plan->decks : [$deck] as $studied) {
            foreach (StudyScenario::cases() as $scenario) {
                $opponents = null === $opponent ? null : [$opponent];
                $asked[] = [$scenario, $plan->configuration($scenario, $studied, $opponents)];
            }
        }

        return $asked;
    }

    private function tables(SymfonyStyle $io, StudyPlan $plan, bool $check): int
    {
        $campaigns = $this->study->read($this->game(), $plan);
        if ([] === $campaigns) {
            throw new \InvalidArgumentException(sprintf(
                'Aucune campagne de l\'étude en base à %d partie(s) par paire et %d tirages : les réglages lus par le '
                .'service disent lesquelles lire. `make cyberpunk-search-study-play` les joue.',
                $plan->gamesPerPair,
                $plan->playouts,
            ));
        }
        $signatures = [];
        foreach ($plan->decks as $deck) {
            $signatures[$this->lists->read($deck)['signature']][] = $deck;
        }
        ksort($signatures);
        $pages = ['tables.md' => (new StudyOverview($plan, $signatures, $campaigns))->page()];
        foreach ($plan->decks as $deck) {
            $page = new StudyListPage($deck, array_keys($signatures), $campaigns[$deck] ?? []);
            $pages[$deck.'.md'] = $page->page();
        }

        return $this->write($io, $pages, $check);
    }

    /** @param array<string, string> $pages by file name */
    private function write(SymfonyStyle $io, array $pages, bool $check): int
    {
        $directory = $this->projectDir.self::PAGES;
        $differing = array_keys(array_filter(
            $pages,
            static fn (string $page, string $name): bool => !is_file($directory.$name)
                || file_get_contents($directory.$name) !== $page,
            \ARRAY_FILTER_USE_BOTH,
        ));
        if ($check && [] !== $differing) {
            $io->error('Ne correspondent pas aux campagnes en base : '.implode(', ', $differing));

            return Command::FAILURE;
        }
        foreach ($differing as $name) {
            file_put_contents($directory.$name, $pages[$name]);
        }
        $io->success([] === $differing
            ? sprintf('Les %d pages correspondent aux campagnes en base.', \count($pages))
            : 'Écrites : '.implode(', ', $differing));

        return Command::SUCCESS;
    }

    /** Under `-v`, which campaign starts, of how many. */
    private static function announce(SymfonyStyle $io, int $rank, int $of, SimulationCampaign $campaign): void
    {
        $io->writeln(sprintf(
            'Campagne %d sur %d : %s, %s',
            $rank + 1,
            $of,
            $campaign->getConfiguration()['deck'],
            (string) $campaign->getScenario(),
        ), OutputInterface::VERBOSITY_VERBOSE);
    }

    private static function limit(InputInterface $input): ?int
    {
        $limit = $input->getOption('limit');

        return null === $limit ? null : (int) $limit;
    }

    /** Before every campaign but the first: eight searching threads heat the machine. */
    private static function rest(InputInterface $input, int $rank): void
    {
        if (0 !== $rank) {
            sleep((int) $input->getOption('pause'));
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
