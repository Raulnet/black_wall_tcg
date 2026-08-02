<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Plugin\Riftbound\Ast\AstAssemblerFactory;
use App\Plugin\Riftbound\Ast\Diagnostics\AstDiscardJournal;
use App\Plugin\Riftbound\Ast\Grammar\AbilityShapeClassifier;
use App\Plugin\Riftbound\Ast\Grammar\ActionEffectParser;
use App\Plugin\Riftbound\Ast\Grammar\AstAssembler;
use App\Plugin\Riftbound\Ast\Grammar\CostClauseParser;
use App\Plugin\Riftbound\Ast\Grammar\DynamicCostReductionParser;
use App\Plugin\Riftbound\Ast\Grammar\EffectSubjectParser;
use App\Plugin\Riftbound\Ast\Grammar\EffectVerbMap;
use App\Plugin\Riftbound\Ast\Grammar\EffectWrapperParser;
use App\Plugin\Riftbound\Ast\Grammar\FirstTimeTriggerParser;
use App\Plugin\Riftbound\Ast\Grammar\InEffectConditionParser;
use App\Plugin\Riftbound\Ast\Grammar\JsonTagDictionaryLookup;
use App\Plugin\Riftbound\Ast\Grammar\KeywordAbilityResolver;
use App\Plugin\Riftbound\Ast\Grammar\ModifierGrantParser;
use App\Plugin\Riftbound\Ast\Grammar\PermissionModifierParser;
use App\Plugin\Riftbound\Ast\Grammar\PhaseTriggerParser;
use App\Plugin\Riftbound\Ast\Grammar\PlayCostAbilityParser;
use App\Plugin\Riftbound\Ast\Grammar\ReplacementAbilityParser;
use App\Plugin\Riftbound\Ast\Grammar\SequenceEffectParser;
use App\Plugin\Riftbound\Ast\Grammar\StaticAbilityParser;
use App\Plugin\Riftbound\Ast\Grammar\StatRefValueParser;
use App\Plugin\Riftbound\Ast\Grammar\TargetPhraseParser;
use App\Plugin\Riftbound\Ast\Grammar\TriggerClauseParser;
use App\Plugin\Riftbound\Ast\Grammar\TriggerSubjectParser;
use App\Plugin\Riftbound\Ast\Grammar\TriggerVerbMap;
use App\Plugin\Riftbound\Ast\Lexing\Lexer;
use App\Plugin\Riftbound\Ast\Lexing\LexiconIndex;
use App\Plugin\Riftbound\Ast\Lexing\SymbolIndex;
use App\Plugin\Riftbound\Ast\Segmentation\AbilityGrouper;
use App\Plugin\Riftbound\Ast\Segmentation\AbilitySegmenter;
use App\Plugin\Riftbound\Ast\Segmentation\JsonKeywordDictionaryLookup;
use App\Plugin\Riftbound\Ast\Segmentation\KeywordIdLookupInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console riftbound:ast:generate` - runs the full CardAst generation
 * pipeline (Segmenter -> Grouper -> Lexer -> AbilityShapeClassifier ->
 * Trigger/Cost/Sequence parsers -> AstAssembler, per PROJECT_GUIDELINES.md §12)
 * against a normalized cards JSON file, writes one CardAst/{cardId}.json per
 * card, and prints a resolution summary - the local, always-available
 * equivalent of the corpus validation scripts used throughout development
 * (full_pipeline_validation_against_corpus.py and friends), but running the
 * REAL PHP pipeline rather than its Python stand-in.
 *
 * Deliberately builds every pipeline object itself (see buildAssembler())
 * rather than relying on autowiring: KeywordIdLookupInterface needs an
 * explicit file path, and wiring ~20 small, single-purpose classes by hand
 * here means this command runs correctly with zero service.yaml
 * configuration - copy the four Ast/ directories and this command into a
 * Symfony project and it works.
 *
 * Every UnresolvedXNode anywhere in a card's AST is already surfaced as a
 * DiagnosticNode by AstAssembler itself (see its collectDiagnostics()) - this
 * command only aggregates and displays those, it does not re-detect anything.
 */
#[AsCommand(
    name: 'riftbound:ast:generate',
    description: 'Parses normalized card rules text into CardAst JSON files and reports how much of each card resolved.',
)]
final class GenerateCardAstCommand extends Command
{
    public function __construct(
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption(
                'input',
                'i',
                InputOption::VALUE_REQUIRED,
                'Path to the normalized cards JSON file (a JSON array of cards)',
                $this->projectDir . '/src/Plugin/Riftbound/Resources/Cards/cards.normalized.json',
            )
            ->addOption(
                'dictionaries-dir',
                'd',
                InputOption::VALUE_REQUIRED,
                'Path to the Knowledge/ directory (KeywordDictionary.json, Lexicon.json, SymbolDictionary.json)',
                $this->projectDir . '/src/Plugin/Riftbound/Resources/Knowledge',
            )
            ->addOption(
                'output-dir',
                'o',
                InputOption::VALUE_REQUIRED,
                'Directory to write one CardAst/{cardId}.json per card into',
                $this->projectDir . '/src/Plugin/Riftbound/Resources/Knowledge/CardAst',
            )
            ->addOption(
                'limit',
                'l',
                InputOption::VALUE_REQUIRED,
                'Only process the first N cards (0 = no limit) - handy for a quick local check while iterating',
                '0',
            )
            ->addOption(
                'card-id',
                null,
                InputOption::VALUE_REQUIRED,
                'Only process the single card with this id (overrides --limit)',
            )
            ->addOption(
                'show-diagnostics',
                null,
                InputOption::VALUE_NONE,
                'Print every individual diagnostic message, not just aggregate counts per reason',
            )
            ->addOption(
                'journal',
                null,
                InputOption::VALUE_REQUIRED,
                'Where to write the run journal (see the class docblock); empty string disables it',
                $this->projectDir . '/var/cardast-run.json',
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $inputPath = (string) $input->getOption('input');
        $dictionariesDir = rtrim((string) $input->getOption('dictionaries-dir'), '/');
        $outputDir = rtrim((string) $input->getOption('output-dir'), '/');
        $limit = (int) $input->getOption('limit');
        $onlyCardId = $input->getOption('card-id');
        $showDiagnostics = (bool) $input->getOption('show-diagnostics');
        $journalPath = (string) $input->getOption('journal');

        if (!is_file($inputPath)) {
            $io->error("Input file not found: {$inputPath}");

            return Command::FAILURE;
        }

        $io->section('Building the parser pipeline');
        // Created here rather than inside the factory so this command can read it back after
        // the run: it is the only channel by which a clause the grammar drops ON PURPOSE
        // reaches anyone. Everything else in the journal is a fact about the loop; this is a
        // fact about the parsers.
        $discardJournal = new AstDiscardJournal();
        try {
            $assembler = $this->buildAssembler($dictionariesDir, $discardJournal);
        } catch (\Throwable $e) {
            $io->error("Failed to build the parser pipeline from '{$dictionariesDir}': {$e->getMessage()}");

            return Command::FAILURE;
        }
        $io->writeln('OK - all dictionaries loaded.');

        /** @var list<array<string, mixed>> $cards */
        $cards = json_decode(file_get_contents($inputPath) ?: '[]', true, flags: JSON_THROW_ON_ERROR);

        if ($onlyCardId !== null) {
            $cards = array_values(array_filter($cards, static fn (array $c): bool => ($c['id'] ?? null) === $onlyCardId));
            if ($cards === []) {
                $io->error("No card found with id '{$onlyCardId}' in {$inputPath}.");

                return Command::FAILURE;
            }
        } elseif ($limit > 0) {
            $cards = array_slice($cards, 0, $limit);
        }

        if (!is_dir($outputDir) && !mkdir($outputDir, 0775, true) && !is_dir($outputDir)) {
            $io->error("Could not create output directory: {$outputDir}");

            return Command::FAILURE;
        }

        $io->section(sprintf('Generating CardAst for %d card(s)', count($cards)));
        $progressBar = $io->createProgressBar(count($cards));
        $progressBar->start();

        $skipped = 0;
        // What only this loop can know, and what `report-gaps` therefore cannot re-derive
        // from the artifacts afterwards: a card that never produced a file, and why; an id
        // the corpus lists twice, whose second pass overwrites the first without a word; a
        // rules text this command deliberately blanked before any parser saw it.
        /** @var list<array{cardId: string|null, name: string, reason: string}> $skippedCards */
        $skippedCards = [];
        /** @var array<string, int> $idOccurrences */
        $idOccurrences = [];
        /** @var list<array{cardId: string, name: string}> $duplicateIds */
        $duplicateIds = [];
        /** @var list<string> $placeholderTextCards */
        $placeholderTextCards = [];
        $written = 0;
        $totalAbilities = 0;
        $fullyResolvedAbilities = 0;
        $fullyResolvedCards = 0;
        /** @var array<string, int> $diagnosticReasonCounts */
        $diagnosticReasonCounts = [];
        /** @var list<string> $diagnosticSamples */
        $diagnosticSamples = [];

        foreach ($cards as $card) {
            $progressBar->advance();

            $cardId = $card['id'] ?? null;
            if ($cardId === null) {
                $skipped++;
                $skippedCards[] = ['cardId' => null, 'name' => (string) ($card['name'] ?? ''), 'reason' => 'card has no id'];
                continue;
            }

            $idOccurrences[$cardId] = ($idOccurrences[$cardId] ?? 0) + 1;
            if ($idOccurrences[$cardId] === 2) {
                // Recorded once, on the second sighting: the run writes the same file twice
                // and the corpus count ends up above the artifact count with nothing saying
                // why. `sfd-193-221` is the standing case.
                $duplicateIds[] = ['cardId' => $cardId, 'name' => (string) ($card['name'] ?? '')];
            }

            $rulesText = $card['rules']['text'] ?? '';
            // The six Vendetta basic Rune cards (ven-r01..ven-r06) carry the
            // literal placeholder "[NO TEXT]" in the source data rather than
            // an empty string. It is not rules text and must not be parsed as
            // any: treated as absent, which yields the empty abilities array
            // the schema already prescribes for a vanilla card. Normalised
            // here, at the single point the corpus text enters the pipeline,
            // rather than teaching a parser to recognise a data artifact.
            if (trim($rulesText) === '[NO TEXT]') {
                $rulesText = '';
                // Journalled so no reader has to know this literal twice. `report-gaps`
                // used to carry its own copy of the string to avoid flagging these cards
                // as "text present, nothing modelled" — a second source of truth for a
                // corpus quirk normalised right here.
                $placeholderTextCards[] = $cardId;
            }
            $cardTypeIds = array_column($card['classification']['cardTypes'] ?? [], 'id');
            $isSpell = in_array('spell', $cardTypeIds, true);

            $discardJournal->startCard($cardId);

            try {
                $ast = $assembler->assemble($cardId, $rulesText, $isSpell);
            } catch (\Throwable $e) {
                $skipped++;
                $reason = 'EXCEPTION: ' . $e->getMessage();
                $skippedCards[] = ['cardId' => $cardId, 'name' => (string) ($card['name'] ?? ''), 'reason' => $reason];
                $diagnosticReasonCounts[$reason] = ($diagnosticReasonCounts[$reason] ?? 0) + 1;
                continue;
            }

            file_put_contents(
                $outputDir . '/' . $cardId . '.json',
                json_encode($ast, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n",
            );
            $written++;

            $abilityCount = count($ast['abilities']);
            $totalAbilities += $abilityCount;

            $diagnostics = $ast['diagnostics'];
            if ($diagnostics === []) {
                $fullyResolvedCards++;
                $fullyResolvedAbilities += $abilityCount;
                continue;
            }

            $unresolvedAbilityIndexes = array_unique(array_column($diagnostics, 'abilityIndex'));
            $fullyResolvedAbilities += max(0, $abilityCount - count($unresolvedAbilityIndexes));

            foreach ($diagnostics as $diagnostic) {
                $reason = (string) $diagnostic['message'];
                $diagnosticReasonCounts[$reason] = ($diagnosticReasonCounts[$reason] ?? 0) + 1;
                if ($showDiagnostics) {
                    $diagnosticSamples[] = sprintf('%s: %s', $card['name'] ?? $cardId, $reason);
                }
            }
        }

        $progressBar->finish();
        $io->newLine(2);

        $processed = count($cards) - $skipped;

        $io->section('Summary');
        $io->table(['Metric', 'Value'], [
            ['Cards processed', (string) $processed],
            ['Cards skipped (exceptions)', (string) $skipped],
            ['Cards fully resolved (zero diagnostics)', $this->percentRow($fullyResolvedCards, $processed)],
            ['Abilities total', (string) $totalAbilities],
            ['Abilities fully resolved', $this->percentRow($fullyResolvedAbilities, $totalAbilities)],
        ]);

        if ($diagnosticReasonCounts !== []) {
            arsort($diagnosticReasonCounts);
            $io->section('Top diagnostic reasons (why an ability did not fully resolve)');
            $rows = [];
            foreach (array_slice($diagnosticReasonCounts, 0, 25, true) as $reason => $count) {
                $rows[] = [(string) $count, $reason];
            }
            $io->table(['Count', 'Reason'], $rows);
        }

        if ($showDiagnostics && $diagnosticSamples !== []) {
            $io->section('Every diagnostic');
            foreach ($diagnosticSamples as $line) {
                $io->writeln(' - ' . $line);
            }
        }

        $journalNote = $this->writeJournal($journalPath, [
            'generatedAt' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
            'cardsPath' => $inputPath,
            'outputDir' => $outputDir,
            // A partial run must never be mistaken for a full one: `report-gaps` reads this
            // to decide whether the journal describes the whole corpus or one card.
            'partial' => $onlyCardId !== null || $limit > 0,
            'cardsRead' => count($cards),
            // Write operations, not distinct files: a duplicated id writes twice to the
            // same path, and the gap between this and the file count is the duplicate.
            'artifactWrites' => $written,
            'skipped' => $skippedCards,
            'duplicateCardIds' => $duplicateIds,
            'placeholderTextCards' => $placeholderTextCards,
            'abilities' => ['total' => $totalAbilities, 'fullyResolved' => $fullyResolvedAbilities],
            'diagnosticReasons' => $diagnosticReasonCounts,
            'silentDiscards' => $discardJournal->toArray(),
        ]);

        $io->success(sprintf('CardAst files written to %s', $outputDir));
        if ($journalNote !== null) {
            $io->writeln($journalNote);
        }

        return Command::SUCCESS;
    }

    /**
     * Writes the run journal: the facts only this loop witnessed.
     *
     * Written on **every** run rather than behind a flag. A journal you have to remember to
     * switch on is a journal you do not have on the run that mattered — and its only reader,
     * `app:riftbound:cards:report-gaps`, would otherwise have to guess whether its absence
     * means "clean run" or "nobody asked for one".
     *
     * A failure to write is reported and never fatal: the artifacts are already on disk and
     * are what the pipeline exists to produce. Pass `--journal=""` to skip it entirely.
     *
     * @param array<string, mixed> $journal
     *
     * @return string|null the line to print, or null when journalling is disabled
     */
    private function writeJournal(string $path, array $journal): ?string
    {
        if (trim($path) === '') {
            return null;
        }

        $dir = \dirname($path);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return sprintf('<comment>Could not create the journal directory: %s</comment>', $dir);
        }

        $encoded = json_encode($journal, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($encoded === false || @file_put_contents($path, $encoded . "\n") === false) {
            return sprintf('<comment>Could not write the run journal to %s</comment>', $path);
        }

        return sprintf('Run journal written to %s', $path);
    }

    private function percentRow(int $count, int $total): string
    {
        return $total > 0
            ? sprintf('%d (%.1f%%)', $count, 100 * $count / $total)
            : sprintf('%d (n/a)', $count);
    }

    /**
     * Wires every pipeline stage built this session into one AstAssembler.
     * See each class's own docblock for what it does; this method is pure
     * plumbing, not logic.
     */
    private function buildAssembler(string $dictionariesDir, ?AstDiscardJournal $discardJournal = null): AstAssembler
    {
        // The single, authoritative hand-wiring of the pipeline now lives in
        // AstAssemblerFactory so tests can assemble a card's AST with the EXACT
        // same wiring (see AdditionalCostPhaseTest) rather than duplicating it.
        return AstAssemblerFactory::create($dictionariesDir, $discardJournal);
    }
}
