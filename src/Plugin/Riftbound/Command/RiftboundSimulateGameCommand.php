<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\SeatRequest;
use App\Core\Simulation\Service\GameSimulatorService;
use App\Core\Simulation\SimulatedMatch;
use App\Core\Simulation\SimulationRequest;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionSetup;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console riftbound:game:simulate` — **la même mesure, sans base de données**, et le débit
 * qui la rend utilisable.
 *
 * <a id="pourquoi-elle-existe"></a>
 * ## Elle publie le chiffre du ⚖️ n°1, et c'est sa seule raison d'être
 *
 * La task-36 demande « *parties/s, à comparer aux 0,3* ». Quelque chose doit produire ce nombre, et
 * les deux candidats évidents étaient mauvais : un `--dry-run` sur `riftbound:game:measure` est
 * l'**option B** que le ⚖️ écarte, et un script à la racine échapperait à `make stan` et à `make cs`
 * — ce que `RiftboundMeasureGameCommand` `#pourquoi-une-commande` a déjà tranché une fois.
 *
 * Elle rend donc **deux** services que `game:measure` ne rend pas : le débit du simulateur, et la
 * possibilité de vérifier À LA MAIN que les deux chemins décrivent la même partie. La suite des
 * demi-tours graine par graine s'affiche ici comme là-bas, et deux lignes de terminal se comparent
 * — l'assertion, elle, vit dans `RiftboundGameSimulatorTest`, qui déroule les deux et compare.
 *
 * <a id="ce-quelle-nest-pas"></a>
 * ## Ce qu'elle ne remplace PAS
 *
 * Pas de journal, pas de snapshots, donc **aucune** des colonnes que `game:measure` tire du journal
 * — cartes jouées, taps, cibles, résolutions par effet, Burn Out. Elles se comptent en relisant des
 * décisions, et une partie simulée n'en consigne aucune
 * ({@see \App\Core\Session\Service\DiscardedDecisionJournal} `#pourquoi-il-existe`). Ce qui reste
 * est ce qu'un `SimulatedMatch` porte : l'issue, la longueur, les pas.
 *
 * **Elle n'a besoin d'AUCUNE base jetable**, à la différence de `game:measure` : elle lit le jeu,
 * les decks et les profils, et n'écrit rien. Elle se lance donc sur la base de test ou sur celle de
 * dev sans rien y laisser — c'est le sens du chantier.
 */
#[AsCommand(
    name: 'riftbound:game:simulate',
    description: 'Runs N CPU vs CPU matches WITHOUT writing anything, and reports the throughput',
)]
final class RiftboundSimulateGameCommand extends Command
{
    private const GAME_SLUG = 'riftbound';

    /** La paire de `.agent/mesures.md#duree-cpu-16`, celle que `game:measure` prend aussi par défaut. */
    private const DEFAULT_DECK_ONE = 'Lux Proving Grounds';

    private const DEFAULT_DECK_TWO = 'Garen Proving Grounds';

    private const DEFAULT_RUNS = 30;

    public function __construct(
        private readonly GameRepository $gameRepository,
        private readonly DeckRepository $deckRepository,
        private readonly GameSimulatorService $simulator,
        private readonly RiftboundSessionSetup $setup,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('deck1', null, InputOption::VALUE_REQUIRED, 'Seat 0\'s deck, by name', self::DEFAULT_DECK_ONE);
        $this->addOption('deck2', null, InputOption::VALUE_REQUIRED, 'Seat 1\'s deck, by name', self::DEFAULT_DECK_TWO);
        // Les graines 1..N, dans cet ordre : c'est ce qui rend deux relevés comparables tête pour
        // tête — et c'est ce qui permet de confronter cette commande à `riftbound:game:measure`.
        $this->addOption('runs', null, InputOption::VALUE_REQUIRED, 'How many matches — seeds 1..N', (string) self::DEFAULT_RUNS);
        $this->addOption('behaviour1', null, InputOption::VALUE_REQUIRED, "Seat 0's profile", RiftboundSeatPolicyResolver::DEFAULT);
        $this->addOption('behaviour2', null, InputOption::VALUE_REQUIRED, "Seat 1's profile", RiftboundSeatPolicyResolver::DEFAULT);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $game = $this->gameRepository->findOneBy(['slug' => self::GAME_SLUG]);
        if (!$game instanceof Game) {
            $io->error(sprintf('Aucun jeu « %s » en base.', self::GAME_SLUG));

            return Command::FAILURE;
        }

        $behaviours = [(string) $input->getOption('behaviour1'), (string) $input->getOption('behaviour2')];
        // Un profil inconnu échoue AVANT la première partie, la stance de `game:measure` : un run
        // de trente parties ne doit pas mourir à la trentième sur une faute de frappe.
        $known = array_map(static fn ($offered): string => $offered->id, $this->setup->seatBehaviours());
        foreach ($behaviours as $seat => $behaviour) {
            if (!in_array($behaviour, $known, true)) {
                $io->error(sprintf(
                    'Siège %d : comportement « %s » inconnu. Disponibles : %s.',
                    $seat,
                    $behaviour,
                    implode(', ', $known),
                ));

                return Command::FAILURE;
            }
        }

        $deckOne = $this->deck($game, (string) $input->getOption('deck1'));
        $deckTwo = $this->deck($game, (string) $input->getOption('deck2'));
        if ($deckOne === null || $deckTwo === null) {
            $io->error('Deck introuvable.');

            return Command::FAILURE;
        }

        $runs = max(1, (int) $input->getOption('runs'));
        $startedAt = microtime(true);

        // `--runs` est borné à 1 en entrée, donc la liste n'est jamais vide — ce que la signature
        // de `report()` demande plutôt que de le supposer : une moyenne sur zéro partie serait un
        // chiffre inventé, la stance de `RiftboundMeasureGameCommand::report()`.
        $matches = [];
        for ($seed = 1; $seed <= $runs; ++$seed) {
            $matches[] = $this->simulator->simulate(new SimulationRequest(
                $game,
                [
                    0 => SeatRequest::cpu(0, $behaviours[0], $deckOne, 'Seat zero'),
                    1 => SeatRequest::cpu(1, $behaviours[1], $deckTwo, 'Seat one'),
                ],
                $seed,
            ));
        }

        $this->report($io, $input, $runs, microtime(true) - $startedAt, $matches);

        return Command::SUCCESS;
    }

    /** @param non-empty-list<SimulatedMatch> $matches */
    private function report(
        SymfonyStyle $io,
        InputInterface $input,
        int $runs,
        float $seconds,
        array $matches,
    ): void {
        $turns = array_map(static fn (SimulatedMatch $m): int => $m->turns, $matches);
        $mean = array_sum($turns) / count($turns);
        $variance = array_sum(array_map(static fn (int $t): float => ($t - $mean) ** 2, $turns)) / count($turns);

        $wins = [0, 0, 'none' => 0];
        $steps = 0;
        $finished = 0;
        foreach ($matches as $match) {
            $steps += $match->steps;
            $finished += $match->finished ? 1 : 0;
            $winner = $match->winnerIndex;
            if ($winner === null) {
                ++$wins['none'];
            } else {
                ++$wins[$winner];
            }
        }

        $io->title('Simulation CPU contre CPU — sans base');
        $io->definitionList(
            ['Paire' => sprintf('%s / %s', $input->getOption('deck1'), $input->getOption('deck2'))],
            ['Profils' => sprintf('%s / %s', $input->getOption('behaviour1'), $input->getOption('behaviour2'))],
            ['Parties' => sprintf('%d (graines 1..%d), %.1f s', $runs, $runs, $seconds)],
            // LE chiffre de la task-36 : à comparer aux ~0,3 de `riftbound:game:measure`.
            ['Débit' => sprintf('%.2f partie/s', $runs / max($seconds, 0.000001))],
            ['Demi-tours' => sprintf('%d / %d / %.1f / σ %.1f', min($turns), max($turns), $mean, sqrt($variance))],
            ['Terminées' => sprintf('%d/%d', $finished, $runs)],
            ['Victoires' => sprintf('%d / %d (sans gagnant : %d)', $wins[0], $wins[1], $wins['none'])],
            ['Pas au total' => (string) $steps],
        );

        // La suite brute, graine par graine : c'est elle et non la moyenne qui dit si CETTE commande
        // et `riftbound:game:measure` décrivent la même partie (`#pourquoi-elle-existe`).
        $io->writeln('Par graine : ' . implode(',', $turns));
    }

    private function deck(Game $game, string $name): ?Deck
    {
        return $this->deckRepository->findOneBy(['game' => $game, 'name' => $name]);
    }
}
