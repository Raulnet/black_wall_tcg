<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Plugin\CyberpunkTCG\Native\NativeEngineUnavailable;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityGame;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityGames;
use App\Plugin\CyberpunkTCG\Native\Seeds\SeedsCheck;
use App\Plugin\CyberpunkTCG\Native\Seeds\SeedsReport;
use App\Plugin\CyberpunkTCG\Native\Seeds\SeedsTally;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * `php bin/console cyberpunk:rust:seeds` — the seeds more (cyberpunk E12/3.1, ADR 0898): 1 620 games played whole by
 * the PHP engine and by the Rust service, compared to the byte
 * ([the seeds](../Native/Parity/ParityGames.php#les-graines-en-plus),
 * [what is compared](../Native/Seeds/SeedsCheck.php#ce-qui-est-compare)). No database.
 *
 * ```bash
 * php bin/console cyberpunk:rust:seeds                       # the whole lot, nothing written
 * php bin/console cyberpunk:rust:seeds --write               # and the tracked result, document/engine/seeds.md
 * php bin/console cyberpunk:rust:seeds --lot=lists           # every pair of the 29 lists, the community's included
 * php bin/console cyberpunk:rust:seeds --behaviour=random --pair=gig_control_ggy,yyr --seed=89
 * ```
 *
 * `--lot` chooses the games (cyberpunk E12/5.2): `more`, the 1 620 — the only ones `--write` publishes —, `measured`, the
 * 81 of reference, or [`lists`](../Native/Parity/ParityGames.php#toutes-les-listes). `--reach=FILE` writes what the lot
 * exercised as JSON, to add several lots up ([what is read](../Native/Seeds/SeedsReach.php#ce-qui-est-lu)).
 *
 * **Exits non-zero** on any finding — a gap, a state not served, a game one engine does not end —, each printed as it
 * is met with its pair, its seed, its behaviour, the first step that differs and the command that replays it; the lot
 * goes on to its end. Non-zero too, nothing written, when the service does not answer.
 */
#[AsCommand(
    name: 'cyberpunk:rust:seeds',
    description: 'Plays 1 620 more Cyberpunk games on PHP and on the Rust engine and compares them to the byte',
)]
final class CyberpunkRustSeedsCommand extends Command
{
    /** Which games each lot plays, as its report says it; `null`: the tracked lot, whose report says it itself. */
    private const array LOTS = [
        'more' => null,
        'measured' => 'celles des 81 parties de référence, de 0 à 80, `baseline` seul.',
        'lists' => 'à la paire `(i, j)` des 29 listes, les neuf de référence puis celles de la communauté, '
            . '`891 + 841·k + 29·i + j`, `k` de 0 à 2.',
    ];

    public function __construct(private readonly string $projectDir, private readonly HttpClientInterface $httpClient)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('lot', null, InputOption::VALUE_REQUIRED, implode(', ', array_keys(self::LOTS)), 'more')
            ->addOption('reach', null, InputOption::VALUE_REQUIRED, 'Write what the lot exercised to this JSON file')
            ->addOption('behaviour', null, InputOption::VALUE_REQUIRED, 'Only the games of baseline, or of random')
            ->addOption('pair', null, InputOption::VALUE_REQUIRED, 'Only this ordered pair: ola_rrg,gig_control_ggy')
            ->addOption('seed', null, InputOption::VALUE_REQUIRED, 'Only the game of this seed')
            ->addOption('write', null, InputOption::VALUE_NONE, 'Rewrite the tracked result (the whole lot only)')
            ->addOption('engine', null, InputOption::VALUE_REQUIRED, 'The service', NativeEngineClient::DEFAULT_URL);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $lot = (string) $input->getOption('lot');
        if (!\array_key_exists($lot, self::LOTS)) {
            $io->error(sprintf('--lot : %s.', implode(', ', array_keys(self::LOTS))));

            return Command::INVALID;
        }
        $partial = 'more' !== $lot || [] !== array_filter(
            ['behaviour', 'pair', 'seed'],
            static fn (string $option): bool => null !== $input->getOption($option),
        );
        if ($partial && $input->getOption('write')) {
            $io->error('--write publie le lot `more` entier : ni --lot, ni --behaviour, ni --pair, ni --seed.');

            return Command::INVALID;
        }
        $started = hrtime(true);
        try {
            $tallies = $this->play($io, $input);
        } catch (NativeEngineUnavailable $unavailable) {
            $io->error($unavailable->getMessage());

            return Command::FAILURE;
        }
        $games = array_sum(array_map(static fn (SeedsTally $tally): int => $tally->games, $tallies));
        if (0 === $games) {
            $io->error('Aucune partie du lot ne répond à ce choix de paire, de graine et de comportement.');

            return Command::INVALID;
        }
        $report = new SeedsReport($tallies, $this->corpus(), self::LOTS[$lot]);
        $output->write($report->markdown(), false, OutputInterface::OUTPUT_RAW);
        if (null !== $input->getOption('reach')) {
            $reach = array_map(static fn (SeedsTally $tally): array => $tally->toArray(), $tallies);
            $json = json_encode($reach, \JSON_THROW_ON_ERROR | \JSON_PRETTY_PRINT);
            file_put_contents((string) $input->getOption('reach'), $json . "\n");
        }
        if ($input->getOption('write')) {
            file_put_contents($this->projectDir . '/' . SeedsReport::PATH, $report->markdown());
            $io->writeln('Écrit : ' . SeedsReport::PATH);
        }

        return $this->verdict($io, $tallies, $games, (hrtime(true) - $started) / 1e9);
    }

    /**
     * @return list<SeedsTally> one per behaviour asked, `baseline` first
     *
     * @throws NativeEngineUnavailable
     */
    private function play(SymfonyStyle $io, InputInterface $input): array
    {
        $client = new NativeEngineClient($this->httpClient, (string) $input->getOption('engine'));
        $check = new SeedsCheck($client, $client->health());
        $games = new ParityGames($this->projectDir);
        $tallies = [];
        foreach (CpuBehaviour::cases() as $behaviour) {
            if (!\in_array($input->getOption('behaviour'), [null, $behaviour->value], true)) {
                continue;
            }
            $tallies[] = $tally = new SeedsTally($behaviour->value);
            foreach (self::games($games, (string) $input->getOption('lot'), $behaviour) as $game) {
                if (!self::asked($game, $input->getOption('pair'), $input->getOption('seed'))) {
                    continue;
                }
                [$played, $finding] = $check->compare($game);
                $tally->add($played, $finding);
                if (null !== $finding) {
                    $io->error($finding->text());
                }
                if (0 === $tally->games % 81) {
                    $io->writeln(sprintf(
                        '%s : %d parties, %d identiques',
                        $tally->behaviour,
                        $tally->games,
                        $tally->identical,
                    ));
                }
            }
        }

        return $tallies;
    }

    /** @return iterable<ParityGame> */
    private static function games(ParityGames $games, string $lot, CpuBehaviour $behaviour): iterable
    {
        return match ($lot) {
            'lists' => $games->lists($behaviour),
            'measured' => CpuBehaviour::Baseline === $behaviour ? $games->measured() : [],
            default => $games->more($behaviour),
        };
    }

    private static function asked(ParityGame $game, ?string $pair, ?string $seed): bool
    {
        return (null === $pair || $pair === implode(',', array_column($game->play['decks'] ?? [], 'name')))
            && (null === $seed || $seed === (string) $game->origin->seed);
    }

    /** @param list<SeedsTally> $tallies */
    private function verdict(SymfonyStyle $io, array $tallies, int $games, float $seconds): int
    {
        $identical = array_sum(array_map(static fn (SeedsTally $tally): int => $tally->identical, $tallies));
        $text = sprintf('%d parties identiques à l\'octet sur %d, en %.0f s.', $identical, $games, $seconds);
        if ($identical !== $games) {
            $io->error($text);

            return Command::FAILURE;
        }
        $io->success($text);

        return Command::SUCCESS;
    }

    /** How many cards the tracked corpus holds. */
    private function corpus(): int
    {
        $file = $this->projectDir . '/src/Plugin/CyberpunkTCG/' . SetupCampaign::CORPUS;
        $corpus = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);

        return \count((array) ($corpus['cards'] ?? []));
    }
}
