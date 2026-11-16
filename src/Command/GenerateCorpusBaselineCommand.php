<?php

declare(strict_types=1);

namespace App\Command;

use App\Core\Deck\Baseline\CorpusBaseline;
use App\Core\Deck\Baseline\CorpusBaselineBuilder;
use App\Core\Deck\Baseline\CorpusBaselineStore;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Service\DeckAnalyseService;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console app:deck:baseline --game=riftbound` — measures every KPI field across a
 * game's whole deck corpus and writes the distribution to `resources/deck-baseline/{slug}.json`.
 *
 * This is the command half of the answer to `docs/getdesign.md` §20, and the reason the
 * threshold it produces is allowed to exist at all: **it is measured, not chosen**. Nothing
 * here decides that 0,7 is good. It counts what twenty decks actually do, publishes the five
 * order statistics and the raw values behind them, and stamps the result with its date, its
 * sample and the algorithm version that produced it.
 *
 * Generic like `app:deck:analyse`, and for the same reason: `DeckAnalyseService` resolves the
 * analyser from the game slug, so no game is named here. A second plugin gets a baseline the
 * day it gets an analyser.
 *
 * ```bash
 * php bin/console app:deck:baseline --game=riftbound
 * php bin/console app:deck:baseline --game=riftbound --dry-run   # measure, write nothing
 * php bin/console app:deck:baseline --game=riftbound --note="listes préconstruites"
 * ```
 *
 * **Nothing is persisted in the database.** The decks are analysed through
 * `DeckAnalyseService::compute()`, which writes no version — a baseline run that appended
 * twenty rows to every deck's history would make the history unreadable, and the baseline is
 * a measurement of the corpus, not an event in a deck's life.
 */
#[AsCommand(
    name: 'app:deck:baseline',
    description: 'Measures the corpus-wide distribution of every KPI field and writes the baseline file',
)]
final class GenerateCorpusBaselineCommand extends Command
{
    public function __construct(
        private readonly DeckRepository $deckRepository,
        private readonly GameRepository $gameRepository,
        private readonly DeckAnalyseService $analyseService,
        private readonly CorpusBaselineBuilder $builder,
        private readonly CorpusBaselineStore $store,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('game', 'g', InputOption::VALUE_REQUIRED, 'Game slug whose corpus is measured')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Measure and report, write no file')
            ->addOption('note', null, InputOption::VALUE_REQUIRED, 'Sentence appended to the stored provenance')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $slug = $input->getOption('game');
        if (!\is_string($slug) || $slug === '') {
            $io->error('--game est obligatoire : une ligne de base porte sur le corpus d’un jeu.');

            return Command::FAILURE;
        }

        $game = $this->gameRepository->findOneBy(['slug' => $slug]);
        if ($game === null) {
            $io->error(sprintf('Aucun jeu de slug « %s ».', $slug));

            return Command::FAILURE;
        }

        $decks = $this->deckRepository->findBy(['game' => $game], ['name' => 'ASC']);
        if ($decks === []) {
            // The import command of a game is not derivable from its slug (`one_piece` imports
            // with `onepiece:decks:import`), so the message names the step, not a command.
            $io->error(sprintf('Aucun deck pour « %s » — importer ses listes d’abord (`make db`).', $slug));

            return Command::FAILURE;
        }

        return $this->measure($io, $input, $slug, $decks);
    }

    /**
     * @param list<Deck> $decks
     */
    private function measure(SymfonyStyle $io, InputInterface $input, string $slug, array $decks): int
    {
        $corpus = [];
        $algorithmVersion = '';
        $failures = [];

        $io->progressStart(\count($decks));
        foreach ($decks as $deck) {
            try {
                $corpus[(string) $deck->getName()] = $this->analyseService->compute($deck);
                $algorithmVersion = $this->analyseService->algorithmVersionFor($deck);
            } catch (\RuntimeException $exception) {
                // Same rule as `app:deck:analyse`: one unanalysable deck must not cost the
                // measurement of the other nineteen. It costs its own row in the corpus, and
                // the count published in the file says so.
                $failures[] = sprintf('%s : %s', $deck->getName(), $exception->getMessage());
            }

            $io->progressAdvance();
        }
        $io->progressFinish();

        if ($corpus === []) {
            $io->error('Aucun deck analysable.');
            $io->listing($failures);

            return Command::FAILURE;
        }

        $baseline = $this->builder->build(
            game: $slug,
            algorithmVersion: $algorithmVersion,
            corpus: $corpus,
            provenance: $this->provenance($decks, \count($corpus), $input->getOption('note')),
        );

        return $this->report($io, $input, $baseline, $failures);
    }

    /**
     * What the corpus **is**, derived from the decks rather than asserted about them.
     *
     * Rule 3 of the step demands the sample's limitation live in the payload and not only in a
     * document, so it is composed here from two counts the database actually holds — imported
     * lists against decks built in the application — plus an optional operator note. The last
     * sentence is the one that matters and it is true by construction: a fixed set of lists
     * shipped with a plugin is a sample of *construction*, and no amount of it becomes a
     * sample of a metagame.
     *
     * @param list<Deck> $decks
     */
    private function provenance(array $decks, int $measured, mixed $note): string
    {
        $imported = 0;
        foreach ($decks as $deck) {
            if ($deck->isImported()) {
                ++$imported;
            }
        }

        $sentence = sprintf(
            '%d liste(s) mesurée(s) sur %d en base (%d importée(s), %d construite(s) dans l’application). '
            . 'Échantillon de construction, pas un échantillon de méta : les quantiles décrivent ces listes-là.',
            $measured,
            \count($decks),
            $imported,
            \count($decks) - $imported,
        );

        return \is_string($note) && $note !== '' ? $sentence . ' ' . $note : $sentence;
    }

    /**
     * @param list<string> $failures
     */
    private function report(
        SymfonyStyle $io,
        InputInterface $input,
        CorpusBaseline $baseline,
        array $failures,
    ): int {
        $undefined = 0;
        $partial = 0;
        foreach ($baseline->distributions as $distribution) {
            if ($distribution->count() === 0) {
                ++$undefined;
            } elseif ($distribution->count() < $baseline->deckCount()) {
                ++$partial;
            }
        }

        $io->definitionList(
            ['Jeu' => $baseline->game],
            ['Algorithme' => $baseline->algorithmVersion],
            ['Format' => $baseline->schemaVersion],
            ['Decks mesurés' => (string) $baseline->deckCount()],
            ['Chemins distribués' => (string) \count($baseline->distributions)],
            ['dont partiels' => sprintf('%d (absents d’au moins un deck)', $partial)],
            ['dont sans valeur' => sprintf('%d (`null` partout — le corpus ne répond pas)', $undefined)],
            ['Provenance' => $baseline->provenance],
        );

        if ($failures !== []) {
            $io->warning('Decks non analysés :');
            $io->listing($failures);
        }

        if ($input->getOption('dry-run')) {
            $io->note('--dry-run : rien n’a été écrit.');

            return Command::SUCCESS;
        }

        $io->success(sprintf('Ligne de base écrite dans %s', $this->store->save($baseline)));

        return Command::SUCCESS;
    }
}
