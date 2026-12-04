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
 * **It is not wired into `make db`, `make db-test`, `make db-e2e` nor `make rules-import-all`**: wiring it is
 * cyberpunk E0/4.1, and until then the command is run by hand.
 *
 * The parser it injects is the plugin's own, `CyberpunkRulebookParser` — never another plugin's (ADR 0064): 11
 * chapters as Section rows and 680 Rule rows (619 rules and 61 numbered subtitles), the revision read as written,
 * and five unnumbered sentences listed as unclassified with their line — measured in
 * `docs/tasks/cyberpunk/E0-reglement/2.1-cyberpunkrulebookparser.md#mesures`.
 *
 * **Its cross-references are read by the plugin's own extractor**, `CyberpunkRuleReferenceExtractor`, built on the
 * document being imported: « See 11.8 Draw » resolves to the row `11.8`, its name checked against that row's
 * title, and a citation of a subtitle with no number — which has no row — is reported dangling with its printed text
 * (cyberpunk E0/2.2, `docs/tasks/cyberpunk/E0-reglement/2.2-cyberpunkrulereferenceextractor.md#mesures`).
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
