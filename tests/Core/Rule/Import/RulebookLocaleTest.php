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
 * Qui a le droit d'écrire « *dans quelle langue ce règlement fait foi* » (ADR 0180, one-piece E0/1.2).
 *
 * La question jumelle de `RulebookVersionTest`, avec le même unique écrivain : la locale de
 * RÉFÉRENCE. Un jeu dont le seul document est en `fr_FR` doit pouvoir le dire, et une traduction
 * importée après coup ne doit pas faire basculer la réponse — la hiérarchie des numéros resterait
 * celle de la référence, et la colonne nommerait une autre langue.
 *
 * Aucune base ni aucun parseur, pour les raisons que `RulebookVersionTest` donne : ce qui est
 * éprouvé est une décision de l'importeur, pas une écriture SQL ni une grammaire de jeu.
 */
final class RulebookLocaleTest extends TestCase
{
    public function test_a_game_declares_no_rules_locale_until_an_import_gives_it_one(): void
    {
        self::assertNull((new Game())->getRulesLocale());
    }

    public function test_the_reference_import_writes_its_locale(): void
    {
        $game = $this->game();

        $this->import($game, 'fr_FR', true);

        self::assertSame('fr_FR', $game->getRulesLocale());
    }

    public function test_a_translation_import_does_not_write_its_locale(): void
    {
        $game = $this->game()->setRulesLocale('en_EN');

        $this->import($game, 'fr_FR', false);

        self::assertSame('en_EN', $game->getRulesLocale(), 'une traduction a écrasé la locale de référence');
    }

    /**
     * Une traduction importée sur un jeu qui n'a pas encore de référence ne pose rien : `null`
     * reste « aucun règlement importé », pas « celui de la dernière traduction ».
     */
    public function test_a_translation_alone_leaves_the_column_null(): void
    {
        $game = $this->game();

        $this->import($game, 'fr_FR', false);

        self::assertNull($game->getRulesLocale());
    }

    public function test_re_importing_the_reference_is_idempotent(): void
    {
        $game = $this->game();

        $this->import($game, 'en_EN', true);
        $this->import($game, 'fr_FR', false);
        $this->import($game, 'en_EN', true);

        self::assertSame('en_EN', $game->getRulesLocale());
    }

    private function import(Game $game, string $locale, bool $reference): void
    {
        $repository = $this->createStub(GameRuleRepository::class);
        $repository->method('findBy')->willReturn([]);

        (new RulebookImporter(
            $this->createStub(EntityManagerInterface::class),
            $repository,
            new RuleReferenceExtractor(),
        ))->import($this->parser(), 'a document', $game, $locale, $reference);
    }

    private function parser(): RulebookParserInterface
    {
        return new class () implements RulebookParserInterface {
            public function parse(string $contents): RulebookParseResult
            {
                return new RulebookParseResult(
                    [new ParsedRule(
                        ruleIndex: '100.1',
                        kind: RuleKind::Rule,
                        text: 'A rule.',
                        title: null,
                        depth: 2,
                        parentIndex: '100',
                        sectionIndex: null,
                        partIndex: null,
                        position: 0,
                        sourceLine: 1,
                    )],
                    [],
                    0,
                    null,
                );
            }
        };
    }

    private function game(): Game
    {
        return (new Game())->setName('Test Game')->setSlug('test_game');
    }
}
