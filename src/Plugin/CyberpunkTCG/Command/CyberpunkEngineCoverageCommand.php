<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstRun;
use App\Plugin\CyberpunkTCG\Game\Ability\ArtifactAbilities;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCapabilities;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCoverage;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:engine:coverage` — **the register of the engine**, card by card and line by line, and its
 * total per Set (cyberpunk E8/1.6): `resources/engine-coverage/cyberpunk_tcg.json`.
 *
 * ```bash
 * php bin/console cyberpunk:engine:coverage                  # rewrites the register, prints its total per Set
 * php bin/console cyberpunk:engine:coverage --check          # the guard: writes nothing, fails on any difference
 * php bin/console cyberpunk:engine:coverage --set=welcometonightcityretail --format=markdown
 * make cyberpunk-engine-coverage
 * make cyberpunk-engine-coverage-check
 * ```
 *
 * No database, no network. The corpus is compiled in memory, as `cyberpunk:ast:coverage` does — the guard sees the
 * grammar of now, never artifacts left on disk —, and read by the engine's own reader (`Game\Ability\ArtifactReader`);
 * what the engine executes is what its code declares (`Game\Coverage\EngineCapabilities`). `--set` and `--format`
 * narrow what is printed, never what is written.
 */
#[AsCommand(
    name: 'cyberpunk:engine:coverage',
    description: 'Writes (or checks) the tracked register of the Cyberpunk engine, per card and per Set',
)]
final class CyberpunkEngineCoverageCommand extends Command
{
    public function __construct(private readonly string $projectDir, private readonly CyberpunkAstRun $run)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('check', null, InputOption::VALUE_NONE, 'Write nothing; fail when the tracked register differs')
            ->addOption('set', null, InputOption::VALUE_REQUIRED, 'Print one Set only (its code)')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'table, json or markdown', 'table');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $format = (string) $input->getOption('format');
        if (!\in_array($format, ['table', 'json', 'markdown'], true)) {
            $io->error('--format : table, json, markdown');

            return Command::INVALID;
        }
        $register = $this->register();
        $set = $input->getOption('set');
        $sets = (array) $register['sets'];
        if (\is_string($set) && !isset($sets[$set])) {
            $io->error(sprintf('No Set %s in the register: %s', $set, implode(', ', array_keys($sets))));

            return Command::INVALID;
        }
        $this->print($io, $format, self::narrow($register, \is_string($set) ? $set : null));

        return $input->getOption('check') ? $this->check($io, $register) : $this->write($io, $register);
    }

    /** @return array<string, mixed> the register: its `total`, its `sets`, its `cards` */
    private function register(): array
    {
        $artifacts = [];
        foreach ($this->run->compile() as ['card' => $card, 'artifact' => $artifact, 'errors' => $errors]) {
            if ([] !== $errors) {
                throw new \RuntimeException(sprintf('The CardAst of %s fails its schema: %s', $card->slug, $errors[0]));
            }
            $artifacts[$card->slug] = $artifact;
        }
        $coverage = new EngineCoverage(EngineCapabilities::declared());

        return $coverage->register((new ArtifactAbilities($artifacts))->all());
    }

    /** @param array<string, mixed> $register */
    private function check(SymfonyStyle $io, array $register): int
    {
        $file = $this->projectDir . '/' . EngineCoverage::PATH;
        if (is_file($file)) {
            $tracked = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
            EngineCoverage::verify(\is_array($tracked) ? $tracked : []);
        }
        if (!is_file($file) || file_get_contents($file) !== CyberpunkAstRun::encode($register)) {
            $io->error(EngineCoverage::PATH . " is not the register the code gives.\nRewrite it by "
                . '`make cyberpunk-engine-coverage` and commit the diff with the change that moved it.');

            return Command::FAILURE;
        }
        $io->success('The tracked register is the one the code gives.');

        return Command::SUCCESS;
    }

    /** @param array<string, mixed> $register */
    private function write(SymfonyStyle $io, array $register): int
    {
        $file = $this->projectDir . '/' . EngineCoverage::PATH;
        is_dir(\dirname($file)) || mkdir(\dirname($file), 0o775, true);
        file_put_contents($file, CyberpunkAstRun::encode($register));
        $io->writeln('Écrit : ' . EngineCoverage::PATH);

        return Command::SUCCESS;
    }

    /**
     * @param array<string, mixed> $register
     *
     * @return array<string, mixed>
     */
    private static function narrow(array $register, ?string $set): array
    {
        if (null === $set) {
            return $register;
        }
        $counts = ((array) $register['sets'])[$set];
        $register['sets'] = [$set => $counts];
        $register['total'] = $counts;
        $register['cards'] = array_values(array_filter(
            (array) $register['cards'],
            static fn (mixed $card): bool => \in_array($set, (array) ((array) $card)['sets'], true),
        ));

        return $register;
    }

    /** @param array<string, mixed> $register */
    private function print(SymfonyStyle $output, string $format, array $register): void
    {
        if ('json' === $format) {
            $output->write(CyberpunkAstRun::encode($register));

            return;
        }
        $rows = [];
        foreach (['total' => $register['total'], ...(array) $register['sets']] as $set => $counts) {
            $counts = (array) $counts;
            $rows[] = [
                $set, $counts['cards'], $counts['cardsExecuted'], $counts['lines'], $counts['executed'],
                $counts['skipped'], $counts['notAbility'],
            ];
        }
        $headers = ['Set', 'cards', 'cards executed', 'ability lines', 'executed', 'skipped', 'not ability'];
        if ('table' === $format) {
            $output->table($headers, $rows);

            return;
        }
        $output->writeln('| ' . implode(' | ', $headers) . ' |');
        $output->writeln('|' . str_repeat('---|', \count($headers)));
        foreach ($rows as $row) {
            $output->writeln('| ' . implode(' | ', array_map('strval', $row)) . ' |');
        }
    }
}
