<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Plugin\Riftbound\Service\RuleImport\RulebookImporter;
use App\Plugin\Riftbound\Service\RuleImport\RulebookImportReport;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console riftbound:rules:import` — loads `document/RiftboundCoreRules_en_EN.md`
 * into `game_rules` / `game_rule_texts`, so that every rule the project cites by number is
 * a row something can link to.
 *
 * Run by `make db` after `riftbound:game:create`: the rules hang off a game, and the game
 * is created there.
 *
 * Idempotent — re-running after a rulebook revision updates in place and drops what left
 * the document.
 *
 * `--locale=fr_FR` imports the French document as a translation: it attaches text to
 * numbers the English import already created and creates none of its own. That is not
 * wired into `make db` yet, because the French document translates an older revision and
 * would ship a rules browser that silently mixes two versions of the game.
 */
#[AsCommand(
    name: 'riftbound:rules:import',
    description: 'Imports the Riftbound core rules document as GameRule/GameRuleText rows',
)]
final class RiftboundImportRulesCommand extends Command
{
    private const GAME_NAME = 'Riftbound';

    /**
     * The locale that owns the structure. `.junie/agent.riftbound.json` names the English
     * document authoritative and the French one translation-only; this constant is where
     * that statement becomes behaviour.
     */
    private const REFERENCE_LOCALE = 'en_EN';

    private const DOCUMENT_PATH = '/src/Plugin/Riftbound/document/RiftboundCoreRules_%s.md';

    public function __construct(
        private readonly string $projectDir,
        private readonly EntityManagerInterface $entityManager,
        private readonly GameRepository $gameRepository,
        private readonly RulebookImporter $importer,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'locale',
            null,
            InputOption::VALUE_REQUIRED,
            'Locale of the rulebook to import, named as the document names itself',
            self::REFERENCE_LOCALE,
        );
        $this->addOption(
            'path',
            null,
            InputOption::VALUE_REQUIRED,
            'Rulebook document to read (defaults to the plugin document for that locale)',
        );
        $this->addOption(
            'dry-run',
            null,
            InputOption::VALUE_NONE,
            'Parse and report without writing anything to the database',
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $locale = (string) $input->getOption('locale');
        $path = (string) ($input->getOption('path') ?? '')
            ?: $this->projectDir . sprintf(self::DOCUMENT_PATH, $locale);

        $game = $this->gameRepository->findOneBy(['name' => self::GAME_NAME]);
        if ($game === null) {
            $io->error(sprintf(
                'Game "%s" not found — run `php bin/console riftbound:game:create` first.',
                self::GAME_NAME,
            ));

            return Command::FAILURE;
        }

        if (!is_file($path)) {
            $io->error(sprintf('Rulebook not found: %s', $path));

            return Command::FAILURE;
        }

        $report = $this->importer->import(
            (string) file_get_contents($path),
            $game,
            $locale,
            $locale === self::REFERENCE_LOCALE,
        );

        return $this->report($io, $report, $locale, (bool) $input->getOption('dry-run'));
    }

    private function report(
        SymfonyStyle $io,
        RulebookImportReport $report,
        string $locale,
        bool $dryRun,
    ): int {
        if ($dryRun) {
            $this->entityManager->clear();
            $io->note('Dry run: nothing was written to the database.');
        } else {
            $this->entityManager->flush();
        }

        $io->table(['', 'Created', 'Updated', 'Removed'], [
            ['Rules', $report->rulesCreated, $report->rulesUpdated, $report->removed],
            ['Texts (' . $locale . ')', $report->textsCreated, $report->textsUpdated, '-'],
        ]);
        $io->writeln(sprintf(' %d cross-references resolved.', $report->referencesResolved));

        $this->reportGaps($io, $report);

        $io->success(sprintf('Riftbound rules imported for locale "%s".', $locale));

        return Command::SUCCESS;
    }

    /**
     * Everything the import could not account for.
     *
     * Warnings and not failures: a dangling citation costs one missing link, an untranslated
     * number costs one paragraph in one language. Both are conditions of the source
     * documents, not of this code — but an import that reported only its successes would
     * make them invisible, which is how a corpus rots quietly.
     */
    private function reportGaps(SymfonyStyle $io, RulebookImportReport $report): void
    {
        if ($report->unrecognisedLines !== []) {
            $io->warning(sprintf(
                '%d line(s) matched no known form and were skipped — the document layout may '
                . 'have changed.',
                count($report->unrecognisedLines),
            ));
            $io->table(['Line', 'Content'], array_map(
                static fn (array $line): array => [$line['line'], mb_substr($line['content'], 0, 90)],
                array_slice($report->unrecognisedLines, 0, 20),
            ));
        }

        if ($report->danglingReferences !== []) {
            $io->warning(sprintf(
                '%d cross-reference(s) cite a number no rule carries — they are stored as '
                . 'plain text, never as a dead link.',
                count($report->danglingReferences),
            ));
            $io->listing(array_map(
                static fn (array $ref): string => sprintf('%s cites %s', $ref['from'], $ref['to']),
                array_slice($report->danglingReferences, 0, 20),
            ));
        }

        if ($report->unmatchedIndexes !== []) {
            $io->warning(sprintf(
                '%d translated rule(s) carry a number the reference document does not — this '
                . 'locale translates an older revision.',
                count($report->unmatchedIndexes),
            ));
            $io->listing(array_slice($report->unmatchedIndexes, 0, 20));
        }
    }
}
