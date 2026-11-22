<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Console;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyName;
use App\Plugin\OnePieceCardGame\Game\Run\DeckLists;
use App\Plugin\OnePieceCardGame\Game\Run\DraftGame;
use App\Plugin\OnePieceCardGame\Game\Run\DraftTrace;
use App\Plugin\OnePieceCardGame\Game\Run\EndKind;
use App\Plugin\OnePieceCardGame\Game\Run\GameLimits;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console onepiece:game:draft` — one game (or `--runs` games, consecutive seeds) of the Draft engine played in
 * memory, CPU against CPU, its trace written to `var/onepiece/games/` (one-piece E5/4.1).
 *
 * <a id="ou-vit-la-commande"></a>
 * **It lives under `Game/`, not `Command/`**, and carries `#[Draft]`: `DraftGuardTest` forbids any file outside
 * `Game/` to name a class of the Draft, and a command has to name the engine. Symfony registers it all the same,
 * through `#[AsCommand]` and the `App\` resource of `config/services.yaml`, untouched.
 *
 * It says how every game finished — an outcome with its cause and rule, a limit reached, or a defect of the engine —
 * and exits non-zero when one game stopped on a defect. A limit is not a failure, and never an end in disguise.
 */
#[AsCommand(
    name: 'onepiece:game:draft',
    description: 'Plays One Piece Card Game Draft games in memory, CPU against CPU, and writes their trace in var/',
)]
#[Draft]
final class OnePieceGameDraftCommand extends Command
{
    public const string TRACES = '/var/onepiece/games';

    public function __construct(private readonly string $projectDir)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $default = PolicyName::default()->value;
        $turns = (string) GameLimits::TURNS;
        $answers = (string) GameLimits::ANSWERS;
        $this
            ->addOption('deck1', null, InputOption::VALUE_REQUIRED, 'Seat 0: a list of Resources/Decks/, no extension')
            ->addOption('deck2', null, InputOption::VALUE_REQUIRED, 'Seat 1: a list of Resources/Decks/, no extension')
            ->addOption('seed', null, InputOption::VALUE_REQUIRED, 'The seed of the (first) game', '1')
            ->addOption('policy1', null, InputOption::VALUE_REQUIRED, 'The policy of seat 0', $default)
            ->addOption('policy2', null, InputOption::VALUE_REQUIRED, 'The policy of seat 1', $default)
            ->addOption('turns', null, InputOption::VALUE_REQUIRED, 'Stop after this many turns', $turns)
            ->addOption('answers', null, InputOption::VALUE_REQUIRED, 'Stop after this many answers', $answers)
            ->addOption('runs', null, InputOption::VALUE_REQUIRED, 'Games to play, on consecutive seeds', '1')
            ->addOption('output', null, InputOption::VALUE_REQUIRED, 'The trace file (one game only)')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Play, write nothing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $cards = new TrackedCorpus();
        try {
            $request = DraftRequest::from($input, new DeckLists());
            $origins = $request->origins($cards);
        } catch (\InvalidArgumentException|\DomainException $exception) {
            $io->error($exception->getMessage());

            return Command::INVALID;
        }
        $draft = DraftGame::create($cards, new ArtefactFiles());
        $rows = [];
        $defects = 0;
        $started = hrtime(true);
        foreach ($origins as $seed => $origin) {
            $time = hrtime(true);
            $trace = $request->trace($seed, $draft->play($origin, $request->policies(), $request->limits));
            $ms = (hrtime(true) - $time) / 1e6;
            $defects += EndKind::Defect === $trace->result->end->kind ? 1 : 0;
            $rows[] = DraftReport::row($trace, $ms);
            $io->writeln(sprintf(
                'Graine %d : %s — %s',
                $seed,
                $trace->result->end->describe(),
                $this->write($request, $trace) ?? 'rien écrit (--dry-run)',
            ));
        }
        DraftReport::render($io, $request, $rows, (hrtime(true) - $started) / 1e9);

        return 0 === $defects ? Command::SUCCESS : Command::FAILURE;
    }

    /** The trace written, its path relative to the project; null in a dry run. */
    private function write(DraftRequest $request, DraftTrace $trace): ?string
    {
        if ($request->dryRun) {
            return null;
        }
        $relative = $request->output ?? ltrim(self::TRACES, '/') . '/' . $trace->fileName();
        $path = str_starts_with($relative, '/') ? $relative : $this->projectDir . '/' . $relative;
        if (!is_dir(dirname($path)) && !mkdir(dirname($path), 0o775, true) && !is_dir(dirname($path))) {
            throw new \RuntimeException('Cannot create ' . dirname($path));
        }
        file_put_contents($path, $trace->json());

        return $relative;
    }
}
