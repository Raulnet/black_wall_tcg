<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Ast\Census\CyberpunkCensusCorpusReader;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Keyword\CyberpunkKeywordDictionary;
use App\Plugin\CyberpunkTCG\Keyword\CyberpunkKeywordDiscovery;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:keywords:discover` — **the entry guard of the keyword dictionary** (cyberpunk E2/1.1 to
 * E2/1.3).
 *
 * ```bash
 * php bin/console cyberpunk:keywords:discover                 # every braced term and symbol, and its keyword
 * php bin/console cyberpunk:keywords:discover --format=json
 * make cyberpunk-keywords-discover
 * ```
 *
 * It reads the tracked corpus (`--corpus`) — one English text per CARD — and the tracked dictionary
 * (`--dictionary`), and exits non-zero when a card prints a term between braces, or a symbol outside them (`☆`), the
 * dictionary does not declare; a symbol the dictionary holds as undecided is named and does not fail until Raulnet
 * answers its question (cyberpunk E2/1.2), and a value notation (`+`, ADR 0541) is named NOTATION without failing ; a
 * term between square brackets (`[BREACH]`) is read too, and one declared undefined (ADR 0805) is named as such. It
 * writes nothing: an entry cites the rule that defines its term, and a rule number is read in the rulebook, never
 * guessed by a command.
 */
#[AsCommand(
    name: 'cyberpunk:keywords:discover',
    description: 'Fails when the Cyberpunk TCG corpus prints a braced term or a symbol the keyword dictionary lacks',
)]
final class CyberpunkDiscoverKeywordsCommand extends Command
{
    private const DICTIONARY = CyberpunkKeywordDictionary::PATH;
    private const FLAGS = \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES
        | \JSON_THROW_ON_ERROR;

    public function __construct(
        private readonly string $projectDir,
        private readonly CyberpunkCensusCorpusReader $reader,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('corpus', null, InputOption::VALUE_REQUIRED, 'The corpus read', CyberpunkGame::CORPUS_PATH)
            ->addOption('dictionary', null, InputOption::VALUE_REQUIRED, 'The dictionary read', self::DICTIONARY)
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'table or json', 'table');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $format = (string) $input->getOption('format');
        if (!\in_array($format, ['table', 'json'], true)) {
            $io->error('--format : table, json');

            return Command::INVALID;
        }
        try {
            $report = (new CyberpunkKeywordDiscovery())->discover(
                $this->reader->read($this->path((string) $input->getOption('corpus'))),
                CyberpunkKeywordDictionary::fromFile($this->path((string) $input->getOption('dictionary'))),
            );
        } catch (\RuntimeException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }
        if ($format === 'json') {
            $output->writeln(json_encode($report, self::FLAGS));
        } else {
            $this->table($io, $report);
        }

        return $report['unknown'] === [] ? Command::SUCCESS : Command::FAILURE;
    }

    /**
     * @param array{
     *     cards: int,
     *     terms: list<array{printed: string, keyword: ?string, occurrences: int, cards: list<string>}>,
     *     unknown: list<string>,
     *     undecided: list<string>,
     *     notations: list<string>,
     *     undefined: list<string>,
     *     unprinted: list<string>,
     * } $report
     */
    private function table(SymfonyStyle $io, array $report): void
    {
        $label = static fn (string $printed): string => match (true) {
            \in_array($printed, $report['undecided'], true) => 'EN QUESTION',
            \in_array($printed, $report['notations'], true) => 'NOTATION',
            default => 'INCONNU',
        };
        $io->table(['terme imprimé', 'mot-clef', 'occ.', 'cartes'], array_map(
            static fn (array $term): array => [
                $term['printed'],
                $term['keyword'] ?? $label($term['printed']),
                $term['occurrences'],
                \count($term['cards']),
            ],
            $report['terms'],
        ));
        if ($report['unprinted'] !== []) {
            $io->note('Déclarés, imprimés par aucune carte : '.implode(', ', $report['unprinted']));
        }
        if ($report['undecided'] !== []) {
            $io->note('En question, sans réponse de Raulnet : '.implode(', ', $report['undecided']));
        }
        if ($report['undefined'] !== []) {
            $io->note('Déclarés non définis, en attente de leur règle : '.implode(', ', $report['undefined']));
        }
        if ($report['unknown'] === []) {
            $io->success(\sprintf(
                '%d cartes lues : tout terme entre accolades et tout symbole est déclaré, notation ou en question.',
                $report['cards'],
            ));

            return;
        }
        foreach ($report['terms'] as $term) {
            if (\in_array($term['printed'], $report['unknown'], true)) {
                $io->writeln(\sprintf('%s — %s', $term['printed'], implode(', ', $term['cards'])));
            }
        }
        $io->error(\sprintf(
            '%d terme(s) imprimé(s) que le dictionnaire ne déclare pas.',
            \count($report['unknown']),
        ));
    }

    private function path(string $path): string
    {
        return str_starts_with($path, '/') ? $path : $this->projectDir.'/'.$path;
    }
}
