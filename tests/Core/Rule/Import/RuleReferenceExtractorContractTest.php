<?php

declare(strict_types=1);

namespace App\Tests\Core\Rule\Import;

use App\Core\Game\Entity\Game;
use App\Core\Rule\Entity\GameRule;
use App\Core\Rule\Entity\RuleKind;
use App\Core\Rule\Import\AbstractImportRulesCommand;
use App\Core\Rule\Import\ParsedRule;
use App\Core\Rule\Import\RulebookImporter;
use App\Core\Rule\Import\RulebookParseResult;
use App\Core\Rule\Import\RulebookParserInterface;
use App\Core\Rule\Import\RuleReferenceExtractor;
use App\Core\Rule\Import\RuleReferenceExtractorInterface;
use App\Repository\GameRepository;
use App\Repository\GameRuleRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * La grammaire d'un renvoi appartient au document, donc au plugin (ADR 0181, one-piece E0/1.3).
 *
 * Un document fictif à numéros À TIRETS, qui cite à la fois dans sa grammaire (« voir 8-1-3 ») et
 * dans celle du défaut (« rule 100 ») : chaque extracteur ne doit résoudre que SES renvois, si bien
 * qu'un importeur qui garderait le défaut en douce se verrait ici. Aucune base, aucun parseur de
 * plugin — ce qui est éprouvé est le câblage du Core, pas une grammaire réelle.
 */
final class RuleReferenceExtractorContractTest extends TestCase
{
    public function test_the_importer_resolves_the_references_of_the_extractor_it_is_given(): void
    {
        $rules = $this->rules();

        $report = $this->importer($rules)
            ->import($this->parser(), $this->dashes(), 'doc', $this->game(), 'fr_FR', true);

        self::assertSame(['8-1-3'], $rules['8-1']->getOutgoingRefs());
        self::assertSame(['8-1'], $rules['8-1-3']->getIncomingRefs());
        self::assertSame([], $rules['100']->getIncomingRefs(), 'le défaut a été lu à côté de l\'extracteur passé');
        self::assertSame(2, $report->referencesResolved);
    }

    public function test_the_default_extractor_still_resolves_what_it_resolved(): void
    {
        $rules = $this->rules();

        $report = $this->importer($rules)
            ->import($this->parser(), new RuleReferenceExtractor(), 'doc', $this->game(), 'en_EN', true);

        self::assertSame(['100'], $rules['8-1']->getOutgoingRefs());
        self::assertSame([], $rules['8-1-3']->getIncomingRefs());
        self::assertSame(1, $report->referencesResolved);
    }

    public function test_a_command_that_overrides_the_extractor_sees_its_own_references_resolved(): void
    {
        $output = $this->display($this->command($this->dashes()));

        self::assertStringContainsString('2 cross-reference(s) resolved, 0 dangling.', $output);
    }

    /**
     * Une commande qui ne déclare rien garde le défaut : la même ligne de rapport qu'avant le contrat.
     */
    public function test_a_command_that_declares_nothing_keeps_the_default(): void
    {
        $output = $this->display($this->command(null));

        self::assertStringContainsString('1 cross-reference(s) resolved, 0 dangling.', $output);
    }

    private function display(AbstractImportRulesCommand $command): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'rules');
        file_put_contents($path, 'doc');

        try {
            $tester = new CommandTester($command);
            $tester->execute(['--path' => $path, '--dry-run' => true]);
        } finally {
            unlink($path);
        }

        self::assertSame(0, $tester->getStatusCode());

        return $tester->getDisplay();
    }

    private function command(?RuleReferenceExtractorInterface $extractor): AbstractImportRulesCommand
    {
        $games = $this->createStub(GameRepository::class);
        $games->method('findOneBy')->willReturn($this->game());

        $command = new class (
            '/',
            $this->createStub(EntityManagerInterface::class),
            $games,
            $this->importer($this->rules()),
        ) extends AbstractImportRulesCommand {
            public ?RuleReferenceExtractorInterface $extractor = null;
            public ?RulebookParserInterface $rulebook = null;

            protected function gameName(): string
            {
                return 'Test Game';
            }

            protected function gameSlug(): string
            {
                return 'test_game';
            }

            protected function documentPath(string $locale): ?string
            {
                return null;
            }

            protected function referenceLocale(): string
            {
                return 'fr_FR';
            }

            protected function parser(): RulebookParserInterface
            {
                return $this->rulebook ?? throw new \LogicException('no parser');
            }

            protected function referenceExtractor(): RuleReferenceExtractorInterface
            {
                return $this->extractor ?? parent::referenceExtractor();
            }
        };
        $command->setName('test:rules:import');
        $command->extractor = $extractor;
        $command->rulebook = $this->parser();

        return $command;
    }

    /** Une grammaire de plugin : des numéros à tirets, cités nus dans le texte. */
    private function dashes(): RuleReferenceExtractorInterface
    {
        return new class () implements RuleReferenceExtractorInterface {
            public function extract(string $text): array
            {
                preg_match_all('/\b\d+(?:-\d+)+\b/', $text, $matches);

                return array_values(array_unique($matches[0]));
            }
        };
    }

    /**
     * @param array<GameRule> $rules
     */
    private function importer(array $rules): RulebookImporter
    {
        $repository = $this->createStub(GameRuleRepository::class);
        $repository->method('findBy')->willReturn(array_values($rules));

        return new RulebookImporter($this->createStub(EntityManagerInterface::class), $repository);
    }

    /**
     * Les règles existent déjà en base : l'importeur les met à jour en place, et le test garde
     * la main dessus pour lire leurs renvois.
     *
     * @return array{'100': GameRule, '8-1': GameRule, '8-1-3': GameRule}
     */
    private function rules(): array
    {
        $rule = fn (string $index): GameRule => (new GameRule())->setGame($this->game())->setRuleIndex($index);

        return ['100' => $rule('100'), '8-1' => $rule('8-1'), '8-1-3' => $rule('8-1-3')];
    }

    private function parser(): RulebookParserInterface
    {
        return new class () implements RulebookParserInterface {
            public function parse(string $contents): RulebookParseResult
            {
                $entry = static fn (string $index, string $text, int $position): ParsedRule => new ParsedRule(
                    ruleIndex: $index,
                    kind: RuleKind::Rule,
                    text: $text,
                    title: null,
                    depth: 1,
                    parentIndex: null,
                    sectionIndex: null,
                    partIndex: null,
                    position: $position,
                    sourceLine: $position + 1,
                );

                return new RulebookParseResult([
                    $entry('100', 'A rule.', 0),
                    $entry('8-1', 'Voir 8-1-3, and see rule 100.', 1),
                    $entry('8-1-3', 'Une règle (voir 8-1).', 2),
                ], [], 0, null);
            }
        };
    }

    private function game(): Game
    {
        return (new Game())->setName('Test Game')->setSlug('test_game');
    }
}
