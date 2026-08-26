<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Simulation;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\SeatRequest;
use App\Core\Session\Service\GameSessionPlayService;
use App\Core\Simulation\Service\GameSimulatorService;
use App\Core\Simulation\SimulationRequest;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundStartGameSession;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Le simulateur et la partie réelle décrivent la MÊME partie** — le garde du ⚖️ n°1 de la
 * task-36 (Raulnet, 2026-08-25, option A).
 *
 * <a id="ce-quil-prouve"></a>
 * ## Ce que ce fichier tient, et ce qu'il ne peut pas tenir
 *
 * Le ⚖️ autorise « *une seconde façon de NE PAS écrire, tant que le pas est le même* ». « Le pas est
 * le même » n'est pas une phrase qu'un docblock puisse garantir : elle se vérifie en déroulant la
 * **même graine** par les deux chemins et en comparant l'issue, la longueur et le nombre de pas.
 * C'est ce que fait le premier test, sur un montage que `make test` peut se payer.
 *
 * **La mesure à trente graines sur `Lux Proving Grounds` / `Garen Proving Grounds`, elle, n'est pas
 * ici** — et c'est la discipline de `RiftboundMeasureGameCommandTest` `#ce-qu-il-ne-fait-pas` :
 * trente parties par le chemin persistant écrivent ~24 000 snapshots et prennent deux minutes, ce
 * qui n'a rien à faire dans une suite de tests. Elle est un **geste explicite**, publié dans
 * `docs/tasks/task-36-poids-mesures-optimiseur.md` : les deux chemins rendent la suite
 * `22,50,30,26,45,45,35,37,24,19,…` graine pour graine, 13 630 pas, 20-10.
 *
 * <a id="le-second-test"></a>
 * Le second test tient l'autre moitié du contrat, celle qui donne son nom au chantier : **rien
 * n'est écrit**. Il ne suffit pas que le simulateur soit rapide, il faut qu'une base soit dans
 * l'état exact où on l'a trouvée — sans quoi un run d'optimiseur laisserait derrière lui des
 * milliers de parties que personne ne relira, c'est-à-dire redeviendrait `game:measure`.
 */
final class RiftboundGameSimulatorTest extends KernelTestCase
{
    /**
     * Assez de pas pour que la partie de ce montage se termine, et un plafond qui **lève** — un
     * test qui compterait « autant de pas que possible » ne comparerait plus deux parties mais deux
     * troncatures.
     */
    private const MAX_STEPS = 4000;

    /**
     * **La même graine, les mêmes decks, les deux chemins — et la même partie.**
     *
     * Les trois valeurs comparées sont exactement celles qu'un `SimulatedMatch` porte, donc le test
     * ne peut pas passer en regardant moins que ce que l'optimiseur lira : le gagnant (l'aptitude,
     * ⚖️ n°3), le tour atteint (la longueur publiée à côté) et le nombre de pas (ce qui dit que les
     * deux moteurs ont fait la même chose, et pas seulement fini pareil).
     *
     * **Le nombre de pas est le plus discriminant des trois** : deux moteurs qui divergeraient d'une
     * décision finiraient souvent au même tour avec le même gagnant, et jamais avec le même compte.
     */
    public function test_both_paths_describe_the_same_match_for_one_seed(): void
    {
        [$game, $deckOne, $deckTwo] = $this->fixture();
        $seed = 4212;

        $simulated = $this->simulator()->simulate(new SimulationRequest(
            $game,
            $this->seats($deckOne, $deckTwo),
            $seed,
        ));

        $played = $this->playForReal($game, $deckOne, $deckTwo, $seed);

        self::assertSame($played['winner'], $simulated->winnerIndex, 'le gagnant');
        self::assertSame($played['turns'], $simulated->turns, 'le tour atteint');
        self::assertSame($played['steps'], $simulated->steps, 'le nombre de pas');
        self::assertSame($played['finished'], $simulated->finished, 'la partie a conclu');
    }

    /**
     * **Une partie simulée ne laisse RIEN derrière elle** (`#le-second-test`).
     *
     * Les trois tables sont comptées avant et après : une session, un snapshot ou une décision de
     * plus voudrait dire que le simulateur a emprunté le service persistant — ce que
     * `RiftboundGameSimulator` `#le-meme-advance` interdit par la configuration, et que rien
     * d'autre ne dirait.
     */
    public function test_a_simulated_match_writes_nothing_at_all(): void
    {
        [$game, $deckOne, $deckTwo] = $this->fixture();

        $before = $this->rowCounts();
        $this->simulator()->simulate(new SimulationRequest($game, $this->seats($deckOne, $deckTwo), 7));
        $this->entityManager()->flush();

        self::assertSame($before, $this->rowCounts());
    }

    /**
     * La partie **réelle**, par le chemin que `POST /api/sessions/{id}/advance` emprunte — montage
     * persistant, un snapshot par pas, le workflow qui conclut.
     *
     * @return array{winner: int|null, turns: int, steps: int, finished: bool}
     */
    private function playForReal(Game $game, Deck $deckOne, Deck $deckTwo, int $seed): array
    {
        $start = static::getContainer()->get(RiftboundStartGameSession::class);
        \assert($start instanceof RiftboundStartGameSession);
        $play = static::getContainer()->get(GameSessionPlayService::class);
        \assert($play instanceof GameSessionPlayService);

        $session = $start->start(
            $game,
            $this->seats($deckOne, $deckTwo),
            $seed,
            sprintf('simulator-check:%s', uniqid()),
        )->session;

        $steps = 0;
        while ($play->advance($session) !== null) {
            if (++$steps > self::MAX_STEPS) {
                self::fail(sprintf('La partie réelle a dépassé %d pas.', self::MAX_STEPS));
            }
        }

        $this->entityManager()->refresh($session);
        $snapshots = $session->getSnapshots();
        $last = $snapshots[count($snapshots) - 1] ?? null;

        return [
            'winner' => $session->getWinnerIndex(),
            'turns' => $last?->getTurnNumber() ?? 0,
            'steps' => $steps,
            'finished' => $session->getStatus()->value === 'finished',
        ];
    }

    /** @return array<int, SeatRequest> */
    private function seats(Deck $deckOne, Deck $deckTwo): array
    {
        return [
            0 => SeatRequest::cpu(0, RiftboundSeatPolicyResolver::DEFAULT, $deckOne, 'Seat zero'),
            1 => SeatRequest::cpu(1, RiftboundSeatPolicyResolver::DEFAULT, $deckTwo, 'Seat one'),
        ];
    }

    /** @return array<string, int> */
    private function rowCounts(): array
    {
        $counts = [];
        foreach ([GameSession::class, GameSnapshot::class, SessionDecision::class] as $entity) {
            $counts[$entity] = (int) $this->entityManager()
                ->createQuery(sprintf('SELECT COUNT(e.id) FROM %s e', $entity))
                ->getSingleScalarResult();
        }

        return $counts;
    }

    private function simulator(): GameSimulatorService
    {
        $simulator = static::getContainer()->get(GameSimulatorService::class);
        \assert($simulator instanceof GameSimulatorService);

        return $simulator;
    }

    /**
     * Deux listes **persistées** de la forme minimale que la 110-116 accepte.
     *
     * Elles sont petites exprès : la partie s'y termine par la 431.2.c (le Burn Out qui donne un
     * point à l'adversaire), donc en quelques dizaines de tours plutôt qu'en quelques centaines.
     * Ce que le test compare est l'**accord des deux chemins**, pas la richesse d'une partie — et
     * celle-là se mesure ailleurs, sur le corpus réel.
     *
     * @return array{0: Game, 1: Deck, 2: Deck}
     */
    private function fixture(): array
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('Aucun jeu Riftbound en base — lancer `make db-test`.');
        }

        /** @var list<CardRiftbound> $cards */
        $cards = $this->entityManager()->createQueryBuilder()
            ->select('c')->from(CardRiftbound::class, 'c')
            ->orderBy('c.originId', 'ASC')->setMaxResults(12)
            ->getQuery()->getResult();

        if (count($cards) < 12) {
            self::markTestSkipped('Pas assez de cartes Riftbound en base — lancer `make db-test`.');
        }

        return [$game, $this->deck($game, $cards, 0), $this->deck($game, $cards, 1)];
    }

    /** @param list<CardRiftbound> $cards */
    private function deck(Game $game, array $cards, int $seat): Deck
    {
        $deck = (new Deck())
            ->setName(sprintf('Simulator check %d %s', $seat, uniqid()))
            ->setGame($game)
        ;

        $sections = [
            'legend' => [$cards[0]],
            'champion' => [$cards[1]],
            'battlefield' => [$cards[2], $cards[3], $cards[4]],
            'main' => [$cards[5], $cards[6], $cards[7], $cards[8]],
            'rune' => [$cards[9], $cards[10], $cards[11]],
        ];

        foreach ($sections as $section => $sectionCards) {
            foreach ($sectionCards as $card) {
                $line = (new DeckCard())->setCard($card)->setSection($section)->setQuantity(1);
                $deck->addDeckCard($line);
                $this->entityManager()->persist($line);
            }
        }

        $this->entityManager()->persist($deck);
        $this->entityManager()->flush();

        return $deck;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
