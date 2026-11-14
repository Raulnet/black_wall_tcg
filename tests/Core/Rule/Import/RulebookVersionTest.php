<?php

declare(strict_types=1);

namespace App\Tests\Core\Rule\Import;

use App\Core\Game\Entity\Game;
use App\Core\Rule\Entity\RuleKind;
use App\Core\Rule\Import\ParsedRule;
use App\Core\Rule\Import\RulebookImporter;
use App\Core\Rule\Import\RulebookParseResult;
use App\Core\Rule\Import\RulebookParserInterface;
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
 *
 * **Aucun parseur non plus, et c'est la même raison poussée d'un cran** (task-109) : ce test
 * appartient au Core, et depuis l'ADR 0064 tout parseur vit dans le plugin de son jeu — en
 * construire un ferait dépendre une épreuve du Core d'une grammaire de jeu, pour une question
 * qui ne porte pas dessus. Le double rend donc une révision **déclarée** et deux règles fixes :
 * ce que l'importeur fait d'une révision ne dépend pas de la façon dont un document l'écrit, et
 * cette façon-là est éprouvée chez le parseur qui la lit (`RiftboundRulebookParserTest`).
 */
final class RulebookVersionTest extends TestCase
{
    private const REFERENCE = '2026-07-16';

    private const TRANSLATION = '30/03/2026';

    public function test_a_game_declares_no_rules_version_until_an_import_gives_it_one(): void
    {
        self::assertNull((new Game())->getRulesVersion());
    }

    public function test_the_reference_import_writes_the_revision_its_document_declares(): void
    {
        $game = $this->game();

        $report = $this->importer()->import(
            $this->parser(self::REFERENCE),
            new RuleReferenceExtractor(),
            'a document',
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
            $this->parser(self::TRANSLATION),
            new RuleReferenceExtractor(),
            'a document',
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
            $this->parser(null),
            new RuleReferenceExtractor(),
            'a document',
            $game,
            'en_EN',
            true,
        );

        self::assertNull($game->getRulesVersion());
    }

    /**
     * Un parseur qui ne parse rien : il rend la révision qu'on lui donne et deux règles fixes.
     *
     * `null` est la troisième réponse et pas une absence de réponse — « ce document ne déclare
     * aucune révision » est ce que `RulebookParseResult::$version` laisse dire.
     */
    private function parser(?string $version): RulebookParserInterface
    {
        return new class ($version) implements RulebookParserInterface {
            public function __construct(private readonly ?string $version)
            {
            }

            public function parse(string $contents): RulebookParseResult
            {
                return new RulebookParseResult(
                    [$this->rule('100.1', 'A rule.', 0), $this->rule('100.2', 'Another rule.', 1)],
                    [],
                    0,
                    $this->version,
                );
            }

            private function rule(string $index, string $text, int $position): ParsedRule
            {
                return new ParsedRule(
                    ruleIndex: $index,
                    kind: RuleKind::Rule,
                    text: $text,
                    title: null,
                    depth: 2,
                    parentIndex: '100',
                    sectionIndex: null,
                    partIndex: null,
                    position: $position,
                    sourceLine: $position + 1,
                );
            }
        };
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
        );
    }
}
