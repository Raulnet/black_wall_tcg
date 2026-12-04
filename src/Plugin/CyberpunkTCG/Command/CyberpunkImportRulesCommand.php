<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Core\Rule\Import\AbstractImportRulesCommand;
use App\Core\Rule\Import\RulebookImporter;
use App\Core\Rule\Import\RulebookParserInterface;
use App\Core\Rule\Import\RuleReferenceExtractorInterface;
use App\Plugin\CyberpunkTCG\Service\RuleImport\CyberpunkRulebookParser;
use App\Plugin\CyberpunkTCG\Service\RuleImport\CyberpunkRuleReferenceExtractor;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `php bin/console cyberpunk:rules:import` — loads the Cyberpunk TCG Comprehensive Rules
 * (`document/RULE_Cyberpunk_TCG_EN_2026.md`, revision "NOV 17, 2026", English only) into `game_rules`.
 *
 * **`make db`, `make db-test` and `make db-e2e` run it right after `cyberpunk:game:create`**, the game its rules
 * hang off. It writes `game.rules_version` (the revision as the document declares it) and `game.rules_locale`
 * (`en_EN`, the only document), and a second run updates in place and changes nothing.
 *
 * The parser it injects is the plugin's own, `CyberpunkRulebookParser` — never another plugin's (ADR 0064): 11
 * chapters as Section rows and 680 Rule rows (619 rules and 61 numbered subtitles), each filed under its unnumbered
 * table-of-contents title (ADR 0531), and five unnumbered sentences listed as unclassified with their line.
 *
 * **Its cross-references are read by the plugin's own extractor**, `CyberpunkRuleReferenceExtractor`, built on the
 * document being imported: « See 11.8 Draw » resolves to the row `11.8`, its name checked against that row's title,
 * and « See 4 CARD TYPES > Gears » — a subtitle with no number — to the table-of-contents title itself, the chapter
 * and the title (ADR 0535). Measured in
 * `docs/tasks/cyberpunk/E0-reglement/4.1-cyberpunk-rules-import-rebranche-dans-make-db.md#mesures`.
 */
#[AsCommand(
    name: 'cyberpunk:rules:import',
    description: 'Imports the Cyberpunk TCG core rules document as GameRule/GameRuleText rows',
)]
final class CyberpunkImportRulesCommand extends AbstractImportRulesCommand
{
    public function __construct(
        string $projectDir,
        EntityManagerInterface $entityManager,
        GameRepository $gameRepository,
        RulebookImporter $importer,
        private readonly CyberpunkRulebookParser $parser,
    ) {
        parent::__construct($projectDir, $entityManager, $gameRepository, $importer);
    }

    /** The `--path` this run was given, null for the plugin's own document — read by `referenceExtractor()`. */
    private ?string $givenPath = null;

    protected function gameName(): string
    {
        return 'Cyberpunk TCG';
    }

    protected function gameSlug(): string
    {
        return 'cyberpunk_tcg';
    }

    /**
     * One document and one locale. A `match` rather than a filename pattern: a document is named in its own
     * language, so a substituted locale would be a filename fragment pretending to be a locale.
     */
    protected function documentPath(string $locale): ?string
    {
        return match ($locale) {
            'en_EN' => '/src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md',
            default => null,
        };
    }

    protected function referenceLocale(): string
    {
        return 'en_EN';
    }

    protected function parser(): RulebookParserInterface
    {
        return $this->parser;
    }

    /**
     * Built on the document this run reads, so that a citation's name is checked against the titles of THAT
     * document. Only the reference locale resolves references, and this plugin has no other.
     */
    protected function referenceExtractor(): RuleReferenceExtractorInterface
    {
        $path = $this->givenPath ?? $this->projectDir . $this->documentPath($this->referenceLocale());

        return CyberpunkRuleReferenceExtractor::forDocument((string) file_get_contents($path), $this->parser);
    }

    protected function initialize(InputInterface $input, OutputInterface $output): void
    {
        $path = (string) ($input->getOption('path') ?? '');
        $this->givenPath = $path === '' ? null : $path;
    }
}
