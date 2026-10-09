<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Exception\GameSetupFailedException;
use App\Plugin\Riftbound\Exception\MulliganPolicyViolationException;
use App\Plugin\Riftbound\Game\Decision\Mulligan\KeepHandPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\KeepsForPlanPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganCriterion;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\UnplayableFirstTurnPolicy;
use App\Plugin\Riftbound\Service\Simulation\ChainCriteriaFactory;
use App\Plugin\Riftbound\Service\Simulation\MulliganMeasurementRunner;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * **La table croisée** — le livrable de l'étape 10, et la seule forme sous laquelle une politique
 * de mulligan peut être jugée.
 *
 * Une politique qui garde pour le plan P, mesurée contre le plan P, a raison par construction. Ce
 * n'est pas une mesure, c'est une tautologie : c'est **la diagonale**, et elle est affichée
 * uniquement pour qu'on voie qu'elle ne dit rien. Les cases utiles sont hors diagonale et
 * répondent à la question posée — *quelle stratégie de départ ce deck demande-t-il, et que
 * perd-on à ne pas la suivre* :
 *
 * | | critère « jouable T1 » | critère du plan |
 * |---|---|---|
 * | politique générique | la ligne de base | **ce qu'un joueur générique coûte à ce deck** |
 * | politique du plan | **ce que le plan coûte quand il se trompe** | la diagonale |
 *
 * <a id="colonne"></a>
 * **On compare dans une colonne, jamais dans une ligne**, et c'est la seule règle de lecture de
 * cette table. Deux politiques sous un même critère répondent à la même question, donc leur écart
 * est une mesure. Deux critères sous une même politique répondent à **deux** questions : leur
 * écart n'est pas une quantité, c'est un changement de sujet. Cette commande ne calcule donc
 * aucune valeur par ligne, et il n'existe nulle part de « meilleure politique » toutes colonnes
 * confondues — ce serait le score de synergie que le dossier interdit, déguisé en tableau.
 *
 * **Chaque case est une passe complète sur la même graine.** Ce sont donc exactement les mêmes
 * parties d'une case à l'autre, notées sous deux questions ou jouées sous deux politiques, ce qui
 * est la seule façon d'attribuer un écart à la case plutôt qu'au tirage.
 *
 * ```bash
 * php bin/console riftbound:mulligan:cross --deck="Zed Lex 1" --against="Zed Lex 1" \
 *     --chain="event:move_completed" --runs=8000
 * ```
 */
#[AsCommand(
    name: 'riftbound:mulligan:cross',
    description: 'Crosses every Mulligan policy with every criterion — the off-diagonal is the point',
)]
final class RiftboundCrossMulliganCommand extends Command
{
    private const GAME_NAME = 'Riftbound';
    private const DEFAULT_RUNS = 4000;

    /** Le siège étudié. L'autre est là parce qu'une partie a deux joueurs, et rien de plus. */
    private const SEAT = 0;

    public function __construct(
        private readonly GameRepository $gameRepository,
        private readonly DeckRepository $deckRepository,
        private readonly MulliganMeasurementRunner $runner,
        private readonly ChainCriteriaFactory $chains,
        private readonly MulliganCriterion $defaultCriterion,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('deck', null, InputOption::VALUE_REQUIRED, 'The deck being studied (seat 0)');
        $this->addOption('against', null, InputOption::VALUE_REQUIRED, 'The opposing deck — a match needs two');
        $this->addOption('chain', null, InputOption::VALUE_REQUIRED, 'A derived chain key this deck declares as its plan');
        $this->addOption('runs', null, InputOption::VALUE_REQUIRED, 'Matches per cell', (string) self::DEFAULT_RUNS);
        $this->addOption('seed', null, InputOption::VALUE_REQUIRED, 'Same seed for every cell, on purpose', '0');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $game = $this->gameRepository->findOneBy(['name' => self::GAME_NAME]);
        if ($game === null) {
            $io->error('Game "' . self::GAME_NAME . '" not found — run `php bin/console riftbound:game:create` first.');

            return Command::FAILURE;
        }

        $runs = max(1, (int) $input->getOption('runs'));
        $seed = (int) $input->getOption('seed');

        try {
            $deck = $this->requireDeck($game, (string) $input->getOption('deck'), 'deck');
            $opponent = $this->requireDeck($game, (string) $input->getOption('against'), 'against');
            [$criteria, $policies] = $this->axes($deck, (string) $input->getOption('chain'));

            $startedAt = microtime(true);
            $cells = $this->cross($deck, $opponent, $criteria, $policies, $runs, $seed);
            $elapsed = microtime(true) - $startedAt;
        } catch (\InvalidArgumentException|GameSetupFailedException|MulliganPolicyViolationException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        foreach ([true, false] as $onThePlay) {
            $this->table($io, $criteria, $policies, $cells, $onThePlay);
        }

        $io->writeln(sprintf(
            "\n%d cell(s) x %d matches in %.1fs. <comment>Read a column, never a row</comment> : "
            . 'deux politiques sous un même critère répondent à la même question, deux critères '
            . "sous une même politique répondent à deux.\nLa diagonale (=) a raison par "
            . 'construction et ne mesure rien.',
            \count($criteria) * \count($policies),
            $runs,
            $elapsed,
        ));

        return Command::SUCCESS;
    }

    /**
     * Les deux axes. Les critères viennent du plan déclaré, les politiques sont les deux
     * génériques **plus une par critère de plan** — sans quoi il n'y aurait qu'une colonne de
     * politiques et donc rien à croiser.
     *
     * @return array{0: list<MulliganCriterion>, 1: list<MulliganPolicy>}
     */
    private function axes(Deck $deck, string $chainKey): array
    {
        $criteria = [$this->defaultCriterion];
        $policies = [new KeepHandPolicy(), new UnplayableFirstTurnPolicy()];

        if ($chainKey !== '') {
            $chain = $this->chains->resolve($deck, $chainKey);
            foreach ($chain->criteria() as $criterion) {
                $criteria[] = $criterion;
                $policies[] = $chain->policyAt($criterion);
            }
        }

        return [$criteria, $policies];
    }

    /**
     * Une passe par case, toutes sur la **même graine** : les mêmes parties, jouées et notées
     * autrement.
     *
     * Le siège adverse garde une politique fixe. Son choix n'entre pas dans la table et ne peut
     * pas la perturber — chaque siège tire dans son propre flux d'aléa (`Boardgame::randomizerFor`),
     * donc un mulligan adverse ne déplace pas notre main. Ce n'est pas une hypothèse : un test le
     * vérifie en changeant la politique adverse et en exigeant le même chiffre.
     *
     * @param list<MulliganCriterion> $criteria
     * @param list<MulliganPolicy>    $policies
     *
     * @return array<string, array<int, float>> "policy|criterion" => [onThePlay ? 1 : 0 => value]
     */
    private function cross(
        Deck $deck,
        Deck $opponent,
        array $criteria,
        array $policies,
        int $runs,
        int $seed,
    ): array {
        $cells = [];
        foreach ($policies as $policy) {
            foreach ($criteria as $criterion) {
                $measurements = $this->runner->run(
                    $deck,
                    $opponent,
                    [self::SEAT => $policy, 1 => new KeepHandPolicy()],
                    $runs,
                    $seed,
                    [self::SEAT => $criterion],
                );

                foreach ($measurements as $measurement) {
                    if ($measurement->seatIndex === self::SEAT) {
                        $key = $policy->name() . '|' . $criterion->name();
                        $cells[$key][$measurement->onThePlay ? 1 : 0] = $measurement->keepableSimulated;
                    }
                }
            }
        }

        return $cells;
    }

    /**
     * Un tableau **par côté de l'ordre du tour**, jamais une moyenne des deux : 487.7 donne une
     * rune de plus au siège qui joue en second, et l'étape 6 a mesuré que le même deck ne
     * mulligane pas pareil des deux côtés.
     *
     * @param list<MulliganCriterion>            $criteria
     * @param list<MulliganPolicy>               $policies
     * @param array<string, array<int, float>>   $cells
     */
    private function table(
        SymfonyStyle $io,
        array $criteria,
        array $policies,
        array $cells,
        bool $onThePlay,
    ): void {
        $io->section($onThePlay ? 'On the play (2 runes on T1)' : 'On the draw (3 runes on T1)');

        $rows = [];
        foreach ($policies as $policy) {
            $row = [$policy->name()];
            foreach ($criteria as $criterion) {
                $value = $cells[$policy->name() . '|' . $criterion->name()][$onThePlay ? 1 : 0] ?? null;
                $diagonal = $policy->name() === KeepsForPlanPolicy::PREFIX . ':' . $criterion->name();
                $row[] = $value === null ? '—' : sprintf('%.4f%s', $value, $diagonal ? ' =' : '');
            }
            $rows[] = $row;
        }

        // L'écart d'une COLONNE est une mesure — deux politiques, une question. C'est la seule
        // opération que cette table s'autorise, et elle n'a pas d'équivalent en ligne.
        $spread = ['écart de colonne'];
        foreach ($criteria as $criterion) {
            $values = [];
            foreach ($policies as $policy) {
                $value = $cells[$policy->name() . '|' . $criterion->name()][$onThePlay ? 1 : 0] ?? null;
                if ($value !== null) {
                    $values[] = $value;
                }
            }
            $spread[] = $values === [] ? '—' : sprintf('%+.4f', max($values) - min($values));
        }
        $rows[] = $spread;

        $io->table(
            array_merge(['politique \\ critère'], array_map(
                static fn (MulliganCriterion $c): string => $c->name(),
                $criteria,
            )),
            $rows,
        );
    }

    private function requireDeck(Game $game, string $name, string $option): Deck
    {
        if ($name === '') {
            throw new \InvalidArgumentException(sprintf('--%s is required.', $option));
        }

        $deck = $this->deckRepository->findOneBy(['game' => $game, 'name' => $name]);
        if ($deck === null) {
            throw new \InvalidArgumentException(sprintf('No deck named "%s" — run `riftbound:decks:import` first.', $name));
        }

        return $deck;
    }
}
