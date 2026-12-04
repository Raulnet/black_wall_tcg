<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstRun;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `php bin/console cyberpunk:ast:report-gaps` — **the lines the compiler does not read entirely, counted per Set and
 * per genre** (cyberpunk E2/2.1), and each listed word for word with its card.
 *
 * ```bash
 * php bin/console cyberpunk:ast:report-gaps --set=welcometonightcityretail
 * php bin/console cyberpunk:ast:report-gaps --fail-on-find
 * make cyberpunk-ast-report
 * ```
 *
 * It compiles the tracked corpus in memory. Without `--fail-on-find` it exits zero whatever it finds ; with it, it
 * exits non-zero as soon as one line is not read — a line kept unread by a recorded question included, since such a
 * line IS a gap until a decision closes it.
 */
#[AsCommand(
    name: 'cyberpunk:ast:report-gaps',
    description: 'Counts the Cyberpunk CardAst lines not entirely read, by Set and genre',
)]
final class CyberpunkAstReportGapsCommand extends Command
{
    public function __construct(private readonly CyberpunkAstRun $run)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('set', null, InputOption::VALUE_REQUIRED, 'Only the cards printed in this Set (its code)')
            ->addOption('fail-on-find', null, InputOption::VALUE_NONE, 'Exit non-zero when a line is not read');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $set = \is_string($input->getOption('set')) ? $input->getOption('set') : null;
        $bySet = [];
        $gaps = [];
        foreach ($this->run->compile($set) as ['card' => $card, 'artifact' => $artifact]) {
            foreach ($artifact['lines'] as $line) {
                if ($line['status'] !== 'unparsed') {
                    continue;
                }
                $gaps[] = \sprintf('%s %s [%s] — %s', $card->number, $card->name, $line['genre'], $line['text']);
                foreach ($set === null ? $card->sets : [$set] as $code) {
                    $bySet[$code][$line['genre']] = ($bySet[$code][$line['genre']] ?? 0) + 1;
                }
            }
        }
        ksort($bySet);
        $scope = $set === null ? '' : ' — Set '.$set;
        $output->writeln(\sprintf('%d ligne(s) non lue(s) entièrement%s', \count($gaps), $scope));
        foreach ($bySet as $code => $genres) {
            ksort($genres);
            $counts = array_map(
                static fn (string $genre, int $n): string => $genre.' '.$n,
                array_keys($genres),
                $genres,
            );
            $output->writeln(\sprintf('  %s : %s', $code, implode(', ', $counts)));
        }
        foreach ($gaps as $gap) {
            $output->writeln($gap);
        }

        return $gaps !== [] && $input->getOption('fail-on-find') ? Command::FAILURE : Command::SUCCESS;
    }
}
