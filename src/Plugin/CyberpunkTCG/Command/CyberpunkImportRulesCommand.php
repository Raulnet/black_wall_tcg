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
 * `php bin/console cyberpunk:rules:import` — loads
 * `document/CyberpunkTCG_CoreRules_EN.md` (8 parts, 51 sections, 501 rules).
 *
 * **The only plugin whose two languages both belong in the database**, and the reason is
 * measured: the English and French documents are index-for-index identical — same 8 parts,
 * same 51 sections, same 501 rules, zero number on one side and not the other. They were
 * written together. Riftbound's French translation trails its English by 346 numbers, which
 * is why that one stays out; here `--locale=fr_FR` attaches cleanly and `make db` runs both.
 *
 * The document is written in the Riftbound Core Rules format — it says so in its own
 * preamble — so it needs no parser of its own, which is exactly why that parser sits in
 * `Core/Rule/Import/` under the name of the format rather than under a game.
 *
 * Two things to know before trusting what this imports. It is an **unofficial** restatement
 * of the Cyberpunk TCG Gameplay Guide, not a published ruleset. And the Guide is a teaching
 * document that does not resolve every timing question, so rules the document had to
 * extrapolate are marked `**[E]**` in their own text and indexed in its Appendix A. That
 * marker is stored as written and rendered as plain bold: it is the document's own way of
 * saying "this is a judgement call", and erasing it at import would erase the distinction
 * between what the Guide states and what someone inferred.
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
        return match ($locale) {
            'en_EN' => '/src/Plugin/CyberpunkTCG/document/CyberpunkTCG_CoreRules_EN.md',
            'fr_FR' => '/src/Plugin/CyberpunkTCG/document/CyberpunkTCG_ReglesCompletes_FR.md',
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
