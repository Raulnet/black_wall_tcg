<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstRun;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Service\Native\NativeCards;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:cards:native` — **the cards the Rust engine reads** (cyberpunk E11/1.4): the tracked
 * export `native/cyberpunk/data/cards.json` and the tracked vector `native/cyberpunk/tests/cards-vector.json`
 * ({@see NativeCards}). The verdict of each line is the Rust engine's to compute from that export, since E12/3.6:
 * `make cyberpunk-rust-coverage`, to run after an export that changed.
 *
 * ```bash
 * php bin/console cyberpunk:cards:native            # rewrites both files
 * php bin/console cyberpunk:cards:native --check    # the guard: writes nothing, fails when either differs
 * make cyberpunk-cards-native
 * make cyberpunk-cards-native-check                 # this guard, then the Rust reading compared to the vector
 * ```
 *
 * The CardAst is compiled in memory from the tracked corpus — no database, no network, no artifact on disk —, so a
 * change of the compiler, of its vocabularies or of the CardAst schema reddens the guard until the export is rewritten;
 * the rewritten export then reddens the Rust test until the Rust reads it.
 */
#[AsCommand(
    name: 'cyberpunk:cards:native',
    description: 'Writes (or checks) the tracked Cyberpunk cards the Rust engine reads, and what PHP reads of them',
)]
final class CyberpunkCardsNativeCommand extends Command
{
    public function __construct(private readonly string $projectDir, private readonly CyberpunkAstRun $run)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('check', null, InputOption::VALUE_NONE, 'Write nothing; fail when a tracked file differs');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $written = NativeCards::write(
            self::json($this->projectDir . '/' . CyberpunkGame::CORPUS_PATH),
            $this->run->compile(),
            self::json($this->projectDir . '/' . CyberpunkAstRun::SCHEMA),
        );
        $files = [
            NativeCards::EXPORT => $written['export'],
            NativeCards::VECTOR => $written['vector'],
        ];
        if ($input->getOption('check')) {
            $stale = array_keys(array_filter(
                $files,
                fn (string $content, string $path): bool => !is_file($this->projectDir . '/' . $path)
                    || file_get_contents($this->projectDir . '/' . $path) !== $content,
                \ARRAY_FILTER_USE_BOTH,
            ));
            if ([] !== $stale) {
                $io->error("The compilation of now differs from the tracked file:\n" . implode("\n", $stale)
                    . "\nRewrite by `make cyberpunk-cards-native`, then `make cyberpunk-rust-coverage`,"
                    . ' then replay `make cyberpunk-rust-test`.');

                return Command::FAILURE;
            }
            $io->success(sprintf('The tracked export is the compilation of now: %d cards.', $written['cards']));

            return Command::SUCCESS;
        }
        foreach ($files as $path => $content) {
            $file = $this->projectDir . '/' . $path;
            is_dir(\dirname($file)) || mkdir(\dirname($file), 0o775, true);
            file_put_contents($file, $content);
            $io->writeln(sprintf('Écrit : %s', $path));
        }
        $io->writeln(sprintf('%d cartes, %d lignes.', $written['cards'], $written['census']['lines'] ?? 0));

        return Command::SUCCESS;
    }

    /** @return array<mixed> */
    private static function json(string $path): array
    {
        $document = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);

        return \is_array($document) ? $document : [];
    }
}
