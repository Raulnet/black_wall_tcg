<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Core\Rule\Import\AbstractImportRulesCommand;
use App\Core\Rule\Import\RulebookImporter;
use App\Core\Rule\Import\RulebookParserInterface;
use App\Core\Rule\Import\RuleReferenceExtractorInterface;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use App\Plugin\OnePieceCardGame\Service\RuleImport\OnePieceRulebookParser;
use App\Plugin\OnePieceCardGame\Service\RuleImport\OnePieceRuleReferenceExtractor;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * `php bin/console onepiece:rules:import` — loads the *One Piece Card Game* Règles complètes:
 * 11 chapters and 474 numbered entries, revision `28/08/2026` (version 1.2.1).
 *
 * The game row is usually there already: `make db` runs `onepiece:game:create` first, and both
 * name it from `OnePieceGame`, so this import finds it; it still creates it when it is missing.
 * Loading the rulebook makes the rules browser and the rules API serve this game.
 *
 * **French is the reference locale, not a translation.** The document this repository tracks is
 * the official French publication (`OnePiece_Regles_completes_fr_FR_1.2.1.pdf`), so the structure
 * — which numbers exist, how they nest, what cites what — is created by `fr_FR`, and the import
 * writes it to `game.rules_locale` (ADR 0180). There is no other document: `--locale` has exactly
 * one accepted value, and asking for another says so.
 *
 * The PDF prints its numbers with dashes (`1-2-1-1.`); the markdown read here writes them with
 * dots (`1.2.1.1.`), so a number is an address the shared rules code already serves — see
 * [ADR 0183](../../../../docs/adr/0183-les-numeros-du-reglement-one-piece-s-ecrivent-a-points.md).
 * The document cites as « Voir 6.5.3.1. », not as « rule N.N », hence an extractor of its own
 * (ADR 0181).
 */
#[AsCommand(
    name: 'onepiece:rules:import',
    description: 'Imports the One Piece Card Game Règles complètes as GameRule/GameRuleText rows',
)]
final class OnePieceImportRulesCommand extends AbstractImportRulesCommand
{
    private const DOCUMENT = '/src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR.md';

    public function __construct(
        string $projectDir,
        EntityManagerInterface $entityManager,
        GameRepository $gameRepository,
        RulebookImporter $importer,
        private readonly OnePieceRulebookParser $parser,
        private readonly OnePieceRuleReferenceExtractor $references,
    ) {
        parent::__construct($projectDir, $entityManager, $gameRepository, $importer);
    }

    protected function gameName(): string
    {
        return OnePieceGame::NAME;
    }

    /** The slug the plugin is known by in the `game` table (ADR 0179); `onepiece:game:create` reads the same. */
    protected function gameSlug(): string
    {
        return OnePieceGame::SLUG;
    }

    /**
     * Pinned by its filename rather than globbed: a new revision renumbers entries, and one arriving
     * in the folder should be an explicit re-import, not something a wildcard picks up on the next
     * `make db`.
     */
    protected function documentPath(string $locale): ?string
    {
        return $locale === $this->referenceLocale() ? self::DOCUMENT : null;
    }

    protected function referenceLocale(): string
    {
        return 'fr_FR';
    }

    protected function parser(): RulebookParserInterface
    {
        return $this->parser;
    }

    protected function referenceExtractor(): RuleReferenceExtractorInterface
    {
        return $this->references;
    }
}
