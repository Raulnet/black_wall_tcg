<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Service\Faq\OnePieceFaqSearch;
use App\Plugin\OnePieceCardGame\Service\Faq\OnePieceFaqShelf;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console onepiece:faq:show` — finds the official answers in the imported FAQ (one-piece E4/5.4):
 * `--card=OP06-009` every entry of a number, all PDFs together; `--search="base power"` a text in the question or the
 * answer; `--category=…` a rules category; `--pdf=qa_rules` one PDF. The criteria add up. Without any, it lists the
 * imported PDFs with their revision and count — what tells an empty or old import.
 *
 * It reads `Resources/Knowledge/Faq/` only, which git ignores: on a fresh clone there is nothing, and the command
 * says so, names `make onepiece-faq-fetch`, and fails. `--format=table|json|markdown`.
 *
 * @phpstan-import-type FaqHit from OnePieceFaqSearch
 */
#[AsCommand(name: 'onepiece:faq:show', description: 'Finds official One Piece Card Game FAQ answers by card or text')]
final class OnePieceFaqShowCommand extends Command
{
    private const FORMATS = ['table', 'json', 'markdown'];
    private const FLAGS = \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR;

    public function __construct(private readonly OnePieceFaqShelf $shelf)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('card', null, InputOption::VALUE_REQUIRED, 'A card number (OP06-009)')
            ->addOption('search', null, InputOption::VALUE_REQUIRED, 'A text in the question or the answer')
            ->addOption('category', null, InputOption::VALUE_REQUIRED, 'A text in the rules category')
            ->addOption('pdf', null, InputOption::VALUE_REQUIRED, 'One PDF (qa_rules)')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'table, json or markdown', 'table');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $format = (string) $input->getOption('format');
        if (!\in_array($format, self::FORMATS, true)) {
            $io->error('--format : table, json ou markdown.');

            return Command::FAILURE;
        }
        $files = $this->shelf->all();
        if ($files === []) {
            $io->error(\sprintf(
                'Aucune FAQ importée dans %s (le dossier est ignoré par git) : lancer `make onepiece-faq-fetch`.',
                $this->shelf->directory(),
            ));

            return Command::FAILURE;
        }
        $criteria = [];
        foreach (['card', 'search', 'category', 'pdf'] as $option) {
            $value = $input->getOption($option);
            $criteria[$option] = \is_string($value) && $value !== '' ? $value : null;
        }
        if (array_filter($criteria) === []) {
            $this->inventory($io, $files, $format);

            return Command::SUCCESS;
        }
        $this->hits($io, OnePieceFaqSearch::find($files, $criteria), $format);

        return Command::SUCCESS;
    }

    /**
     * @param array<string, array{title: string, revision: string, kind: string, entries: list<mixed>,
     *                             emptyRows?: list<mixed>}> $files
     */
    private function inventory(SymfonyStyle $io, array $files, string $format): void
    {
        $rows = [];
        foreach ($files as $name => $file) {
            $rows[] = ['pdf' => $name, 'revision' => $file['revision'], 'kind' => $file['kind'],
                'entries' => \count($file['entries']), 'empty' => \count($file['emptyRows'] ?? []),
                'title' => $file['title']];
        }
        if ($format === 'json') {
            $io->writeln(json_encode($rows, self::FLAGS));

            return;
        }
        $lines = array_map(static fn (array $row): array => array_map('strval', array_values($row)), $rows);
        $this->print($io, ['PDF', 'révision', 'genre', 'entrées', 'vides', 'titre'], $lines, $format);
        $io->text(\sprintf('%d PDF, %d entrées.', \count($rows), array_sum(array_column($rows, 'entries'))));
    }

    /**
     * @param list<FaqHit> $hits
     */
    private function hits(SymfonyStyle $io, array $hits, string $format): void
    {
        if ($format === 'json') {
            $io->writeln(json_encode($hits, self::FLAGS));

            return;
        }
        if ($hits === []) {
            $io->text('Aucune entrée ne répond à ces critères.');

            return;
        }
        $lines = [];
        foreach ($hits as $hit) {
            $entry = $hit['entry'];
            $label = isset($entry['card'])
                ? $entry['card'] . ' ' . $entry['name']
                : (string) ($entry['category'] ?? '');
            $where = $hit['pdf'] . ' p.' . $entry['page'];
            $lines[] = [$where, $label, (string) $entry['question'], (string) $entry['answer']];
        }
        $this->print($io, ['PDF', 'carte / catégorie', 'question', 'réponse'], $lines, $format);
        $io->text(\sprintf('%d entrée(s).', \count($hits)));
    }

    /**
     * @param list<string>       $headers
     * @param list<list<string>> $lines
     */
    private function print(SymfonyStyle $io, array $headers, array $lines, string $format): void
    {
        if ($format === 'table') {
            $wrap = static fn (string $cell): string => wordwrap($cell, 60);
            $io->table($headers, array_map(static fn (array $line): array => array_map($wrap, $line), $lines));

            return;
        }
        $escape = static fn (string $cell): string => str_replace(['|', "\n"], ['\|', ' '], $cell);
        $io->writeln('| ' . implode(' | ', $headers) . ' |');
        $io->writeln('|' . str_repeat('---|', \count($headers)));
        foreach ($lines as $line) {
            $io->writeln('| ' . implode(' | ', array_map($escape, $line)) . ' |');
        }
    }
}
