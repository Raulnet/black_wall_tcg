<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Service\Keyword\LongFormReport;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceLongFormGuard;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * **The long-form guard** (one-piece E4/2.4.3, ADR 0221): the cards that print a keyword's long form `keywords.json`
 * declares, and apart the cards that print a NEIGHBOUR — the same stem, another end — outside any parenthesis.
 *
 * A REPORT, not a gate: it exits 0 whatever it finds, unless `--fail-on-neighbour` asks it to fail while a neighbour
 * is printed. It rewrites nothing: declaring a form is a decision (a card that prints it, what tells it from its
 * neighbours), written by hand in `keywords.json` and the lexicon, never by this command. Shape modelled on
 * Riftbound's twin, sharing nothing with it (ADR 0064).
 */
#[AsCommand(
    name: 'onepiece:keywords:long-forms',
    description: 'Lists the One Piece cards printing a declared keyword long form, and apart the neighbouring forms',
)]
final class OnePieceKeywordsLongFormsCommand extends Command
{
    public function __construct(private readonly OnePieceLongFormGuard $guard)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'text or json', 'text')
            ->addOption('fail-on-neighbour', null, InputOption::VALUE_NONE, 'Exit non-zero on a neighbour');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $format = (string) $input->getOption('format');
        if (!\in_array($format, ['text', 'json'], true)) {
            $io->error("Format inconnu « {$format} » : text ou json.");

            return Command::INVALID;
        }
        $report = $this->guard->scan();
        if ($format === 'json') {
            $output->writeln((string) json_encode($report->toArray(), \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE
                | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR));
        } else {
            $this->render($io, $report);
        }

        return $input->getOption('fail-on-neighbour') === true && $report->neighbours !== []
            ? Command::FAILURE : Command::SUCCESS;
    }

    private function render(SymfonyStyle $io, LongFormReport $report): void
    {
        $io->title('Formes longues des mots-clefs One Piece');
        $io->text(\sprintf('Corpus : %d cartes, face anglaise, parenthèses écartées.', $report->cards));
        $io->section(\sprintf('Formes déclarées (keywords.json) : %d', \count($report->forms)));
        $io->table(['mot-clef', 'amorce', 'forme'], array_map(
            static fn (array $f): array => [$f['keyword'], $f['stem'], $f['form']],
            $report->forms,
        ));
        $io->section(\sprintf('Cartes qui impriment une forme déclarée : %d', \count($report->declared)));
        $io->table(['carte', 'section', 'mot-clef', 'forme'], array_map(
            static fn (array $d): array => [$d['card'], $d['section'], $d['keyword'], $d['form']],
            $report->declared,
        ));
        $count = \count($report->neighbours);
        $io->section(\sprintf('Formes voisines non déclarées (même amorce, autre fin) : %d', $count));
        if ($report->neighbours === []) {
            $io->text('Aucune.');

            return;
        }
        $io->table(['carte', 'section', 'mot-clef', 'amorce', 'texte imprimé'], array_map(
            static fn (array $n): array => [$n['card'], $n['section'], $n['keyword'], $n['stem'], $n['text']],
            $report->neighbours,
        ));
    }
}
