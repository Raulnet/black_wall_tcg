<?php

declare(strict_types=1);

namespace App\Command;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckAnalyse;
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
 * `php bin/console app:deck:analyse` — runs the hypergeometric analysis over the decks and
 * stores a new `DeckAnalyse` version for each.
 *
 * **Generic on purpose, and it is the first command that is.** Every other command of the
 * project lives under `src/Plugin/Riftbound/Command/` because it reads a Riftbound file or
 * a Riftbound dictionary. This one reads neither: `DeckAnalyseService` already resolves the
 * analyser from `Game::getSlug()`, so the command never names a game, and a second plugin
 * becomes analysable here without a line changing. That is the same boundary
 * `.agent/architecture.md` draws — the Core dispatches, the plugin computes.
 *
 * Until now nothing consumed `DeckAnalyse` at all: the only way to run an analysis was a
 * throwaway PHP script, which is exactly why the payload examples in the plugin
 * documentation had to be produced by hand.
 *
 * ```bash
 * php bin/console app:deck:analyse                        # every deck of every game
 * php bin/console app:deck:analyse --deck=12              # one deck, by id
 * php bin/console app:deck:analyse --deck="Zed Champion Deck"
 * php bin/console app:deck:analyse --game=riftbound       # one game
 * php bin/console app:deck:analyse --game=one_piece
 * php bin/console app:deck:analyse --deck=12 --replace    # redo v3 instead of writing v4
 * php bin/console app:deck:analyse --deck=12 --on-the-draw
 * ```
 *
 * **The parameters are the analyser's, not the command's**: `--turns` and `--on-the-draw` are handed over as they are,
 * and a game whose analyser does not read one refuses it, deck by deck — One Piece's reads `onThePlay` only and
 * refuses `--turns` (one-piece E3/4.1).
 */
#[AsCommand(
    name: 'app:deck:analyse',
    description: 'Runs the deck analysis and stores a new DeckAnalyse version per deck',
)]
final class AnalyseDecksCommand extends Command
{
    public function __construct(
        private readonly DeckRepository $deckRepository,
        private readonly GameRepository $gameRepository,
        private readonly DeckAnalyseService $analyseService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'deck',
            'd',
            InputOption::VALUE_REQUIRED,
            'Analyse a single deck, given its id or its exact name',
        );
        $this->addOption(
            'game',
            'g',
            InputOption::VALUE_REQUIRED,
            'Restrict to one game, given its slug',
        );
        $this->addOption(
            'replace',
            null,
            InputOption::VALUE_NONE,
            'Overwrite the newest version instead of appending a new one',
        );
        $this->addOption(
            'turns',
            null,
            InputOption::VALUE_REQUIRED,
            'Analysis window, e.g. "1,2,3,4,5,6" or "1-12" — the analyser\'s default applies when absent;'
            . ' a game whose analyser fixes its turns refuses it',
        );

        $this->addOption(
            'on-the-draw',
            null,
            InputOption::VALUE_NONE,
            'Analyse as the player going second — what that changes is the game analyser\'s;'
            . ' a game whose analyser does not read it refuses it',
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $decks = $this->resolveDecks($input);
        } catch (\InvalidArgumentException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        if ($decks === []) {
            $io->error('No deck matches — import the game\'s deck lists first (`make db` imports every game\'s).');

            return Command::FAILURE;
        }

        return $this->report($io, $this->runAll($io, $decks, $input), count($decks));
    }

    /**
     * La fenêtre d'analyse, `"1,2,3"` ou `"1-12"`, et **vide quand rien n'est passé**.
     *
     * Vide plutôt que défautée, pour la raison qui vaut déjà pour `--on-the-draw` : l'analyseur
     * possède ses propres défauts ancrés dans les règles, et en écrire un second ici en ferait
     * deux endroits à tenir d'accord.
     *
     * **Élargir la fenêtre ne rend pas l'analyse plus vraie plus longtemps.** Au-delà de
     * `deckExhaustion.validThroughTurn`, les réponses de ressources cessent de bouger — le Rune
     * Deck est vidé — et celles de pioche finissent par porter sur une pile qui n'existe plus
     * (431.2). Le KPI 12 publie les deux horizons ; cette option ne les repousse pas, elle rend
     * seulement visible ce qui se passe après.
     *
     * @return list<int>
     */
    private function turns(mixed $spec): array
    {
        $spec = trim((string) ($spec ?? ''));
        if ($spec === '') {
            return [];
        }

        if (preg_match('/^(\d+)\s*-\s*(\d+)$/', $spec, $bounds) === 1) {
            $from = (int) $bounds[1];
            $to = (int) $bounds[2];
            if ($from < 1 || $to < $from) {
                throw new \InvalidArgumentException(sprintf('Fenêtre "%s" : bornes incohérentes.', $spec));
            }

            return range($from, $to);
        }

        $turns = [];
        foreach (explode(',', $spec) as $piece) {
            $turn = trim($piece);
            if ($turn === '' || preg_match('/^\d+$/', $turn) !== 1 || (int) $turn < 1) {
                throw new \InvalidArgumentException(sprintf('Fenêtre "%s" : "%s" n\'est pas un tour.', $spec, $turn));
            }

            $turns[] = (int) $turn;
        }

        return $turns;
    }

    /**
     * @param list<Deck> $decks
     *
     * @return array{rows: list<array<int, string|int>>, failures: list<string>}
     */
    private function runAll(SymfonyStyle $io, array $decks, InputInterface $input): array
    {
        // Left empty rather than defaulted: the analyser owns its rules-grounded defaults,
        // and passing `['onThePlay' => true]` here would silently duplicate them in a second
        // place. Only an explicit flag puts anything in this array.
        $parameters = [];
        if ($input->getOption('on-the-draw')) {
            $parameters['onThePlay'] = false;
        }

        $turns = $this->turns($input->getOption('turns'));
        if ($turns !== []) {
            $parameters['turns'] = $turns;
        }

        $replace = (bool) $input->getOption('replace');

        $rows = [];
        $failures = [];
        $io->progressStart(count($decks));

        foreach ($decks as $deck) {
            try {
                $rows[] = $this->row($this->analyseService->analyse($deck, $parameters, $replace));
            } catch (\RuntimeException $exception) {
                // One unanalysable deck must not abort the batch: a full run should still
                // tell you about every other deck. The catch is `\RuntimeException` rather
                // than a list of classes because the interesting ones are game-specific —
                // `UnsupportedDeckAnalyseException` is the Core's, a rejected sideboard
                // substitution is Riftbound's — and a generic command that named a plugin
                // exception would be the leak `.agent/architecture.md` forbids.
                $failures[] = sprintf('%s: %s', $deck->getName(), $exception->getMessage());
            }

            $io->progressAdvance();
        }

        $io->progressFinish();

        return ['rows' => $rows, 'failures' => $failures];
    }

    /**
     * @return array<int, string|int>
     */
    private function row(DeckAnalyse $analyse): array
    {
        $cards = $analyse->getCards();
        $copies = 0;
        foreach ($cards as $section) {
            $copies += array_sum($section);
        }

        return [
            (string) $analyse->getDeck()?->getName(),
            $analyse->getVersion(),
            (string) $analyse->getAlgorithmVersion(),
            $copies,
            $analyse->getComputedAt()?->format('Y-m-d H:i:s') ?? '',
        ];
    }

    /**
     * @param array{rows: list<array<int, string|int>>, failures: list<string>} $outcome
     */
    private function report(SymfonyStyle $io, array $outcome, int $requested): int
    {
        if ($outcome['rows'] !== []) {
            $io->table(['Deck', 'Version', 'Algorithm', 'Cards', 'Computed at'], $outcome['rows']);
        }

        foreach ($outcome['failures'] as $failure) {
            $io->error($failure);
        }

        if ($outcome['failures'] !== []) {
            return Command::FAILURE;
        }

        $io->success(sprintf('%d deck%s analysed.', $requested, $requested === 1 ? '' : 's'));

        return Command::SUCCESS;
    }

    /**
     * `--deck` accepts an id or an exact name, in that order: deck names hold spaces and
     * commas, so quoting one is normal and an id is what a script will use.
     *
     * A numeric argument that matches no id falls through to the name lookup rather than
     * failing, because nothing forbids naming a deck "2024".
     *
     * @return list<Deck>
     *
     * @throws \InvalidArgumentException when a named deck or game does not exist — an empty
     *                                   result would read as "nothing to do", which is a
     *                                   different answer from "you asked for the wrong thing"
     */
    private function resolveDecks(InputInterface $input): array
    {
        $wanted = $input->getOption('deck');
        if ($wanted !== null) {
            return [$this->resolveDeck((string) $wanted)];
        }

        $slug = $input->getOption('game');
        if ($slug === null) {
            return $this->deckRepository->findBy([], ['name' => 'ASC']);
        }

        $game = $this->gameRepository->findOneBy(['slug' => $slug]);
        if ($game === null) {
            throw new \InvalidArgumentException(sprintf('No game with slug "%s".', $slug));
        }

        return $this->deckRepository->findBy(['game' => $game], ['name' => 'ASC']);
    }

    private function resolveDeck(string $wanted): Deck
    {
        if (ctype_digit($wanted)) {
            $deck = $this->deckRepository->find((int) $wanted);
            if ($deck !== null) {
                return $deck;
            }
        }

        $deck = $this->deckRepository->findOneBy(['name' => $wanted]);
        if ($deck === null) {
            throw new \InvalidArgumentException(sprintf('No deck with id or name "%s".', $wanted));
        }

        return $deck;
    }
}
