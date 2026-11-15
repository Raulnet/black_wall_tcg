<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Service\Keyword\BracketClass;
use App\Plugin\OnePieceCardGame\Service\Keyword\KeywordDiscoveryReport;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordDiscovery;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceVerbFormCensus;
use App\Plugin\OnePieceCardGame\Service\Keyword\UndeclaredBracket;
use App\Plugin\OnePieceCardGame\Service\Keyword\VerbForm;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console onepiece:keywords:discover` — the ENTRY GUARD of the keyword vocabulary (one-piece E1/4.3): every
 * `[…]` the tracked corpus prints that no dictionary entry declares, classified by {@see BracketClass}, unknown ones
 * first. **Exits non-zero while one is unknown** — that is the guard.
 *
 * ```bash
 * php bin/console onepiece:keywords:discover                  # the unknown forms and the counts per class
 * php bin/console onepiece:keywords:discover --all            # + card names, exclusions, cards per keyword and Set
 * php bin/console onepiece:keywords:discover --verb-forms     # + the forms of the unbracketed keywords (⚖️ E1-12)
 * php bin/console onepiece:keywords:discover --format=json
 * make onepiece-keywords-discover
 * ```
 *
 * Reads tracked files only (`Cards/cards.normalized.json`, `Resources/Dictionary/`): no database, no network.
 *
 * **No `--write`.** Riftbound's twin appends an unknown term as `defined: false`; the One Piece dictionary schema
 * (`Keywords.schema.json` 1.0) holds `defined` to `true` and requires `rule`, so such an entry would not validate.
 * Admitting one is a schema version and an ADR — not this command's to take. An unknown form is resolved by hand:
 * a dictionary entry with its rule, or an exclusion with its reason (`bracket-exclusions.json`).
 */
#[AsCommand(
    name: 'onepiece:keywords:discover',
    description: 'Lists every bracketed form of the One Piece corpus that no dictionary declares; fails on an unknown',
)]
final class OnePieceDiscoverKeywordsCommand extends Command
{
    public function __construct(
        private readonly OnePieceKeywordDiscovery $discovery,
        private readonly OnePieceVerbFormCensus $census,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('all', null, InputOption::VALUE_NONE, 'Also list card names, exclusions, keywords and Sets')
            ->addOption('verb-forms', null, InputOption::VALUE_NONE, 'Measure the forms of the unbracketed keywords')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'table or json', 'table');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $format = (string) $input->getOption('format');
        if (!\in_array($format, ['table', 'json'], true)) {
            $io->error("Format inconnu « {$format} » : table ou json.");

            return Command::INVALID;
        }
        $report = $this->discovery->discover();
        $forms = $input->getOption('verb-forms') === true ? $this->census->measure($this->discovery->corpus()) : null;

        if ($format === 'json') {
            $payload = $report->toArray();
            if ($forms !== null) {
                $payload['verbForms'] = array_map(static fn (VerbForm $f): array => $f->toArray(), $forms);
            }
            $output->writeln((string) json_encode($payload, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE
                | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR));
        } else {
            $this->render($io, $report, $input->getOption('all') === true, $forms);
        }

        return $report->of(BracketClass::Unknown) === [] ? Command::SUCCESS : Command::FAILURE;
    }

    /**
     * @param list<VerbForm>|null $forms
     */
    private function render(SymfonyStyle $io, KeywordDiscoveryReport $report, bool $all, ?array $forms): void
    {
        $io->title('Crochets non déclarés du corpus One Piece');
        $io->text(\sprintf('Corpus : %d cartes, récupéré le %s.', $report->cards, $report->retrievedOn ?? '?'));
        $unknown = $report->of(BracketClass::Unknown);
        if ($unknown === []) {
            $io->success('Aucun crochet inconnu : chacun est un mot-clef, un nom de carte du corpus ou une exclusion.');
        } else {
            $io->section(\sprintf('Inconnus : %d', \count($unknown)));
            $io->table(['forme', 'cartes', 'exemples'], self::rows($unknown, false));
        }
        $counts = $report->countsByClass();
        $io->table(['classe', 'formes'], [
            ...array_map(static fn (string $c, int $n): array => [$c, $n], array_keys($counts), $counts),
            ['total', \count($report->brackets)],
        ]);
        if ($all) {
            foreach ([BracketClass::Excluded, BracketClass::CardName] as $class) {
                $io->section(\sprintf('%s : %d', $class->value, \count($report->of($class))));
                $io->table(['forme', 'cartes', 'exemples', 'raison', 'règle'], self::rows($report->of($class), true));
            }
            $this->renderKeywords($io, $report);
        }
        if ($forms !== null) {
            $this->renderVerbForms($io, $forms);
        }
    }

    /**
     * @param list<VerbForm> $forms
     */
    private function renderVerbForms(SymfonyStyle $io, array $forms): void
    {
        $io->section('Formes des mots-clefs sans crochets (⚖️ E1-12, une mesure)');
        $io->table(['mot-clef', 'forme', 'lecture', 'cartes', 'exemples'], array_map(
            static fn (VerbForm $f): array => [$f->keyword, $f->form, $f->reading, $f->cards, implode("\n", array_map(
                static fn (array $e): string => $e['number'] . ' : ' . $e['sentence'],
                $f->examples,
            ))],
            $forms,
        ));
    }

    private function renderKeywords(SymfonyStyle $io, KeywordDiscoveryReport $report): void
    {
        $io->section('Cartes par mot-clef du dictionnaire');
        $io->table(['mot-clef', 'cartes'], array_map(
            static fn (string $id, int $n): array => [$id, $n],
            array_keys($report->keywords),
            $report->keywords,
        ));
        $io->section('Mots-clefs par Set');
        $io->table(['série', 'code', 'cartes', 'avec un mot-clef', 'mots-clefs distincts'], array_map(
            static fn (string $id, array $s): array => [$id, ...array_values($s)],
            array_keys($report->sets),
            $report->sets,
        ));
    }

    /**
     * @param list<UndeclaredBracket> $brackets
     *
     * @return list<list<int|string>>
     */
    private static function rows(array $brackets, bool $why): array
    {
        return array_map(static function (UndeclaredBracket $b) use ($why): array {
            $row = [$b->form, $b->cards, implode(', ', $b->examples)];

            return $why ? [...$row, $b->reason ?? '', $b->rule ?? ''] : $row;
        }, $brackets);
    }
}
