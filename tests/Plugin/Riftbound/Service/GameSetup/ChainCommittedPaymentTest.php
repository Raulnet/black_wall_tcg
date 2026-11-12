<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\SeatRequest;
use App\Core\Session\Service\GameSessionPlayService;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\MainPhase\ChainMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OfferedAction;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckImporter;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\GameSetup\ChainBuild;
use App\Plugin\Riftbound\Service\GameSetup\ChainMainPhaseArbiter;
use App\Plugin\Riftbound\Service\GameSetup\ChainViewFactory;
use App\Plugin\Riftbound\Service\GameSetup\ChainViews;
use App\Plugin\Riftbound\Service\GameSetup\MainPhaseViewFactory;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundStartGameSession;
use App\Repository\GameRepository;
use App\Repository\SessionDecisionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * E3/3.7.1 — un tap de paiement ne reconstruit pas la vue : la décision engagée se lit dans le journal
 * (`ChainMainPhaseArbiter` `#decision-engagee`).
 *
 * La partie de `ChainSeatTest` (Azir sous `chain:uniform` contre Viktor sous `deck_plan`, graine 21, 160 pas), jouée
 * avec un arbitre dont les vues sont COMPTÉES ({@see ChainViews}) : le premier tap d'un paiement porte la décision
 * (`chain`, `versions`), les taps suivants et la ligne de jeu sont engagés (`committed_by`, aucune vue), et le
 * nombre de vues construites égale le nombre de lignes qui portent une décision de la chaîne. Au premier tap
 * engagé, l'offre amputée de X fait redécider la chaîne. `CHAIN_VIEW_DUMP=1` imprime les quatre comptes.
 */
final class ChainCommittedPaymentTest extends KernelTestCase
{
    private const DECKS = '/src/Plugin/Riftbound/Resources/Decks/';

    private const CHAIN = RiftboundSeatPolicyResolver::CHAIN . 'uniform';

    private const STEPS = 160;

    private const SEED = 21;

    public function test_a_payment_is_decided_once_and_the_views_equal_the_decisions(): void
    {
        ini_set('memory_limit', '1536M');
        $game = $this->game();
        $views = $this->countingViews();
        $this->entityManager()->beginTransaction();

        try {
            [$azir, $viktor] = $this->import($game);
            $session = $this->start($game, $azir, $viktor);
            $play = $this->service(GameSessionPlayService::class);
            $redecided = false;
            for ($steps = 0; $steps < self::STEPS && ($step = $play->advance($session)) !== null; ++$steps) {
                if (!$redecided && 0 === $step->seatIndex && isset($step->detail['chain'], $step->detail['paysFor'])) {
                    $this->assertTheCommitmentFallsWithTheOffer($session, (string) $step->detail['paysFor']);
                    $redecided = true;
                }
            }
            self::assertTrue($redecided, 'la chaîne a payé une action d\'au moins un tap');
            $decisions = $this->decisions($session);
        } finally {
            $this->entityManager()->rollback();
            $this->entityManager()->clear();
        }

        $decided = array_filter(
            $decisions,
            static fn (SessionDecision $d): bool => \array_key_exists('chain', $d->getDetail()),
        );
        self::assertSame(\count($decided), $views->count, 'une vue construite par décision de la chaîne, aucune de plus');
        $longest = $this->assertThePayments($decisions);
        self::assertGreaterThanOrEqual(2, $longest, 'un paiement d\'au moins deux taps');
        if ('1' === getenv('CHAIN_VIEW_DUMP')) {
            $committed = array_filter($decisions, static fn (SessionDecision $d): bool => isset($d->getDetail()['committed_by']));
            fwrite(\STDERR, sprintf(
                "\n%d vues, %d lignes décidées, %d lignes engagées, plus long paiement %d taps\n",
                $views->count,
                \count($decided),
                \count($committed),
                $longest,
            ));
        }
    }

    /**
     * Le journal du siège de la chaîne, paiement par paiement : une ligne engagée ne porte aucune vue, son rang
     * remonte à la ligne de la décision, et la ligne de jeu joue l'action payée. Rend le plus long paiement vu.
     *
     * @param list<SessionDecision> $decisions
     */
    private function assertThePayments(array $decisions): int
    {
        $bySequence = [];
        $longest = 0;
        $taps = [];
        foreach ($decisions as $decision) {
            $bySequence[$decision->getSequence()] = $decision;
            $detail = $decision->getDetail();
            if (!\array_key_exists('committed_by', $detail)) {
                continue;
            }
            self::assertSame(0, $decision->getSeatIndex(), 'seul un siège `chain:` engage (`deck_plan` inchangé)');
            self::assertSame(AwaitingKind::Discretionary->value, $decision->getKind());
            foreach (['chain', 'versions', 'copies'] as $key) {
                self::assertArrayNotHasKey($key, $detail, 'une ligne engagée ne construit aucune vue');
            }
            $origin = $bySequence[$detail['committed_by']] ?? null;
            self::assertInstanceOf(SessionDecision::class, $origin, 'le rang engagé est une ligne du journal');
            self::assertArrayHasKey('chain', $origin->getDetail(), 'la ligne d\'origine porte la décision');
            self::assertArrayHasKey('versions', $origin->getDetail());
            $paid = $origin->getDetail()['paysFor'];
            $taps[$detail['committed_by']] ??= 1;
            if (\array_key_exists('paysFor', $detail)) {
                self::assertSame($paid, $detail['paysFor'], 'un tap engagé paie la même action');
                self::assertSame('most_runes_ready', $decision->getDecidedBy());
                ++$taps[$detail['committed_by']];
                continue;
            }
            self::assertSame($paid, $decision->getActionId(), 'la ligne de jeu joue l\'action engagée');
            self::assertSame(self::CHAIN, $decision->getDecidedBy());
            $longest = max($longest, $taps[$detail['committed_by']]);
        }

        return $longest;
    }

    /**
     * `#decision-engagee` — sur l'état que le premier tap a laissé : l'offre entière rend X engagé, sans vue ; l'offre
     * sans X fait redécider la chaîne, vue reconstruite.
     */
    private function assertTheCommitmentFallsWithTheOffer(GameSession $session, string $paysFor): void
    {
        $this->entityManager()->flush();
        $snapshots = $session->getSnapshots();
        $latest = $snapshots[\count($snapshots) - 1];
        self::assertInstanceOf(GameSnapshot::class, $latest);
        $board = Boardgame::fromArray($latest->getState());
        $offers = $this->service(RiftboundSeatOffer::class);
        $offer = $this->service(MainPhaseViewFactory::class)
            ->build(0, $offers->legalActions($offers->of($board, 0)), $board);
        $profile = $this->service(RiftboundSeatPolicyResolver::class)->resolve(
            self::CHAIN,
            $session->getSeat(0)?->getDeck(),
            0,
            0 === $board->firstPlayerIndex(),
            $board->rngSeed,
        );
        self::assertInstanceOf(ChainMainPhasePolicy::class, $profile->mainPhase);
        self::assertNotNull($profile->chain);
        $arbiter = $this->arbiter($this->service(ChainViewFactory::class));

        $kept = $arbiter->decide($session, $latest, $offer, $profile->mainPhase, $profile->chain);
        self::assertSame($paysFor, $kept->chosen);
        self::assertSame(['committed_by' => $latest->getSequence()], $kept->detail);

        $without = new MainPhaseView(0, array_values(array_filter(
            $offer->actions,
            static fn (OfferedAction $action): bool => $action->id !== $paysFor,
        )));
        $redecided = $arbiter->decide($session, $latest, $without, $profile->mainPhase, $profile->chain);
        self::assertArrayHasKey('chain', $redecided->detail, 'X retiré : la chaîne redécide, vue reconstruite');
        self::assertArrayNotHasKey('committed_by', $redecided->detail);
        self::assertNotSame($paysFor, $redecided->chosen);
    }

    /** L'arbitre du chemin réel, remplacé par un arbitre dont les vues sont comptées. */
    /** @return ChainViews&object{count: int} */
    private function countingViews(): object
    {
        $views = new class ($this->service(ChainViewFactory::class)) implements ChainViews {
            public int $count = 0;

            public function __construct(private readonly ChainViews $inner)
            {
            }

            public function counted(
                GameSession $session,
                GameSnapshot $snapshot,
                int $seat,
                MainPhaseView $offer,
                SeatWeights $weights,
                int $decisionNumber,
            ): ChainBuild {
                ++$this->count;

                return $this->inner->counted($session, $snapshot, $seat, $offer, $weights, $decisionNumber);
            }
        };
        static::getContainer()->set(ChainMainPhaseArbiter::class, $this->arbiter($views));

        return $views;
    }

    private function arbiter(ChainViews $views): ChainMainPhaseArbiter
    {
        return new ChainMainPhaseArbiter(
            $views,
            $this->service(LoggerInterface::class),
            $this->service(SessionDecisionRepository::class),
        );
    }

    /**
     * @return list<SessionDecision>
     */
    private function decisions(GameSession $session): array
    {
        $this->entityManager()->flush();

        return $this->entityManager()->getRepository(SessionDecision::class)->findBy(
            ['session' => $session],
            ['sequence' => 'ASC', 'id' => 'ASC'],
        );
    }

    private function start(Game $game, Deck $chain, Deck $plan): GameSession
    {
        return $this->service(RiftboundStartGameSession::class)->start($game, [
            0 => SeatRequest::cpu(0, self::CHAIN, $chain, 'Seat zero'),
            1 => SeatRequest::cpu(1, RiftboundSeatPolicyResolver::DEFAULT, $plan, 'Seat one'),
        ], self::SEED, sprintf('chain-committed:%s', uniqid()))->session;
    }

    /**
     * @return array{Deck, Deck}
     */
    private function import(Game $game): array
    {
        $projectDir = static::getContainer()->getParameter('kernel.project_dir');
        \assert(\is_string($projectDir));
        $slugs = ['utrecht_rq_1_azir', 'utrecht_rq_2_viktor'];
        $report = $this->service(RiftboundDeckImporter::class)
            ->import(array_map(static fn (string $slug): string => $projectDir . self::DECKS . $slug . '.txt', $slugs), $game);
        self::assertSame([], $report->failures, 'les deux listes du corpus se lisent');
        $this->entityManager()->flush();

        $decks = [];
        foreach ($slugs as $slug) {
            $deck = $this->entityManager()->getRepository(Deck::class)->findOneBy([
                'game' => $game,
                'name' => (new RiftboundDeckListParser())->deckNameFromPath($slug . '.txt'),
            ]);
            self::assertInstanceOf(Deck::class, $deck, $slug);
            $decks[] = $deck;
        }

        return [$decks[0], $decks[1]];
    }

    private function game(): Game
    {
        $game = $this->service(GameRepository::class)->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('Aucun jeu Riftbound en base — lancer `make db-test`.');
        }

        return $game;
    }

    private function entityManager(): EntityManagerInterface
    {
        return $this->service(EntityManagerInterface::class);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private function service(string $id): object
    {
        $service = static::getContainer()->get($id);
        \assert($service instanceof $id);

        return $service;
    }
}
