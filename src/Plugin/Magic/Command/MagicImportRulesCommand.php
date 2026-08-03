<?php

declare(strict_types=1);

namespace App\Plugin\Magic\Command;

use App\Core\Rule\Import\AbstractImportRulesCommand;
use App\Core\Rule\Import\RulebookImporter;
use App\Core\Rule\Import\RulebookParserInterface;
use App\Plugin\Magic\Service\RuleImport\MagicRulebookParser;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * `php bin/console magic:rules:import` — loads the *Magic: The Gathering* Comprehensive
 * Rules, by far the largest of the three rulebooks here: 9 parts, 147 sections and 3 153
 * rules against Riftbound's 2 332.
 *
 * The document is plain text, carries its own table of contents and ends with a 2 250-line
 * glossary — three traps `MagicRulebookParser` exists to handle, and the reason Magic is
 * the one plugin here that needs a parser of its own.
 *
 * **English only, and not for want of a translation.** Wizards publishes the comprehensive
 * rules in several languages, but this repository holds one file; `--locale` therefore has
 * exactly one accepted value, and asking for another says so rather than looking for a file
 * that was never there.
 *
 * The plugin is otherwise still a placeholder — no `CardMagic` entity, no rules engine,
 * nothing of `.agent/plugin.md`'s four interfaces. Loading the rulebook does not change
 * that: it makes the rules browser work for Magic, and nothing else.
 */
#[AsCommand(
    name: 'magic:rules:import',
    description: 'Imports the Magic comprehensive rules document as GameRule/GameRuleText rows',
)]
final class MagicImportRulesCommand extends AbstractImportRulesCommand
{
    private const DOCUMENT = '/src/Plugin/Magic/document/magic_comp_rules_2020260619.txt';

    public function __construct(
        string $projectDir,
        EntityManagerInterface $entityManager,
        GameRepository $gameRepository,
        RulebookImporter $importer,
        private readonly MagicRulebookParser $parser,
    ) {
        parent::__construct($projectDir, $entityManager, $gameRepository, $importer);
    }

    protected function gameName(): string
    {
        return 'Magic: The Gathering';
    }

    /** The slug `.agent/plugin.md` already reserves for this plugin. */
    protected function gameSlug(): string
    {
        return 'magic';
    }

    /**
     * The filename carries the publication date of the revision (`2020260619` — June 19,
     * 2026). It is pinned rather than globbed: a rulebook revision renumbers rules, and one
     * arriving in the folder should be an explicit re-import, not something a wildcard picks
     * up on the next `make db`.
     */
    protected function documentPath(string $locale): ?string
    {
        return $locale === $this->referenceLocale() ? self::DOCUMENT : null;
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
