<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Ast\Census\CensusFamily;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusMarkdown;
use App\Plugin\OnePieceCardGame\Ast\Census\OnePieceCensusCorpusReader;
use App\Plugin\OnePieceCardGame\Ast\Census\OnePieceFormCensus;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console onepiece:ast:census` — **the census of the forms of the English card text** (one-piece E4/0.2,
 * ⚖️ E4-7): what the first dictionaries of the compiler will be written from. A MEASURE in reading only.
 *
 * ```bash
 * php bin/console onepiece:ast:census                                   # the tables, 20 forms per family
 * php bin/console onepiece:ast:census --family=verbs --limit=0          # one family, every form
 * php bin/console onepiece:ast:census --format=markdown --output=var/onepiece-ast-census.md
 * php bin/console onepiece:ast:census --card=OP01-016                   # what the census reads in one card
 * make onepiece-ast-census
 * ```
 *
 * It reads the WHOLE English list from its cache (`--from-cache-en`, `var/onepiece/onepiece-cardlist-cache-en` by
 * default — the cache `onepiece:cards:fetch --fetch-en-all` fills): no network, no database, no dictionary of verbs.
 * A page missing from the cache fails the command: a census of part of the list would name a corpus it is not.
 */
#[AsCommand(
    name: 'onepiece:ast:census',
    description: 'Counts the printed forms of the English One Piece card text, family by family (a measure)',
)]
final class OnePieceAstCensusCommand extends Command
{
    private const FORMATS = ['table', 'json', 'markdown'];
    private const FLAGS = \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR;

    public function __construct(
        private readonly string $projectDir,
        private readonly OnePieceCensusCorpusReader $reader,
        private readonly OnePieceFormCensus $census,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('from-cache-en', null, InputOption::VALUE_REQUIRED, 'The English cache to read')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'table, json or markdown', 'table')
            ->addOption('output', null, InputOption::VALUE_REQUIRED, 'Write the report to this file')
            ->addOption('family', null, InputOption::VALUE_REQUIRED, 'Only this family')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Forms per family (0 = all)', '20')
            ->addOption('sample', null, InputOption::VALUE_REQUIRED, 'Texts in the fixed-seed sample', '20')
            ->addOption('card', null, InputOption::VALUE_REQUIRED, 'Show what the census reads in one card');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $format = (string) $input->getOption('format');
        $family = $input->getOption('family');
        $only = \is_string($family) ? CensusFamily::tryFrom($family) : null;
        if (!\in_array($format, self::FORMATS, true) || (\is_string($family) && $only === null)) {
            $io->error(\sprintf(
                'Format « %s » (%s) ou famille « %s » inconnus ; familles : %s.',
                $format,
                implode(', ', self::FORMATS),
                (string) $family,
                implode(', ', array_map(static fn (CensusFamily $f): string => $f->value, CensusFamily::cases())),
            ));

            return Command::INVALID;
        }
        $directory = $input->getOption('from-cache-en');
        $corpus = $this->reader->read(\is_string($directory)
            ? $directory
            : $this->projectDir . OnePieceFetchCardsCommand::ENGLISH_CACHE_DIR);
        $card = $input->getOption('card');
        if (\is_string($card)) {
            return $this->explain($io, $this->census->explain($corpus, $card), $card);
        }
        $report = $this->census->census($corpus, (int) $input->getOption('sample'))
            ->toArray($only, (int) $input->getOption('limit'));
        $text = match ($format) {
            'json' => json_encode($report, self::FLAGS) . "\n",
            'markdown' => CensusMarkdown::render($report),
            default => null,
        };
        if ($text === null) {
            $this->table($io, $report);

            return Command::SUCCESS;
        }
        $file = $input->getOption('output');
        \is_string($file) ? file_put_contents($file, $text) : $output->write($text);
        if (\is_string($file)) {
            $io->success(\sprintf('Recensement écrit dans %s.', $file));
        }

        return Command::SUCCESS;
    }

    /**
     * @param array<string, list<string>>|null $explained
     */
    private function explain(SymfonyStyle $io, ?array $explained, string $card): int
    {
        if ($explained === null) {
            $io->error("Aucun numéro « {$card} » avec un texte dans la liste anglaise.");

            return Command::FAILURE;
        }
        foreach ($explained as $family => $forms) {
            $io->section($family);
            $io->listing($forms);
        }

        return Command::SUCCESS;
    }

    /**
     * @param array<string, mixed> $report
     */
    private function table(SymfonyStyle $io, array $report): void
    {
        $io->title('Recensement des formes du texte anglais One Piece');
        $io->table(['', ''], array_map(
            static fn (int|string $k, mixed $v): array => [
                (string) $k,
                \is_array($v) ? json_encode($v, \JSON_UNESCAPED_UNICODE) : $v,
            ],
            array_keys($report['synthesis']),
            array_values($report['synthesis']),
        ));
        foreach ($report['families'] as $name => $family) {
            $io->section(\sprintf(
                '%s (%s) — %d formes, %d non rangées',
                $family['label'],
                $name,
                $family['filed']['forms'],
                $family['unfiled']['occurrences'],
            ));
            $io->table(['forme', 'occ.', 'cartes', 'lue comme'], array_map(
                static fn (array $r): array => [$r['form'], $r['occurrences'], $r['cards'], $r['detail']],
                [...$family['rows'], ...array_map(
                    static fn (array $r): array => ['form' => 'NON RANGÉ ' . $r['form']] + $r,
                    $family['unfiledRows'],
                )],
            ));
        }
    }
}
