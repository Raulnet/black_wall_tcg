<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Ast\Coverage\CyberpunkAstCoverage;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstRun;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `php bin/console cyberpunk:ast:report-unparsed` — **every `unparsed` node of the compiled corpus, word for word**
 * (cyberpunk E2/2.1), with its card and what keeps it unread, when the dictionaries say: the recorded question, or the
 * terms it prints that the rulebook does not define yet (`[BREACH]`, ADR 0805).
 *
 * ```bash
 * php bin/console cyberpunk:ast:report-unparsed --set=welcometonightcityretail
 * php bin/console cyberpunk:ast:report-unparsed --format=markdown
 * make cyberpunk-ast-report
 * ```
 *
 * It compiles the tracked corpus in memory — no artifact read, none written — and exits zero whatever it finds:
 * a report, not a guard (`cyberpunk:ast:report-gaps --fail-on-find` is one).
 */
#[AsCommand(
    name: 'cyberpunk:ast:report-unparsed',
    description: 'Lists every unparsed node of the Cyberpunk CardAst, by Set',
)]
final class CyberpunkAstReportUnparsedCommand extends Command
{
    public function __construct(
        private readonly CyberpunkAstRun $run,
        private readonly CyberpunkAstCoverage $coverage = new CyberpunkAstCoverage(),
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('set', null, InputOption::VALUE_REQUIRED, 'Only the cards printed in this Set (its code)')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'text, markdown or json', 'text');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $format = (string) $input->getOption('format');
        if (!\in_array($format, ['text', 'markdown', 'json'], true)) {
            $output->writeln('<error>--format : text, markdown, json</error>');

            return Command::INVALID;
        }
        $set = \is_string($input->getOption('set')) ? $input->getOption('set') : null;
        $rows = [];
        foreach ($this->run->compile($set) as ['card' => $card, 'artifact' => $artifact]) {
            foreach (CyberpunkAstCoverage::unparsed($artifact) as $node) {
                $rows[] = [
                    'card' => $card->number.' '.$card->name, 'slug' => $card->slug,
                    'text' => (string) $node['text'], 'question' => $node['question'] ?? null,
                    'undefined' => $this->coverage->undefinedIn([$node['text']]),
                ];
            }
        }
        if ($format === 'json') {
            $output->write(CyberpunkAstRun::encode(['set' => $set, 'unparsed' => $rows]));

            return Command::SUCCESS;
        }
        $output->writeln(\sprintf('%d nœud(s) unparsed%s', \count($rows), $set === null ? '' : ' — Set '.$set));
        foreach ($rows as $row) {
            $question = ($row['question'] === null ? '' : ' ['.$row['question'].']')
                .($row['undefined'] === [] ? '' : ' [non défini : '.implode(', ', $row['undefined']).']');
            $output->writeln($format === 'markdown'
                ? \sprintf('| %s | %s%s |', $row['card'], str_replace('|', '\|', $row['text']), $question)
                : \sprintf('%s — %s%s', $row['card'], $row['text'], $question));
        }

        return Command::SUCCESS;
    }
}
