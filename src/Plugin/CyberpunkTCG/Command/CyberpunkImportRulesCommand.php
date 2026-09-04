<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Core\Rule\Import\AbstractImportRulesCommand;
use App\Core\Rule\Import\NumberedMarkdownRulebookParser;
use App\Core\Rule\Import\RulebookImporter;
use App\Core\Rule\Import\RulebookParserInterface;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * `php bin/console cyberpunk:rules:import` — **UNWIRED since 2026-09-04, and it must stay so
 * until the plugin has a parser for its document.**
 *
 * Until 2026-09-03 this loaded `document/CyberpunkTCG_CoreRules_EN.md` (8 parts, 51 sections,
 * 501 rules) and its French twin — an unofficial restatement of the Gameplay Guide, written in
 * the Riftbound Core Rules format on purpose, so that the numbered-markdown parser of
 * `Core/Rule/Import/` read it with no parser of its own. Both documents were replaced by the
 * official Comprehensive Rules (`Official Site _ Cyberpunk TCG_EN_2026.md`, revision
 * "SEP 1, 2026", English only), whose numbering is a different format: `1.4.1` and
 * `## 01 GAME OVERVIEW`, no `####` section headings, no `Last Updated:` line.
 *
 * **Measured, `--dry-run`: 0 rules created, 560 removed, 642 lines skipped as prose.** Running
 * this against a database that still holds the old rules would empty them and print `[OK]`.
 * That is why `make rules-import-all` no longer calls it and why the plugin's status is
 * « Règlement seul » in `.agent/plugin.md`: documentation, no rule implemented (decision
 * Raulnet, 2026-09-04). What would wire it back is a parser for the official format, under
 * `Core/Rule/Import/` and named after the format — the discipline that made this command
 * thirty lines long.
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
        private readonly NumberedMarkdownRulebookParser $parser,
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
     * The two documents are each named in their own language — `CyberpunkTCG_CoreRules_EN`
     * and `CyberpunkTCG_ReglesCompletes_FR` — so the locale cannot simply be substituted into
     * a filename. Mapped here rather than bent into a pattern: what goes in the `locale`
     * column must stay a locale, not a filename fragment.
     */
    protected function documentPath(string $locale): ?string
    {
        // 2026-09-03 : les deux documents Core Rules (restitution non officielle, EN + FR) ont
        // été remplacés par les Comprehensive Rules officielles, en anglais seulement. Le
        // plugin reste « Règlement seul » : ce chemin dit où le document EST, il ne promet pas
        // que ce parseur le lise — voir le docblock de la classe.
        return match ($locale) {
            'en_EN' => '/src/Plugin/CyberpunkTCG/document/Official Site _ Cyberpunk TCG_EN_2026.md',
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
