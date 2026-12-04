<?php

declare(strict_types=1);

namespace App\Core\Rule\Import;

use App\Core\Game\Entity\Game;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `{game}:rules:import` — loads a game's rulebook into `game_rules` / `game_rule_texts`.
 *
 * Everything a rulebook import does is the same for every game: read a document, parse it,
 * upsert, drop what left, and report what could not be accounted for. What differs is four
 * declarations — the game, where its document lives, which locale is authoritative, and
 * which format it is written in — plus, when its document cites in a grammar of its own, how it
 * cites. So the plugins declare those things and this class
 * does the rest; a plugin command is thirty lines of statement about its own document.
 *
 * It lives in `Core/` for the same reason `GameRule` does: every TCG ships a numbered
 * rulebook. It names no game and imports nothing from `Plugin/`.
 *
 * Idempotent — re-running after a revision updates in place and drops what left the
 * document.
 */
abstract class AbstractImportRulesCommand extends Command
{
    public function __construct(
        protected readonly string $projectDir,
        protected readonly EntityManagerInterface $entityManager,
        protected readonly GameRepository $gameRepository,
        protected readonly RulebookImporter $importer,
    ) {
        parent::__construct();
    }

    /** Display name of the game, as it appears (or will appear) in the `game` table. */
    abstract protected function gameName(): string;

    /** Plugin key of `.agent/plugin.md` — `riftbound`, `magic`… */
    abstract protected function gameSlug(): string;

    /**
     * Project-relative path of the document holding this locale.
     *
     * The plugin resolves it rather than declaring a `%s` pattern, because the three
     * rulebooks here do not agree on how to name a translation: Riftbound suffixes the
     * locale (`RiftboundCoreRules_fr_FR.md`), Cyberpunk names each file in its own language
     * (`CyberpunkTCG_ReglesCompletes_FR.md`), and Magic has one document and no translation.
     * A pattern would have forced the odd one out to smuggle a filename into the `locale`
     * column, where it would then be stored as if it were a language.
     *
     * Returns null when the plugin has no document for that locale.
     */
    abstract protected function documentPath(string $locale): ?string;

    /**
     * The locale that owns the structure — which numbers exist, how they nest, what cites
     * what. Every other locale attaches text to numbers this one created, and creates none
     * of its own. See `RulebookImporter`.
     */
    abstract protected function referenceLocale(): string;

    abstract protected function parser(): RulebookParserInterface;

    /**
     * How this document cites one of its own rules — the grammar belongs to the document, so a
     * plugin whose rulebook cites otherwise overrides this (ADR 0181).
     *
     * Not abstract: the default is the Core's `RuleReferenceExtractor`, what every import used
     * before the contract existed, so a command that declares nothing keeps the links it had.
     */
    protected function referenceExtractor(): RuleReferenceExtractorInterface
    {
        return new RuleReferenceExtractor();
    }

    protected function configure(): void
    {
        $this->addOption(
            'locale',
            null,
            InputOption::VALUE_REQUIRED,
            'Locale of the rulebook to import, named as the document names itself',
            $this->referenceLocale(),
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
        $declared = $this->documentPath($locale);
        $path = (string) ($input->getOption('path') ?? '')
            ?: ($declared === null ? null : $this->projectDir . $declared);

        if ($path === null || $path === '') {
            $io->error(sprintf(
                '%s has no rulebook document for locale "%s".',
                $this->gameName(),
                $locale,
            ));

            return Command::FAILURE;
        }

        if (!is_file($path)) {
            $io->error(sprintf('Rulebook not found: %s', $path));

            return Command::FAILURE;
        }

        $report = $this->importer->import(
            $this->parser(),
            $this->referenceExtractor(),
            (string) file_get_contents($path),
            $this->game($io),
            $locale,
            $locale === $this->referenceLocale(),
        );

        return $this->report($io, $report, $locale, (bool) $input->getOption('dry-run'));
    }

    /**
     * The game the rules hang off, created if it does not exist yet.
     *
     * Created here, and not left to a `{game}:game:create` the way Riftbound's cards are,
     * because for a plugin whose only asset is a rulebook there is nothing else to create it
     * — Magic and Cyberpunk have no card corpus in this repository. Refusing to import until
     * some other command has run would mean refusing to import at all.
     */
    private function game(SymfonyStyle $io): Game
    {
        $game = $this->gameRepository->findOneBy(['slug' => $this->gameSlug()]);
        if ($game !== null) {
            return $game;
        }

        $game = (new Game())->setName($this->gameName())->setSlug($this->gameSlug());
        $this->entityManager->persist($game);
        $io->note(sprintf('Game "%s" did not exist and was created.', $this->gameName()));

        return $game;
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

        // Both halves on one line, always. "0 dangling" and "0 dangling out of 0 resolved" are
        // different answers, and the second is a pattern that stopped matching anything.
        $io->writeln(sprintf(
            ' %d cross-reference(s) resolved, %d dangling.',
            $report->referencesResolved,
            count($report->danglingReferences),
        ));

        // Printed only when there are some: a rulebook whose titles are all numbered has no such citation to count.
        if ($report->headingReferencesResolved > 0) {
            $io->writeln(sprintf(
                ' %d citation(s) of an unnumbered title resolved to their section and title.',
                $report->headingReferencesResolved,
            ));
        }

        // The revision the document declares. Printed for every locale — a translation says
        // which revision IT translates, even though only the reference one writes the column.
        $io->writeln($report->version === null
            ? ' Rulebook revision: not declared by this document.'
            : sprintf(' Rulebook revision: %s.', $report->version));

        if ($report->proseLines > 0) {
            $io->writeln(sprintf(
                ' %d line(s) of document prose skipped — preamble, appendix or glossary, none of'
                . ' which carries a rule number.',
                $report->proseLines,
            ));
        }

        $this->reportGaps($io, $report);

        $io->success(sprintf('%s rules imported for locale "%s".', $this->gameName(), $locale));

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
                . 'locale translates a different revision.',
                count($report->unmatchedIndexes),
            ));
            $io->listing(array_slice($report->unmatchedIndexes, 0, 20));
        }
    }
}
