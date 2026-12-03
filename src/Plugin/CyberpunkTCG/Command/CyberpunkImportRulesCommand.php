<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Core\Rule\Import\AbstractImportRulesCommand;
use App\Core\Rule\Import\RulebookImporter;
use App\Core\Rule\Import\RulebookParserInterface;
use App\Plugin\CyberpunkTCG\Service\RuleImport\CyberpunkRulebookParser;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * `php bin/console cyberpunk:rules:import` — **UNWIRED since 2026-09-04, and it must stay so
 * until the plugin has a parser for its document.**
 *
 * Until 2026-09-03 this loaded `document/CyberpunkTCG_CoreRules_EN.md` (8 parts, 51 sections,
 * 501 rules) and its French twin — an unofficial restatement of the Gameplay Guide, written in
 * the Riftbound Core Rules format on purpose, so that Riftbound's parser read it with no parser
 * of its own. Both documents were replaced by the official Comprehensive Rules
 * (`RULE_Cyberpunk_TCG_EN_2026.md`, revision "NOV 17, 2026", English only), whose numbering is a
 * different format: `1.4.1` and `## 01 GAME OVERVIEW`, no `####` section headings, no
 * `Last Updated:` line.
 *
 * **Measured, `--dry-run`: 0 rules, and all 1 042 lines of the document unclassified.**
 * Running this against a database that still holds the old rules would empty them and print
 * `[OK]`. That is why `make rules-import-all` no longer calls it and why the plugin's status is
 * « Règlement seul » in `.agent/plugin.md`: documentation, no rule implemented (decision
 * Raulnet, 2026-09-04).
 *
 * **The parser it injects is its own and is not written** — `CyberpunkRulebookParser` says so
 * by accounting for every line as unclassified, and its docblock carries the grammar that would
 * have to be written. Until 2026-09-13 this command injected Riftbound's parser, which is the
 * dependency ADR 0064 rules out: a plugin shares no tool with another, only the Core's
 * contracts. The document is searchable meanwhile: `document/RULES_INDEX.md`,
 * `document/sections/` and the plugin's own `CLAUDE.md`, all derived by `tools/rules/cyberpunk/`
 * (task-108).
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

    protected function gameName(): string
    {
        return 'Cyberpunk TCG';
    }

    protected function gameSlug(): string
    {
        return 'cyberpunk_tcg';
    }

    /**
     * ONE document and one locale since 2026-09-03. It stays a `match` rather than a filename
     * pattern for the reason the two previous documents made plain — they were each named in
     * their own language (`CyberpunkTCG_CoreRules_EN`, `CyberpunkTCG_ReglesCompletes_FR`), so a
     * substituted locale would have been a filename fragment pretending to be a locale.
     */
    protected function documentPath(string $locale): ?string
    {
        // 2026-09-03 : les deux documents Core Rules (restitution non officielle, EN + FR) ont
        // été remplacés par les Comprehensive Rules officielles, en anglais seulement, renommées
        // `RULE_Cyberpunk_TCG_EN_2026.md` le 2026-09-13 (contenu inchangé). Le plugin reste
        // « Règlement seul » : ce chemin dit où le document EST, il ne promet pas que ce parseur
        // le lise — voir le docblock de la classe. Un chemin VRAI vers un document qu'on ne lit
        // pas vaut mieux qu'un chemin mort.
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
}
