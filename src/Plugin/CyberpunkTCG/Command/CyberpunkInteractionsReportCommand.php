<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkDeckInteractions;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionIndex;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Report\CyberpunkCorpusPopulations;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Report\CyberpunkGraphReport;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Report\CyberpunkInteractionReport;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:interactions:report` — the interaction keys counted on the tracked corpus and the
 * tracked deck lists (cyberpunk E5/2.9), to be confronted with the survey 0.2 (`#mesures-formes`).
 *
 * ```bash
 * php bin/console cyberpunk:interactions:report                    # per key: corpus cards, then copies per deck
 * php bin/console cyberpunk:interactions:report --format=markdown  # the same, as the task's tables
 * php bin/console cyberpunk:interactions:report --format=json
 * php bin/console cyberpunk:interactions:report --graphs           # per deck: its graph's nodes, edges, build time
 * php bin/console cyberpunk:interactions:report --deck=gig_control_ggy # one deck's graph, key by key (cyberpunk
 * E5/2.10) ```
 *
 * No database and no network: the cards are those of `Cards/cards.json`, compiled in memory (ADR 0584), the decks
 * those of `Resources/Decks/*.txt` (Legends and main deck, ADR 0592). It writes nothing. The cards whose demand the
 * CardAst does not let the index read are listed with what the compiler would have to carry.
 */
#[AsCommand(
    name: 'cyberpunk:interactions:report',
    description: 'Counts the Cyberpunk TCG interaction keys on the tracked corpus and deck lists, no database',
)]
final class CyberpunkInteractionsReportCommand extends Command
{
    private const int FLAGS = \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES
        | \JSON_THROW_ON_ERROR;

    public function __construct(private readonly string $projectDir)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'table, markdown or json', 'table')
            ->addOption('graphs', null, InputOption::VALUE_NONE, 'Each deck\'s graph measured, instead of the keys')
            ->addOption('deck', null, InputOption::VALUE_REQUIRED, 'One deck\'s graph, key by key (its list slug)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $format = (string) $input->getOption('format');
        if (!\in_array($format, ['table', 'markdown', 'json'], true)) {
            $io->error('--format : table, markdown, json');

            return Command::INVALID;
        }
        $populations = new CyberpunkCorpusPopulations($this->projectDir);
        $decks = [];
        foreach ($populations->lists() as $slug => $path) {
            $decks[$slug] = $populations->deck($path);
        }
        if (true === $input->getOption('graphs') || null !== $input->getOption('deck')) {
            return $this->graphs($output, $decks, $input->getOption('deck'), 'markdown' === $format);
        }
        $report = (new CyberpunkInteractionReport(CyberpunkInteractionIndex::fromProjectDir($this->projectDir)))
            ->build($populations->cards(), $decks);
        if ('json' === $format) {
            $output->writeln(json_encode($report, self::FLAGS));

            return Command::SUCCESS;
        }
        $this->write($output, $report, array_keys($decks), 'markdown' === $format);

        return Command::SUCCESS;
    }

    /**
     * @param array<string, CyberpunkDeckPopulation> $decks
     */
    private function graphs(OutputInterface $output, array $decks, mixed $deck, bool $markdown): int
    {
        $graphs = new CyberpunkGraphReport($this->projectDir);
        if (\is_string($deck)) {
            if (!isset($decks[$deck])) {
                $output->writeln('Liste inconnue : '.$deck);

                return Command::INVALID;
            }
            $graph = CyberpunkDeckInteractions::fromProjectDir($this->projectDir)->of($decks[$deck]);
            $output->writeln(json_encode($graph->counts(), self::FLAGS));
            $header = ['Clef', 'Famille', 'Règles', 'Fournisseurs (cartes / ex.)', 'Demandeurs (cartes / ex.)'];
            self::table($output, [$header, ...$graphs->keys($graph)], $markdown);

            return Command::SUCCESS;
        }
        $rows = [];
        foreach ($decks as $slug => $population) {
            $measure = $graphs->measure($population);
            $rows[] = [$slug, ...array_map('strval', array_values($measure))];
            $header ??= ['Deck', ...array_keys($measure)];
        }
        self::table($output, [$header ?? ['Deck'], ...$rows], $markdown);

        return Command::SUCCESS;
    }

    /**
     * @param array{corpus: array<string, int>, keys: list<array<string, mixed>>, unread: list<array<string, string>>} $report
     * @param list<string> $decks
     */
    private function write(OutputInterface $output, array $report, array $decks, bool $markdown): void
    {
        $corpus = $report['corpus'];
        $output->writeln(\sprintf(
            'Corpus : %d cartes — %d demandent pour le deck, %d sur soi, %d contre l\'adversaire ; %d fournissent par '
            .'leur texte ; %d ne portent aucune forme.',
            $corpus['cards'],
            $corpus['own'],
            $corpus['self'],
            $corpus['rival'],
            $corpus['text'],
            $corpus['none'],
        ));
        $output->writeln('');
        $rows = [[
            'Clef',
            'Demandent (propre / soi / adverse)',
            'Fournissent : texte (propre / adverse) · caract.',
            ...$decks,
        ]];
        foreach ($report['keys'] as $row) {
            $cells = [
                '`'.$row['key'].'`',
                implode(' / ', $row['demand']),
                \sprintf('%d / %d · %d', ...array_values($row['provide'])),
            ];
            foreach ($decks as $slug) {
                $cells[] = $row['decks'][$slug]['demand'].'/'.$row['decks'][$slug]['provide'];
            }
            $rows[] = $cells;
        }
        self::table($output, $rows, $markdown);
        $output->writeln('');
        $unread = [['Carte', 'Raison', 'Clef', 'Imprimé', 'Ce qu\'il faudrait']];
        foreach ($report['unread'] as $entry) {
            $printed = '« '.$entry['printed'].' »';
            $unread[] = [$entry['card'], $entry['reason'], '`'.$entry['key'].'`', $printed, $entry['need']];
        }
        self::table($output, $unread, $markdown);
    }

    /** @param list<list<string>> $rows the first row is the header */
    private static function table(OutputInterface $output, array $rows, bool $markdown): void
    {
        foreach ($rows as $index => $row) {
            $output->writeln($markdown ? '| '.implode(' | ', $row).' |' : implode("\t", $row));
            if ($markdown && 0 === $index) {
                $output->writeln('|'.str_repeat('---|', \count($row)));
            }
        }
    }
}
