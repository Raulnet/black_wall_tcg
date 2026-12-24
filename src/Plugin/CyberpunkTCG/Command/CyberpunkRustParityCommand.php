<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Plugin\CyberpunkTCG\Native\NativeEngineUnavailable;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityGames;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityHarness;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityJudge;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityRegister;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * `php bin/console cyberpunk:rust:parity` — the harness of parity of the Rust engine and its tracked register
 * (cyberpunk E11/1.6): every measured game, ten games of `random`, every fixture game and every declared game of the harness
 * ({@see \App\Plugin\CyberpunkTCG\Native\Parity\ParityDeclarations}) replayed on the PHP engine, each imposed
 * step, each offer, each answer and each whole game sent to the Rust service and compared to the byte; the register
 * `resources/engine-parity/cyberpunk_tcg.json` written, line by line ({@see ParityRegister}).
 *
 * ```bash
 * php bin/console cyberpunk:rust:parity                  # rewrites the register
 * php bin/console cyberpunk:rust:parity --check          # the guard: writes nothing, fails on any difference
 * php bin/console cyberpunk:rust:parity --only=cyberpunk-setup   # some games, the register never written
 * php bin/console cyberpunk:rust:parity --engine=http://engine:8080
 * ```
 *
 * **Exits non-zero** on a gap (the first of each game printed: game, rank, route, lines, JSON path, both values — and
 * the register still written by a full run, the gaps in it), on a register that is not the tracked one (`--check`),
 * and when the service does not answer or answers out of contract — then nothing is written, never a register at zero.
 */
#[AsCommand(
    name: 'cyberpunk:rust:parity',
    description: 'Replays the Cyberpunk games on PHP and compares each step and answer of the Rust engine to the byte',
)]
final class CyberpunkRustParityCommand extends Command
{
    public function __construct(private readonly string $projectDir, private readonly HttpClientInterface $httpClient)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('check', null, InputOption::VALUE_NONE, 'Write nothing; fail when the tracked register differs')
            ->addOption('only', null, InputOption::VALUE_REQUIRED, 'Only the games whose name contains this; no write')
            ->addOption('engine', null, InputOption::VALUE_REQUIRED, 'The service', NativeEngineClient::DEFAULT_URL);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $client = new NativeEngineClient($this->httpClient, (string) $input->getOption('engine'));
        $only = $input->getOption('only');
        $started = hrtime(true);
        try {
            $prefix = $client->health();
            $register = new ParityRegister(...self::versions($prefix));
            $harness = new ParityHarness(new ParityJudge($client, $prefix, $register), $register);
            $games = new ParityGames($this->projectDir);
            foreach ([$games->measured(), $games->random(), $games->fixtures(), $games->declarations()] as $group) {
                foreach ($group as $game) {
                    if (null === $only || str_contains($game->name, (string) $only)) {
                        $harness->play($game);
                    }
                }
            }
        } catch (NativeEngineUnavailable $unavailable) {
            $io->error($unavailable->getMessage());

            return Command::FAILURE;
        }
        $this->summary($io, $register, $client->url(), (hrtime(true) - $started) / 1e9);
        if (null !== $only) {
            $io->note('Un passage partiel (--only) n\'écrit ni ne vérifie le registre.');

            return [] === $register->gaps() ? Command::SUCCESS : Command::FAILURE;
        }
        $written = $input->getOption('check') ? $this->check($io, $register) : $this->write($io, $register);

        return $written && [] === $register->gaps() ? Command::SUCCESS : Command::FAILURE;
    }

    private function summary(SymfonyStyle $io, ParityRegister $register, string $url, float $seconds): void
    {
        $document = $register->toArray();
        $io->writeln(sprintf(
            '%d parties mesurées, %d parties de `random`, %d parties de fixture, %d parties déclarées, contre %s (contrat %s, contenu %s), '
                . 'en %.1f s',
            $document['games']['measured'],
            $document['games']['random'],
            $document['games']['fixtures'],
            $document['games']['declared'],
            $url,
            $document['contract'],
            $document['content'],
            $seconds,
        ));
        $rows = [];
        foreach ($register->requests() as $route => $counts) {
            $rows[] = [$route, $counts['occurrences'], $counts['compared'], $counts['notMigrated'], $counts['gaps']];
        }
        $io->table(['route', 'envoyées', 'comparées', 'non migrées', 'écarts'], $rows);
        $io->writeln(sprintf(
            'Lignes : %d migrées, %d partielles, %d non migrées.',
            ...array_values($document['states']),
        ));
        foreach ($register->gaps() as $gap) {
            $io->error(sprintf(
                "%s, rang %d, %s (%s) — HTTP %d\nchemin %s\nPHP  : %s\nRust : %s",
                $gap['game'],
                $gap['rank'],
                $gap['route'],
                implode(', ', $gap['lines']),
                $gap['status'],
                $gap['path'],
                $gap['php'],
                $gap['rust'],
            ));
        }
    }

    private function check(SymfonyStyle $io, ParityRegister $register): bool
    {
        $file = $this->projectDir . '/' . ParityRegister::PATH;
        if (!is_file($file) || file_get_contents($file) !== self::encode($register)) {
            $io->error(ParityRegister::PATH . " n'est pas le registre que le service rend.\nRéécrivez-le par "
                . '`make cyberpunk-rust-parity` et commitez le diff avec le changement qui l\'a déplacé.');

            return false;
        }
        $io->success('Le registre suivi est celui que le service rend.');

        return true;
    }

    private function write(SymfonyStyle $io, ParityRegister $register): bool
    {
        $file = $this->projectDir . '/' . ParityRegister::PATH;
        is_dir(\dirname($file)) || mkdir(\dirname($file), 0o775, true);
        file_put_contents($file, self::encode($register));
        $io->writeln('Écrit : ' . ParityRegister::PATH);

        return true;
    }

    private static function encode(ParityRegister $register): string
    {
        return json_encode(
            $register->toArray(),
            \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR,
        ) . "\n";
    }

    /** @return array{0: string, 1: string} the contract and the content the service serves, read from its prefix */
    private static function versions(string $prefix): array
    {
        preg_match('/"contract":"([^"]+)","content":"([^"]+)"/', $prefix, $match);

        return [$match[1] ?? '', $match[2] ?? ''];
    }
}
