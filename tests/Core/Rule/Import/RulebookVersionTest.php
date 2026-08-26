<?php

declare(strict_types=1);

namespace App\Tests\Core\Rule\Import;

use App\Core\Game\Entity\Game;
use App\Core\Rule\Import\NumberedMarkdownRulebookParser;
use App\Core\Rule\Import\RulebookImporter;
use App\Core\Rule\Import\RuleReferenceExtractor;
use App\Repository\GameRuleRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * Qui a le droit d'écrire « *quelle révision cette base sert* » — et qui ne l'a pas (task-46).
 *
 * C'est la seule question que `Game::$rulesVersion` pose vraiment. La colonne est triviale à
 * lire ; ce qui ne l'est pas est qu'elle ne doit avoir **qu'un** écrivain, la locale de
 * RÉFÉRENCE. Le français de Riftbound traduit une révision plus ancienne et déclare sa propre
 * date (`30/03/2026`) : le laisser écrire ferait dépendre la réponse de l'ordre des imports,
 * c'est-à-dire de rien du tout — et une base répondrait `30/03/2026` sur une hiérarchie de
 * numéros anglaise, sans qu'une ligne ne plante.
 *
 * Aucune base ici : l'`EntityManager` et le dépôt sont doublés, parce que ce qui est éprouvé est
 * une DÉCISION de l'importeur et pas une écriture SQL. La route qui la sert, elle, est éprouvée
 * de bout en bout (`RulebookControllerTest`).
 */
final class RulebookVersionTest extends TestCase
{
    private const REFERENCE = "# Rulebook\n\n#### Last Updated: 2026-07-16\n\n"
        . "## 100. Concepts\n\n100.1. A rule.\n100.2. Another rule.\n";

    private const TRANSLATION = "# Règlement\n\n### Dernière mise à jour: 30/03/2026\n\n"
        . "## 100. Concepts\n\n100.1. Une règle.\n100.2. Une autre règle.\n";

    public function test_a_game_declares_no_rules_version_until_an_import_gives_it_one(): void
    {
        self::assertNull((new Game())->getRulesVersion());
    }

    public function test_the_reference_import_writes_the_revision_its_document_declares(): void
    {
        $game = $this->game();

        $report = $this->importer()->import(
            new NumberedMarkdownRulebookParser(),
            self::REFERENCE,
            $game,
            'en_EN',
            true,
        );

        self::assertSame('2026-07-16', $game->getRulesVersion());
        self::assertSame('2026-07-16', $report->version);
    }

    /**
     * **Une traduction RAPPORTE sa révision et n'en ÉTABLIT aucune.**
     *
     * Les deux moitiés comptent : le rapport la porte (l'import doit pouvoir dire de quelle
     * révision le texte qu'il attache vient), et la colonne ne bouge pas (elle décrit la
     * structure, que seule la référence possède).
     */
    public function test_a_translation_reports_its_revision_without_writing_it(): void
    {
        $game = $this->game()->setRulesVersion('2026-07-16');

        $report = $this->importer()->import(
            new NumberedMarkdownRulebookParser(),
            self::TRANSLATION,
            $game,
            'fr_FR',
            false,
        );

        self::assertSame('2026-07-16', $game->getRulesVersion(), 'une traduction a écrasé la révision');
        self::assertSame('30/03/2026', $report->version);
    }

    /**
     * Un document qui ne déclare rien REMET la colonne à `null` plutôt que de laisser en place
     * la révision du document d'avant.
     *
     * C'est le sens du champ : il dit ce que le document **courant** déclare. Garder l'ancienne
     * valeur ferait qu'une base servirait une date que plus aucun fichier ne porte — précisément
     * le mensonge que la colonne existe pour empêcher.
     */
    public function test_a_reference_document_without_a_revision_clears_the_column(): void
    {
        $game = $this->game()->setRulesVersion('2026-07-16');

        $this->importer()->import(
            new NumberedMarkdownRulebookParser(),
            "# Rulebook\n\n## 100. Concepts\n\n100.1. A rule.\n100.2. Another rule.\n",
            $game,
            'en_EN',
            true,
        );

        self::assertNull($game->getRulesVersion());
    }

    private function game(): Game
    {
        return (new Game())->setName('Test Game')->setSlug('test_game');
    }

    private function importer(): RulebookImporter
    {
        $repository = $this->createMock(GameRuleRepository::class);
        $repository->method('findBy')->willReturn([]);

        return new RulebookImporter(
            $this->createMock(EntityManagerInterface::class),
            $repository,
            new RuleReferenceExtractor(),
        );
    }
}
