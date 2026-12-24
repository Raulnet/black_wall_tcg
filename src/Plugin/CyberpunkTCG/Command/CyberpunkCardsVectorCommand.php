<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstRun;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Service\Native\NativeCardsVector;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:cards:vector` — **what the PHP engine reads of the cards the Rust engine reads**
 * (cyberpunk E11/1.4): the tracked vector `native/cyberpunk/tests/cards-vector.json` ({@see NativeCardsVector}), the
 * expected answer of the Rust reading. Apart from `cyberpunk:cards:native` since E12/3.5: this command imports the PHP
 * engine and leaves with it.
 *
 * ```bash
 * php bin/console cyberpunk:cards:vector            # rewrites the vector
 * php bin/console cyberpunk:cards:vector --check    # the guard: writes nothing, fails when it differs
 * make cyberpunk-cards-vector
 * make cyberpunk-cards-vector-check                 # this guard, then the Rust reading compared to the vector
 * ```
 *
 * No database, no network: the cards are compiled in memory from the tracked corpus.
 */
#[AsCommand(
    name: 'cyberpunk:cards:vector',
    description: 'Writes (or checks) the tracked vector of what the PHP engine reads of the Cyberpunk cards',
)]
final class CyberpunkCardsVectorCommand extends Command
{
    public function __construct(private readonly string $projectDir, private readonly CyberpunkAstRun $run)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('check', null, InputOption::VALUE_NONE, 'Write nothing; fail when the tracked file differs');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $corpus = self::json($this->projectDir . '/' . CyberpunkGame::CORPUS_PATH);
        $content = NativeCardsVector::vector($corpus, $this->run->compile());
        $file = $this->projectDir . '/' . NativeCardsVector::VECTOR;
        if ($input->getOption('check')) {
            if (!is_file($file) || file_get_contents($file) !== $content) {
                $io->error(NativeCardsVector::VECTOR . " is not what the PHP engine reads.\nRewrite it by "
                    . '`make cyberpunk-cards-vector`, then replay `make cyberpunk-rust-test`.');

                return Command::FAILURE;
            }
            $io->success('The tracked vector is what the PHP engine reads.');

            return Command::SUCCESS;
        }
        is_dir(\dirname($file)) || mkdir(\dirname($file), 0o775, true);
        file_put_contents($file, $content);
        $io->writeln('Écrit : ' . NativeCardsVector::VECTOR);

        return Command::SUCCESS;
    }

    /** @return array<mixed> */
    private static function json(string $path): array
    {
        $document = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);

        return \is_array($document) ? $document : [];
    }
}
