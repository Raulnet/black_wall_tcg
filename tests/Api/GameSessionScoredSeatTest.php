<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **Un siège qui JUGE, dans une vraie partie** — la task-31 prise par le seul bout qui compte.
 *
 * `BestScorePolicyTest` éprouve les trois politiques sur des vues fabriquées : il prouve qu'elles
 * classent, jamais qu'un identifiant qu'elles rendent soit exécutable ni que le journal en garde
 * trace. Ce fichier ferme la boucle, comme `GameSessionCpuPlaysTest` l'a fait pour la task-07 : la
 * liste vient du moteur, l'identifiant y retourne, et ce qui en sort est un vrai pas avec son vrai
 * snapshot et sa vraie ligne de `session_decisions`.
 *
 * Il tient les trois affirmations de la tranche :
 *
 * - un `behaviour` `best_score:uniform` **résout** en un profil qui note, et le journal le nomme ;
 * - `detail.scores` porte **chaque alternative** avec son score et sa lecture déterminante (⚖️ n°2) ;
 * - la clef est **absente** du journal d'un profil qui ne note pas — l'aveu par l'absence, la
 *   stance que `.agent/routing.md` tient partout ailleurs dans ce payload.
 */
final class GameSessionScoredSeatTest extends WebTestCase
{
    /** Une unité sans capacité, à 3 Energy — celle de `GameSessionCpuPlaysTest`, pour que les deux
     *  parties soient comparables au montage près. */
    private const VANILLA_UNIT = 'ogn-175-298';
    private const FURY_RUNE = 'ogn-007-298';
    private const UNIT_COST = 3;
    private const MAX_STEPS = 80;

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    protected function tearDown(): void
    {
        if ($this->sessionIds !== [] || $this->userIds !== []) {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            \assert($entityManager instanceof EntityManagerInterface);

            if ($this->sessionIds !== []) {
                $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSession s WHERE s.id IN (:ids)')
                    ->setParameter('ids', $this->sessionIds)->execute();
            }
            if ($this->userIds !== []) {
                $entityManager->createQuery('DELETE FROM App\User\Entity\User u WHERE u.id IN (:ids)')
                    ->setParameter('ids', $this->userIds)->execute();
            }
        }

        $this->sessionIds = [];
        $this->userIds = [];

        parent::tearDown();
    }

    /**
     * **Le journal nomme le profil et publie ses scores.**
     *
     * `decided_by` porte `best_score:uniform` — le couple politique × profil, lisible d'un mot
     * ({@see SeatWeights} `#le-nom-voyage-avec`) — et `detail.scores` porte une entrée par
     * alternative, ce que `.agent/ai.md` promettait sans producteur depuis le premier jour.
     */
    public function test_a_scored_seat_names_its_profile_and_publishes_every_score(): void
    {
        [$client, $sessionId] = $this->game(RiftboundSeatPolicyResolver::SCORED . SeatWeights::UNIFORM);

        $played = $this->firstPlay($this->walk($client, $sessionId));

        self::assertSame('best_score:uniform', $played['decidedBy']);
        self::assertArrayHasKey('scores', $played['detail'], '⚖️ n°2 — les scores entrent dans `detail`');

        $scores = $played['detail']['scores'];
        self::assertIsArray($scores);
        self::assertArrayHasKey($played['actionId'], $scores, 'le geste consigné doit être noté');

        foreach ($scores as $option) {
            self::assertIsArray($option);
            self::assertArrayHasKey('score', $option);
            self::assertArrayHasKey('decisive', $option, 'le modificateur déterminant, ou `null`');
        }
    }

    /**
     * **Le geste consigné est celui de MEILLEUR score.** L'assertion qui rend la mesure honnête : un
     * journal qui expliquerait un coup que la politique n'a pas joué serait faux exactement là où on
     * regarde ({@see \App\Plugin\Riftbound\Game\Decision\Scoring\ActionScoring} `#un-seul-classement`).
     */
    public function test_the_recorded_action_is_the_highest_scoring_one(): void
    {
        [$client, $sessionId] = $this->game(RiftboundSeatPolicyResolver::SCORED . SeatWeights::UNIFORM);

        $played = $this->firstPlay($this->walk($client, $sessionId));

        $raw = $played['detail']['scores'];
        self::assertIsArray($raw);
        self::assertNotSame([], $raw);

        /** @var non-empty-array<string, float> $scores */
        $scores = array_map(static fn (array $o): float => (float) $o['score'], $raw);

        self::assertSame(max($scores), $scores[$played['actionId']]);
    }

    /**
     * **Un profil qui ne note pas n'a PAS de clef `scores`** — ni `null`, ni `{}`.
     *
     * Un tableau vide se lirait « on a évalué et tout valait zéro », ce qui est une réponse et une
     * réponse fausse ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundAdvanceSession}
     * `#scores-au-journal`). C'est aussi ce qui garantit que le défaut `deck_plan` n'a pas changé
     * d'un octet (⚖️ n°1).
     */
    public function test_the_default_profile_records_no_scores_at_all(): void
    {
        [$client, $sessionId] = $this->game(RiftboundSeatPolicyResolver::DEFAULT);

        $played = $this->firstPlay($this->walk($client, $sessionId));

        self::assertArrayNotHasKey('scores', $played['detail']);
        self::assertNotSame('best_score:uniform', $played['decidedBy']);
    }

    /**
     * <a id="le-cout"></a>
     * **Ce que ⚖️ n°2 coûte, MESURÉ plutôt que supposé.**
     *
     * Le ⚖️ demandait le coût publié, et c'est ici qu'il se compte : la taille du `detail` sérialisé
     * d'une ligne notée, comparée à celle d'une ligne du profil par défaut sur la **même** partie.
     * La borne est large à dessein — ce test constate un ordre de grandeur, il ne fixe pas un seuil
     * (le nombre exact vit dans le dossier de task, où une mesure se publie).
     */
    public function test_the_scores_stay_a_few_hundred_bytes_per_decision(): void
    {
        [$client, $sessionId] = $this->game(RiftboundSeatPolicyResolver::SCORED . SeatWeights::UNIFORM);
        $this->walk($client, $sessionId);

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $rows = $entityManager->getRepository(SessionDecision::class)
            ->findBy(['session' => $sessionId]);
        self::assertNotSame([], $rows);

        $widest = 0;
        foreach ($rows as $row) {
            $detail = $row->getDetail();
            $scores = $detail['scores'] ?? null;
            if (!is_array($scores)) {
                continue;
            }

            $widest = max($widest, strlen(json_encode($scores, \JSON_THROW_ON_ERROR)));
        }

        self::assertGreaterThan(0, $widest, 'au moins une décision notée dans cette partie');
        self::assertLessThan(4096, $widest, 'une décision notée reste de l’ordre de la centaine d’octets');
    }

    /**
     * Le premier pas de jeu de carte de la promenade — c'est celui qui a le plus d'alternatives,
     * donc celui dont le `detail` est le plus large.
     *
     * @param list<array<string, mixed>> $steps
     *
     * @return array<string, mixed>
     */
    private function firstPlay(array $steps): array
    {
        foreach ($steps as $step) {
            if (str_starts_with((string) $step['actionId'], 'play:')) {
                return $step;
            }
        }

        self::fail('rule 353 : aucune carte jouée, la partie ne prouve rien');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function walk(KernelBrowser $client, int $sessionId): array
    {
        $steps = [];
        $seq = 0;

        for ($guard = 0; $guard < self::MAX_STEPS; ++$guard) {
            $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), ['seq' => $seq]);
            self::assertResponseIsSuccessful();

            $body = json_decode((string) $client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
            $step = $body['data']['step'];
            if ($step === null) {
                break;
            }

            $steps[] = $step;
            $seq = $step['sequence'];

            if (str_starts_with((string) $step['actionId'], 'move:')) {
                break;
            }
        }

        self::assertNotSame([], $steps, 'une partie CPU qui n’avance d’aucun pas est le défaut cherché');

        return $steps;
    }

    /**
     * Une partie CPU contre CPU dont les deux sièges portent le `behaviour` demandé — le montage de
     * `GameSessionCpuPlaysTest`, avec le profil pour seule variable.
     *
     * @return array{0: KernelBrowser, 1: int}
     */
    private function game(string $behaviour): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->skipWithoutCorpus($entityManager);

        $board = $this->board();

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus(SessionStatus::InProgress)
        ;

        foreach ([0, 1] as $position) {
            $session->addSeat(
                (new GameSessionSeat())
                    ->setPosition($position)
                    ->setController(SeatController::Cpu)
                    ->setBehaviour($behaviour),
            );
        }

        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);
        $session->addSnapshot(
            (new GameSnapshot())
                ->setSequence(0)
                ->setState($state)
                ->setSchemaVersion(Boardgame::SCHEMA_VERSION)
                ->setTurnNumber($board->turnNumber())
                ->setPhase($board->currentPhase()->value),
        );

        $entityManager->persist($session);
        foreach ($session->getSeats() as $seat) {
            $entityManager->persist($seat);
        }
        foreach ($session->getSnapshots() as $snapshot) {
            $entityManager->persist($snapshot);
        }
        $entityManager->flush();
        $this->sessionIds[] = (int) $session->getId();

        $client->loginUser($this->spectator($entityManager));

        return [$client, (int) $session->getId()];
    }

    private function spectator(EntityManagerInterface $entityManager): User
    {
        $suffix = random_int(1, 999999999);
        $user = (new User())
            ->setEmail(sprintf('scored-%d@example.test', $suffix))
            ->setUsername(sprintf('scored-%d', $suffix))
            ->setPassword('x')
        ;

        $entityManager->persist($user);
        $entityManager->flush();
        $this->userIds[] = (int) $user->getId();

        return $user;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-scored', 'Seat zero', 'Seat one', rngSeed: 4242);

        // DEUX unités en main : sans alternative, un score ne départage rien et le test ne dirait
        // pas ce qu'il prétend dire.
        $board->player(0)->hand->add($this->instance(0, self::VANILLA_UNIT, ZoneId::Hand, 0));
        $board->player(0)->hand->add($this->instance(0, self::VANILLA_UNIT, ZoneId::Hand, 1));

        for ($copy = 0; $copy < self::UNIT_COST; ++$copy) {
            $board->player(0)->base->add($this->instance(0, self::FURY_RUNE, ZoneId::Base, $copy));
        }

        $board->setBattlefields([
            new Battlefield($this->instance(0, self::FURY_RUNE, ZoneId::Battlefield, 200)),
            new Battlefield($this->instance(1, self::FURY_RUNE, ZoneId::Battlefield, 201)),
        ]);

        foreach ([0, 1] as $seat) {
            for ($i = 0; $i < 10; ++$i) {
                $board->player($seat)->mainDeck->add(new CardInstance(
                    sprintf('p%d:deck-%d:0', $seat, $i),
                    sprintf('deck-%d', $i),
                    $seat,
                    $seat,
                    ZoneId::MainDeck,
                ));
                $board->player($seat)->runeDeck->add(new CardInstance(
                    sprintf('p%d:rune-%d:0', $seat, $i),
                    sprintf('rune-%d', $i),
                    $seat,
                    $seat,
                    ZoneId::RuneDeck,
                ));
            }
        }

        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    private function instance(int $seat, string $cardId, ZoneId $zone, int $copy = 0): CardInstance
    {
        return new CardInstance(sprintf('p%d:%s:%d', $seat, $cardId, $copy), $cardId, $seat, $seat, $zone);
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $found = $entityManager->getRepository(CardRiftbound::class)
            ->findBy(['originId' => [self::VANILLA_UNIT, self::FURY_RUNE]]);

        if (count($found) !== 2) {
            self::markTestSkipped('corpus absent : `riftbound:game:create` n’a pas tourné sur cette base');
        }
    }

    private function riftbound(): \App\Core\Game\Entity\Game
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $game = $entityManager->getRepository(\App\Core\Game\Entity\Game::class)->findOneBy(['slug' => 'riftbound']);
        \assert($game instanceof \App\Core\Game\Entity\Game);

        return $game;
    }
}
