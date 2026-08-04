<?php

declare(strict_types=1);

namespace App\Command;

use App\Core\Deck\Baseline\CorpusBaseline;
use App\Core\Deck\Baseline\CorpusBaselineStore;
use App\Core\Deck\Baseline\CorpusPosition;
use App\Core\Deck\Baseline\CorpusPositionReader;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Service\DeckAnalyseService;
use App\Repository\DeckRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console app:deck:position --deck="Zed Champion Deck"` — situates one deck in the
 * corpus, field by field, against the stored baseline.
 *
 * It answers "where does this deck sit" and refuses to answer "is this deck good". Every row
 * is a rank and a denominator; there is no colour, no severity and no adjective anywhere in
 * the output, because the corpus supplies a position and nothing supplies a scale
 * (`PROJECT_GUIDELINES.md`, and KPI 16 on why there is no 0–100 score).
 *
 * ```bash
 * php bin/console app:deck:position --deck="Zed Champion Deck"
 * php bin/console app:deck:position --deck=12 --path=runeEconomy.curveClearedTurn
 * php bin/console app:deck:position --deck=12 --extremes      # first and last decile only
 * php bin/console app:deck:position --deck=12 --format=json
 * ```
 *
 * **The deck is re-analysed rather than read from `deck_analyse`.** The position is computed
 * at read time by design — nothing stores it — and re-running the analyser is what makes the
 * answer describe the deck as it stands now rather than as it stood at the last
 * `app:deck:analyse`.
 */
#[AsCommand(
    name: 'app:deck:position',
    description: 'Situates a deck against the corpus baseline, field by field',
)]
final class ReadCorpusPositionCommand extends Command
{
    /** Rows shown by default; the full sweep is 680 paths on Riftbound, which is a file, not a screen. */
    private const DEFAULT_LIMIT = 40;

    public function __construct(
        private readonly DeckRepository $deckRepository,
        private readonly DeckAnalyseService $analyseService,
        private readonly CorpusBaselineStore $store,
        private readonly CorpusPositionReader $reader,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('deck', 'd', InputOption::VALUE_REQUIRED, 'Deck id or exact name')
            ->addOption('path', 'p', InputOption::VALUE_REQUIRED, 'Restrict to paths containing this fragment')
            ->addOption('extremes', null, InputOption::VALUE_NONE, 'Only the fields where the deck is lowest or highest')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Rows shown', (string) self::DEFAULT_LIMIT)
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'table or json', 'table')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $deck = $this->resolveDeck($input->getOption('deck'));
        if ($deck === null) {
            $io->error('--deck est obligatoire, et doit désigner un deck par id ou par nom exact.');

            return Command::FAILURE;
        }

        $game = $deck->getGame();
        $baseline = $game === null ? null : $this->store->load((string) $game->getSlug());
        if (!$baseline instanceof CorpusBaseline) {
            $io->error(sprintf(
                'Aucune ligne de base pour ce jeu — lancer `app:deck:baseline --game=%s`.',
                $game?->getSlug() ?? '?',
            ));

            return Command::FAILURE;
        }

        $report = $this->reader->report(
            $this->analyseService->compute($deck),
            $baseline,
            $this->analyseService->algorithmVersionFor($deck),
        );

        if ($input->getOption('format') === 'json') {
            $output->writeln((string) json_encode($report, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE));

            return Command::SUCCESS;
        }

        return $this->table($io, $input, $deck, $baseline, $report);
    }

    /**
     * @param array<string, mixed> $report
     */
    private function table(
        SymfonyStyle $io,
        InputInterface $input,
        Deck $deck,
        CorpusBaseline $baseline,
        array $report,
    ): int {
        /** @var array<string, array<string, mixed>> $positions */
        $positions = $report['positions'];
        $positions = $this->filter($positions, $input);

        $limit = max(1, (int) $input->getOption('limit'));
        $io->title(sprintf('%s — position dans le corpus', (string) $deck->getName()));
        $io->table(
            ['Chemin', 'Valeur', 'Rang', 'min', 'Q1', 'méd.', 'Q3', 'max'],
            array_map($this->row(...), array_slice($positions, 0, $limit)),
        );

        $io->writeln($this->footer($baseline, $report, \count($positions), $limit));

        return Command::SUCCESS;
    }

    /**
     * @param array<string, array<string, mixed>> $positions
     *
     * @return array<string, array<string, mixed>>
     */
    private function filter(array $positions, InputInterface $input): array
    {
        $fragment = $input->getOption('path');
        if (\is_string($fragment) && $fragment !== '') {
            $positions = array_filter(
                $positions,
                static fn (string $path): bool => str_contains($path, $fragment),
                \ARRAY_FILTER_USE_KEY,
            );
        }

        if (!$input->getOption('extremes')) {
            return $positions;
        }

        // Lowest or highest of the corpus — an order statistic, not a verdict. A deck alone at
        // the top of a field is the one fact a distribution of twenty can state without
        // pretending to a precision it does not have.
        //
        // A **flat** field is excluded, and that is what makes the option useful rather than
        // noisy: 220 of the 680 Riftbound paths have `min == max`, so every deck is
        // simultaneously first and last on all of them. Being tied with nineteen others is not
        // an extreme, it is the absence of one.
        return array_filter($positions, static function (array $position): bool {
            $of = (int) $position['of'];
            if ($of < 2 || $position['min'] === $position['max'] || $position['value'] === null) {
                return false;
            }

            return $position['atOrBelow'] === 1 || $position['atOrBelow'] === $of;
        });
    }

    /**
     * @param array<string, mixed> $position
     *
     * @return list<string>
     */
    private function row(array $position): array
    {
        $format = static fn (mixed $value): string => $value === null ? '—' : rtrim(rtrim(number_format(
            (float) $value,
            4,
            ',',
            ' ',
        ), '0'), ',');

        return [
            (string) $position['path'],
            $format($position['value']) . ($position['outsideRange'] === true ? ' *' : ''),
            $position['value'] === null
                ? sprintf('— (%d sans réponse)', (int) $position['undefined'])
                : sprintf('%d/%d', (int) $position['atOrBelow'], (int) $position['of']),
            $format($position['min']),
            $format($position['q1']),
            $format($position['median']),
            $format($position['q3']),
            $format($position['max']),
        ];
    }

    /**
     * The denominator, the date and the caveat, printed every time. A rank shown without them
     * is the exact reading the step forbids — a threshold whose sample nobody sees.
     *
     * @param array<string, mixed> $report
     */
    private function footer(CorpusBaseline $baseline, array $report, int $shown, int $limit): string
    {
        $lines = [sprintf(
            "\n%d chemin(s) situé(s), %d affiché(s). Ligne de base du %s, %d decks, algorithme %s.\n%s",
            $shown,
            min($shown, $limit),
            $baseline->generatedAt->format('Y-m-d'),
            $baseline->deckCount(),
            $baseline->algorithmVersion,
            $baseline->provenance,
        )];

        if ($report['algorithmDrift'] === true) {
            $lines[] = sprintf(
                '<comment>La ligne de base a été mesurée avec l’algorithme %s, ce deck vient d’un autre : '
                . 'régénérer avant de lire ces rangs.</comment>',
                $baseline->algorithmVersion,
            );
        }

        /** @var list<string> $unknown */
        $unknown = $report['unknownPaths'];
        if ($unknown !== []) {
            $lines[] = sprintf(
                '<comment>%d champ(s) que la ligne de base ne connaît pas — elle précède un KPI. '
                . 'Premiers : %s</comment>',
                \count($unknown),
                implode(', ', \array_slice($unknown, 0, 5)),
            );
        }

        $lines[] = '<info>* = hors de l’étendue du corpus.</info> Un rang est un fait, pas une appréciation.';

        return implode("\n", $lines);
    }

    private function resolveDeck(mixed $reference): ?Deck
    {
        if (!\is_string($reference) || $reference === '') {
            return null;
        }

        return ctype_digit($reference)
            ? $this->deckRepository->find((int) $reference)
            : $this->deckRepository->findOneBy(['name' => $reference]);
    }
}
