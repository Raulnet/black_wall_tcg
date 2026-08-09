<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Exception\GameSetupFailedException;
use App\Plugin\Riftbound\Exception\MulliganPolicyViolationException;
use App\Plugin\Riftbound\Game\Decision\Mulligan\AtLeastOnePlayableCardCriterion;
use App\Plugin\Riftbound\Game\Decision\Mulligan\ChainDistanceCriterion;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicyCatalog;
use App\Plugin\Riftbound\Service\Simulation\ChainCriteriaFactory;
use App\Plugin\Riftbound\Service\Simulation\MulliganMeasurement;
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
 * `php bin/console riftbound:mulligan:measure` — runs the Setup Process N times and reports what
 * each seat's Mulligan policy actually did.
 *
 * **What it adds to the KPI, and what it does not.** KPI 3 and KPI 11 answer `after[0]`,
 * `after[1]` and `after[2]`: three probabilities under a mulligan *imposed* from outside, exact
 * given that assumption. A player decides m by looking at their hand. So this reports one number
 * plus **the distribution of m**, which is the quantity no hypergeometric can produce — and it
 * prints the closed form beside it for the gap, never as something the sampling validates.
 *
 * **It prints its own cost**, and that is not a nicety. Choosing a run count without knowing what
 * a run costs is exactly the invented number this project refuses elsewhere; the throughput is on
 * screen so the next `--runs` is an argument rather than a guess.
 *
 * Nothing here is ever written to a `DeckAnalyse`. A simulated value lives on its own axis, like
 * `maxUses`, because it is noisy, it depends on a named policy and it depends on how many runs
 * were paid for — three things a probability is not.
 */
#[AsCommand(
    name: 'riftbound:mulligan:measure',
    description: 'Measures what a Mulligan policy does over N setups, against the closed form',
)]
final class RiftboundMeasureMulliganCommand extends Command
{
    private const GAME_NAME = 'Riftbound';
    private const DEFAULT_RUNS = 2000;

    public function __construct(
        private readonly GameRepository $gameRepository,
        private readonly DeckRepository $deckRepository,
        private readonly MulliganMeasurementRunner $runner,
        private readonly MulliganPolicyCatalog $policies,
        private readonly ChainCriteriaFactory $chains,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $names = implode('|', $this->policies->names());

        $this->addOption('deck1', null, InputOption::VALUE_REQUIRED, 'Name of the first player\'s deck');
        $this->addOption('deck2', null, InputOption::VALUE_REQUIRED, 'Name of the second player\'s deck');
        $this->addOption('mulligan1', null, InputOption::VALUE_REQUIRED, "Player 1's policy: {$names}, or positions like \"0,2\"");
        $this->addOption('mulligan2', null, InputOption::VALUE_REQUIRED, "Player 2's policy: {$names}, or positions like \"0,2\"");
        $this->addOption('runs', null, InputOption::VALUE_REQUIRED, 'How many matches to set up', (string) self::DEFAULT_RUNS);
        $this->addOption('seed', null, InputOption::VALUE_REQUIRED, 'First seed; run i uses seed + i', '0');
        // Une clef de chaîne PAR SIÈGE, parce qu'une chaîne appartient à un deck : imposer celle
        // du siège 0 au siège 1 mesurerait un deck contre le plan de l'autre. C'est la même
        // raison qui fait que la politique est déjà par siège.
        foreach ([1, 2] as $seat) {
            $this->addOption(
                'chain'.$seat,
                null,
                InputOption::VALUE_REQUIRED,
                sprintf('Score player %d on a derived chain key instead (e.g. "event:move_completed")', $seat),
            );
        }
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $game = $this->gameRepository->findOneBy(['name' => self::GAME_NAME]);
        if ($game === null) {
            $io->error('Game "'.self::GAME_NAME.'" not found — run `php bin/console riftbound:game:create` first.');

            return Command::FAILURE;
        }

        $runs = max(1, (int) $input->getOption('runs'));
        $seed = (int) $input->getOption('seed');

        try {
            $deckOne = $this->requireDeck($game, (string) $input->getOption('deck1'));
            $deckTwo = $this->requireDeck($game, (string) $input->getOption('deck2'));
            $policies = $this->requirePolicies($input);

            $curves = $this->requireChainCurves($input, [$deckOne, $deckTwo]);

            $startedAt = microtime(true);
            $measurements = [];
            // **Une passe par point de la courbe, sur la MÊME graine.** Ce sont donc exactement
            // les mêmes parties, notées sous deux questions — la seule façon d'attribuer l'écart
            // à la question plutôt qu'au tirage. Sans chaîne nommée, il n'y a qu'une passe et
            // c'est le critère injecté qui répond, comme avant.
            foreach ($this->criteriaPasses($curves) as $criteria) {
                foreach ($this->runner->run($deckOne, $deckTwo, $policies, $runs, $seed, $criteria) as $measurement) {
                    $measurements[] = $measurement;
                }
            }
            $elapsed = microtime(true) - $startedAt;
        } catch (\InvalidArgumentException|GameSetupFailedException|MulliganPolicyViolationException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        foreach ($measurements as $measurement) {
            $this->report($io, $measurement);
        }

        $io->writeln(sprintf(
            "\n%d setups in %.2fs — <comment>%.0f/s</comment>. The next --runs is an argument, not a guess.",
            $runs,
            $elapsed,
            $runs / max($elapsed, 1e-9),
        ));
        $io->note('A simulated value, on its own axis. It is never written into a KPI field.');

        return Command::SUCCESS;
    }

    /**
     * One block per seat **and per side of the turn order**, never a mean of anything.
     *
     * Each player has their own deck and policy, so seat 0's number belongs beside seat 0's KPI.
     * And each side is its own decision problem: 485.7 gives the seat going second an extra Rune,
     * which `UnplayableFirstTurnPolicy` reads to decide what is unplayable — the same deck faces
     * two different questions depending on the draw of rule 115.
     */
    private function report(SymfonyStyle $io, MulliganMeasurement $m): void
    {
        // **La paire politique × critère identifie la mesure**, jamais la politique seule : la
        // diagonale est une tautologie, donc deux blocs qui n'afficheraient que la politique
        // seraient indiscernables alors qu'ils répondent à deux questions.
        $io->section(sprintf(
            'Seat %d — %s — policy "%s" × criterion "%s" — %s (%d runes on T1)',
            $m->seatIndex,
            $m->deckName,
            $m->policyName,
            $m->criterionName,
            $m->side(),
            $m->runesAtTurnOne(),
        ));

        if ($m->runs === 0) {
            $io->writeln('  No run landed on this side — raise --runs.');

            return;
        }

        $rows = [];
        foreach ($m->setAsideDistribution as $setAside => $count) {
            $rows[] = [
                sprintf('mulliganed %d', $setAside),
                sprintf('%6.2f%%  (%d runs)', 100 * $count / $m->runs, $count),
                sprintf('closed form imposes m=%d: %.4f', $setAside, $m->afterMulliganClosedForm[$setAside] ?? 0.0),
            ];
        }
        $rows[] = ['mean m', sprintf('%6.3f', $m->meanSetAside()), 'chosen, never imposed — no KPI gives this'];
        $rows[] = ['---', '---', '---'];

        // **La forme close ne répond qu'à UNE question**, celle du KPI 11. La mettre en regard
        // d'un critère de combo ou de chaîne afficherait un « écart » entre deux mesures qui ne
        // mesurent pas la même chose — le genre de faux voisinage que ce dossier traque partout
        // ailleurs. Un critère sans forme close le dit, plutôt que d'emprunter celle du voisin.
        $comparable = $m->criterionName === AtLeastOnePlayableCardCriterion::NAME;
        $rows[] = [
            'hand satisfies it',
            sprintf('%6.4f', $m->keepableSimulated),
            $comparable
                ? sprintf('closed form, same side, no mulligan: %.4f', $m->keepableClosedForm)
                : 'no closed form answers this criterion',
        ];

        if ($comparable) {
            $rows[] = ['gap', sprintf('%+6.4f', $m->gapAgainstClosedForm()), 'not an error — two different questions'];
        }

        $io->table(['', 'measured', 'in regard'], $rows);
        $io->writeln(sprintf('  %d runs from seed %d.', $m->runs, $m->baseSeed));
    }

    /**
     * La courbe de chaque siège qui en a nommé une — vide quand personne n'en nomme, et c'est le
     * cas nominal : la mesure de l'étape 6 continue de répondre à sa question.
     *
     * @param list<Deck> $decks
     *
     * @return array<int, list<ChainDistanceCriterion>>
     */
    private function requireChainCurves(InputInterface $input, array $decks): array
    {
        $curves = [];
        foreach ([0, 1] as $seat) {
            $key = trim((string) ($input->getOption('chain'.($seat + 1)) ?? ''));
            if ($key !== '') {
                $curves[$seat] = $this->chains->curveFor($decks[$seat], $key);
            }
        }

        return $curves;
    }

    /**
     * Les passes à exécuter : une par point de courbe, chacune portant le critère de chaque siège
     * à cette distance-là.
     *
     * Un siège dont la chaîne a moins de points que l'autre garde son **dernier** critère sur les
     * passes suivantes plutôt que de retomber sur le critère injecté : mélanger deux questions
     * dans une même passe produirait deux nombres de même forme qui ne se comparent pas, et le
     * nom du critère est justement ce qui doit rester lisible ligne par ligne.
     *
     * @param array<int, list<ChainDistanceCriterion>> $curves
     *
     * @return list<array<int, ChainDistanceCriterion>>
     */
    private function criteriaPasses(array $curves): array
    {
        $points = 0;
        foreach ($curves as $curve) {
            $points = max($points, \count($curve));
        }

        if ($points === 0) {
            return [[]];
        }

        $passes = [];
        for ($i = 0; $i < $points; ++$i) {
            $pass = [];
            foreach ($curves as $seat => $curve) {
                $pass[$seat] = $curve[$i] ?? $curve[\count($curve) - 1];
            }
            $passes[] = $pass;
        }

        return $passes;
    }

    private function requireDeck(Game $game, string $name): Deck
    {
        if ($name === '') {
            throw new \InvalidArgumentException('Both --deck1 and --deck2 are required.');
        }

        $deck = $this->deckRepository->findOneBy(['game' => $game, 'name' => $name]);
        if ($deck === null) {
            throw new \InvalidArgumentException(sprintf('No deck named "%s" — run `riftbound:decks:import` first.', $name));
        }

        return $deck;
    }

    /**
     * Both seats, always. Rule 117 has *players* perform theirs, and a measurement of one seat
     * against an unasked opponent would not be a measurement of a match.
     *
     * @return array<int, MulliganPolicy>
     */
    private function requirePolicies(InputInterface $input): array
    {
        $policies = [];
        foreach ([0, 1] as $seat) {
            $spec = trim((string) ($input->getOption('mulligan'.($seat + 1)) ?? ''));
            if ($spec === '') {
                throw new \InvalidArgumentException(
                    'Both --mulligan1 and --mulligan2 are required: there is nothing to measure without a named policy.',
                );
            }

            $policies[$seat] = $this->policies->fromSpec($spec, $seat);
        }

        return $policies;
    }
}
