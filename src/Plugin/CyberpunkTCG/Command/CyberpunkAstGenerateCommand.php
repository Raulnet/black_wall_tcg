<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstRun;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:ast:generate` — **one CardAst artifact per card of the tracked corpus** (cyberpunk
 * E2/2.1), validated against `Resources/Schema/CardAst.schema.json`, written under the gitignored
 * `Resources/Knowledge/CardAst/{slug}.json`.
 *
 * ```bash
 * php bin/console cyberpunk:ast:generate
 * php bin/console cyberpunk:ast:generate --set=welcometonightcityretail --dry-run
 * php bin/console cyberpunk:ast:generate --card=the-heist
 * make cyberpunk-ast-generate
 * ```
 *
 * A full run (no `--set`, no `--card`) removes the artifact of a card that left the corpus. An artifact the schema
 * refuses is not written, and the command exits non-zero. No database, no network: the corpus and the dictionaries
 * are tracked files, and the same corpus gives the same bytes.
 */
#[AsCommand(
    name: 'cyberpunk:ast:generate',
    description: 'Compiles the English text of every Cyberpunk TCG card into a CardAst artifact',
)]
final class CyberpunkAstGenerateCommand extends Command
{
    public function __construct(private readonly string $projectDir, private readonly CyberpunkAstRun $run)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('set', null, InputOption::VALUE_REQUIRED, 'Only the cards printed in this Set (its code)')
            ->addOption('card', null, InputOption::VALUE_REQUIRED, 'Only this card (its slug)')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Compile and validate, write nothing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $set = \is_string($input->getOption('set')) ? $input->getOption('set') : null;
        $card = \is_string($input->getOption('card')) ? $input->getOption('card') : null;
        $dryRun = (bool) $input->getOption('dry-run');
        $directory = $this->projectDir.'/'.CyberpunkAstRun::ARTIFACTS;
        $compiled = $this->run->compile($set, $card);
        $refused = 0;
        $written = [];
        foreach ($compiled as ['card' => $read, 'artifact' => $artifact, 'errors' => $errors]) {
            if ($errors !== []) {
                ++$refused;
                $io->error($read->slug."\n".implode("\n", \array_slice($errors, 0, 10)));
                continue;
            }
            $written[] = $read->slug.'.json';
            if (!$dryRun) {
                is_dir($directory) || mkdir($directory, 0o775, true);
                file_put_contents($directory.'/'.$read->slug.'.json', CyberpunkAstRun::encode($artifact));
            }
        }
        $removed = $dryRun || $set !== null || $card !== null ? 0 : $this->prune($directory, $written);
        $io->writeln(\sprintf(
            '%d carte(s) compilée(s), %d refusée(s) par le schéma, %d artefact(s) %s, %d retiré(s).',
            \count($compiled),
            $refused,
            \count($written),
            $dryRun ? 'validé(s) sans écriture' : 'écrit(s)',
            $removed,
        ));

        return $refused === 0 ? Command::SUCCESS : Command::FAILURE;
    }

    /** @param list<string> $kept */
    private function prune(string $directory, array $kept): int
    {
        $removed = 0;
        foreach (glob($directory.'/*.json') ?: [] as $path) {
            if (!\in_array(basename($path), $kept, true)) {
                unlink($path);
                ++$removed;
            }
        }

        return $removed;
    }
}
