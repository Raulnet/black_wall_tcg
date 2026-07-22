<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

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

        if (!is_file($inputPath)) {
            $io->error("Input file not found: {$inputPath}");

            return Command::FAILURE;
        }

        $io->section('Building the parser pipeline');
        try {
            $assembler = $this->buildAssembler($dictionariesDir);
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
                continue;
            }

            $rulesText = $card['rules']['text'] ?? '';
            $cardTypeIds = array_column($card['classification']['cardTypes'] ?? [], 'id');
            $isSpell = in_array('spell', $cardTypeIds, true);

            try {
                $ast = $assembler->assemble($cardId, $rulesText, $isSpell);
            } catch (\Throwable $e) {
                $skipped++;
                $reason = 'EXCEPTION: ' . $e->getMessage();
                $diagnosticReasonCounts[$reason] = ($diagnosticReasonCounts[$reason] ?? 0) + 1;
                continue;
            }

            file_put_contents(
                $outputDir . '/' . $cardId . '.json',
                json_encode($ast, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n",
            );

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

        $io->success(sprintf('CardAst files written to %s', $outputDir));

        return Command::SUCCESS;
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
    private function buildAssembler(string $dictionariesDir): AstAssembler
    {
        $keywordLookup = new JsonKeywordDictionaryLookup($dictionariesDir . '/KeywordDictionary.json');

        $lexer = new Lexer(
            new LexiconIndex($dictionariesDir . '/Lexicon.json'),
            new SymbolIndex($dictionariesDir . '/SymbolDictionary.json'),
        );

        $segmenter = new AbilitySegmenter($keywordLookup);
        $grouper = new AbilityGrouper($keywordLookup);
        $shapeClassifier = new AbilityShapeClassifier();

        $targetPhraseParser = new TargetPhraseParser($keywordLookup, new JsonTagDictionaryLookup($dictionariesDir . '/TagDictionary.json'));
        $triggerSubjectParser = new TriggerSubjectParser($targetPhraseParser);
        $triggerVerbMap = new TriggerVerbMap();
        $triggerParser = new TriggerClauseParser($triggerSubjectParser, $triggerVerbMap);

        $costParser = new CostClauseParser($targetPhraseParser);

        $actionEffectParser = new ActionEffectParser(new EffectVerbMap(), $targetPhraseParser, $keywordLookup);
        $modifierGrantParser = new ModifierGrantParser($keywordLookup, $targetPhraseParser);
        $costReductionParser = new DynamicCostReductionParser($targetPhraseParser);
        $statRefValueParser = new StatRefValueParser($targetPhraseParser);
        $conditionParser = new InEffectConditionParser($targetPhraseParser);
        $effectSubjectParser = new EffectSubjectParser();
        $effectWrapperParser = new EffectWrapperParser($actionEffectParser, $costParser, $targetPhraseParser, $modifierGrantParser, $costReductionParser, $statRefValueParser, $conditionParser, $effectSubjectParser, $triggerParser);

        $permissionParser = new PermissionModifierParser();

        $sequenceParser = new SequenceEffectParser(
            $effectWrapperParser,
            $costParser,
            $effectSubjectParser,
            $permissionParser,
            $conditionParser,
            $targetPhraseParser,
            $keywordLookup,
        );

        $phaseTriggerParser = new PhaseTriggerParser($sequenceParser);
        $playCostParser = new PlayCostAbilityParser($costParser, $targetPhraseParser, $sequenceParser);
        $staticParser = new StaticAbilityParser($targetPhraseParser, $modifierGrantParser, $permissionParser, $costReductionParser, $conditionParser, $costParser, $sequenceParser, $statRefValueParser, $phaseTriggerParser, $keywordLookup, $playCostParser);
        $replacementParser = new ReplacementAbilityParser($targetPhraseParser, $conditionParser);
        $keywordResolver = new KeywordAbilityResolver(
            $lexer,
            $sequenceParser,
            $costParser,
            $shapeClassifier,
            $triggerParser,
            $phaseTriggerParser,
            $replacementParser,
            $staticParser,
        );

        return new AstAssembler(
            $segmenter,
            $grouper,
            $lexer,
            $shapeClassifier,
            $triggerParser,
            $costParser,
            $sequenceParser,
            $keywordResolver,
            $staticParser,
            $replacementParser,
            $phaseTriggerParser,
            $playCostParser,
            $keywordLookup,
            new FirstTimeTriggerParser($triggerSubjectParser, $triggerVerbMap, $sequenceParser),
        );
    }
}
