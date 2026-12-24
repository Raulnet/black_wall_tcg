<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstRun;
use App\Plugin\CyberpunkTCG\Ast\NativeCards;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:cards:native` — **the cards the Rust engine reads** (cyberpunk E11/1.4): the tracked
 * export `native/cyberpunk/data/cards.json` ({@see NativeCards}), written by the compiler and the printed corpus
 * without the PHP engine (E12/3.5).
 *
 * ```bash
 * php bin/console cyberpunk:cards:native            # rewrites the export
 * php bin/console cyberpunk:cards:native --check    # the guard: writes nothing, fails when it differs
 * make cyberpunk-cards-native
 * make cyberpunk-cards-native-check                 # this guard, then the Rust engine loads the export
 * ```
 *
 * The CardAst is compiled in memory from the tracked corpus — no database, no network, no artifact on disk —, so a
 * change of the compiler, of its vocabularies or of the CardAst schema reddens the guard until the export is rewritten.
 * After an export that changed: `make cyberpunk-rust-coverage`, then `make cyberpunk-engine-coverage` — the Rust engine
 * computes both from it —, and `make cyberpunk-cards-vector` as long as the PHP engine exists.
 */
#[AsCommand(
    name: 'cyberpunk:cards:native',
    description: 'Writes (or checks) the tracked Cyberpunk cards the Rust engine reads',
)]
final class CyberpunkCardsNativeCommand extends Command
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
        $compiled = $this->run->compile();
        $content = NativeCards::export(
            self::json($this->projectDir . '/' . CyberpunkGame::CORPUS_PATH),
            $compiled,
            self::json($this->projectDir . '/' . CyberpunkAstRun::SCHEMA),
        );
        $file = $this->projectDir . '/' . NativeCards::EXPORT;
        if ($input->getOption('check')) {
            if (!is_file($file) || file_get_contents($file) !== $content) {
                $io->error(NativeCards::EXPORT . " is not the compilation of now.\nRewrite it by `make cyberpunk-cards-native`,"
                    . ' then `make cyberpunk-rust-coverage`, `make cyberpunk-engine-coverage` and '
                    . '`make cyberpunk-cards-vector`, and replay `make cyberpunk-rust-test`.');

                return Command::FAILURE;
            }
            $io->success(sprintf('The tracked export is the compilation of now: %d cards.', \count($compiled)));

            return Command::SUCCESS;
        }
        is_dir(\dirname($file)) || mkdir(\dirname($file), 0o775, true);
        file_put_contents($file, $content);
        $io->writeln(sprintf('Écrit : %s (%d cartes)', NativeCards::EXPORT, \count($compiled)));

        return Command::SUCCESS;
    }

    /** @return array<mixed> */
    private static function json(string $path): array
    {
        $document = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);

        return \is_array($document) ? $document : [];
    }
}
