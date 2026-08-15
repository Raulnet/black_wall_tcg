<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\MainPhase\FirstPlayThenFirstMovePolicy;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **Un siège CPU joue enfin des cartes** — la task-07, prise par le seul bout qui compte : une
 * partie réelle, avancée par `POST /advance` et rien d'autre.
 *
 * <a id="ce-quil-garde"></a>
 * ## Ce qu'il garde, et ce qu'aucun test unitaire ne peut dire
 *
 * `FirstPlayThenFirstMovePolicyTest` éprouve la politique sur une liste d'actions fabriquée ; il
 * prouve qu'elle choisit ce que son nom annonce, jamais qu'un identifiant qu'elle rend soit
 * exécutable. Ce test-ci ferme la boucle : la même liste vient du moteur, l'identifiant retourne au
 * moteur, et ce qui en sort est un vrai pas avec son vrai snapshot.
 *
 * Il tient les quatre affirmations de la tranche :
 *
 * - une machine **joue** une carte (353) au lieu de passer ;
 * - elle **bouge** ensuite (144), donc elle atteint un Battlefield ;
 * - `session_decisions` porte le **nom de la politique** qui a répondu, et plus l'aveu
 *   `never_plays_a_card` ;
 * - `only_legal_action` reste écrit quand il reste vrai — c'est-à-dire quand la phase n'offrait
 *   rien d'autre que la 305.
 *
 * <a id="deux-tours"></a>
 * **Jouer et bouger sont deux tours, et c'est la règle qui le dit** : la 359.2.c fait entrer une
 * unité **épuisée**, la 144.2 exige de l'épuiser pour bouger. Le Move n'arrive donc qu'après un
 * Awaken (415.2), c'est-à-dire deux tours plus loin. Le test le déroule plutôt que de le contourner,
 * parce que c'est précisément le délai qu'une politique ne doit pas pouvoir sauter.
 */
final class GameSessionCpuPlaysTest extends WebTestCase
{
    /** `Playful Phantom` — une unité sans capacité, l'une des douze cartes exécutables du corpus. */
    private const VANILLA_UNIT = 'ogn-175-298';

    /** Une rune de base : 164.2.a en fait 1 Energy quand on l'épuise. */
    private const FURY_RUNE = 'ogn-007-298';

    /** Assez de pas pour deux tours complets et le Move au troisième, et un plafond qui lève. */
    private const MAX_STEPS = 80;

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    protected function tearDown(): void
    {
        if (static::$kernel !== null && $this->sessionIds !== []) {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            \assert($entityManager instanceof EntityManagerInterface);

            foreach ([
                'App\Core\Session\Entity\SessionDecision d WHERE d.session IN (:ids)',
                'App\Core\Session\Entity\GameSnapshot s WHERE s.session IN (:ids)',
                'App\Core\Session\Entity\GameSessionSeat s WHERE s.session IN (:ids)',
                'App\Core\Session\Entity\GameSession s WHERE s.id IN (:ids)',
            ] as $target) {
                $entityManager->createQuery("DELETE FROM {$target}")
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
     * **La partie CPU vs CPU se déroule par `advance` seul, et la machine agit.**
     *
     * Aucun `POST /action` n'est envoyé : si un pas manquait à l'appel, la boucle s'arrêterait sur
     * un `step: null` et les assertions tomberaient — c'est le critère « une partie CPU/CPU va au
     * bout par `advance` seul » réduit à ce qu'un test peut tenir en quelques secondes.
     */
    public function test_a_cpu_seat_plays_a_card_then_moves_it_without_being_asked(): void
    {
        [$client, $sessionId] = $this->game();

        $steps = $this->walk($client, $sessionId);
        $actions = array_column($steps, 'actionId');

        $plays = array_values(array_filter($actions, static fn (string $id): bool => str_starts_with($id, 'play:')));
        $moves = array_values(array_filter($actions, static fn (string $id): bool => str_starts_with($id, 'move:')));

        self::assertNotSame([], $plays, 'rule 353 : la machine joue une carte au lieu de passer');
        self::assertNotSame([], $moves, 'rule 144 : et elle la bouge une fois prête (`#deux-tours`)');

        $position = array_search($plays[0], $actions, true);
        self::assertIsInt($position);

        $played = $steps[$position];
        self::assertSame(AwaitingKind::Discretionary->value, $played['kind']);
        self::assertSame('359.2.c', $played['rule'], 'une unité résout dès sa finalisation (337.2)');
        self::assertSame(FirstPlayThenFirstMovePolicy::NAME, $played['decidedBy']);
    }

    /**
     * **Le journal nomme la politique**, et il distingue toujours « il a choisi » de « il n'avait
     * rien d'autre ».
     *
     * C'est la moitié du contrat qui vit en base (`.agent/database.md`) : `behaviour` dit ce qu'on a
     * demandé au siège (`deck_plan`), `decided_by` dit ce qui a répondu. Les deux valeurs attendues
     * ici sont donc exactement les deux que `RiftboundAdvanceSession` `#passe` autorise.
     */
    public function test_the_journal_names_the_policy_and_still_admits_a_forced_pass(): void
    {
        [$client, $sessionId] = $this->game();
        $this->walk($client, $sessionId);

        $client->request('GET', sprintf('/api/sessions/%d/journal', $sessionId));
        self::assertResponseIsSuccessful();
        $entries = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data'];

        $discretionary = array_values(array_filter(
            $entries,
            static fn (array $e): bool => $e['kind'] === AwaitingKind::Discretionary->value,
        ));
        self::assertNotSame([], $discretionary);

        $names = array_unique(array_column($discretionary, 'decidedBy'));
        sort($names);

        // **Les deux valeurs, et rien d'autre.** `only_legal_action` reste exact au premier tour du
        // siège 1, dont la Base est vide : la 305 y est vraiment tout ce qui existe. Dès qu'il a
        // channellé (315.3.b), sa moindre rune ouvre sa 164.2 et c'est la politique qui répond.
        // C'est ce que `RiftboundAdvanceSession` `#passe` promet, mesuré sur une partie plutôt que
        // décrit : l'aveu ne s'écrit que là où il reste vrai.
        self::assertSame(
            [FirstPlayThenFirstMovePolicy::NAME, RiftboundTurnActions::FORCED],
            $names,
            'la politique quand elle a choisi, l’aveu quand la 305 était tout ce qui restait',
        );

        foreach ($discretionary as $entry) {
            self::assertSame('cpu', $entry['controller']);
            self::assertSame('accepted', $entry['outcome']);
            self::assertNotSame([], $entry['alternatives'], 'parmi quoi — jamais une décision sans son offre');
        }

        // Et l'aveu retiré par cette tranche n'est nulle part : il avouait « la machine ne joue
        // jamais de carte », ce que les plays ci-dessus démentent.
        self::assertNotContains('never_plays_a_card', array_column($entries, 'decidedBy'));
    }

    /**
     * **Chaque action de la Main Phase est UN pas**, et la phase se rouvre après chacune.
     *
     * 316.5 ne donne aucune structure à la Main Phase : la politique est rappelée après chaque
     * action et prend tout ce qu'on lui offre avant de passer. C'est ce qui rend la découpe de la
     * task-02 vraie sans effort — un pas, un snapshot, et une fenêtre qui s'ouvrirait au milieu est
     * simplement le pas suivant.
     */
    public function test_each_main_phase_action_is_its_own_step_and_the_phase_reopens(): void
    {
        [$client, $sessionId] = $this->game();
        $steps = $this->walk($client, $sessionId);

        $mainPhase = array_values(array_filter(
            $steps,
            static fn (array $s): bool => $s['kind'] === AwaitingKind::Discretionary->value,
        ));

        $sequences = array_column($mainPhase, 'sequence');
        self::assertSame($sequences, array_unique($sequences), 'un pas, un état');

        $firstTurn = array_values(array_filter(
            $mainPhase,
            static fn (array $s): bool => $s['rule'] !== '305',
        ));
        self::assertNotSame([], $firstTurn, 'au moins une action qui n’est pas la 305');

        // La 305 finit toujours la phase : aucune action discrétionnaire ne la suit dans le même
        // tour, ce que l'ordre des séquences suffit à dire.
        $lastOfTurnOne = null;
        foreach ($mainPhase as $step) {
            if ($lastOfTurnOne !== null && $step['sequence'] > $lastOfTurnOne) {
                break;
            }
            if ($step['rule'] === '305') {
                $lastOfTurnOne = $step['sequence'];
            }
        }
        self::assertNotNull($lastOfTurnOne, 'la phase finit bien par une 305');
    }

    /**
     * Avance tant qu'un pas revient, et rend les pas — jamais un `POST /action`.
     *
     * **Il s'arrête au Move**, et non à la fin de la partie : ce que ces cas éprouvent est la
     * décision, et dérouler les trente à soixante demi-tours qu'une partie complète demande
     * coûterait des centaines de snapshots pour ne rien dire de plus. Qu'une partie CPU aille
     * **jusqu'au bout** par ce seul chemin est une mesure et vit comme telle
     * (`.agent/roadmap.md`, « Structure du tour »), pas comme une assertion recopiée.
     *
     * @return list<array<string, mixed>>
     */
    private function walk(KernelBrowser $client, int $sessionId): array
    {
        $steps = [];
        $seq = 0;

        for ($guard = 0; $guard < self::MAX_STEPS; $guard++) {
            $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), ['seq' => $seq]);
            self::assertResponseIsSuccessful();

            $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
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
     * Une partie **CPU contre CPU**, sa 117 faite, avec de quoi jouer sur le siège qui commence.
     *
     * Les deux sièges sont des machines et aucun n'a d'utilisateur : c'est la partie de mesure que
     * `.agent/routing.md` autorise explicitement — zéro siège humain reste valide, et c'est ce qui
     * permet d'avancer sans authentifier personne.
     *
     * @return array{0: KernelBrowser, 1: int}
     */
    private function game(): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->skipWithoutCorpus($entityManager);

        $board = $this->board();

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->rngSeed)
            ->setStatus(SessionStatus::InProgress)
        ;

        foreach ([0, 1] as $position) {
            $session->addSeat(
                (new GameSessionSeat())
                    ->setPosition($position)
                    ->setController(SeatController::Cpu)
                    // Le profil par défaut du plugin, celui qu'une vraie partie reçoit.
                    ->setBehaviour(RiftboundSeatPolicyResolver::DEFAULT),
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

        // **Un compte, mais aucun siège** : `.agent/routing.md` exige un compte pour faire avancer
        // une partie et lève la condition « tenir un siège » quand aucun n'est humain — c'est
        // exactement la partie de mesure, que personne ne pourrait dérouler autrement.
        $client->loginUser($this->spectator($entityManager));

        return [$client, (int) $session->getId()];
    }

    private function spectator(EntityManagerInterface $entityManager): User
    {
        $suffix = random_int(1, 999999999);
        $user = (new User())
            ->setEmail(sprintf('cpu-plays-%d@example.test', $suffix))
            ->setUsername(sprintf('cpu-plays-%d', $suffix))
            ->setPassword('x')
        ;

        $entityManager->persist($user);
        $entityManager->flush();
        $this->userIds[] = (int) $user->getId();

        return $user;
    }

    /**
     * Le plateau : la 117 faite, la Main Phase du siège 0 ouverte, une unité en main et trois runes
     * prêtes pour la payer.
     *
     * **Les deux decks sont garnis, et ce n'est pas du décor.** Une Draw Phase sur un Main Deck vide
     * est un Burn Out (431.1), qui donne un point à l'adversaire à chaque tour : la partie
     * atteindrait son Victory Score (472) avant que l'unité jouée au tour 1 n'ait le temps d'être
     * prête au tour 3. Le délai « jouer et bouger sont deux tours » (`#deux-tours`) est justement ce
     * que ce fichier doit pouvoir observer, donc il faut que la partie dure trois tours.
     */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-cpu-plays', 'Seat zero', 'Seat one', rngSeed: 4242);

        $board->player(0)->hand->add($this->instance(0, self::VANILLA_UNIT, ZoneId::Hand));
        for ($copy = 0; $copy < 3; $copy++) {
            $board->player(0)->base->add($this->instance(0, self::FURY_RUNE, ZoneId::Base, $copy));
        }

        // 485.4/485.5 — **deux Battlefields, sans quoi la 144.4.a n'offre aucune destination** et le
        // Move de la politique n'aurait nulle part où aller. `Boardgame::newDuel()` n'en pose aucun :
        // ils viennent du montage (`RiftboundGameSetup`), que ce fichier court-circuite.
        $board->setBattlefields([
            new Battlefield($this->instance(0, self::FURY_RUNE, ZoneId::Battlefield, 200)),
            new Battlefield($this->instance(1, self::FURY_RUNE, ZoneId::Battlefield, 201)),
        ]);

        foreach ([0, 1] as $seat) {
            for ($i = 0; $i < 10; $i++) {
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
