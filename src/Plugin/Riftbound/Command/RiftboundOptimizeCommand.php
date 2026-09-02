<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Contract\GameSimulatorInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Optimizer\EvaluatedCandidate;
use App\Core\Optimizer\OptimizerSettings;
use App\Core\Optimizer\Service\GeneticOptimizer;
use App\Core\Optimizer\Service\WeightUpdater;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Plugin\Riftbound\Service\Simulation\RiftboundCandidateEvaluator;
use App\Plugin\Riftbound\Service\Simulation\RiftboundCandidateWeights;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console riftbound:ai:optimize` — **le premier producteur de `provenance: measured`.**
 *
 * <a id="synchrone"></a>
 * ## Synchrone, et c'est le ⚖️ n°2 (Raulnet, 2026-08-25, option A)
 *
 * `.agent/ai.md` prévoit Messenger depuis le premier jour. Il n'est pas ici, et le motif est celui
 * de tout ce dossier : **une infrastructure sans mesure de son besoin**. Un run par défaut coûte
 * 576 parties, c'est-à-dire ~6 minutes ({@see OptimizerSettings} `#pourquoi-ces-valeurs`) — une
 * commande qu'on lance et qu'on regarde. Le jour où un run dépassera une session de travail, c'est
 * ce chiffre-là qui le dira, et Messenger arrivera avec lui.
 *
 * <a id="ce-quelle-ecrit"></a>
 * ## Ce qu'elle écrit, et pourquoi elle a le droit de l'écrire
 *
 * Un `OptimizerRun`, sa courbe (`heuristic_snapshots`, une ligne par génération), et un `AiProfile`
 * dont chaque poids porte `provenance: measured`. C'est la seule commande du dépôt qui pose un
 * nombre sous cette étiquette, et le droit vient du run : la graine, les réglages et la paire de
 * decks sont écrits **avec** le vecteur, donc le nombre se refait
 * ({@see \App\Core\Optimizer\Entity\OptimizerRun} `#pourquoi-elle-existe`).
 *
 * **Le profil devient jouable dans la foulée** : `--behaviour1=best_score:{nom}` le résout, chez
 * `riftbound:game:measure` comme sur `POST /api/sessions` — la liste des `behaviour` vient de
 * `heuristic_weights`, donc un profil écrit ici y entre sans qu'une ligne bouge, et un nom inconnu
 * reste refusé en `422` à la création.
 *
 * <a id="pas-le-defaut"></a>
 * ## Elle ne change PAS le défaut, et c'est écrit dans la task
 *
 * `deck_plan` garde ses politiques d'aveu. Ce dépôt change un défaut **sur un chiffre**, et le
 * chiffre qui compte n'est pas celui d'un run — c'est celui de la confrontation sur des graines que
 * l'optimiseur **n'a pas vues** (tranche 3). Un vecteur qui gagne ses propres graines et perd les
 * autres est un surapprentissage, et c'est précisément ce qu'un run ne peut pas mesurer sur
 * lui-même.
 *
 * <a id="base"></a>
 * **Elle ÉCRIT en base**, à la différence de `riftbound:game:simulate` — trois tables, quelques
 * dizaines de lignes. Ce n'est pas une base jetable qu'il lui faut mais une base qu'on garde : un
 * run est ce qui fonde un poids `measured`, donc le perdre reviendrait à garder le nombre sans sa
 * mesure.
 */
#[AsCommand(
    name: 'riftbound:ai:optimize',
    description: 'Règle un vecteur de poids contre le profil par défaut, et écrit un profil `measured`',
)]
final class RiftboundOptimizeCommand extends Command
{
    private const GAME_SLUG = 'riftbound';

    /** La paire de `.agent/mesures.md#duree-cpu-16`, celle que les deux autres commandes prennent. */
    private const DEFAULT_DECK_ONE = 'Lux Proving Grounds';

    private const DEFAULT_DECK_TWO = 'Garen Proving Grounds';

    public function __construct(
        private readonly GameRepository $gameRepository,
        private readonly DeckRepository $deckRepository,
        private readonly GameSimulatorInterface $simulator,
        private readonly RiftboundCandidateWeights $candidates,
        private readonly WeightUpdater $updater,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('name', null, InputOption::VALUE_REQUIRED, 'Nom du run — et du profil qu’il écrit');
        $this->addOption('deck1', null, InputOption::VALUE_REQUIRED, 'Le deck du siège optimisé', self::DEFAULT_DECK_ONE);
        $this->addOption('deck2', null, InputOption::VALUE_REQUIRED, 'Le deck d’en face', self::DEFAULT_DECK_TWO);
        // Les trois réglages de l'algorithme, tous exposés : un run publie ce qui l'a produit, donc
        // deux runs se comparent ({@see OptimizerSettings} `#design-et-pas-mesure`).
        $this->addOption('population', null, InputOption::VALUE_REQUIRED, 'Individus par génération', (string) OptimizerSettings::DEFAULT_POPULATION);
        $this->addOption('generations', null, InputOption::VALUE_REQUIRED, 'Nombre de générations', (string) OptimizerSettings::DEFAULT_GENERATIONS);
        $this->addOption('seeds', null, InputOption::VALUE_REQUIRED, 'Parties par individu', (string) OptimizerSettings::DEFAULT_SEEDS);
        // Exposée comme les trois autres, et surtout PAS dérivée de la population : un défaut qui
        // se recalculerait tout seul ferait qu'un run à douze individus et un run à trois ne
        // gardent pas la même proportion d'élites sans que rien ne le dise. Le refus d'un réglage
        // incohérent reste bruyant (`OptimizerSettings::__construct()`).
        $this->addOption('elites', null, InputOption::VALUE_REQUIRED, 'Individus qui survivent intacts', (string) OptimizerSettings::DEFAULT_ELITES);
        // <a id="pourquoi-mutation-est-exposee"></a>
        // **Elle l'est parce que le premier run réel l'a demandée**, et c'est la découverte de la
        // tranche 3 : partant d'`uniform` (tous les poids à +1), une mutation d'écart-type 0,35 ne
        // franchit zéro qu'à ~3σ, donc la recherche ne peut PAS atteindre la région où un poids
        // NÉGATIF exprime « poser avant bouger » — la seule qui batte l'aveu. Une courbe plate n'y
        // était pas un manque de générations mais un pas trop court.
        $this->addOption('mutation', null, InputOption::VALUE_REQUIRED, 'Écart-type de la mutation', (string) OptimizerSettings::DEFAULT_MUTATION);
        $this->addOption('seed', null, InputOption::VALUE_REQUIRED, 'La graine du run — deux runs de même graine sont le même run', '1');
        // Un run qui n'écrirait rien reste utile : régler puis regarder avant de poser un
        // `measured` en base est exactement la prudence que cette étiquette demande.
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Ne rien écrire — publier le vecteur et s’arrêter');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $game = $this->gameRepository->findOneBy(['slug' => self::GAME_SLUG]);
        if (!$game instanceof Game) {
            $io->error(sprintf('Aucun jeu « %s » en base.', self::GAME_SLUG));

            return Command::FAILURE;
        }

        $name = (string) ($input->getOption('name') ?? '');
        $dryRun = (bool) $input->getOption('dry-run');
        if ($name === '' && !$dryRun) {
            // Un run anonyme ne pourrait nommer ni son profil ni sa trace, donc le poids qu'il
            // écrirait serait un `measured` que rien ne relie à sa mesure. Le refus est bruyant,
            // et `--dry-run` reste ouvert : il n'écrit rien, donc il n'a rien à nommer.
            $io->error('Un run qui écrit doit porter un `--name` : c’est le nom du profil `best_score:` qu’il produit.');

            return Command::FAILURE;
        }

        // LES RÉGLAGES AVANT LES DECKS, et l'ordre est celui du COÛT — la stance de
        // `RiftboundMeasureGameCommand::execute()`, qui vérifie un profil contre une liste fermée en
        // mémoire avant de résoudre un deck en deux requêtes. Une ligne de commande qui porte les
        // deux fautes doit se plaindre de la moins chère à trouver.
        try {
            $settings = new OptimizerSettings(
                population: (int) $input->getOption('population'),
                generations: (int) $input->getOption('generations'),
                seedsPerCandidate: (int) $input->getOption('seeds'),
                elites: (int) $input->getOption('elites'),
                mutation: (float) $input->getOption('mutation'),
                seed: (int) $input->getOption('seed'),
            );
        } catch (\InvalidArgumentException $refusal) {
            $io->error($refusal->getMessage());

            return Command::FAILURE;
        }

        $deckOne = $this->deck($game, (string) $input->getOption('deck1'));
        $deckTwo = $this->deck($game, (string) $input->getOption('deck2'));
        if ($deckOne === null || $deckTwo === null) {
            $io->error('Deck introuvable.');

            return Command::FAILURE;
        }

        return $this->runIt($io, $game, $name, $dryRun, $deckOne, $deckTwo, $settings);
    }

    private function runIt(
        SymfonyStyle $io,
        Game $game,
        string $name,
        bool $dryRun,
        Deck $deckOne,
        Deck $deckTwo,
        OptimizerSettings $settings,
    ): int {
        $io->title('Optimisation d’un vecteur de poids');
        $io->definitionList(
            ['Paire' => sprintf('%s / %s', $deckOne->getName(), $deckTwo->getName())],
            ['Siège optimisé' => sprintf('%d, contre `%s`', RiftboundCandidateEvaluator::OPTIMISED_SEAT, RiftboundSeatPolicyResolver::DEFAULT)],
            ['Réglages' => sprintf(
                '%d individus (%d élites) × %d générations × %d graines, mutation σ %.2f, graine de run %d',
                $settings->population,
                $settings->elites,
                $settings->generations,
                $settings->seedsPerCandidate,
                $settings->mutation,
                $settings->seed,
            )],
            // Le coût est publié AVANT le run, jamais après : c'est ce qui permet de dire non.
            ['Coût' => sprintf('%d parties simulées', $settings->matches())],
        );

        $optimizer = new GeneticOptimizer(new RiftboundCandidateEvaluator(
            $this->simulator,
            $this->candidates,
            $game,
            $deckOne,
            $deckTwo,
        ));

        $rows = [];
        $startedAt = microtime(true);
        $outcome = $optimizer->run($settings, static function (int $generation, EvaluatedCandidate $best) use ($io, &$rows): void {
            $rows[] = [
                $generation,
                sprintf('%d/%d', $best->wins, $best->matches),
                sprintf('%.4f', $best->fitness()),
                sprintf('%.1f', $best->averageTurns),
            ];
            // Une ligne par génération, PENDANT le run : ⚖️ n°2 le veut synchrone, et une commande
            // muette pendant six minutes est une commande qu'on croit plantée.
            $io->writeln(sprintf(
                ' génération %d — %d/%d (%.4f), %.1f demi-tours',
                $generation,
                $best->wins,
                $best->matches,
                $best->fitness(),
                $best->averageTurns,
            ));
        });
        $seconds = microtime(true) - $startedAt;

        $this->report($io, $rows, $outcome->best(), $seconds);

        if ($dryRun) {
            $io->warning('`--dry-run` : rien n’a été écrit, donc aucun poids `measured` n’existe.');

            return Command::SUCCESS;
        }

        $run = $this->updater->apply($game, $name, $settings, $outcome, $deckOne, $deckTwo, $seconds);

        $io->success(sprintf(
            'Run « %s » écrit (#%d) — le profil se joue par `--behaviour1=%s%s`.',
            $name,
            (int) $run->getId(),
            RiftboundSeatPolicyResolver::SCORED,
            $name,
        ));
        // Ce que le run NE dit PAS, écrit à côté du résultat plutôt qu'espéré lu ailleurs.
        $io->note(
            'Ce taux est celui des graines du RUN. Il ne dit rien de la valeur du vecteur : '
            . 'confrontez-le à `deck_plan` sur des graines que l’optimiseur n’a pas vues '
            . '(`riftbound:game:measure`), sans quoi vous mesurez un ajustement et non une stratégie.',
        );

        return Command::SUCCESS;
    }

    /**
     * @param list<array{0: int, 1: string, 2: string, 3: string}> $rows
     */
    private function report(SymfonyStyle $io, array $rows, EvaluatedCandidate $best, float $seconds): void
    {
        $io->section(sprintf('La courbe — %.1f s', $seconds));
        $io->table(['génération', 'victoires', 'taux', 'demi-tours'], $rows);

        $vector = [];
        foreach ($best->weights as $feature => $weight) {
            $vector[] = [$feature, sprintf('%+.4f', $weight)];
        }

        $io->section(sprintf('Le vecteur retenu — %d/%d (%.4f)', $best->wins, $best->matches, $best->fitness()));
        $io->table(['lecture', 'poids'], $vector);
    }

    private function deck(Game $game, string $name): ?Deck
    {
        return $this->deckRepository->findOneBy(['game' => $game, 'name' => $name]);
    }
}
