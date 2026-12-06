<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionIndex;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Report\OnePieceInteractionReport;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Report\OnePieceInteractionReportRenderer;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Report\OnePieceInteractionSource;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `php bin/console onepiece:interactions:report` (one-piece E8/2.2) — the interaction keys of
 * `Resources/Dictionary/interactions.json` counted on the tracked corpus and on the lists of `Resources/Decks/`, by
 * form and by family, on the demand side (own, unsided, self, opponent) and on the provision side (text, printed
 * characteristic, Leader), with what the index does not read — `document/deck-analyse/interactions.md#comptes`.
 *
 * ```bash
 * php bin/console onepiece:interactions:report                       # corpus, then the lists side by side
 * php bin/console onepiece:interactions:report --deck=robin_dalen_11_12_2026   # one list, its own tables
 * php bin/console onepiece:interactions:report --format=json
 * php bin/console onepiece:interactions:report --format=markdown \
 *     --output=src/Plugin/OnePieceCardGame/document/deck-analyse/interactions-counts.md
 * ```
 *
 * Every count comes out of {@see OnePieceInteractionIndex} (2.1), card by card: nothing is recounted here. No
 * database, no network: the corpus is `Cards/cards.normalized.json`, the CardAst the artifacts
 * `onepiece:ast:generate` left. **Without one complete run of artifacts or without the ledger, it says why and exits
 * `FAILURE`** — never a table of zeros. A list that does not read, or names a number the corpus lacks, is `FAILURE`
 * too. A report, not a guard: no threshold.
 */
#[AsCommand(
    name: 'onepiece:interactions:report',
    description: 'Counts the One Piece interaction keys on the tracked corpus and deck lists, no database',
)]
final class OnePieceInteractionsReportCommand extends Command
{
    private const array FORMATS = ['table', 'markdown', 'json'];
    private const int FLAGS = \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES
        | \JSON_THROW_ON_ERROR;
    private const string TITLE = '# Les comptes du graphe d\'interaction One Piece';
    private const string ORIGIN = 'Écrit par `make onepiece-interactions-report ARGS="--format=markdown --output=…"`'
        . ' (one-piece E8/2.2) depuis les artefacts CardAst et le corpus suivi : ne pas éditer à la main. Ce que les'
        . ' colonnes veulent dire : [`interactions.md#comptes`](interactions.md#comptes).';

    public function __construct(private readonly string $projectDir)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'table, markdown or json', 'table')
            ->addOption('deck', null, InputOption::VALUE_REQUIRED, 'One list of Resources/Decks (its file name)')
            ->addOption('output', null, InputOption::VALUE_REQUIRED, 'Write the report to this file');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $format = (string) $input->getOption('format');
        if (!\in_array($format, self::FORMATS, true)) {
            $output->writeln('<error>--format : ' . implode(', ', self::FORMATS) . '</error>');

            return Command::INVALID;
        }
        $source = new OnePieceInteractionSource($this->projectDir);
        $missing = $source->missing();
        if (null !== $missing) {
            $output->writeln("<error>onepiece:interactions:report : RIEN N'EST COMPTÉ — {$missing}</error>");

            return Command::FAILURE;
        }
        $deck = $input->getOption('deck');
        try {
            $report = $this->report($source, \is_string($deck) ? basename($deck, '.txt') : null);
        } catch (\DomainException $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');

            return Command::FAILURE;
        }

        return $this->write($input, $output, $report, $format);
    }

    /**
     * @return array{forms: list<string>, corpus?: array<string, mixed>,
     *     decks: array<string, array{name: string, scope: array<string, mixed>}>}
     */
    private function report(OnePieceInteractionSource $source, ?string $only): array
    {
        $counter = new OnePieceInteractionReport(OnePieceInteractionIndex::fromProjectDir($this->projectDir), $source);
        $lists = $source->lists();
        if (null !== $only && !isset($lists[$only])) {
            throw new \DomainException("Liste inconnue : {$only} (" . implode(', ', array_keys($lists)) . ').');
        }
        $report = ['forms' => $source->forms()];
        if (null === $only) {
            $report['corpus'] = $counter->scope($source->corpus());
        }
        $report['decks'] = [];
        foreach (null === $only ? $lists : [$only => $lists[$only]] as $slug => $path) {
            $deck = $source->deck($path);
            $report['decks'][$slug] = ['name' => $deck['name'], 'scope' => $counter->scope($deck['cards'])];
        }

        return $report;
    }

    /**
     * @param array{forms: list<string>, corpus?: array<string, mixed>,
     *     decks: array<string, array{name: string, scope: array<string, mixed>}>} $report
     */
    private function write(InputInterface $input, OutputInterface $output, array $report, string $format): int
    {
        $text = 'json' === $format ? json_encode($report, self::FLAGS) . "\n" : $this->text($report, $format);
        $file = $input->getOption('output');
        if (!\is_string($file)) {
            $output->write($text, false, OutputInterface::OUTPUT_RAW);

            return Command::SUCCESS;
        }
        if (!is_dir(\dirname($file))) {
            mkdir(\dirname($file), 0o775, true);
        }
        $changed = !is_file($file) || file_get_contents($file) !== $text;
        file_put_contents($file, $text);
        $output->writeln(($changed ? 'Écrit ' : 'Inchangé ') . $file);

        return Command::SUCCESS;
    }

    /**
     * @param array{forms: list<string>, corpus?: array<string, mixed>,
     *     decks: array<string, array{name: string, scope: array<string, mixed>}>} $report
     */
    private function text(array $report, string $format): string
    {
        $renderer = new OnePieceInteractionReportRenderer();
        if (!isset($report['corpus'])) {
            $slug = (string) array_key_first($report['decks']);
            $deck = $report['decks'][$slug];
            $title = $deck['name'] === $slug ? $slug : $deck['name'] . ' (' . $slug . ')';
            $blocks = $renderer->scope($slug, $title, $deck['scope']);
        } else {
            $blocks = [
                ...$renderer->scope('corpus', 'Le corpus suivi', $report['corpus']),
                ...$renderer->decks($report['decks'], $report['forms']),
            ];
        }
        $text = $renderer->render($blocks, 'markdown' === $format);

        return 'markdown' === $format ? self::TITLE . "\n\n" . self::ORIGIN . "\n\n" . $text : $text;
    }
}
